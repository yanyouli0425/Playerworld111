/**
 * 订单 IM：单人私聊 / 多人订单群聊（is_multi_accompany + chat_group_id）
 */
import { buildGroupAvatarCommaString, buildGroupChatTitle } from "@/utils/groupAvatarComposite.js";
import { getAccompanyParticipants } from "@/utils/orderParticipants.js";

function buildGroupMembersFromOrder(order) {
  const members = [];
  const userAvatar = order?.user?.avatar || order?.user_avatar;
  if (userAvatar) {
    members.push({
      avatar: userAvatar,
      nickname: order?.user?.nickname || order?.user_nickname || "用户",
    });
  }
  getAccompanyParticipants(order).forEach((p) => {
    const avatar = p?.accompany_avatar || p?.avatar;
    if (avatar) {
      members.push({
        avatar,
        nickname: p?.accompany_nickname || p?.nickname || "陪玩",
      });
    }
  });
  return members;
}

function getOrderGroupAvatars(order) {
  const preset = String(order?.chat_group_avatar || "").trim();
  if (preset.includes(",")) return preset;
  const members = buildGroupMembersFromOrder(order);
  if (members.length) return buildGroupAvatarCommaString(members);
  if (preset) return preset;
  return "";
}

export function isMultiAccompanyOrder(order) {
  return Number(order?.is_multi_accompany) === 1;
}

export function getOrderChatGroupId(order) {
  const id = order?.chat_group_id;
  if (id == null || id === "") return "";
  return String(id);
}

/** 用户端聊天按钮文案（单按钮场景：陪玩单） */
export function getUserOrderChatButtonText(item) {
  if (isMultiAccompanyOrder(item) && getOrderChatGroupId(item)) return "订单群聊";
  if (item?.order_type === "game_zone") return "联系店铺";
  return "私聊陪玩";
}

/** 是否展示「订单群聊」（用户端 / 陪玩端通用） */
export function canShowUserOrderGroupChat(order) {
  return isMultiAccompanyOrder(order) && Boolean(getOrderChatGroupId(order));
}

export const canShowOrderGroupChat = canShowUserOrderGroupChat;

/** 是否展示「联系店铺」（玩法专区） */
export function canShowUserMerchantChat(order) {
  return order?.order_type === "game_zone" && Boolean(order.merchant_id);
}

/** 进入订单群聊 */
export function navigateOrderGroupChat(order) {
  if (!order || !isMultiAccompanyOrder(order)) return false;
  const groupId = getOrderChatGroupId(order);
  if (!groupId) return false;
  const title = buildGroupChatTitle(order);
  uni.navigateTo({
    url: "/pages/message/groupChat",
    params: { to: groupId, title, groupAvatars: getOrderGroupAvatars(order) },
  });
  return true;
}

/** 联系店铺（玩法专区客服） */
export function navigateMerchantChat(order) {
  if (!order?.merchant_id) return false;
  uni.navigateTo({
    url: "/pages/message/privateChat",
    params: { type: "cs", to: order.merchant_id },
  });
  return true;
}

/** 是否可进入订单聊天（用于按钮展示） */
export function canEnterOrderChat(order, role = "user") {
  if (!order) return false;
  if (isMultiAccompanyOrder(order) && getOrderChatGroupId(order)) return true;
  if (role === "user" && order.order_type === "game_zone") return Boolean(order.merchant_id);
  if (role === "user") {
    return Boolean(order.accompany_user_id || order.accompanyUser?.id || getAccompanyParticipants(order).length);
  }
  return Boolean(order.user_id || order.user?.id);
}

/** 陪玩端聊天按钮文案 */
export function getAccompanyOrderChatButtonText(item) {
  if (isMultiAccompanyOrder(item) && getOrderChatGroupId(item)) return "订单群聊";
  return "私聊老板";
}

/**
 * 进入订单聊天（私聊或群聊）
 * @param {object} order 订单对象
 * @param {'user'|'accompany'} role
 */
export function navigateOrderChat(order, role = "user") {
  if (!order) return false;

  // 多人订单群聊：用户端 / 陪玩端均走 chat_group_id
  if (getOrderChatGroupId(order) && isMultiAccompanyOrder(order)) {
    return navigateOrderGroupChat(order);
  }

  if (order.order_type === "game_zone" && role === "user") {
    return navigateMerchantChat(order);
  }

  if (role === "user") {
    const to =
      order.accompany_user_id ||
      order.accompanyUser?.id ||
      (Array.isArray(order.participants) && order.participants[0]?.accompany_user_id);
    if (!to) return false;
    uni.navigateTo({
      url: "/pages/message/privateChat",
      params: { to: String(to) },
    });
    return true;
  }

  const to = order.user_id || order.user?.id;
  if (!to) return false;
  uni.navigateTo({
    url: "/pages/message/privateChat",
    params: { to: String(to) },
  });
  return true;
}

/**
 * GoEasy createCustomMessage 的 to 参数
 * @param {object} order
 * @param {'user'|'accompany'} senderRole 当前提交方
 */
/** 接单通知列表项 → GoEasy to（陪玩发用户/群） */
export function buildAcceptNotifyImTo(item) {
  return buildOrderImMessageTo(
    {
      ...item,
      is_multi_accompany: item?.is_multi_accompany,
      chat_group_id: item?.chat_group_id,
      order_no: item?.order_no,
      user_id: item?.user_id || item?.user?.id,
      user: item?.user || {
        id: item?.user_id,
        nickname: item?.user_nickname,
        avatar: item?.user_avatar,
      },
    },
    "accompany",
  );
}

export function buildOrderImMessageTo(order, senderRole = "user") {
  if (isMultiAccompanyOrder(order)) {
    const groupId = getOrderChatGroupId(order);
    if (groupId) {
      return {
        id: groupId,
        type: uni.$IM_SCENE.GROUP,
        data: {
          name: buildGroupChatTitle(order),
          avatar: getOrderGroupAvatars(order),
        },
      };
    }
  }

  if (senderRole === "user") {
    const uid = order.accompanyUser?.id || order.accompany_user_id;
    return {
      id: String(uid),
      type: uni.$IM_SCENE.PRIVATE,
      data: {
        name: order.accompanyUser?.nickname || "陪玩",
        avatar: order.accompanyUser?.avatar || "",
      },
    };
  }

  const uid = order.user?.id || order.user_id;
  return {
    id: String(uid),
    type: uni.$IM_SCENE.PRIVATE,
    data: {
      name: order.user?.nickname || "用户",
      avatar: order.user?.avatar || "",
    },
  };
}
