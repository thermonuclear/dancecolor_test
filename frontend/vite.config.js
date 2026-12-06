import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

// Публичный путь фиксирован: страница открывается и на /, и на /app/index.html.
export default defineConfig({
  base: '/app/',
  plugins: [vue()],
  build: {
    outDir: '../web/app',
    emptyOutDir: true,
  },
})
