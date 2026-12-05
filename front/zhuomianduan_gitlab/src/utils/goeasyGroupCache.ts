/** 群订阅缓存，独立模块避免 goeasy ↔ goeasyGroup 循环依赖 */
export const subscribedGroupIds = new Set<string>()

export function clearSubscribedGroupCache() {
  subscribedGroupIds.clear()
}
