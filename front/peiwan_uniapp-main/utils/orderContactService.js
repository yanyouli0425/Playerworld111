/**
 * 订单「联系客服」：有 merchant（俱乐部）则联系俱乐部客服，否则联系平台客服
 * 对齐 message/index 平台客服（to=platform）与 club/detail 俱乐部客服（to=merchantId, type=cs）
 */

export function getOrderMerchantId(order) {
  if (!order) return "";
  const id = order.merchant?.id ?? order.merchant_id;
  if (id == null || id === "" || String(id) === "0") return "";
  return String(id).trim();
}

export function navigateOrderContactService(order) {
  const merchantId = getOrderMerchantId(order);
  if (merchantId) {
    uni.navigateTo({
      url: "/pages/message/privateChat",
      params: {
        to: merchantId,
        type: "cs",
      },
    });
    return;
  }
  uni.navigateTo({
    url: "/pages/message/privateChat",
    params: {
      to: "platform",
      type: "cs",
    },
  });
}
