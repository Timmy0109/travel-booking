import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import vuetify from 'vite-plugin-vuetify'

// Vite 設定：Vue 3 + Vuetify 3
// dev server 跑在 Sail 的 laravel.test 容器內，對外透過 5173 連接埠存取。
export default defineConfig({
  plugins: [
    vue(),
    // 自動按需匯入 Vuetify 元件與樣式
    vuetify({ autoImport: true }),
  ],
  server: {
    host: '0.0.0.0',
    port: 5173,
    strictPort: true,
    // HMR 透過 5173 連接埠（容器對外映射）
    hmr: { host: 'localhost', port: 5173 },
    // 將 API 請求代理到同一容器內的 Laravel（port 80），
    // 前端程式碼只需呼叫 /api/v1/... 與 /sanctum/...
    proxy: {
      '/api': { target: 'http://localhost:80', changeOrigin: true },
      '/sanctum': { target: 'http://localhost:80', changeOrigin: true },
    },
  },
  test: {
    globals: true,
    environment: 'jsdom',
    // Vuetify 需要在測試環境注入樣式
    server: { deps: { inline: ['vuetify'] } },
  },
})
