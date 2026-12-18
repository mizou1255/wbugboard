import { defineConfig } from "vite";
import vue from "@vitejs/plugin-vue";
import path from "path";

const entry = (name) => path.resolve(import.meta.dirname, `src/js/${name}.js`);

export default defineConfig({
  plugins: [vue()],
  // Chemins relatifs : le dossier du plugin dépend de l'installation WordPress.
  base: "./",
  publicDir: false,
  define: { __VUE_OPTIONS_API__: false },
  build: {
    outDir: "assets/dist",
    modulePreload: false,
    target: "es2022",
    assetsInlineLimit: 0,
    rollupOptions: {
      input: {
        widget: entry("widget"),
        dashboard: entry("dashboard"),
        settings: entry("settings"),
      },
      output: {
        format: "es",
        entryFileNames: "[name].min.js",
        // Empreinte dans le nom : pas d'ancien module en cache après une mise à jour.
        assetFileNames: "chunks/[name]-[hash][extname]",
        chunkFileNames: "chunks/[name]-[hash].min.js",
      },
    },
  },
  resolve: {
    alias: { "@": path.resolve(import.meta.dirname, "./src") },
  },
});
