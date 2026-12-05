import storage from "@/utils/storage.js";

/** 支付成功后已处理扣单关闭，避免页面 onUnload 再次关闭并弹出错误 toast */
export const WITHHOLD_PAID_SETTLED_KEY = "withhold_paid_settled";
export const QUICK_ORDER_STATE_KEY = "quick_order_state";
export const ZONE_WITHHOLD_STATE_KEY = "zone_withhold_order_state";
export const ZONE_WITHHOLD_FORM_KEY = "zone_withhold_order_form";

export async function settleWithholdAfterPay(withholdId) {
  const id = withholdId != null && String(withholdId).trim() !== "" ? String(withholdId).trim() : "";
  if (!id) return;
  storage.set(WITHHOLD_PAID_SETTLED_KEY, 1, 0);
  try {
    await uni.$api.closeWithholdOrderSilent({ withhold_id: id });
  } catch {
    /* ignore */
  }
}

export function markWithholdSettledAndClearSession() {
  storage.set(WITHHOLD_PAID_SETTLED_KEY, 1, 0);
  storage.remove(QUICK_ORDER_STATE_KEY);
  storage.remove(ZONE_WITHHOLD_STATE_KEY);
  storage.remove(ZONE_WITHHOLD_FORM_KEY);
}

/** 页面 onUnload 时：若支付流程已关闭扣单，则跳过再次请求 */
export function consumeWithholdPaidSettledFlag() {
  if (!storage.get(WITHHOLD_PAID_SETTLED_KEY)) return false;
  storage.remove(WITHHOLD_PAID_SETTLED_KEY);
  storage.remove(QUICK_ORDER_STATE_KEY);
  storage.remove(ZONE_WITHHOLD_STATE_KEY);
  return true;
}
