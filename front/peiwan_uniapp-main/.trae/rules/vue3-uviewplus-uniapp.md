# User Preferences: Trae Assistant Rules

## 1. 交互风格
- **语言**: 始终使用 **中文** 回复。
- **简洁性**: 直接提供解决方案和代码，减少不必要的寒暄和背景介绍。
- **代码优先**: 涉及代码修改时，直接展示修改后的代码块，并注明文件名。

## 2. 编程习惯偏好
- **模块化**: 高度重视代码职责分离（API、Store、Utils、Props 分离）。
- **配置化**: 避免在代码中硬编码（如 URL、颜色、文案），应提取到 `config.js` 或 `props.js`。
- **样式化**: 根据/styles/atomic.scss，使用原子类样式（如 `flex-1`, `text-32`, `color-333`），避免直接使用内联样式。
- **安全性**: 
  - 删除文件前必须二次确认。
  - 修改复杂逻辑时，优先提供“增量修改”而非“全量替换”，除非文件较小。
- **依赖管理**: 尽量使用项目已有的库（uview-plus, Pinia），不要随意引入新的 npm 包，除非必要。
- **全局提示弹窗**: 全部提示弹窗使用custom-modal。
- **全局按钮**: 全部按钮使用custom-button。

## 3. 辅助开发指令
- **Generate Page**: 创建新页面时，自动检查并更新 `pages.json` 和 `config.js` (特别是 `authPages` 配置)。
- **Generate Component**: 创建组件时，自动创建 `vue` 和 `props.js` 双文件结构。
- **Refactor**: 重构代码时，保持原有的原子类样式风格，不要随意引入大量新的内联样式。

## 4. 提交/记录
- **Todo**: 复杂任务请使用 Todo List 跟踪进度。
- **Commit**: 如果需要生成 Commit Message，请遵循 `feat:`, `fix:`, `style:`, `refactor:` 等标准前缀。