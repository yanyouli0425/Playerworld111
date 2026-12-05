/** 会员等级卡片：主题与状态（与 pages/mine/vip/index.vue 一致） */

export const LEVEL_THEMES = {
  1: {
    title: '#34456E',
    titleGradient: false,
    subtitle: '#8d98b7',
    text: '#364a74',
    textGradient: false,
    progress: '#F0F4F6',
    progressGradient: false,
  },
  2: {
    title: 'linear-gradient(270deg, #1B3370 0%, #476FDE 100%)',
    titleGradient: true,
    subtitle: '#8D98B7',
    text: '#374A76',
    textGradient: false,
    progress: 'linear-gradient(270deg, #1B3370 0%, #476FDE 100%)',
    progressGradient: true,
  },
  3: {
    title: 'linear-gradient(270deg, #65451C 0%, #D8A36A 100%)',
    titleGradient: true,
    subtitle: '#CB9856',
    text: '#96652C',
    textGradient: false,
    progress: '#FF9B33',
    progressGradient: false,
  },
  4: {
    title: 'linear-gradient(180deg, #266AE1 0%, #1C38A7 100%)',
    titleGradient: true,
    subtitle: '#5B71AF',
    text: '#2B4495',
    textGradient: false,
    progress: 'linear-gradient(90deg, #266AE1 0%, #1C38A7 100%)',
    progressGradient: true,
  },
  5: {
    title: 'linear-gradient(0deg, #B173F7 0%, #414585 100%)',
    titleGradient: true,
    subtitle: '#8279BD',
    text: '#7D6DE1',
    textGradient: false,
    progress: 'linear-gradient(90deg, #B173F7 0%, #414585 100%)',
    progressGradient: true,
  },
  6: {
    title: 'linear-gradient(0deg, #E7B19D 0%, #F9E5E5 100%)',
    titleGradient: true,
    subtitle: '#FAD1CC',
    text: '#FAD1CC',
    textGradient: false,
    progress: 'linear-gradient(270deg, #E7B19D 0%, #F9E5E5 100%)',
    progressGradient: true,
  },
  7: {
    title: 'linear-gradient(270deg, #7F453A 0%, #D76C53 100%)',
    titleGradient: true,
    subtitle: '#C46D58',
    text: 'linear-gradient(90deg, #8F4C3F 0%, #C6644E 100%)',
    textGradient: true,
    progress: 'linear-gradient(270deg, #7F453A 0%, #D76C53 100%)',
    progressGradient: true,
  },
};

export const DEFAULT_VIP_LEVEL_NAME = '普通';
export const DEFAULT_VIP_LEVEL_FULL_NAME = '普通会员';

function isValidVipId(value) {
  return value != null && value !== '' && Number(value) !== 0;
}

export function normalizeLevelDisplayName(name) {
  if (!name) return '';
  return String(name).replace(/会员$/, '').trim();
}

export function isNormalMemberName(name) {
  const n = normalizeLevelDisplayName(name);
  return n === DEFAULT_VIP_LEVEL_NAME;
}

/** 是否已从接口明确到具体会员等级（新注册用户通常无） */
export function hasAssignedVipLevel(vipinfo = {}) {
  if (!vipinfo || typeof vipinfo !== 'object') return false;

  const consume = vipinfo.user_consume || {};
  const consumeLevel = consume.consume_level || vipinfo.consume_level || {};
  const levelId =
    consume.consume_level?.id ??
    consume.consume_level_id ??
    consumeLevel?.id ??
    vipinfo.consume_level_id;

  if (isValidVipId(levelId)) return true;

  const levelName = normalizeLevelDisplayName(
    vipinfo.vip_name ?? consume.consume_level?.name ?? consumeLevel?.name,
  );
  if (levelName) return true;

  const vipId = vipinfo.vip_id ?? vipinfo.vip?.id;
  if (isValidVipId(vipId)) return true;

  return false;
}

/** 在套餐列表中定位「普通会员」卡片下标 */
export function findNormalMemberIndex(priceList = []) {
  if (!priceList.length) return 0;
  const idx = priceList.findIndex((item) => {
    const name = item?.name || item?.consume_level?.name || '';
    return isNormalMemberName(name);
  });
  return idx >= 0 ? idx : 0;
}

export function getTierName(item) {
  const name = item?.name || DEFAULT_VIP_LEVEL_NAME;
  return normalizeLevelDisplayName(name) || DEFAULT_VIP_LEVEL_NAME;
}

/** 会员套餐展示名（青铜/白银），不等于消费等级 LV.x */
export function resolveVipTierDisplayName(vipinfo = {}) {
  const tierName = vipinfo?.vip_name ?? vipinfo?.vip?.name ?? vipinfo?.name ?? '';
  return normalizeLevelDisplayName(tierName);
}

/** 当前等级卡片标题（无接口等级时兜底普通） */
export function getCurrentTierDisplayName(vipinfo = {}, item = {}) {
  const fromVip = resolveVipTierDisplayName(vipinfo);
  if (fromVip) return fromVip;
  return getTierName(item);
}

export function sortPriceList(list = []) {
  return [...list].sort(
    (a, b) =>
      (a.consume_level?.min_consumed_diamonds ?? 0) -
      (b.consume_level?.min_consumed_diamonds ?? 0),
  );
}

export function resolveUserLevelIndex(priceList = [], vipinfo = {}) {
  if (!priceList.length) return -1;

  if (!hasAssignedVipLevel(vipinfo)) {
    return findNormalMemberIndex(priceList);
  }

  const consume = vipinfo.user_consume || {};

  // 优先会员套餐 id（青铜/白银…，对应 getList.item.id）
  const vipId = vipinfo.vip_id ?? vipinfo.vip?.id;
  if (isValidVipId(vipId)) {
    const idx = priceList.findIndex((item) => String(item.id) === String(vipId));
    if (idx >= 0) return idx;
  }

  const currentVipIdx = priceList.findIndex((item) => item.is_current_vip === true);
  if (currentVipIdx >= 0) return currentVipIdx;

  const vipName = vipinfo.vip_name;
  if (vipName) {
    const normalized = normalizeLevelDisplayName(vipName);
    const idx = priceList.findIndex((item) => {
      const name = getTierName(item);
      return name === normalized || item.name === vipName;
    });
    if (idx >= 0) return idx;
  }

  const levelId =
    consume.consume_level?.id ??
    consume.consume_level_id ??
    vipinfo.consume_level?.id ??
    vipinfo.consume_level_id;

  if (isValidVipId(levelId)) {
    const idx = priceList.findIndex(
      (item) =>
        String(item.consume_level?.id ?? item.consume_level_id) === String(levelId),
    );
    if (idx >= 0) return idx;
  }

  return findNormalMemberIndex(priceList);
}

export function isUserMaxLevel(userLevelIndex, priceList = []) {
  if (userLevelIndex < 0 || !priceList.length) return false;
  return userLevelIndex >= priceList.length - 1;
}

/** unlocked | current | locked */
export function getCardState(index, userLevelIndex, maxLevel) {
  if (userLevelIndex < 0) return index === 0 ? 'current' : 'locked';
  if (index < userLevelIndex) return 'unlocked';
  if (index > userLevelIndex) return 'locked';
  if (maxLevel) return 'unlocked';
  return 'current';
}

export function getLevelTheme(index) {
  const level = Math.min(Math.max(index + 1, 1), 7);
  return LEVEL_THEMES[level] || LEVEL_THEMES[1];
}

export function getTitleStyle(index) {
  const theme = getLevelTheme(index);
  if (theme.titleGradient) {
    return {
      background: theme.title,
      WebkitBackgroundClip: 'text',
      backgroundClip: 'text',
      color: 'transparent',
    };
  }
  return { color: theme.title };
}

export function getTextStyle(index) {
  const theme = getLevelTheme(index);
  if (theme.textGradient) {
    return {
      background: theme.text,
      WebkitBackgroundClip: 'text',
      backgroundClip: 'text',
      color: 'transparent',
    };
  }
  return { color: theme.text };
}

export function getProgressBarStyle(index, progressPercent) {
  const theme = getLevelTheme(index);
  const style = {
    width: `${progressPercent}%`,
  };
  if (theme.progressGradient) {
    style.background = theme.progress;
  } else {
    style.backgroundColor = theme.progress;
  }
  return style;
}

export function pickNextVip(vipinfo = {}) {
  return vipinfo?.next_vip ?? vipinfo?.user_consume?.next_vip ?? null;
}

export function getDisplayConsumedDiamonds(vipinfo = {}, maxLevel = false) {
  const next = pickNextVip(vipinfo);
  if (!maxLevel && next?.required_consumed_diamonds != null) {
    return Number(next.required_consumed_diamonds) || 0;
  }
  return computeVipProgress(vipinfo).currentExp;
}

export function computeVipProgress(vipinfo = {}) {
  const consume = vipinfo?.user_consume || {};
  const consumeLevel = consume.consume_level || vipinfo?.consume_level || {};
  const currentExp = Number(
    vipinfo?.cumulative_consumed_diamonds ?? consume.cumulative_consumed_diamonds ?? 0,
  );
  const currentLevelMin = Number(consumeLevel.min_consumed_diamonds ?? 0);
  const nextLevelMin = Number(
    vipinfo?.next_level?.min_consumed_diamonds ?? consume.next_level?.min_consumed_diamonds ?? 0,
  );
  // 展示用：会员套餐名（青铜/白银）；无套餐时才用消费等级名（LV.x）
  let currentLevelName = resolveVipTierDisplayName(vipinfo);
  if (!currentLevelName) {
    currentLevelName =
      consume.consume_level?.name ?? consumeLevel?.name ?? DEFAULT_VIP_LEVEL_FULL_NAME;
  }

  if (!normalizeLevelDisplayName(currentLevelName) && !hasAssignedVipLevel(vipinfo)) {
    currentLevelName = DEFAULT_VIP_LEVEL_FULL_NAME;
  }

  return {
    currentExp,
    currentLevelMin,
    nextLevelMin,
    currentLevelName,
  };
}

export function calcProgressPercent(vipinfo = {}, maxLevel = false) {
  if (maxLevel) return 100;
  const next = pickNextVip(vipinfo);
  if (next) {
    const req = Number(next.required_consumed_diamonds ?? 0);
    const rem = Number(next.remaining_diamonds ?? 0);
    const total = req + rem;
    if (total > 0) {
      return Math.min(100, Math.max(0, Math.round((req / total) * 100)));
    }
  }
  const { currentExp, currentLevelMin, nextLevelMin } = computeVipProgress(vipinfo);
  if (!vipinfo?.next_level || !nextLevelMin) return 0;
  const span = nextLevelMin - currentLevelMin;
  if (span <= 0) return 100;
  const cur = currentExp - currentLevelMin;
  return Math.min(100, Math.max(0, Math.round((cur / span) * 100)));
}

export function calcRemainExp(vipinfo = {}, maxLevel = false) {
  if (maxLevel) return 0;
  const next = pickNextVip(vipinfo);
  if (next?.remaining_diamonds != null) {
    return Math.max(0, Number(next.remaining_diamonds) || 0);
  }
  const { currentExp, nextLevelMin } = computeVipProgress(vipinfo);
  if (!vipinfo?.next_level || !nextLevelMin) return 0;
  return Math.max(0, nextLevelMin - currentExp);
}
