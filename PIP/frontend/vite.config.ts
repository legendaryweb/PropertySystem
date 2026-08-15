/// <reference types="vitest/config" />
import { defineConfig, loadEnv } from 'vite'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'
import path from 'node:path'

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  const proxyTarget = env.VITE_PROXY_TARGET || 'http://localhost:8081'

  return {
    plugins: [react(), tailwindcss()],
    test: {
      environment: 'jsdom',
      globals: true,
      pool: 'threads',
      setupFiles: ['./src/test/setup.ts'],
    },
    resolve: {
      alias: {
        '@property-system/ui': path.resolve(__dirname, '../../packages/ui/src'),
        '@property-system/ui/tokens': path.resolve(__dirname, '../../packages/ui/src/tokens/index.css'),
        react: path.resolve(__dirname, 'node_modules/react'),
        'react-dom': path.resolve(__dirname, 'node_modules/react-dom'),
        'react-router-dom': path.resolve(__dirname, 'node_modules/react-router-dom'),
      },
    },
    server: {
      host: '0.0.0.0',
      port: 5173,
      // Allow importing shared UI kit from monorepo packages/ (Docker mounts it at /packages)
      fs: {
        allow: [path.resolve(__dirname), path.resolve(__dirname, '../../packages')],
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
  }
})
