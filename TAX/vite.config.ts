/// <reference types="vitest/config" />
import { defineConfig, loadEnv } from 'vite'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'
import path from 'node:path'

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  const proxyTarget = env.VITE_PROXY_TARGET || 'http://localhost:8082'

  return {
    plugins: [react(), tailwindcss()],
    resolve: {
      alias: {
        '@property-system/ui': path.resolve(import.meta.dirname, '../packages/ui/src'),
        '@property-system/ui/tokens': path.resolve(import.meta.dirname, '../packages/ui/src/tokens/index.css'),
        react: path.resolve(import.meta.dirname, 'node_modules/react'),
        'react-dom': path.resolve(import.meta.dirname, 'node_modules/react-dom'),
        'react-router-dom': path.resolve(import.meta.dirname, 'node_modules/react-router-dom'),
      },
    },
    server: {
      host: '0.0.0.0',
      port: 5175,
      fs: {
        allow: [path.resolve(import.meta.dirname), path.resolve(import.meta.dirname, '../packages')],
      },
      proxy: {
        '/api': {
          target: proxyTarget,
          changeOrigin: true,
        },
        '/sanctum': {
          target: proxyTarget,
          changeOrigin: true,
        },
      },
    },
    test: {
      environment: 'jsdom',
      setupFiles: ['./src/test/setup.ts'],
      pool: 'threads',
    },
  }
})
