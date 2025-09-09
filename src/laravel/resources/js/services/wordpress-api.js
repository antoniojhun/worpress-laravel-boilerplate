export class WordPressAPI {
  constructor(options = {}) {
    this.baseURL = options.baseURL || "/api";
    this.timeout = options.timeout || 10000;
    this.retries = options.retries || 3;
  }

  async request(endpoint, options = {}) {
    const url = `${this.baseURL}${endpoint}`;
    let lastError;

    for (let attempt = 0; attempt < this.retries; attempt++) {
      const abortController = new AbortController();
      const timeoutId = setTimeout(() => abortController.abort(), this.timeout);

      const config = {
        signal: abortController.signal,
        ...options,
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          ...options.headers,
        },
      };

      try {
        const response = await fetch(url, config);
        clearTimeout(timeoutId);

        if (!response.ok) {
          const err = new Error(`HTTP ${response.status}: ${response.statusText}`);
          err.status = response.status;
          throw err;
        }

        return await response.json();
      } catch (error) {
        clearTimeout(timeoutId);
        lastError = error;
        console.warn(
          `API request attempt ${attempt + 1} failed:`,
          error.message,
        );

        // Don't retry on client errors (4xx)
        if (error && typeof error.status === "number" && error.status >= 400 && error.status < 500) {
          break;
        }

        // Wait before retry (exponential backoff)
        if (attempt < this.retries - 1) {
          await new Promise((resolve) =>
            setTimeout(resolve, Math.pow(2, attempt) * 1000),
          );
        }
      }
    }

    throw lastError;
  }

  async getPosts(params = {}) {
    const searchParams = new URLSearchParams(params);
    return this.request(`/posts?${searchParams}`);
  }

  async getPost(id) {
    return this.request(`/posts/${id}`);
  }

  async createPost(data) {
    return this.request("/posts", {
      method: "POST",
      body: JSON.stringify(data),
    });
  }

  async updatePost(id, data) {
    return this.request(`/posts/${id}`, {
      method: "PUT",
      body: JSON.stringify(data),
    });
  }

  async deletePost(id) {
    return this.request(`/posts/${id}`, {
      method: "DELETE",
    });
  }

  async getCategories() {
    return this.request("/categories");
  }

  async getTags() {
    return this.request("/tags");
  }
}
