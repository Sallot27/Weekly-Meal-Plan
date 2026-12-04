import { defineConfig } from 'vite';
import tailwindcss from '@tailwindcss/vite';

// base: './' يجعل الموقع يعمل على GitHub Pages تحت أي اسم مستودع
export default defineConfig({
    base: './',
    plugins: [tailwindcss()],
});
