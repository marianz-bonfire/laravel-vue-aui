import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue2';
import { fileURLToPath, URL } from 'node:url';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/sass/app.scss', 'resources/js/app.js'],
            refresh: true,
        }),
        vue({
            template: {
                // Keep absolute URLs such as /images/aui.png pointing at public/ instead of bundling them.
                transformAssetUrls: false,
            },
        }),
    ],
    resolve: {
        // The vendored AtlasKit components import siblings without the ".vue" suffix.
        extensions: ['.mjs', '.js', '.json', '.vue'],
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
            '@sass': fileURLToPath(new URL('./resources/sass', import.meta.url)),
            vue: 'vue/dist/vue.esm.js', // full build: Blade templates contain in-DOM Vue markup
        },
    },
    css: {
        preprocessorOptions: {
            scss: { api: 'modern-compiler', quietDeps: true, silenceDeprecations: ['import', 'global-builtin', 'color-functions'] },
        },
    },
    build: {
        chunkSizeWarningLimit: 2000,
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
