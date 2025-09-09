module.exports = {
  ci: {
    collect: {
      url: [
        "http://localhost:8000",
        "http://localhost:8000/api/health",
        "http://localhost:8080",
        "http://localhost:8080/shop",
        "http://localhost:8080/sample-page",
      ],
      startServerCommand: "docker-compose up -d",
      startServerReadyPattern: "started",
      startServerReadyTimeout: 60000,
      numberOfRuns: 3,
      settings: {
        chromeFlags: "--no-sandbox --headless",
        preset: "desktop",
        onlyCategories: [
          "performance",
          "accessibility",
          "best-practices",
          "seo",
        ],
        skipAudits: ["canonical", "tap-targets"],
      },
    },
    assert: {
      assertions: {
        "categories:performance": ["error", { minScore: 0.8 }],
        "categories:accessibility": ["error", { minScore: 0.9 }],
        "categories:best-practices": ["error", { minScore: 0.85 }],
        "categories:seo": ["error", { minScore: 0.85 }],

        "first-contentful-paint": ["error", { maxNumericValue: 3000 }],
        "largest-contentful-paint": ["error", { maxNumericValue: 4000 }],
        "first-meaningful-paint": ["error", { maxNumericValue: 3500 }],
        "speed-index": ["error", { maxNumericValue: 4000 }],
        interactive: ["error", { maxNumericValue: 5000 }],

        "total-byte-weight": ["error", { maxNumericValue: 1600000 }],
        "unused-javascript": ["warn", { maxNumericValue: 40000 }],
        "unused-css-rules": ["warn", { maxNumericValue: 20000 }],

        "color-contrast": "error",
        "image-alt": "error",
        label: "error",
        "link-name": "error",

        "is-on-https": "off",
        "uses-http2": "off",
        "no-vulnerable-libraries": "error",

        "document-title": "error",
        "meta-description": "error",
        "http-status-code": "error",
        "crawlable-anchors": "error",
      },
    },
    upload: {
      target: "lhci",
      serverBaseUrl:
        process.env.LIGHTHOUSE_SERVER_URL || "http://lighthouse:9001",
      token: process.env.LIGHTHOUSE_TOKEN,
    },
    server: {
      port: 9001,
      storage: {
        storageMethod: "filesystem",
        storagePath: "./lighthouse-data",
      },
    },
  },
  budgets: [
    {
      path: "/*",
      resourceSizes: [
        {
          resourceType: "script",
          budget: 400,
        },
        {
          resourceType: "stylesheet",
          budget: 100,
        },
        {
          resourceType: "image",
          budget: 1000,
        },
        {
          resourceType: "document",
          budget: 50,
        },
        {
          resourceType: "font",
          budget: 200,
        },
        {
          resourceType: "total",
          budget: 1600,
        },
      ],
      resourceCounts: [
        {
          resourceType: "script",
          budget: 15,
        },
        {
          resourceType: "stylesheet",
          budget: 8,
        },
        {
          resourceType: "image",
          budget: 30,
        },
        {
          resourceType: "font",
          budget: 4,
        },
        {
          resourceType: "total",
          budget: 80,
        },
      ],
      timings: [
        {
          metric: "first-contentful-paint",
          budget: 3000,
        },
        {
          metric: "largest-contentful-paint",
          budget: 4000,
        },
        {
          metric: "speed-index",
          budget: 4000,
        },
        {
          metric: "interactive",
          budget: 5000,
        },
      ],
    },

    {
      path: "/api/*",
      timings: [
        {
          metric: "first-contentful-paint",
          budget: 1000,
        },
        {
          metric: "interactive",
          budget: 1500,
        },
      ],
    },

    {
      path: "/wp/*",
      resourceSizes: [
        {
          resourceType: "total",
          budget: 2000,
        },
      ],
      timings: [
        {
          metric: "first-contentful-paint",
          budget: 4000,
        },
        {
          metric: "largest-contentful-paint",
          budget: 5000,
        },
      ],
    },
  ],
};
