# 豪响玩等级 UI 完整包 · 第四版

更新日期：2026-12-06。三类等级分开定义，包含与本地产品一致的原始素材、展示图和组件源码。

- [下载完整 ZIP](haoxiangwan-badges-v4.zip)
- 解压后，用浏览器打开 `preview/index.html`，可离线查看全部等级。
- [消费等级总览](preview/01-spending-levels-1-75.svg) · [粉丝灯牌总览](preview/02-fan-levels-1-20.svg) · [陪玩九档总览](preview/03-companion-nine-ranks.svg)

## 收录内容

| 类型 | 等级规则 | 样式与文件 |
| --- | --- | --- |
| 用户消费等级 | 1–75级；0级隐藏 | 蓝色宝石；75枚展示SVG＋对应75张原图与来源清单 |
| 店铺粉丝灯牌 | 1–20级；0级隐藏 | 浅红到深红爱心；标准与短版各20枚；全部白字“豪响玩”成品另存40枚 |
| 陪玩等级 | 1级最高、8级最低；明星独立 | 男蓝、女红、通用款，各含明星＋1–8级，共27枚SVG |

## 最新陪玩等级

![男女九档勋章总览](preview/03-companion-nine-ranks.svg)

![实际工牌与确认卡片](preview/04-companion-badges-in-product.jpg)

## 消费等级与粉丝灯牌

![消费等级1–75](preview/01-spending-levels-1-75.svg)

![粉丝灯牌1–20](preview/02-fan-levels-1-20.svg)

## 目录与复用

- `public/images/identity/spending/`：消费等级展示文件，SVG内嵌宝石原图，无外网图片请求。
- `public/images/identity/source/`：已收录的75张源图，以及 `sources.json` 来源与校验值。
- `public/images/identity/fans/`：粉丝灯牌底图，数字为白色；店铺名称由组件叠加。
- `public/images/identity/fans-branded/`：内置白字“豪响玩”成品，可直接使用。
- `public/images/levels/`：通用、`male/`、`female/` 三组陪玩勋章；明星文件名为 `level-star.svg`，不使用9级。
- `src/`：当前产品中的 Vue / React 组件、等级配置、工牌样式及必要辅助文件。保留了原项目路径，便于合入现有项目。
- `vendor/glassy-liquid/`：等级选择组件引用的本地玻璃菜单源码。
- `scripts/`：原有生成脚本。根目录运行 `python3 scripts/build-identity-badges.py` 或 `node scripts/generate-companion-levels.mjs`，可重建基础素材；“豪响玩”成品与总览图为本次额外导出。
- `verify.py`：运行 `python3 verify.py`，检查所有素材、源码与SVG完整性。
- `manifest.json`：文件大小与 SHA-256 完整性清单；ZIP内也有同一清单。

组件依赖原项目的 Vue 3、React 19 环境；离线预览无需安装依赖。合入项目时，把 `public` 内容复制至项目 `public`，组件按 `src` 路径使用；`assetPaths.js` 会处理部署路径前缀。

粉丝灯牌实时名称沿用店铺字号或2–3个汉字DIY规则；本次成品导出默认“豪响玩”。工牌和确认卡片保留原布局，男女配色由性别字段统一控制。

消费等级宝石源自此前按用户要求收录的素材，来源见 `sources.json`。消费升级金额表、陪玩认证规则与真实业务接口不属于此UI快照。
