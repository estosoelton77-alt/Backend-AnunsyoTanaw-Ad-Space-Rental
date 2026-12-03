// Import a required module.
import { defineConfig } from 'vite'
// Import a required module.
import react from '@vitejs/plugin-react'

// Export the main component.
export default defineConfig({
  plugins: [react()],
  base: '/',
  server: {
    proxy: {
      '/api': {
        target: 'http://127.0.0.1:8000',
        changeOrigin: true,
      },
    },
  },
})


