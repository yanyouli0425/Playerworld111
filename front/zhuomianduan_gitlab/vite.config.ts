import { defineConfig } from "vite";
import vue from "@vitejs/plugin-vue";
import { fileURLToPath, URL } from "node:url";
import AutoImport from "unplugin-auto-import/vite";
import Components from "unplugin-vue-components/vite";
import { ElementPlusResolver } from "unplugin-vue-components/resolvers";

// https://vite.dev/config/
export default defineConfig(({ command }) => ({
  /** 开发用 /；Electron 打包 dist 用 ./ 以便 file:// 加载资源 */
  base: command === 'build' ? './' : '/',
  appType: 'spa',
  plugins: [
    vue(),
    AutoImport({
      imports: [
        'vue',
        'vue-router',
        'pinia'
      ],
      resolvers: [ElementPlusResolver()],
      dts: 'src/auto-imports.d.ts' // 生成类型声明文件
    }),
    Components({
      // 使用相对路径 glob，避免 Windows 含括号路径下绝对路径扫描失败
      globs: ["src/components/**/*.vue", "src/layout/layoutComponents/**/*.vue"],
      extensions: ["vue"],
      dts: "src/components.d.ts",
      resolvers: [ElementPlusResolver()],
    }),
  ],
  resolve: {
    alias: {
      "@": fileURLToPath(new URL("./src", import.meta.url)),
    },
    extensions: ['.ts', '.js', '.json']
  },
  css: {
    preprocessorOptions: {
      scss: {
        // additionalData: `
        // `,
      } 
    }
  },
  build: {
    outDir: 'dist',
    emptyOutDir: true,
    /** element-plus 单包约 1MB，Electron 桌面端可接受 */
    chunkSizeWarningLimit: 1100,
    rollupOptions: {
      output: {
        manualChunks(id) {
          if (!id.includes('node_modules')) return
          if (id.includes('element-plus')) return 'element-plus'
          if (id.includes('goeasy')) return 'goeasy'
          if (id.includes('cropperjs')) return 'cropperjs'
          if (id.includes('hls.js')) return 'hls'
          if (
            id.includes('/vue/') ||
            id.includes('vue-router') ||
            id.includes('pinia') ||
            id.includes('@vue/')
          ) {
            return 'vue-vendor'
          }
        }
      }
    }
  },
  server: {
    host: '0.0.0.0',
    port: 8000,
    strictPort: true,
    open: true,
    hmr: true,
    cors: true
  }
}))
