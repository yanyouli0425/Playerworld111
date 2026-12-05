# 窗口标题栏自定义说明（无边框窗口）

桌面端已关闭系统原生标题栏（`frame: false`），使用 Vue 自绘标题栏。

## 改标题栏外观

| 文件 | 作用 |
|------|------|
| `src/components/desktop-title-bar/desktop-title-bar.vue` | **标题栏 UI**：Logo、应用名、最小化/最大化/关闭按钮、高度、颜色、拖拽区域 |
| `src/App.vue` | 标题栏挂载位置（全应用顶部，登录页也会显示） |

常见修改：

- 标题文字：组件内 `title` 常量（默认 `Player World`）
- Logo：`@/assets/common/logo.png`
- 高度与样式：`.desktop-title-bar` 等 SCSS 类

## 改窗口行为（是否无边框、默认尺寸）

| 文件 | 作用 |
|------|------|
| `electron/main.cjs` | `BrowserWindow` 配置：`frame: false` 去原生栏；`width` / `height` / `minWidth` / `minHeight` |
| `electron/preload.cjs` | 渲染进程可调用的 `window.desktop.windowMinimize` 等 API |
| `src/types/global.d.ts` | `window.desktop` TypeScript 类型 |

若要恢复系统标题栏：在 `electron/main.cjs` 的 `createWindow` 中删除或设为 `frame: true`，并去掉 `App.vue` 里的 `<desktop-title-bar />`。

## 拖拽与按钮

- 可拖拽区域：`.desktop-title-bar__drag`（`-webkit-app-region: drag`）
- 按钮区域：`.desktop-title-bar__controls`（`no-drag`，避免点按钮时拖动窗口）
