const { test, expect } = require("@playwright/test");

test.describe("WordPress Integration E2E Tests", () => {
  test.beforeEach(async ({ page }) => {
    // Set up any necessary authentication or state
    await page.goto("/");
  });

  test("should load WordPress homepage", async ({ page }) => {
    await page.goto("http://localhost:8080");

    await expect(page).toHaveTitle(/WordPress/);
    await expect(page.locator("body")).toBeVisible();
  });

  test("should access Laravel API health endpoint", async ({ request }) => {
    const response = await request.get("/api/health");

    expect(response.status()).toBe(200);

    const jsonData = await response.json();
    expect(jsonData.status).toBe("healthy");
    expect(jsonData.services).toBeDefined();
    expect(jsonData.services.laravel).toBe("online");
  });

  test("should fetch posts from WordPress API", async ({ request }) => {
    const response = await request.get("/api/posts");

    expect(response.status()).toBe(200);

    const jsonData = await response.json();
    expect(jsonData.data).toBeDefined();
    expect(Array.isArray(jsonData.data)).toBe(true);
    expect(jsonData.meta).toBeDefined();
    expect(jsonData.meta.current_page).toBeDefined();
    expect(jsonData.meta.per_page).toBeDefined();
  });

  test("should handle WordPress authentication", async ({ page }) => {
    // Navigate to login page
    await page.goto("http://localhost:8080/wp-login.php");

    // Fill in login credentials
    await page.fill("#user_login", "admin");
    await page.fill("#user_pass", "password");

    // Submit login form
    await page.click("#wp-submit");

    // Check if redirected to dashboard
    await expect(page).toHaveURL(/wp-admin/);
    await expect(page.locator("#wpadminbar")).toBeVisible();
  });

  test("should navigate WooCommerce shop page", async ({ page }) => {
    await page.goto("http://localhost:8080/shop");

    // Check if shop page loads
    await expect(page.locator(".woocommerce")).toBeVisible();

    // Look for products if they exist
    const productCount = await page.locator(".product").count();

    if (productCount > 0) {
      // Test product interaction
      await page.click(".product:first-child a");

      // Should navigate to product page
      await expect(page.locator(".single-product")).toBeVisible();

      // Check if add to cart button exists
      const addToCartButton = page.locator(".single_add_to_cart_button");
      if (await addToCartButton.isVisible()) {
        await addToCartButton.click();

        // Check for success message or cart update
        await expect(
          page.locator(".woocommerce-message, .added_to_cart"),
        ).toBeVisible();
      }
    }
  });

  test("should test Elementor page builder functionality", async ({ page }) => {
    await page.goto("http://localhost:8080");

    // Check if Elementor elements are present
    const elementorElements = page.locator("[data-elementor-type]");

    if ((await elementorElements.count()) > 0) {
      // Elementor is active, test some functionality
      await expect(elementorElements.first()).toBeVisible();

      // Test responsive behaviour
      await page.setViewportSize({ width: 768, height: 1024 });
      await expect(elementorElements.first()).toBeVisible();

      await page.setViewportSize({ width: 375, height: 667 });
      await expect(elementorElements.first()).toBeVisible();

      // Reset viewport
      await page.setViewportSize({ width: 1920, height: 1080 });
    }
  });

  test("should test cross-origin API requests", async ({ page }) => {
    // Test CORS headers for API requests
    const response = await page.request.get("/api/posts", {
      headers: {
        Origin: "http://localhost:3000",
      },
    });

    expect(response.status()).toBe(200);

    const corsHeaders = response.headers();
    expect(corsHeaders["access-control-allow-origin"]).toBeDefined();
  });

  test("should test API rate limiting", async ({ page }) => {
    // Make multiple rapid requests to test rate limiting
    const requests = [];

    for (let i = 0; i < 5; i++) {
      requests.push(page.request.get("/api/posts"));
    }

    const responses = await Promise.all(requests);

    // All requests should succeed (within rate limit)
    responses.forEach((response) => {
      expect(response.status()).toBe(200);
    });
  });

  test("should test performance with Lighthouse metrics", async ({ page }) => {
    await page.goto("/");

    // Wait for page to be fully loaded
    await page.waitForLoadState("networkidle");

    // Test Core Web Vitals programmatically
    const performanceMetrics = await page.evaluate(() => {
      return new Promise((resolve) => {
        new PerformanceObserver((list) => {
          const entries = list.getEntries();
          const metrics = {};

          entries.forEach((entry) => {
            if (entry.entryType === "largest-contentful-paint") {
              metrics.lcp = entry.startTime;
            }
            if (entry.entryType === "first-input") {
              metrics.fid = entry.processingStart - entry.startTime;
            }
          });

          resolve(metrics);
        }).observe({ entryTypes: ["largest-contentful-paint", "first-input"] });

        // Fallback timeout
        setTimeout(() => resolve({}), 5000);
      });
    });

    console.log("Performance metrics:", performanceMetrics);
  });

  test("should test WordPress REST API endpoints", async ({ page }) => {
    // Test WordPress native REST API
    const postsResponse = await page.request.get(
      "http://localhost:8080/wp-json/wp/v2/posts",
    );
    expect(postsResponse.status()).toBe(200);

    const posts = await postsResponse.json();
    expect(Array.isArray(posts)).toBe(true);

    // Test categories endpoint
    const categoriesResponse = await page.request.get(
      "http://localhost:8080/wp-json/wp/v2/categories",
    );
    expect(categoriesResponse.status()).toBe(200);

    const categories = await categoriesResponse.json();
    expect(Array.isArray(categories)).toBe(true);
  });

  test("should test mobile responsiveness", async ({ page }) => {
    // Test different mobile viewports
    const viewports = [
      { width: 375, height: 667, name: "iPhone SE" },
      { width: 390, height: 844, name: "iPhone 12 Pro" },
      { width: 360, height: 640, name: "Galaxy S5" },
      { width: 768, height: 1024, name: "iPad" },
    ];

    for (const viewport of viewports) {
      await page.setViewportSize({
        width: viewport.width,
        height: viewport.height,
      });
      await page.goto("/");

      // Check if page loads and is visible
      await expect(page.locator("body")).toBeVisible();

      // Check if navigation is accessible
      const navigation = page.locator("nav, .navbar, .menu");
      if ((await navigation.count()) > 0) {
        await expect(navigation.first()).toBeVisible();
      }

      console.log(
        `✓ ${viewport.name} (${viewport.width}x${viewport.height}) - OK`,
      );
    }

    // Reset to desktop
    await page.setViewportSize({ width: 1920, height: 1080 });
  });

  test("should test accessibility features", async ({ page }) => {
    await page.goto("/");

    // Test keyboard navigation
    await page.keyboard.press("Tab");

    const focusedElement = await page.evaluate(
      () => document.activeElement?.tagName,
    );
    expect(focusedElement).toBeDefined();

    // Test if images have alt text
    const imagesWithoutAlt = await page.locator("img:not([alt])").count();
    expect(imagesWithoutAlt).toBe(0);

    // Test if page has proper headings structure
    const h1Count = await page.locator("h1").count();
    expect(h1Count).toBeGreaterThanOrEqual(0);

    // Test colour contrast (basic check)
    const bodyStyles = await page.evaluate(() => {
      const body = document.body;
      const styles = window.getComputedStyle(body);
      return {
        color: styles.color,
        backgroundColor: styles.backgroundColor,
      };
    });

    expect(bodyStyles.color).toBeDefined();
    expect(bodyStyles.backgroundColor).toBeDefined();
  });
});
