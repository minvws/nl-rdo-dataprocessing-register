import { defineConfig } from 'vite';

export default defineConfig({
    base: './',
    publicDir: false,
    build: {
        outDir: 'assets/build',
        assetsDir: '',
        rollupOptions: {
            input: 'assets/main.scss',
            output: {
                assetFileNames: '[name][extname]',
            },
        },
    },
});
