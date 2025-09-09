import "./bootstrap";
import { PerformanceMonitor } from "./utils/performance-monitor";
import { WordPressAPI } from "./services/wordpress-api";

const performanceMonitor = new PerformanceMonitor();

document.addEventListener("DOMContentLoaded", () => {
  performanceMonitor.init();

  window.addEventListener("load", () => {
    performanceMonitor.measurePageLoad();
  });
});

const wpAPI = new WordPressAPI({
  baseURL: "/api",
  timeout: 10000,
  retries: 3,
});
class App {
  constructor() {
    this.init();
  }

  init() {
    this.setupGlobalErrorHandling();
    this.setupServiceWorker();
    this.setupLazyLoading();
    this.setupFormHandlers();
    this.setupNavigationHandlers();
    this.loadCriticalComponents();
  }

  setupGlobalErrorHandling() {
    window.addEventListener("error", (event) => {
      console.error("Global error:", event.error);
      performanceMonitor.logError(event.error);
    });

    window.addEventListener("unhandledrejection", (event) => {
      console.error("Unhandled promise rejection:", event.reason);
      performanceMonitor.logError(new Error(event.reason));
    });
  }

  setupServiceWorker() {
    if ("serviceWorker" in navigator && window.location.protocol === "https:") {
      navigator.serviceWorker
        .register("/sw.js")
        .then((registration) => {
          console.log("Service Worker registered:", registration);
        })
        .catch((error) => {
          console.log("Service Worker registration failed:", error);
        });
    }
  }

  setupLazyLoading() {
    if ("IntersectionObserver" in window) {
      const lazyImages = document.querySelectorAll("img[data-src]");
      const lazyComponents = document.querySelectorAll(".lazy-load");

      const imageObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            const img = entry.target;
            img.src = img.dataset.src;
            img.classList.remove("lazy");
            imageObserver.unobserve(img);
          }
        });
      });

      lazyImages.forEach((img) => imageObserver.observe(img));

      const componentObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add("loaded");
            componentObserver.unobserve(entry.target);
          }
        });
      });

      lazyComponents.forEach((component) =>
        componentObserver.observe(component),
      );
    }
  }

  setupFormHandlers() {
    document.addEventListener("submit", async (event) => {
      const form = event.target;

      if (form.classList.contains("api-form")) {
        event.preventDefault();
        await this.handleAPIForm(form);
      }
    });
  }

  async handleAPIForm(form) {
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());
    const action = form.getAttribute("data-action");

    form.classList.add("loading");
    const submitButton = form.querySelector('[type="submit"]');
    const originalText = submitButton.textContent;
    submitButton.innerHTML = '<span class="spinner"></span> Processing...';
    submitButton.disabled = true;

    try {
      let response;

      switch (action) {
        case "create-post":
          response = await wpAPI.createPost(data);
          break;
        case "update-post": {
          const postId = form.getAttribute("data-post-id");
          response = await wpAPI.updatePost(postId, data);
          break;
        }
        default:
          throw new Error("Unknown form action");
      }

      this.showNotification("Success!", "success");
      form.reset();

      // Trigger custom event for other components
      window.dispatchEvent(
        new CustomEvent("formSubmitSuccess", {
          detail: { action, data, response },
        }),
      );
    } catch (error) {
      console.error("Form submission error:", error);
      this.showNotification(error.message || "An error occurred", "error");

      // Log error for monitoring
      performanceMonitor.logError(error);
    } finally {
      form.classList.remove("loading");
      submitButton.textContent = originalText;
      submitButton.disabled = false;
    }
  }

  setupNavigationHandlers() {
    document.addEventListener("click", (event) => {
      const link = event.target.closest("a[data-navigate]");

      if (link && link.origin === window.location.origin) {
        event.preventDefault();
        this.navigateTo(link.href);
      }
    });

    // Handle browser navigation
    window.addEventListener("popstate", (event) => {
      if (event.state) {
        this.loadPage(window.location.pathname);
      }
    });
  }

  async navigateTo(url) {
    const startTime = performance.now();

    try {
      // Update URL without page reload
      history.pushState({}, "", url);

      // Load new content
      await this.loadPage(url);

      // Log navigation performance
      const loadTime = performance.now() - startTime;
      performanceMonitor.logNavigation(url, loadTime);
    } catch (error) {
      console.error("Navigation error:", error);
      // Fallback to normal navigation
      window.location.href = url;
    }
  }

  async loadPage(url) {
    const response = await fetch(url, {
      headers: {
        "X-Requested-With": "XMLHttpRequest",
        Accept: "text/html",
      },
    });

    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`);
    }

    const html = await response.text();
    const parser = new DOMParser();
    const doc = parser.parseFromString(html, "text/html");

    // Update page content
    const main = document.querySelector("main");
    const newMain = doc.querySelector("main");

    if (main && newMain) {
      main.innerHTML = newMain.innerHTML;

      // Re-initialize components for new content
      this.loadCriticalComponents();
    }

    // Update page title
    const newTitle = doc.querySelector("title");
    if (newTitle) {
      document.title = newTitle.textContent;
    }
  }

  loadCriticalComponents() {
    this.setupTooltips();
    this.setupModals();
    this.setupDropdowns();
    this.loadWordPressContent();
  }

  setupTooltips() {
    const tooltips = document.querySelectorAll("[data-tooltip]");

    tooltips.forEach((element) => {
      element.addEventListener("mouseenter", (event) => {
        this.showTooltip(event.target, event.target.dataset.tooltip);
      });

      element.addEventListener("mouseleave", () => {
        this.hideTooltip();
      });
    });
  }

  setupModals() {
    document.addEventListener("click", (event) => {
      const trigger = event.target.closest("[data-modal]");

      if (trigger) {
        event.preventDefault();
        const modalId = trigger.dataset.modal;
        this.openModal(modalId);
      }

      if (
        event.target.classList.contains("modal-backdrop") ||
        event.target.classList.contains("modal-close")
      ) {
        this.closeModal();
      }
    });

    // Close modal with Escape key
    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape") {
        this.closeModal();
      }
    });
  }

  setupDropdowns() {
    document.addEventListener("click", (event) => {
      const dropdown = event.target.closest(".dropdown");

      if (dropdown) {
        const toggle = dropdown.querySelector(".dropdown-toggle");
        const menu = dropdown.querySelector(".dropdown-menu");

        if (event.target === toggle || toggle.contains(event.target)) {
          event.preventDefault();
          menu.classList.toggle("show");
        }
      } else {
        // Close all dropdowns when clicking outside
        document.querySelectorAll(".dropdown-menu.show").forEach((menu) => {
          menu.classList.remove("show");
        });
      }
    });
  }

  async loadWordPressContent() {
    const wpContainers = document.querySelectorAll("[data-wp-content]");

    for (const container of wpContainers) {
      const contentType = container.dataset.wpContent;
      const limit = container.dataset.limit || 10;

      try {
        let content;

        switch (contentType) {
          case "posts":
            content = await wpAPI.getPosts({ per_page: limit });
            break;
          case "categories":
            content = await wpAPI.getCategories();
            break;
          default:
            continue;
        }

        this.renderWordPressContent(container, content, contentType);
      } catch (error) {
        console.error(`Failed to load WordPress ${contentType}:`, error);
        container.innerHTML = `<p class="text-red-600">Failed to load ${contentType}</p>`;
      }
    }
  }

  renderWordPressContent(container, content, type) {
    let html = "";

    switch (type) {
      case "posts":
        html = content.data
          .map(
            (post) => `
                    <article class="card mb-6">
                        <h3 class="text-xl font-semibold mb-2">
                            <a href="/posts/${post.slug}" class="text-primary-600 hover:text-primary-800">
                                ${post.title}
                            </a>
                        </h3>
                        <div class="text-gray-600 text-sm mb-3">
                            ${new Date(post.published_at).toLocaleDateString()}
                        </div>
                        <div class="prose max-w-none">
                            ${post.excerpt}
                        </div>
                    </article>
                `,
          )
          .join("");
        break;

      case "categories":
        html = content
          .map(
            (category) => `
                    <a href="/category/${category.slug}"
                       class="inline-block bg-gray-100 text-gray-800 px-3 py-1 rounded-full text-sm mr-2 mb-2 hover:bg-gray-200">
                        ${category.name}
                    </a>
                `,
          )
          .join("");
        break;
    }

    container.innerHTML = html;
  }

  showNotification(message, type = "info") {
    const notification = document.createElement("div");
    notification.className = `fixed top-4 right-4 p-4 rounded-md shadow-lg z-50 transition-all duration-300 transform translate-x-full`;

    const bgColor =
      type === "success"
        ? "bg-green-500"
        : type === "error"
          ? "bg-red-500"
          : "bg-blue-500";

    notification.classList.add(bgColor, "text-white");
    notification.textContent = message;

    document.body.appendChild(notification);

    // Animate in
    setTimeout(() => {
      notification.classList.remove("translate-x-full");
    }, 10);

    // Auto remove
    setTimeout(() => {
      notification.classList.add("translate-x-full");
      setTimeout(() => {
        notification.remove();
      }, 300);
    }, 5000);
  }

  showTooltip(element, text) {
    this.hideTooltip(); // Remove any existing tooltip

    const tooltip = document.createElement("div");
    tooltip.className =
      "absolute z-50 px-2 py-1 text-sm text-white bg-gray-900 rounded shadow-lg tooltip";
    tooltip.textContent = text;

    document.body.appendChild(tooltip);

    const rect = element.getBoundingClientRect();
    tooltip.style.top = `${rect.top - tooltip.offsetHeight - 5}px`;
    tooltip.style.left = `${rect.left + (rect.width - tooltip.offsetWidth) / 2}px`;
  }

  hideTooltip() {
    const tooltip = document.querySelector(".tooltip");
    if (tooltip) {
      tooltip.remove();
    }
  }

  openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
      modal.classList.add("active");
      document.body.classList.add("modal-open");
    }
  }

  closeModal() {
    const activeModal = document.querySelector(".modal.active");
    if (activeModal) {
      activeModal.classList.remove("active");
      document.body.classList.remove("modal-open");
    }
  }
}

const app = new App();
window.App = app;
window.wpAPI = wpAPI;
window.performanceMonitor = performanceMonitor;
