import { build } from 'vite'
import vue from '@vitejs/plugin-vue'

// The standalone XRAC Blade pages load classic scripts at fixed package URLs.
for (const name of ['xrole', 'xuser-role']) {
    await build({
        configFile: false,
        publicDir: false,
        define: { 'process.env.NODE_ENV': JSON.stringify('production') },
        plugins: [vue()],
        build: {
            outDir: 'public/js/manage/xrac',
            emptyOutDir: false,
            lib: {
                entry: 'resources/js/manage/xrac/' + name + '.js',
                formats: ['iife'],
                name: 'Xrac',
                cssFileName: 'xrac',
                fileName: () => name + '.js'
            }
        }
    })
}
