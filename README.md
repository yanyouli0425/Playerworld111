# 新平台 Vue 交互原型

Vue 3 + Vite 的演示原型，包含首页、商家、陪审团、消息和我的。所有商家、商品、订单、评价、投票及动态均为示例，不连接真实业务。

## 启动源码

```bash
npm install
npm run dev
```

在浏览器打开终端显示的地址。开发服务固定使用 5174 端口并监听局域网；同一 WiFi 的手机可打开终端显示的 Network 地址。

## 已覆盖

- 特色订单：顶部为两行五列游戏入口，右下角“全部”打开 20 款游戏目录，支持游戏分类与搜索。各游戏有独立服务类型 Tag，支持五档店铺、最低价/最高价、快捷预算、搜索和价格排序。服务卡片标题在上，带 `@` 的店铺名在下；详情可进入店铺点单。
- 店铺点单：首页体验单、护航单、趣味单、陪玩单和商家列表均可进入。保留店铺资料和服务前沟通提示，移除推荐分区、新客礼及摘要优惠/会员入口；提供三类套餐入口、吸顶点单/店内陪玩/评价/商家标签、左侧分类与右侧菜单滚动联动、套餐规格、数量、购物车和演示结算。预订、拼单和更多服务中的领券为独立演示入口。
- 店内陪玩：展示当前店铺的演示名册、性别、1–8 级徽章、可服务游戏和整数时价；等级与游戏可交叉筛选，支持昵称、UID、游戏及别名搜索，点击卡片查看资料和接待时段。
- 游戏素材：20 款游戏图标本地加载，来源见 `public/images/games/SOURCES.md`；这是一组分类示例，不是实时排行榜。
- 快速下单：校验游戏、1–8 级陪玩、游戏 ID、人数与时长。演示人数为 1–5 人、时长为 1–24 小时；单价统一为 ¥30/人/小时。确认后展示曲面工牌架，明星工牌自动轮播且仅供展示；每 5 秒模拟一位陪玩响应，最多 5 位，与需求人数独立。已响应陪玩可选择，点击下方已选卡片可取消，金额随人数及小时数更新。选满后“立即支付”进入微信/支付宝演示付款与结果页，无真实扣款。
- 首页：快速下单、特色订单、特价团、双列错位商品及搜索入口。
- 商家：五档筛选及示例商家。
- 陪审团：投票、结果示意、证据、订单状态时间线及结单凭证；最终结果需平台复核。
- 消息：统一列表及商家机器人推送示意。
- 我的：会员信息、订单动态、待评价及平台动态。

未接入真实搜索、订单、投票、消息或支付；部分入口仅显示占位页。

底栏和搜索按钮使用 CSS `backdrop-filter` 近似苹果毛玻璃，不是 Apple 系统原生 Liquid Glass；不支持该效果时使用不透明背景。

依赖版本锁定于 `pnpm-lock.yaml`；可使用 `pnpm install --frozen-lockfile` 安装。Vue 负责页面流程，React 负责工牌，Vite、Tailwind 与 TypeScript 共同构建。

## 检查

```bash
npm test
npm run typecheck
npm run build
```

自动化检查覆盖人数与时长边界、必填项、价格区间、20 款游戏素材、套餐金额、店铺菜单及陪玩组合筛选；付款与订单仍为内存中的流程演示，刷新页面后会重置。

## 构建与部署

```bash
npm run build
```

产物在 `dist/`（已加入 .gitignore，不提交）。

当前线上预览：[打开完整产品](https://yanyouli0425.github.io/Playerworld111/)。

源码保存在 main，完整构建保存在 gh-pages，由 GitHub Pages 托管。当前 GitHub 连接没有新增工作流的权限，因此使用分支发布；合并 main 后执行以下命令即可同步线上全部功能：

```bash
npm run deploy:preview
```

命令确认源码已提交并与 origin/main 一致后，运行测试、类型检查及完整构建，然后在独立临时目录发布到 gh-pages；不切换当前源码分支，不强制推送。仓库 Settings → Pages 的发布来源为 gh-pages 的根目录；GitHub 收到该分支更新后自动发布。发布结果可在仓库 Actions 和 Environments → github-pages 查看。

GitHub Pages 构建使用 `VITE_BASE_PATH=/Playerworld111/`，本地开发和其他根域名部署默认使用 `/`。图片、游戏图标、等级徽章及工牌素材共用部署路径处理，功能与本地版本一致。线上 `version.json` 记录发布提交，便于核对是否为最新版本。

历史 Trae 预览：https://37np5s8ch8fb9qjfz5i.traesite.cn 。这是独立托管的旧预览，GitHub 合并不会自动更新该域名；以当前 GitHub Pages 预览为准。

## 分支规范

- `main` — 主分支，保持稳定可发布状态
- 功能分支建议使用 `feature/<topic>` 命名
- 修 bug 建议使用 `fix/<topic>` 命名
- 合并请走 Pull Request，并请求至少一位同事 Review

## 协作流程

1. 从 `main` 创建新分支
2. 提交变更并推送到远程
3. 发起 Pull Request，标题/描述写清楚改了什么、为什么改
4. 同事 Review 通过后合并回 `main`
5. 删除已合并的功能分支


## 工牌组件

现有应用保留 Vue 3，工牌使用 React 独立挂载，通过 `CompanionBadgeShowcase.vue` 与订单选择状态同步。组件目录为 `src/components/ui`（`@/components/ui`），样式在 `src/components/ui/companion-badges.css`；Tailwind 工具类入口为 `src/tailwind.css`，TypeScript 和 shadcn 路径配置已添加。

`lanyard-badge.tsx` 提供 Canvas 绳带物理与拖拽；当前点单流程关闭翻面，点击工牌选择陪玩、横向拖动切换。中间工牌聚焦，左右工牌保留动态虚影，Vue 订单面板负责人数限制、取消选择及金额汇总。展示明星与响应候选分别维护，明星不可加入订单。资料和排班时段均为示例。

## 导入的陪玩项目源码

以下目录于 2026-12-05 从本地归档 `陪玩前端源码.zip`、`陪玩后台+数据库.rar` 解压导入，原始压缩包未修改。

| 目录 | 说明 |
| --- | --- |
| `front/guanwang_gitlab` | Vue 3 + Vite 官网前端 |
| `front/peiwan_uniapp-main` | uni-app 移动端源码 |
| `front/zhuomianduan_gitlab` | Electron 桌面端源码 |
| `admin` | ThinkPHP 后台服务端源码 |

为保证公开仓库安全，以下内容未提交：数据库导出、`.env` 文件、支付证书与私钥、命中密钥特征的配置/代码、依赖目录（`node_modules`、`vendor`）、构建产物（`unpackage`、`release`、`dist`）、原生插件包，以及打包证书与账号资料。排除规则见 `.gitignore`。
