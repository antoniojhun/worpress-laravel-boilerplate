export class PerformanceMonitor {
  constructor() {
    this.initialized = false;
    this.metrics = {
      pageLoad: null,
      errors: [],
      navigations: [],
    };
  }

  init() {
    if (this.initialized) return;

    this.initialized = true;

    // Measure initial page load performance
    if (typeof window !== "undefined") {
      this.measurePageLoad();
    }
  }

  measurePageLoad() {
    if (typeof performance === "undefined") return;

    window.addEventListener("load", () => {
      const navigation = performance.getEntriesByType("navigation")[0];

      if (navigation) {
        this.metrics.pageLoad = {
          loadTime: navigation.loadEventEnd - navigation.loadEventStart,
          domContentLoaded:
            navigation.domContentLoadedEventEnd -
            navigation.domContentLoadedEventStart,
          totalTime: navigation.loadEventEnd - navigation.fetchStart,
          timestamp: Date.now(),
        };

        console.info("Page Load Performance:", this.metrics.pageLoad);
      }
    });
  }

  logError(error) {
    const errorInfo = {
      message: error.message || "Unknown error",
      stack: error.stack || "",
      timestamp: Date.now(),
      url: window.location.href,
    };

    this.metrics.errors.push(errorInfo);
    console.error("Performance Monitor - Error logged:", errorInfo);
  }

  logNavigation(url, loadTime) {
    const navigationInfo = {
      url,
      loadTime,
      timestamp: Date.now(),
    };

    this.metrics.navigations.push(navigationInfo);
    console.info("Navigation Performance:", navigationInfo);
  }

  getMetrics() {
    return { ...this.metrics };
  }

  clearMetrics() {
    this.metrics = {
      pageLoad: null,
      errors: [],
      navigations: [],
    };
  }
}
