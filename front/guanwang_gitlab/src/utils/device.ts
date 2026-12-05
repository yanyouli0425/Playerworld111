/** 是否为手机端网站（H5），用于 pay_client、支付方式展示等 */
export function isMobileSite(): boolean {
  if (typeof window === "undefined") return false;
  if (window.innerWidth < 768) return true;
  return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini|Mobile/i.test(
    navigator.userAgent,
  );
}

/** 支付终端：手机网站 h5，PC 网站 pc */
export function getPayClient(): "h5" | "pc" {
  return isMobileSite() ? "h5" : "pc";
}
