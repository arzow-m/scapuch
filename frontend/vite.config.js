import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

// https://vite.dev/config/
export default defineConfig({
  plugins: [react()],
  build: {
    outDir: '../backend/plugins/generic/reactJournalHome/dist',
    emptyOutDir: true,
    rollupOptions: {
      output: {
        entryFileNames: 'journal-home.js',
        chunkFileNames: 'journal-home-[name].js',
        assetFileNames: (assetInfo) => (assetInfo.name?.endsWith('.css') ? 'journal-home.css' : 'journal-home-[name][extname]'),
      },
    },
  },
})
