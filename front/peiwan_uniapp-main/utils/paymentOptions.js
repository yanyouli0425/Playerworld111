/**
 * 支付方式列表（与 order-pay / zone-order-confirm 一致）
 * - App iOS：仅钻石
 * - App Android：微信 + 钻石；非审核态额外展示支付宝
 * - getState 为 true（审核态）：隐藏支付宝
 */

export function detectAppIos() {
  // #ifdef APP-PLUS
  return String(uni.getSystemInfoSync()?.platform || "").toLowerCase() === "ios";
  // #endif
  // #ifndef APP-PLUS
  return false;
  // #endif
}

export function buildPaymentMethods(imageBase, getState = false) {
  const base = String(imageBase || "").replace(/\/$/, "");
  const balance = {
    value: "balance",
    label: "钻石支付",
    icon: `${base}/app-static/common/balance.png`,
  };

  if (detectAppIos()) {
    return [balance];
  }

  const wechat = {
    value: "wechat",
    label: "微信支付",
    icon: `${base}/app-static/common/wechat.png`,
  };
  const alipay = {
    value: "alipay",
    label: "支付宝支付",
    icon: `${base}/app-static/common/alipay.png`,
  };

  if (getState) {
    return [wechat, balance];
  }
  return [wechat, alipay, balance];
}

/** 默认选中支付方式 */
export function getDefaultPaymentMethod(getState = false) {
  if (detectAppIos()) return "balance";
  return "wechat";
}
