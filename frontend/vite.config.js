import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'
import { defineConfig } from 'vite'

const backendProxy = {
  target: 'http://127.0.0.1:8000',
  changeOrigin: false,
}

export default defineConfig({
  plugins: [react(), tailwindcss()],
  server: {
    strictPort: true,
    proxy: {
      '/api': backendProxy,
      '/admin': backendProxy,
      '/dokumen': backendProxy,
      '/livewire': backendProxy,
      '/pembayaran': backendProxy,
      '/logout': backendProxy,
    },
  },
})
