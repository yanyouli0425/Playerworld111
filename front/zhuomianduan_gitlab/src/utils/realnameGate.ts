import { useUserStore } from '@/stores/user'
import { useRealnameDialogStore } from '@/stores/realnameDialog'

/** 已实名返回 true；未实名弹出认证窗，认证成功返回 true */
export async function promptRealnameAuth(): Promise<boolean> {
  const userStore = useUserStore()
  await userStore.getUser(true)
  if (Number(userStore.userinfo?.is_realname) === 1) return true

  const dialog = useRealnameDialogStore()
  return dialog.open()
}
