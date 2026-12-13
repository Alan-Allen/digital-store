import { fileURLToPath, URL } from 'node:url'
import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import tailwindcss from '@tailwindcss/vite'

export default defineConfig({
  plugins: [
    vue(),
    tailwindcss(),
  ],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url))
    }
  },
  // 加入以下 server 設定，將 /api 請求代理轉發至 Laragon 後端
  server: {
    proxy: {
      '/api': {
        target: 'http://digital-store-platform.test',
        changeOrigin: true,
      },
      '/storage': {
        target: 'http://digital-store-platform.test',
        changeOrigin: true,
      }
    }
  }
})
