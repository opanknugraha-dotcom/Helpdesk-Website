import { fileURLToPath, URL } from 'node:url'

import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import vueDevTools from 'vite-plugin-vue-devtools'

// https://vite.dev/config/
export default defineConfig({
  plugins: [
    vue(),
    vueDevTools(),
  ],
  resolve: {
    alias: {
      // PERBAIKAN DI SINI: Arahkan ke folder 'resources' bukan 'src'
      '@': fileURLToPath(new URL('./resources', import.meta.url))
    },
  },
})