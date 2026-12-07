import { defineConfig } from 'vitest/config';
import vue from '@vitejs/plugin-vue';

// Kept apart from vite.config.js so the tests don't load the Laravel plugin,
// which expects to run alongside the app.
export default defineConfig({
    plugins: [vue()],
    test: {
        environment: 'jsdom',
        include: ['tests/js/**/*.test.js'],
    },
});
