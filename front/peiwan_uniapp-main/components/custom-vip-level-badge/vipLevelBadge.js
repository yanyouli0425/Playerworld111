/** VIP 等级徽章：图标与渐变（设计稿色值已纠正方向） */
export const VIP_BADGE_ICONS = [
  '/static/mine/vip/vip_1_icon.png',
  '/static/mine/vip/vip_2_icon.png',
  '/static/mine/vip/vip_3_icon.png',
  '/static/mine/vip/vip_4_icon.png',
  '/static/mine/vip/vip_5_icon.png',
  '/static/mine/vip/vip_6_icon.png',
  '/static/mine/vip/vip_7_icon.png',
];

export const VIP_BADGE_GRADIENTS = [
  'linear-gradient(226deg, #B5BDD9 0%, #DEE1F1 100%)',
  'linear-gradient(226deg, #64AAFF 0%, #A6D1FF 100%)',
  'linear-gradient(226deg, #FCAB08 0%, #FFDAB1 100%)',
  'linear-gradient(226deg, #085AFF 0%, #11DBC4 100%)',
  'linear-gradient(226deg, #A180FF 0%, #C9B7FF 100%)',
  'linear-gradient(43deg, #6E61FF 0%, #FF138D 100%)',
  'linear-gradient(90deg, #E21B41 0%, #A54438 97.14%)',
];

const VIP_LIST_CACHE_KEY = 'vip_badge_list_cache';
const VIP_LIST_CACHE_TTL = 24 * 60 * 60 * 1000;

let vipListCache = null;
let vipListPromise = null;

export function sortVipList(list = []) {
  return [...list].sort(
    (a, b) =>
      (a?.consume_level?.min_consumed_diamonds ?? 0) -
      (b?.consume_level?.min_consumed_diamonds ?? 0),
  );
}

function readVipListCache() {
  try {
    const raw = uni.getStorageSync(VIP_LIST_CACHE_KEY);
    if (!raw) return null;

    const payload = typeof raw === 'string' ? JSON.parse(raw) : raw;
    if (!payload?.list || !payload?.expireAt) return null;
    if (Date.now() > payload.expireAt) {
      uni.removeStorageSync(VIP_LIST_CACHE_KEY);
      return null;
    }

    return sortVipList(payload.list);
  } catch {
    return null;
  }
}

function writeVipListCache(list) {
  try {
    uni.setStorageSync(VIP_LIST_CACHE_KEY, {
      list,
      expireAt: Date.now() + VIP_LIST_CACHE_TTL,
    });
  } catch {
    /* ignore */
  }
}

export function clearVipBadgeListCache() {
  vipListCache = null;
  vipListPromise = null;
  try {
    uni.removeStorageSync(VIP_LIST_CACHE_KEY);
  } catch {
    /* ignore */
  }
}

export async function fetchVipBadgeList(force = false) {
  if (!force) {
    if (vipListCache) return vipListCache;

    const cached = readVipListCache();
    if (cached?.length) {
      vipListCache = cached;
      return vipListCache;
    }
  } else {
    clearVipBadgeListCache();
  }

  if (vipListPromise) return vipListPromise;

  vipListPromise = uni.$api
    .getVipList({})
    .then((res) => {
      const list = res?.data?.list ?? res?.list ?? [];
      vipListCache = sortVipList(list);
      writeVipListCache(vipListCache);
      return vipListCache;
    })
    .catch(() => {
      vipListCache = [];
      return vipListCache;
    })
    .finally(() => {
      vipListPromise = null;
    });

  return vipListPromise;
}

export function matchVipLevelById(list, id) {
  if (id == null || id === '' || !list?.length) return null;

  const targetId = String(id);
  const index = list.findIndex(
    (item) => String(item?.consume_level?.id ?? item?.consume_level_id) === targetId,
  );
  if (index < 0) return null;

  const item = list[index];
  const levelIndex = Math.min(Math.max(index, 0), VIP_BADGE_ICONS.length - 1);
  return {
    index: levelIndex,
    level: levelIndex + 1,
    name: item?.consume_level?.name || item?.name || '',
    item,
  };
}

/** 按 VIP 档位 id（getVipList 项 id）匹配图标索引 */
export function matchVipTierById(list, vipId) {
  if (vipId == null || vipId === '' || !list?.length) return null;

  const targetId = String(vipId);
  const index = list.findIndex((item) => String(item?.id) === targetId);
  if (index < 0) return null;

  const levelIndex = Math.min(Math.max(index, 0), VIP_BADGE_ICONS.length - 1);
  return {
    index: levelIndex,
    item: list[index],
  };
}

/** 按 consume_level.id 匹配展示等级名称 */
export function matchConsumeLevelById(list, levelId) {
  if (levelId == null || levelId === '' || !list?.length) return null;

  const targetId = String(levelId);
  const item = list.find(
    (row) => String(row?.consume_level?.id ?? row?.consume_level_id) === targetId,
  );
  if (!item) return null;

  return {
    name: item?.consume_level?.name || item?.name || '',
    item,
  };
}

function trimLevelName(name) {
  return name != null ? String(name).trim() : '';
}

function normalizeVipId(value) {
  return value != null && value !== '' ? String(value) : '';
}

function normalizeLevelId(value) {
  return value != null && value !== '' ? String(value) : '';
}

/** getUserVip：vipId=res.data.vip_id；等级名=user_consume.consume_level.name */
export function pickVipBadgePropsFromUserVip(source) {
  if (!source || typeof source !== 'object') {
    return { vipId: '', levelName: '', levelId: '' };
  }

  const consume = source.user_consume || {};
  const consumeLevel = consume.consume_level || source.consume_level || {};

  const levelName = trimLevelName(consume.consume_level?.name ?? consumeLevel?.name);

  return {
    vipId: normalizeVipId(source.vip_id),
    levelName: levelName || '普通',
    levelId: normalizeLevelId(
      consume.consume_level?.id ??
        consume.consume_level_id ??
        consumeLevel?.id ??
        source.consume_level_id,
    ),
  };
}

/** getProfile：vipId=res.data.vip.consume_level.id；等级名=res.data.consume_level.name */
export function pickVipBadgePropsFromProfile(source) {
  if (!source || typeof source !== 'object') {
    return { vipId: '', levelName: '', levelId: '' };
  }

  const profileLevelId = source.vip?.consume_level?.id ?? '';

  return {
    vipId: normalizeLevelId(profileLevelId),
    levelName: trimLevelName(source.consume_level?.name),
    levelId: normalizeLevelId(profileLevelId),
  };
}

/** IM 会话 data：等级名使用私聊写入的 vip_level_name */
export function pickVipBadgePropsFromConversation(source) {
  if (!source || typeof source !== 'object') {
    return { vipId: '', levelName: '', levelId: '' };
  }

  let levelId = source.vip_level_id ?? source.levelId ?? '';
  if (!levelId && source.vip != null && typeof source.vip !== 'object') {
    levelId = source.vip;
  }

  return {
    vipId: normalizeVipId(source.vip_id ?? source.vipId),
    levelName: trimLevelName(source.vip_level_name ?? source.levelName),
    levelId: normalizeLevelId(levelId),
  };
}

/**
 * 提取徽章展示参数
 * @param {'userVip'|'profile'|'conversation'} type
 */
export function pickVipBadgeProps(source, type = 'profile') {
  if (type === 'userVip') return pickVipBadgePropsFromUserVip(source);
  if (type === 'conversation') return pickVipBadgePropsFromConversation(source);
  return pickVipBadgePropsFromProfile(source);
}

/** @deprecated 使用 pickVipBadgeProps */
export function pickVipBadgeIds(source) {
  const props = pickVipBadgeProps(source);
  return { vipId: props.vipId, levelId: props.levelId };
}

export function getVipBadgeMeta(levelIndex) {
  const idx = Math.min(Math.max(Number(levelIndex) || 0, 0), VIP_BADGE_ICONS.length - 1);
  return {
    icon: VIP_BADGE_ICONS[idx],
    gradient: VIP_BADGE_GRADIENTS[idx],
  };
}
