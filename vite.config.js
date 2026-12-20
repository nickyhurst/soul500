import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
  plugins: [react()],
  server: {
    proxy: {
      // In local development, React calls /api/... and Vite forwards
      // those requests to the PHP built-in server.
      '/api': 'http://127.0.0.1:8000',
    },
  },
});
