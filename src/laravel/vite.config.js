import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";

export default defineConfig({
  plugins: [
    laravel({
      input: ["resources/css/app.css", "resources/js/app.js"],
      refresh: true,
    }),
  ],

  // Build optimization
  build: {
    // Generate source maps for production debugging
    sourcemap: process.env.NODE_ENV === "development",

    // Rollup options for better bundling
    rollupOptions: {
      output: {
        manualChunks: {
          // Separate vendor chunks for better caching
          vendor: ["axios"],
        },
      },
    },

    // Asset handling
    assetsDir: "assets",

    // Bundle size limits
    chunkSizeWarningLimit: 1000, // 1MB warning

    // Minification
    minify: true,
  },

  // Development server configuration
  server: {
    hmr: {
      host: "localhost",
    },
    host: true,
    port: 5173,
    strictPort: true,
  },

  // CSS configuration
  css: {
    devSourcemap: true,
    preprocessorOptions: {
      scss: {
        additionalData: `@import "resources/css/variables.scss";`,
      },
    },
  },

  // Performance monitoring
  define: {
    __APP_VERSION__: JSON.stringify(process.env.npm_package_version),
    __BUILD_TIME__: JSON.stringify(new Date().toISOString()),
  },

  // Resolve configuration
  resolve: {
    alias: {
      "@": "/resources/js",
      "~": "/resources",
    },
  },

  // Optimization
  optimizeDeps: {
    include: ["axios"],
  },
});
