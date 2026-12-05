# 安装程序界面自定义说明（Windows NSIS）

桌面端使用 **electron-builder + NSIS** 生成安装包，不使用 Electron 自带界面。可按下面路径修改。

## 快速改 Logo / 侧栏图

| 文件 | 作用 |
|------|------|
| `public/logo.png` | 应用图标源图；改完后需重新生成安装位图 |
| `build/icon.ico` | 安装/卸载程序图标（**必须为 ICO**，由脚本从 logo 生成） |
| `build/installerSidebar.bmp` | 安装向导**左侧竖条**（164×314，24 位 BMP） |
| `build/installerHeader.bmp` | 安装向导**页头横幅**（150×57，24 位 BMP） |

改完 Logo 后执行：

```bash
pnpm run installer:assets
```

再执行 `pnpm run electron:build` 重新打包。

也可用 Photoshop 等直接替换上述两个 `.bmp`，尺寸须严格一致。

## 安装行为与文案（package.json）

路径：`package.json` → `build` → `nsis`

常用项：

- `oneClick`：是否一键安装（当前为 `false`，显示向导）
- `allowToChangeInstallationDirectory`：是否允许选安装目录
- `shortcutName`：桌面/开始菜单快捷方式名称
- `installerLanguages` / `language`：安装界面语言（当前简体中文）
- `installerSidebar` / `installerHeader`：侧栏与页头图片路径
- `installerIcon` / `uninstallerIcon`：安装/卸载程序图标

## 高级 NSIS 脚本

路径：`build/installer.nsh`

- `customInstallMode`：已固定为**仅当前用户安装**，不再显示「为哪位用户安装」页
- `customHeader`：全局 MUI 定义

若要改为「所有用户安装」且不显示选择页，将 `installer.nsh` 中宏改为：

```nsh
StrCpy $isForceCurrentInstall "0"
StrCpy $isForceMachineInstall "1"
```

并可在 `package.json` → `build.nsis` 设置 `"perMachine": true`。

可在此增加其它 NSIS 宏，例如：

- `customHeader`：全局 MUI 定义
- `customWelcomePage` / `customFinishPage`：欢迎页、完成页
- `customInstall` / `customUnInstall`：安装/卸载前后钩子

修改后重新 `pnpm run electron:build` 即可。

## 输出目录

打包产物在 `release/`（可在 `package.json` → `build.directories.output` 修改）。
