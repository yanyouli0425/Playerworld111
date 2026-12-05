/** 是否微信内置浏览器 */
export function isWeChatInApp(): boolean {
  if (typeof navigator === "undefined") return false;
  return /MicroMessenger/i.test(navigator.userAgent);
}
