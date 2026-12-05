import { createApp } from 'vue'
import App from './App.vue'
import '@/styles/index.scss'
import 'element-plus/dist/index.css'
import '@/utils/date-utils'
import ElementPlus from 'element-plus'
import { createPinia } from 'pinia'
import router from './router'
import zhCn from 'element-plus/dist/locale/zh-cn.mjs'
import piniaPluginPersistedstate from 'pinia-plugin-persistedstate'
import * as ElementPlusIconsVue from '@element-plus/icons-vue'
import { registerGlobalComponents } from '@/plugins/globalComponents'

const app = createApp(App)
registerGlobalComponents(app)
const pinia = createPinia()
// 注册所有图标
for (const [key, component] of Object.entries(ElementPlusIconsVue)) {
  app.component(key, component)
}
pinia.use(piniaPluginPersistedstate)
app.use(ElementPlus, {
  locale: zhCn // 设置语言为中文
  // size: 'default', // 可选：设置组件默认尺寸
  // zIndex: 2000 // 可选：设置弹窗默认 z-index
  
})
app.use(pinia)
app.use(router)

router.isReady().then(() => {
  const href = window.location.href
  if (href.includes('response=') && !href.includes('#/realname/callback')) {
    void router.replace({ path: '/realname/callback' })
    return
  }
  const { path, matched } = router.currentRoute.value
  if (matched.length === 0 || path === '/') {
    void router.replace('/home/companion')
  }
})

app.mount('#app')
