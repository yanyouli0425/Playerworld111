import { toast } from "@/utils/common";
import { resolveOrderZoneId, resolveReorderAccompanyId } from "@/utils/orderParticipants.js";
import { isMultiAccompanyOrder } from "@/utils/orderChat.js";

/** 是否展示「再来一单」（多人陪玩 accompany 不展示） */
export function canShowUserOrderReorder(item) {
  if (!item) return false;
  if (item.order_type === "accompany" && isMultiAccompanyOrder(item)) {
    return false;
  }
  return true;
}

/** 用户端：再来一单跳转 */
export function navigateUserOrderReorder(item) {
  if (!item) {
    toast("暂无法再来一单");
    return false;
  }

  const orderType = item.order_type;

  if (orderType === "game_zone") {
    const zoneId = resolveOrderZoneId(item);
    if (zoneId) {
      uni.navigateTo({
        url: "/pages/home/zone-detail",
        params: { id: zoneId },
      });
      return true;
    }
    toast("暂无法再来一单");
    return false;
  }

  if (orderType === "accompany") {
    const zoneId = resolveOrderZoneId(item);
    if (zoneId) {
      uni.navigateTo({
        url: "/pages/home/zone-detail",
        params: { id: zoneId },
      });
      return true;
    }
    const accompanyId = resolveReorderAccompanyId(item);
    if (accompanyId) {
      uni.navigateTo({
        url: "/pages/team/detail",
        params: { id: accompanyId },
      });
      return true;
    }
    toast("暂无法再来一单");
    return false;
  }

  toast("暂无法再来一单");
  return false;
}
