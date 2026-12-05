const DEFAULT_AVATAR = "/static/images/avatar.png";

export function normalizeMemberAvatarUrl(avatar) {
  const raw = String(avatar || "").trim();
  if (!raw) return DEFAULT_AVATAR;
  if (raw.startsWith("http://") || raw.startsWith("https://") || raw.startsWith("wxfile://") || raw.startsWith("file://")) {
    return raw;
  }
  if (raw.startsWith("/static/")) return raw;
  const base = uni.$imageURL || "";
  return `${base}${raw.startsWith("/") ? raw : "/" + raw}`;
}

/** 取前 4 个成员用于展示/合成 */
export function getDisplayMembers(members) {
  const list = Array.isArray(members) ? members : [];
  if (!list.length) {
    return [{ avatar: DEFAULT_AVATAR, nickname: "成员" }];
  }
  return list.slice(0, 4);
}

/** 订单群聊统一标题：订单群聊：{订单号} */
export function buildGroupChatTitle(payload) {
  const orderNo = String(payload?.order_no || payload?.orderNo || "").trim();
  return orderNo ? `订单群聊：${orderNo}` : "订单群聊";
}

/** 会话列表/历史标题归一（兼容旧版「订单群聊 订单号」） */
export function normalizeGroupChatTitle(name, orderNo) {
  const no = String(orderNo || "").trim();
  if (no) return buildGroupChatTitle({ order_no: no });
  const raw = String(name || "").trim();
  if (!raw) return "订单群聊";
  const matched = raw.match(/^订单群聊[\s：:](.+)$/);
  if (matched?.[1]) return buildGroupChatTitle({ order_no: matched[1].trim() });
  return raw;
}

/** 群会话 data.avatar：最多 4 个成员头像，逗号拼接（相对路径，便于客户端拼图展示） */
export function buildGroupAvatarCommaString(members) {
  const list = getDisplayMembers(members);
  const base = uni.$imageURL || "";
  return list
    .map((m) => {
      let raw = String(m?.avatar || "").trim();
      if (!raw) return "";
      if (base && raw.startsWith(base)) raw = raw.slice(base.length);
      if (raw.startsWith("http://") || raw.startsWith("https://")) {
        const pathStart = raw.indexOf("/", raw.indexOf("://") + 3);
        if (pathStart > 0) raw = raw.slice(pathStart);
      }
      return raw.startsWith("/") ? raw : raw ? `/${raw}` : "";
    })
    .filter(Boolean)
    .join(",");
}

/** 解析逗号分隔头像为 custom-group-avatar 的 members */
export function parseCommaAvatarsToMembers(avatarStr) {
  const s = String(avatarStr || "").trim();
  if (!s || !s.includes(",")) return [];
  return s
    .split(",")
    .map((avatar) => avatar.trim())
    .filter(Boolean)
    .map((avatar, index) => ({ avatar, nickname: `成员${index + 1}` }));
}

export function isCommaSeparatedAvatars(avatarStr) {
  return String(avatarStr || "").includes(",");
}

export function isGroupConversation(item) {
  const type = String(item?.type || "").toLowerCase();
  return type === "group" || Boolean(item?.groupId);
}

/** 会话列表群头像：兼容逗号串、单图、通知 payload、无头像兜底 */
export function resolveGroupConversationMembers(conversation) {
  const last = conversation?.lastMessage;
  const avatarStr =
    conversation?.data?.avatar ||
    last?.to?.data?.avatar ||
    last?.receiver?.data?.avatar ||
    "";

  if (isCommaSeparatedAvatars(avatarStr)) {
    const parsed = parseCommaAvatarsToMembers(avatarStr);
    if (parsed.length) return parsed;
  }

  const notifyMembers = last?.payload?.member_avatars;
  if (Array.isArray(notifyMembers) && notifyMembers.length) {
    return getDisplayMembers(notifyMembers);
  }

  const single = String(avatarStr || "").trim();
  if (single) {
    return [{ avatar: single, nickname: "群聊" }];
  }

  return getDisplayMembers([]);
}
