import axios from "axios";

// Configure Axios globally
window.axios = axios;
window.axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";

// Add CSRF token to requests
const csrfToken = document.querySelector('meta[name="csrf-token"]');
if (csrfToken) {
  window.axios.defaults.headers.common["X-CSRF-TOKEN"] =
    csrfToken.getAttribute("content");
} else {
  console.error(
    "CSRF token not found: https://laravel.com/docs/csrf#csrf-x-csrf-token",
  );
}

// Global error handling for HTTP requests
window.axios.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error && error.response) {
      // Log structured errors for monitoring
      console.error("HTTP Error:", {
        status: error.response.status,
        data: error.response.data,
        url: error.config?.url,
        method: error.config?.method,
      });

      // Handle 401 Unauthorized
      if (error.response.status === 401) {
        window.location.href = "/login";
      }

      // Handle 403 Forbidden
      if (error.response.status === 403) {
        console.warn("Access denied");
      }

      // Handle 500 Server Error
      if (error.response.status >= 500) {
        console.error("Server error - please try again later");
      }
    } else if (error) {
      // Handle network or CORS errors
      console.error("Network Error:", {
        message: error.message,
        url: error.config?.url,
        method: error.config?.method,
      });
    }

    return Promise.reject(error);
  },
);

// Set up global request timeout
window.axios.defaults.timeout = 10000;

export default axios;
