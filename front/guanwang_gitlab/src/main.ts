import { createApp } from 'vue'
import { createPinia } from 'pinia'
import piniaPluginPersistedstate from 'pinia-plugin-persistedstate'
import { PiniaUndo } from 'pinia-undo'

// 2. 引入 Element Plus 样式（必须在 Tailwind 之前）
import 'element-plus/dist/index.css'

// 3. 引入 Tailwind CSS
import '@/styles/tailwind.css'
import '@/styles/main.scss'

// 4. 引入应用
import App from './App.vue'
import router from './router'

const app = createApp(App)
const pinia = createPinia()

// 注册 Pinia 插件
pinia.use(piniaPluginPersistedstate)
pinia.use(PiniaUndo)

app.use(pinia)
app.use(router)

app.mount('#app')