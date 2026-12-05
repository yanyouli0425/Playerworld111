import acceptIcon from '@/assets/message/accept.png'
import activityIcon from '@/assets/message/activity.png'
import platformIcon from '@/assets/message/custom.png'
import interactionIcon from '@/assets/message/interaction.png'
import messageIcon from '@/assets/message/message.png'
import withholdIcon from '@/assets/message/withhold.png'

/** 与 App `main.js` 一致，可通过环境变量覆盖 */
export const GOEASY_HOST = import.meta.env.VITE_GOEASY_HOST || 'hangzhou.goeasy.io'
export const GOEASY_APPKEY =
  import.meta.env.VITE_GOEASY_APPKEY || 'BC-c9766d1ce63849b9817edbc7a0c3a195'

/** 消息页系统会话图标（与手机端 static/images 一致） */
export const IM_SYSTEM_AVATAR = {
  accept: acceptIcon,
  withhold: withholdIcon,
  interaction: interactionIcon,
  message: messageIcon,
  activity: activityIcon,
  platform: platformIcon
} as const
