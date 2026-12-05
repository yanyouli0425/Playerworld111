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

## 3. 辅助开发指令
- **Generate Page**: 创建新页面时，自动检查并更新 `pages.json` 和 `config.js` (特别是 `authPages` 配置)。
- **Generate Component**: 创建组件时，自动创建 `vue` 和 `props.js` 双文件结构。
- **Refactor**: 重构代码时，保持原有的原子类样式风格，不要随意引入大量新的内联样式。

## 4. 提交/记录
- **Todo**: 复杂任务请使用 Todo List 跟踪进度。
- **Commit**: 如果需要生成 Commit Message，请遵循 `feat:`, `fix:`, `style:`, `refactor:` 等标准前缀。

# Project Rules: uni-app-vue3

## 1. 技术栈与环境
- **核心框架**: uni-app + Vue 3 (Composition API / `<script setup>`)
- **构建工具**: Vite
- **UI 组件库**: uview-plus (`@/uni_modules/uview-plus`)
  - 组件前缀通常为 `up-` (如 `up-button`, `up-input`) (优先)。
  - 亦可使用 `u-` 前缀（在 `pages.json` easycom 中配置）。
- **状态管理**: Pinia (Setup Store 模式)
- **CSS 预处理**: SCSS
- **开发环境**: Windows

## 2. 目录结构规范
- `api/`: 接口定义文件，通过静态类方法导出。
- `components/`: 自定义组件，命名格式 `custom-xxx`(如：custom-avatar头像、custom-button按钮、custom-modal弹窗、custom-navbar顶部导航栏、custom-protocol登录界面协议弹窗、custom-upload上传)。
- `pages/`: 页面文件，需同步更新 `pages.json`。
- `store/`: Pinia 状态管理模块。
- `styles/`: 全局样式，包含 `atomic.scss`。
- `utils/`: 工具函数。
  - `request.js`: 网络请求核心。
  - `common.js`: 通用工具（toast, copyText 等）。
  - `upload.js`: 文件上传封装。
  - `mixins.js`: 全局混入逻辑。
- `config.js`: 全局配置文件（域名、Token Key、主题色、路由权限等）。

## 3. 编码规范

### 3.1 Vue 组件
- **语法**: 必须使用 `<script setup>`。
- **Props**: 组件的 `props` 定义必须抽离到同级目录的 `props.js` 文件中，并引入使用。
  ```javascript
  // props.js
  export const props = { title: String }
  
  // custom-xxx.vue
  import { props } from './props.js'
  defineProps(props)
  ```
- **生命周期**: 使用 uni-app 生命周期 (`onLoad`, `onShow`) 优先于 Vue 生命周期。

### 3.2 样式 (SCSS)
- **原子类**: 优先使用 `@/styles/atomic.scss` 中定义的原子类（如 `flex-row`, `mt-20`, `text-34`, `color-333` 等），若是文件里面没有，则使用style写在该属性内。
- **主题色**: 涉及主题色的样式，尽量从 `@/config.js` 导入或使用 SCSS 变量。
- **Scoped**: 组件样式默认添加 `scoped`。

### 3.3 网络请求
- **核心原则**: 所有接口请求必须通过 `uni.$api` 调用。
- **调用方式**: 
  ```javascript
  // 推荐：直接使用全局挂载的 uni.$api
  const res = await uni.$api.getList(params);
  
  // 备选：导入 api 模块 (不推荐，除非无法访问 uni 对象)
  // import api from '@/api/api';
  // const res = await api.getList(params);
  ```
- **配置**: 基础 URL 和 Token Key 必须从 `@/config.js` 读取。
- **上传**: 文件上传必须使用 `@/utils/upload.js` 中的 `chooseImage` 或 `uploadFilePromise`，该方法已集成登录检查。

### 3.4 状态管理 (Pinia)
- **模式**: 使用 Setup Store 写法。
- **持久化**: 需要手动处理 `uni.setStorageSync` 或使用插件。
- **常用Store**: `useLoginStore` (登录状态), `useUserStore` (用户信息), `useModalStore` (全局弹窗控制).

### 3.5 路由与导航
- **跳转**: 使用 `uni.navigateTo` 等原生 API。
- **参数传递**: 路由守卫已增强 `navigateTo` 等方法，不要再使用拼接的方式，进行传参，直接传递 `params` 对象，会自动序列化为 Query String。
  ```javascript
  uni.navigateTo({
    url: '/pages/demo/index',
    params: { id: 1, type: 'test' } // 会自动转换为 ?id=1&type=test
  })
  ```
- **权限控制**: 
  - 在 `@/config.js` 的 `authPages` 数组中添加需要登录的页面路径。
  - 路由守卫 `@/route/routeGuard.js` 会自动拦截并弹出登录框。
- **登录重定向**: 登录页 `pages/login/index` 支持 `redirect` 参数，登录成功后自动跳回原页面。

### 3.6 全局混入 (Global Mixins)
- **文件**: `@/utils/mixins.js` (已在 `main.js` 中全局注册)。
- **直接使用**: 以下变量和方法可在 `<template>` 或 `<script>` (Options API) 中直接使用，无需导入。
  - **变量**:
    - `primaryColor`: 全局主题色 (来自 `config.js`)。
    - `customInputStyle`: 通用输入框样式对象 (背景色、圆角等)，常用于 `up-input` 的 `custom-style` 属性。
  - **方法**:
    - `time_format(date, fmt)`: 时间格式化。
    - `addUnit(val)`: 添加单位 (rpx/px)。
    - `is_null(val)`, `is_phone(val)`, `is_idCard(val)`: 常用校验。

### 3.7 工具函数
- **Toast**: 优先使用 `@/utils/common.js` 中的 `toast` 封装。
- **其他**: `copyText` (复制), `makePhoneCall` (拨号), `toWan` (数字转万) 等均在 `common.js` 中。

### 3.8 全局变量与资源 (Global Variables)
- **API 调用**: `uni.$api`
  - 挂载位置: `main.js`
  - 用途: 全局访问 API 接口方法。
- **图片资源**: `uni.$imageURL`
  - 挂载位置: `main.js` (来自 `config.js`)
  - 用途: 服务器返回的图片地址通常是相对路径，**必须**使用 `uni.$imageURL` 进行拼接。
  ```javascript
  // 示例
  const fullPath = uni.$imageURL + item.img_path;
  ```

## 4. 新增功能流程
1. **API**: 在 `api/` 下相关文件添加静态方法。
2. **Page**: 创建 `.vue` 文件 -> 更新 `pages.json` -> 更新 `config.js` (如果需要权限或常用路由)。
3. **Component**: 创建 `components/custom-xxx/` -> `custom-xxx.vue` + `props.js`。

# Components 使用文档

> 所有组件均支持 `easycom` 自动导入，无需手动 import，直接在 `<template>` 中使用即可。

## 1. custom-navbar (顶部导航栏)
自定义顶部导航栏，支持自定义标题、返回按钮、右侧按钮等。

```html
<custom-navbar 
  title="首页" 
  :left-icon="false" 
  bgColor="#ffffff"
/>
```

| 属性 | 类型 | 默认值 | 说明 |
| :--- | :--- | :--- | :--- |
| title | String | - | 导航栏标题 |
| size | Number/String | 32 | 标题大小 |
| color | String | '#333333' | 标题颜色 |
| weight | String | 'bold' | 标题字重 |
| leftIcon | String/Boolean | 'arrow-left' | 左侧图标，传 `false` 隐藏 |
| leftText | String | - | 左侧文字 |
| rightIcon | String | - | 右侧图标 |
| rightText | String | - | 右侧文字 |
| autoBack | Boolean | true | 点击左侧是否自动返回上一页 |
| fixed | Boolean | true | 是否固定在顶部 |
| placeholder | Boolean | true | 是否生成占位元素（防止遮挡内容） |
| bgColor | String | '#F7F8FA' | 背景颜色 |

## 2. custom-button (自定义按钮)
通用按钮组件，支持防抖、加载状态、圆角、镂空等样式。

```html
<custom-button 
  text="提交" 
  @click="submit" 
  :loading="isLoading"
/>
```

| 属性 | 类型 | 默认值 | 说明 |
| :--- | :--- | :--- | :--- |
| text | String | - | 按钮文字 |
| color | String | primaryColor | 按钮主色调 |
| size | Number/String | 32 | 字体大小 |
| fontColor | String | '#FFFFFF' | 字体颜色 |
| width | Number/String | '100%' | 宽度 |
| height | Number/String | '88rpx' | 高度 |
| plain | Boolean | false | 是否镂空样式 |
| shape | String | 'square' | 形状：'square' / 'circle' |
| radius | Number/String | '16rpx' | 圆角大小 |
| loading | Boolean | false | 是否显示加载中 |

## 3. custom-modal (通用弹窗)
基于 uView 封装的模态框，支持标题、内容、确认/取消按钮回调。

```html
<custom-modal 
  v-model:show="showModal" 
  content="确定要删除吗？" 
  @confirm="onConfirm" 
  @cancel="onCancel"
/>
```

| 属性 | 类型 | 默认值 | 说明 |
| :--- | :--- | :--- | :--- |
| show (v-model) | Boolean | false | 控制显示隐藏 |
| title | String | '温馨提示' | 弹窗标题 |
| content | String | - | 弹窗内容 |
| width | Number/String | 550 | 弹窗宽度 |
| showCancelButton | Boolean | true | 是否显示取消按钮 |
| showConfirmButton | Boolean | true | 是否显示确认按钮 |
| cancelText | String | '取消' | 取消按钮文字 |
| confirmText | String | '确定' | 确认按钮文字 |
| closeOnClickOverlay | Boolean | true | 点击遮罩是否关闭 |
| loading | Boolean | false | 确认按钮 loading 状态 |
| asyncClose | Boolean | true | 是否异步关闭（需手动设置 show=false） |

## 4. custom-upload (文件上传)
封装了上传逻辑，自动处理 Token 和文件预览。

```html
<custom-upload 
  v-model="fileList" 
  :limit="3" 
  name="file"
  ref="uploadRef"
/>
```

| 属性 | 类型 | 默认值 | 说明 |
| :--- | :--- | :--- | :--- |
| modelValue (v-model) | Array | [] | 图片列表（支持字符串数组） |
| limit | Number | 52 | 最大上传数量 |
| multiple | Boolean | true | 是否多选 |
| maxSize | Number | 100 | 最大文件大小 (MB) |
| size | Number/String | 160 | 上传框尺寸 (rpx) |
| accept | String | 'image' | 接受类型 |

# Store 使用文档

基于 Pinia 的状态管理，采用 Setup Store 模式。

## 1. User Store (用户信息)
管理用户基本信息。

**位置**: `@/store/user.js`

```javascript
import { useUserStore } from '@/store/user';
const userStore = useUserStore();

// 获取用户信息 (属性)
console.log(userStore.userinfo);

// 获取最新用户信息 (方法, force=true 强制从服务器拉取)
await userStore.getUser(true);

// 清空用户信息
userStore.clearUser();

// 设置用户信息
userStore.setUserInfo({ name: '...' });
```

## 2. Login Store (登录状态)
管理 Token 和登录逻辑。

**位置**: `@/store/login.js`

```javascript
import { useLoginStore } from '@/store/login';
const loginStore = useLoginStore();

// 判断是否登录 (Getter)
if (loginStore.isLogin) { ... }

// 获取 Token
console.log(loginStore.token);

// 登录 (会自动处理跳转和 Token 存储)
await loginStore.login({
  mobile: '...',
  password: '...',
  redirect: '/pages/...' // 登录后回跳地址
});

// 退出登录 (会自动清空 Token、用户信息并跳转登录页)
loginStore.logout();
```

## 3. Modal Store (全局弹窗)
控制全局登录弹窗的显示状态（通常由 `request.js` 或 `routeGuard.js` 自动触发）。

**位置**: `@/store/modal.js`

```javascript
import { useModalStore } from '@/store/modal';
const modalStore = useModalStore();

// 打开全局登录弹窗
modalStore.isOpen();

// 关闭
modalStore.clearStatus();

// 获取状态
console.log(modalStore.status);
```

## 4. Role Store (角色管理)
管理用户角色信息。

**位置**: `@/store/role.js`

```javascript
import { useRoleStore } from '@/store/role';
const roleStore = useRoleStore();

// 获取角色
console.log(roleStore.role); // 默认 "user"

// 设置角色
roleStore.setRole('admin');

// 重置角色
roleStore.resetRole();
```

# Styles 使用文档

项目样式主要依赖 SCSS 原子类和 uView Plus 内置样式。

## 1. Atomic Styles (原子类)
**位置**: `@/styles/atomic.scss`
已在 `App.vue` 全局引入，无需导入即可使用。

**常用类名**:

### 布局 (Flex)
- `flex`: `display: flex`
- `flex-col`: `flex-direction: column`
- `flex-wrap`: `flex-wrap: wrap`
- `items-center`: `align-items: center`
- `justify-between`: `justify-content: space-between`
- `justify-center`: `justify-content: center`
- `justify-end`: `justify-content: flex-end`

### 间距 (Margin/Padding)
- `mt-20`: `margin-top: 20rpx`
- `p-30`: `padding: 30rpx`
- `px-20`: `padding-left: 20rpx; padding-right: 20rpx`
- `py-10`: `padding-top: 10rpx; padding-bottom: 10rpx`
*(数值支持 10, 20, 30... 等常用阶梯)*

### 文本 (Text)
- `text-32`: `font-size: 32rpx`
- `color-333`: `color: #333333`
- `color-999`: `color: #999999`
- `font-bold`: `font-weight: bold`
- `text-center`: `text-align: center`

### 其他
- `bg-fff`: `background-color: #fff`
- `w-full`: `width: 100%`
- `h-full`: `height: 100%`
- `border-bottom`: 下边框
- `relative`: `position: relative`
- `absolute`: `position: absolute`

## 2. Theme (主题)
**位置**: `@/uni.scss` & `@/config.js`

- SCSS 变量: `$u-primary: #3c9cff;` (来自 uview-plus)
- JS 变量: `primaryColor` (来自 `config.js`，通过 mixin 全局可用)

## 3. Global Styles (全局样式)
**位置**: `App.vue`

- `page`: 默认高度 `100vh`，背景色 `#f7f8fa`。
- `.container`: 设置高度 100% 的辅助类。

# Utils 使用文档

工具类函数，涵盖了网络请求、文件上传、常用校验和 UI 反馈等。

## 1. Request (网络请求)
核心请求模块，已挂载到 `uni.$api`。

**位置**: `@/utils/request.js`

**使用方式**:
```javascript
// 推荐：直接调用 uni.$api (对应 api/ 目录下的静态方法)
uni.$api.getList({ page: 1 }).then(res => {
  console.log(res);
});

// 或者导入 request 方法自定义请求
import { request } from '@/utils/request';
request('/api/user/info', 'GET', { id: 1 });
```

## 2. Common (通用工具)
常用工具函数集合。

**位置**: `@/utils/common.js`

```javascript
import { toast, copyText, toWan, makePhoneCall } from '@/utils/common';

// 1. Toast 提示
toast('操作成功');
toast('加载中...', true, 'loading'); // 带遮罩

// 2. 复制文本
copyText('需要复制的内容');

// 3. 拨打电话
makePhoneCall('13800138000');

// 4. 数字转万单位
const str = toWan(12345); // "1.2W"

// 5. 页面栈获取
import { getPageStack } from '@/utils/common';
const currentRoute = getPageStack();

// 6. 扫码
import { scanCode } from '@/utils/common';
scanCode().then(res => console.log(res));
```

## 3. Storage (缓存工具)
支持设置过期时间、命名空间的缓存封装。

**位置**: `@/utils/storage.js`

```javascript
import storage from '@/utils/storage';

// 1. 设置缓存 (有效期 60秒)
storage.set('userInfo', { name: 'Tom' }, 60);

// 2. 设置永久缓存
storage.set('token', 'xyz...', 0);

// 3. 获取缓存 (若过期或不存在，返回默认值 null)
const user = storage.get('userInfo'); 
const role = storage.get('role', 'guest'); // 默认值 'guest'

// 4. 移除缓存
storage.remove('userInfo');

// 5. 清除当前命名空间下的所有缓存
storage.clear();
```

## 4. Upload (文件上传)
处理文件上传，自动携带 Token。

**位置**: `@/utils/upload.js`

```javascript
import { chooseImage, uploadFilePromise } from '@/utils/upload';

// 1. 选择并上传图片 (推荐)
// 内部自动调用 uni.chooseImage -> uploadFilePromise
chooseImage({ count: 1 }).then(url => {
  console.log('上传成功:', url);
});

// 2. 仅上传文件 (已有临时路径)
uploadFilePromise(tempFilePath).then(url => {
  console.log('上传成功:', url);
});
```

## 5. Mixins (全局混入)
已全局注册，无需导入即可在 `.vue` 中使用。

**位置**: `@/utils/mixins.js`

**变量**:
- `primaryColor`: 全局主题色。
- `customInputStyle`: 输入框通用样式。

**方法**:
- `time_format(date, fmt)`: 时间格式化。
- `addUnit(val)`: 添加单位。
- `is_null(val)`, `is_phone(val)`: 校验。

## 6. Status (错误处理)
内部使用的错误状态码处理，一般不需要业务层直接调用。

**位置**: `@/utils/status.js`
- `handleBusinessError(res)`: 处理 401/登录过期等业务错误。
- `handleSystemError(err)`: 处理断网、超时等系统错误。
