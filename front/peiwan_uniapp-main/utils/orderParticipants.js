/**
 * 陪玩订单/售后：统一解析多陪玩 participants，兼容旧版单人字段
 */
export function getAccompanyParticipants(source) {
  if (!source) return [];
  if (Array.isArray(source.participants) && source.participants.length) {
    return source.participants;
  }
  if (Array.isArray(source.order_info?.participants) && source.order_info.participants.length) {
    return source.order_info.participants;
  }
  const oi = source.order_info;
  if (oi && (oi.accompany_nickname || oi.accompany_avatar || oi.accompany_user_id)) {
    return [
      {
        id: oi.accompany_user_id || oi.accompany_id || "legacy-order-info",
        accompany_user_id: oi.accompany_user_id,
        accompany_avatar: oi.accompany_avatar,
        accompany_nickname: oi.accompany_nickname,
        unit_price: oi.unit_price,
        duration: oi.duration,
        price_unit: oi.price_unit,
        total_amount: oi.pay_amount ?? oi.total_amount,
      },
    ];
  }
  const ou = source.accompanyUser;
  if (ou || source.accompany_user_id) {
    return [
      {
        id: source.accompany_user_id || ou?.id || "legacy",
        accompany_user_id: source.accompany_user_id || ou?.id,
        accompany_avatar: ou?.avatar,
        accompany_nickname: ou?.nickname,
        unit_price: source.unit_price,
        duration: source.duration,
        price_unit: source.price_unit,
        total_amount: source.total_amount ?? source.pay_amount,
      },
    ];
  }
  return [];
}

/** 游戏名称：订单级 game / order_info */
export function getOrderGameName(source) {
  return source?.game?.name || source?.order_info?.game_name || "";
}

/** 玩法专区名称 */
export function getZoneTitle(source) {
  return source?.zone_title || source?.gameZone?.title || source?.order_info?.zone_title || "";
}

/** 是否玩法专区订单 */
export function isGameZoneOrder(source) {
  return source?.order_type === "game_zone";
}

/** 订单是否展示陪玩 participants 列表 */
export function hasOrderParticipants(source) {
  return getAccompanyParticipants(source).length > 0;
}

/** 玩法专区订单图标 */
export function getGameZoneIcon(source) {
  return source?.game?.icon || source?.order_info?.game_icon || "";
}

/** 玩法订单金额（订单级，非单个陪玩） */
export function getGameZoneOrderAmount(source) {
  return source?.total_amount ?? source?.pay_amount ?? source?.order_info?.pay_amount;
}

/** 玩法单价 * 时长 文案 */
export function formatGameZonePriceSpec(source) {
  const oi = source?.order_info;
  const unit = source?.unit_price ?? oi?.unit_price;
  const duration = source?.duration ?? oi?.duration;
  const priceUnit = source?.price_unit ?? oi?.price_unit;
  if (unit == null || unit === "") return "";
  const unitLabel = priceUnit === "hour" ? "小时" : "局";
  return `${unit}*${duration}${unitLabel}`;
}

/** 解析标签：支持字符串数组、对象数组、逗号/竖线分隔字符串 */
export function normalizeOrderTags(val) {
  if (val == null || val === "") return [];
  if (Array.isArray(val)) {
    return val
      .map((t) => {
        if (t == null || t === "") return "";
        if (typeof t === "string") return t.trim();
        return String(t.name || t.label || t.title || "").trim();
      })
      .filter(Boolean);
  }
  if (typeof val === "string") {
    return val
      .split(/[,|/]/)
      .map((s) => s.trim())
      .filter(Boolean);
  }
  return [];
}

/** 性别要求文案 */
export function formatGenderRequirement(gender) {
  const map = { none: "不限", male: "男", female: "女" };
  return map[gender] || gender || "";
}

/** 玩法订单 zone_id（兼容多字段） */
export function resolveOrderZoneId(source) {
  if (!source) return "";
  const candidates = [
    source.zone_id,
    source.game_zone_id,
    source.gameZone?.id,
    source.order_info?.zone_id,
  ];
  for (const c of candidates) {
    if (c != null && String(c).trim() !== "") return String(c).trim();
  }
  return "";
}

/** 再来一单：陪玩 id（多人取首个 participant） */
export function resolveReorderAccompanyId(source) {
  if (!source) return "";
  const direct =
    source.accompany_id ||
    source.accompany_user_id ||
    source.accompanyUser?.id;
  if (direct != null && String(direct).trim() !== "") return String(direct).trim();
  const parts = getAccompanyParticipants(source);
  const first = parts[0]?.accompany_user_id || parts[0]?.id;
  if (first != null && String(first).trim() !== "") return String(first).trim();
  return "";
}

/** 玩法订单标签（非用户标签） */
export function getGameZoneOrderTags(source) {
  const tags = [];
  const gameName = getOrderGameName(source);
  if (gameName) tags.push(gameName);

  const gender =
    source?.gender_requirement || source?.order_info?.gender_requirement;
  const genderText = formatGenderRequirement(gender);
  if (genderText && genderText !== "不限") tags.push(genderText);

  tags.push(...normalizeOrderTags(source?.zone_tags));
  tags.push(...normalizeOrderTags(source?.game_zone_tags));
  tags.push(...normalizeOrderTags(source?.gameZone?.tags));
  tags.push(...normalizeOrderTags(source?.game?.tags));
  tags.push(...normalizeOrderTags(source?.order_info?.zone_tags));

  if (source?.zone_tag) tags.push(String(source.zone_tag));
  if (source?.play_type_name) tags.push(String(source.play_type_name));

  return [...new Set(tags.filter(Boolean))];
}

/** 订单用户标签 */
export function getOrderUserTags(source) {
  const user = source?.user || {};
  const tags = [];

  tags.push(...normalizeOrderTags(user.tags));
  tags.push(...normalizeOrderTags(user.tag_list));
  tags.push(...normalizeOrderTags(source?.user_tags));

  if (user.user_label) tags.push(String(user.user_label));
  if (user.rank_tag) tags.push(String(user.rank_tag));
  if (user.gender === 1) tags.push("男");
  else if (user.gender === 2) tags.push("女");

  return [...new Set(tags.filter(Boolean))];
}

/** 订单列表多人陪玩默认展示人数 */
export const ACCOMPANY_LIST_PREVIEW_COUNT = 3;

/** 列表优先展示的陪玩（前 3 人） */
export function getAccompanyParticipantsPreview(source) {
  return getAccompanyParticipants(source).slice(0, ACCOMPANY_LIST_PREVIEW_COUNT);
}

/** 列表折叠区陪玩（第 4 人起） */
export function getAccompanyParticipantsMore(source) {
  const list = getAccompanyParticipants(source);
  return list.length > ACCOMPANY_LIST_PREVIEW_COUNT
    ? list.slice(ACCOMPANY_LIST_PREVIEW_COUNT)
    : [];
}

/** 是否需折叠展示剩余陪玩 */
export function shouldCollapseAccompanyParticipants(source) {
  return getAccompanyParticipants(source).length > ACCOMPANY_LIST_PREVIEW_COUNT;
}

/** 玩法标签列表（无标签时回退玩法名称） */
export function getZoneTagList(source) {
  const tags = getGameZoneOrderTags(source);
  if (tags.length) return tags;
  const title = getZoneTitle(source);
  return title ? [title] : [];
}

/** 是否展示组队折叠（玩法多人单） */
export function isGameZoneTeamOrder(source) {
  if (source?.order_type !== "game_zone") return false;
  return (
    Number(source?.is_multi_accompany) === 1 ||
    getAccompanyParticipants(source).length > 1
  );
}

/** 服务时长文案 */
export function formatServiceDuration(source) {
  const oi = source?.order_info;
  const duration = source?.duration ?? oi?.duration;
  const priceUnit = source?.price_unit ?? oi?.price_unit;
  if (duration == null || duration === "") return "";
  const unitLabel = priceUnit === "hour" ? "小时" : "局";
  return `${Number(duration)}${unitLabel}`;
}
