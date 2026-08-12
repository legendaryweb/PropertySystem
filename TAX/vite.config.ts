import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'
import path from 'node:path'

export default defineConfig({
  plugins: [react(), tailwindcss()],
  resolve: {
    alias: {
      '@property-system/ui': path.resolve(import.meta.dirname, '../packages/ui/src'),
      '@property-system/ui/tokens': path.resolve(import.meta.dirname, '../packages/ui/src/tokens/index.css'),
    },
  },
  server: {
    host: '0.0.0.0',
    port: 5174,
  },
})
