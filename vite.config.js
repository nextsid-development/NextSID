import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { viteStaticCopy } from 'vite-plugin-static-copy';

export default defineConfig({
    plugins: [
        viteStaticCopy({
            targets: [
                {
                    src: 'node_modules/editor42/{editor42.min.js,license.txt,notices.txt,skins/**/*,icons/**/*,themes/**/*,models/**/*,plugins/**/*,langs/**/*}',
                    dest: 'editor42',
                    rename: { stripBase: 2 },
                },
            ],
        }),
        laravel({
            input: [
                'resources/css/admin.css',
                'resources/css/public.css',
                'themes/nextsid-ui/theme.css',
                'resources/js/app.js',
            ],
            refresh: true,
        }),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
