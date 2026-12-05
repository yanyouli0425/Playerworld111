import { onActivated } from 'vue'
import { useLoginStore } from '@/stores/login'
import { useUserStore } from '@/stores/user'

/**
 * 页面重新进入（含 keep-alive 激活）时刷新用户、VIP、钻石/积分等会话数据
 */
export function useSessionRefresh(extra?: () => void | Promise<void>) {
  const loginStore = useLoginStore()
  const userStore = useUserStore()

  const refresh = async () => {
    if (!loginStore.isLogin) return
    await userStore.refreshSession(true)
    await extra?.()
  }

  onActivated(() => {
    void refresh()
  })

  return { refresh }
}
