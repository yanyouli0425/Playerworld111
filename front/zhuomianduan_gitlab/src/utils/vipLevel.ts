/** 会员等级主题（与手机端 pages/mine/vip/index.vue 一致） */
export type VipLevelTheme = {
  title: string
  titleGradient: boolean
  subtitle: string
  text: string
  textGradient: boolean
  progress: string
  progressGradient: boolean
}

export const LEVEL_THEMES: Record<number, VipLevelTheme> = {
  1: {
    title: '#34456E',
    titleGradient: false,
    subtitle: '#8d98b7',
    text: '#364a74',
    textGradient: false,
    progress: '#F0F4F6',
    progressGradient: false
  },
  2: {
    title: 'linear-gradient(270deg, #1B3370 0%, #476FDE 100%)',
    titleGradient: true,
    subtitle: '#8D98B7',
    text: '#374A76',
    textGradient: false,
    progress: 'linear-gradient(270deg, #1B3370 0%, #476FDE 100%)',
    progressGradient: true
  },
  3: {
    title: 'linear-gradient(270deg, #65451C 0%, #D8A36A 100%)',
    titleGradient: true,
    subtitle: '#CB9856',
    text: '#96652C',
    textGradient: false,
    progress: '#FF9B33',
    progressGradient: false
  },
  4: {
    title: 'linear-gradient(180deg, #266AE1 0%, #1C38A7 100%)',
    titleGradient: true,
    subtitle: '#5B71AF',
    text: '#2B4495',
    textGradient: false,
    progress: 'linear-gradient(90deg, #266AE1 0%, #1C38A7 100%)',
    progressGradient: true
  },
  5: {
    title: 'linear-gradient(0deg, #B173F7 0%, #414585 100%)',
    titleGradient: true,
    subtitle: '#8279BD',
    text: '#7D6DE1',
    textGradient: false,
    progress: 'linear-gradient(90deg, #B173F7 0%, #414585 100%)',
    progressGradient: true
  },
  6: {
    title: 'linear-gradient(0deg, #E7B19D 0%, #F9E5E5 100%)',
    titleGradient: true,
    subtitle: '#FAD1CC',
    text: '#FAD1CC',
    textGradient: false,
    progress: 'linear-gradient(270deg, #E7B19D 0%, #F9E5E5 100%)',
    progressGradient: true
  },
  7: {
    title: 'linear-gradient(270deg, #7F453A 0%, #D76C53 100%)',
    titleGradient: true,
    subtitle: '#C46D58',
    text: 'linear-gradient(90deg, #8F4C3F 0%, #C6644E 100%)',
    textGradient: true,
    progress: 'linear-gradient(270deg, #7F453A 0%, #D76C53 100%)',
    progressGradient: true
  }
}

export function getLevelTheme(index: number): VipLevelTheme {
  const level = Math.min(Math.max(index + 1, 1), 7)
  return LEVEL_THEMES[level] || LEVEL_THEMES[1]
}

export function getTitleStyle(index: number): Record<string, string> {
  const theme = getLevelTheme(index)
  if (theme.titleGradient) {
    return {
      background: theme.title,
      WebkitBackgroundClip: 'text',
      backgroundClip: 'text',
      color: 'transparent'
    }
  }
  return { color: theme.title }
}

export function getTextStyle(index: number): Record<string, string> {
  const theme = getLevelTheme(index)
  if (theme.textGradient) {
    return {
      background: theme.text,
      WebkitBackgroundClip: 'text',
      backgroundClip: 'text',
      color: 'transparent'
    }
  }
  return { color: theme.text }
}

export function getProgressBarStyle(index: number, percent: number): Record<string, string> {
  const theme = getLevelTheme(index)
  const style: Record<string, string> = { width: `${percent}%` }
  if (theme.progressGradient) style.background = theme.progress
  else style.backgroundColor = theme.progress
  return style
}

export const DEFAULT_VIP_LEVEL_NAME = '普通'
export const DEFAULT_VIP_LEVEL_FULL_NAME = '普通会员'

function isValidVipId(value: unknown) {
  return value != null && value !== '' && Number(value) !== 0
}

export function normalizeLevelDisplayName(name: unknown) {
  if (!name) return ''
  return String(name).replace(/会员$/, '').trim()
}

export function isNormalMemberName(name: unknown) {
  return normalizeLevelDisplayName(name) === DEFAULT_VIP_LEVEL_NAME
}

export function hasAssignedVipLevel(vipinfo: Record<string, any> = {}) {
  if (!vipinfo || typeof vipinfo !== 'object') return false

  const consume = vipinfo.user_consume || {}
  const consumeLevel = consume.consume_level || vipinfo.consume_level || {}
  const levelId =
    consume.consume_level?.id ??
    consume.consume_level_id ??
    consumeLevel?.id ??
    vipinfo.consume_level_id

  if (isValidVipId(levelId)) return true

  const levelName = normalizeLevelDisplayName(
    consume.consume_level?.name ?? consumeLevel?.name ?? vipinfo.vip_name
  )
  if (levelName) return true

  const vipId = vipinfo.vip_id ?? vipinfo.vip?.id
  if (isValidVipId(vipId)) return true

  return false
}

export function findNormalMemberIndex(priceList: VipPriceItem[] = []) {
  if (!priceList.length) return 0
  const idx = priceList.findIndex(item => {
    const name = item?.name || item?.consume_level?.name || ''
    return isNormalMemberName(name)
  })
  return idx >= 0 ? idx : 0
}

export function getTierName(item: { name?: string; consume_level?: { name?: string } }) {
  const name = item?.name || item?.consume_level?.name || DEFAULT_VIP_LEVEL_NAME
  return normalizeLevelDisplayName(name) || DEFAULT_VIP_LEVEL_NAME
}

export function formatLevelRange(min?: number | null, nextMin?: number | null) {
  if (min == null) return '-'
  if (nextMin != null && nextMin > min) return `${min}–${nextMin - 1}`
  return `${min}以上`
}

export type VipPriceItem = {
  id?: string | number
  name?: string
  required_consumed_diamonds?: number
  benefits?: Array<{ id?: string | number; name?: string; description?: string; image?: string }>
  consume_level?: {
    id?: string | number
    name?: string
    min_consumed_diamonds?: number
  }
  consume_level_id?: string | number
}

export function sortPriceList(list: VipPriceItem[]) {
  return [...(list || [])].sort(
    (a, b) =>
      (a.consume_level?.min_consumed_diamonds ?? 0) - (b.consume_level?.min_consumed_diamonds ?? 0)
  )
}

/** 与手机端 pages/mine/vip/index.vue 升级规则表一致 */
export function mapVipListToLevels(list: VipPriceItem[]) {
  const sorted = [...(list || [])]
    .filter(item => item?.consume_level)
    .sort(
      (a, b) =>
        Number(a.required_consumed_diamonds ?? 0) - Number(b.required_consumed_diamonds ?? 0)
    )

  return sorted.map((item, index) => {
    const level = item.consume_level!
    const min = level.min_consumed_diamonds
    const nextMin = sorted[index + 1]?.required_consumed_diamonds
    return {
      id: level.id ?? item.consume_level_id ?? item.id ?? index,
      name: item.name || `Lv.${index + 1}`,
      range: formatLevelRange(min, nextMin)
    }
  })
}

export function resolveUserLevelIndex(priceList: VipPriceItem[] = [], vipinfo: Record<string, any> = {}) {
  if (!priceList.length) return -1

  if (!hasAssignedVipLevel(vipinfo)) {
    return findNormalMemberIndex(priceList)
  }

  const consume = vipinfo.user_consume || {}
  const levelId =
    consume.consume_level?.id ??
    consume.consume_level_id ??
    vipinfo.consume_level?.id ??
    vipinfo.consume_level_id

  if (isValidVipId(levelId)) {
    const idx = priceList.findIndex(
      item => String(item.consume_level?.id ?? item.consume_level_id) === String(levelId)
    )
    if (idx >= 0) return idx
  }

  const vipId = vipinfo.vip_id ?? vipinfo.vip?.id
  if (isValidVipId(vipId)) {
    const idx = priceList.findIndex(item => String(item.id) === String(vipId))
    if (idx >= 0) return idx
  }

  const vipName = vipinfo.vip_name || consume.consume_level?.name
  if (vipName) {
    const normalized = normalizeLevelDisplayName(vipName)
    const idx = priceList.findIndex(item => {
      const name = getTierName(item)
      return name === normalized || item.name === vipName
    })
    if (idx >= 0) return idx
  }

  return findNormalMemberIndex(priceList)
}

export function pickNextVip(vipinfo: Record<string, any> = {}) {
  return vipinfo?.next_vip ?? vipinfo?.user_consume?.next_vip ?? null
}

export function getDisplayConsumedDiamonds(vipinfo: Record<string, any> = {}, maxLevel = false) {
  const next = pickNextVip(vipinfo)
  if (!maxLevel && next?.required_consumed_diamonds != null) {
    return Number(next.required_consumed_diamonds) || 0
  }
  return computeVipProgress(vipinfo).currentExp
}

export function computeVipProgress(vipinfo: Record<string, any> = {}) {
  const consume = vipinfo.user_consume || {}
  const consumeLevel = consume.consume_level || vipinfo.consume_level || {}
  const currentExp = Number(
    vipinfo.cumulative_consumed_diamonds ?? consume.cumulative_consumed_diamonds ?? 0
  )
  const currentLevelMin = Number(consumeLevel.min_consumed_diamonds ?? 0)
  const nextLevelMin = Number(vipinfo.next_level?.min_consumed_diamonds ?? consume.next_level?.min_consumed_diamonds ?? 0)
  let currentLevelName = trimLevelName(
    consume.consume_level?.name ?? consumeLevel?.name ?? vipinfo.vip_name
  )

  if (!normalizeLevelDisplayName(currentLevelName) && !hasAssignedVipLevel(vipinfo)) {
    currentLevelName = DEFAULT_VIP_LEVEL_FULL_NAME
  }

  return { currentExp, currentLevelMin, nextLevelMin, currentLevelName }
}

export function getCurrentTierDisplayName(
  vipinfo: Record<string, any> = {},
  item: { name?: string; consume_level?: { name?: string } } = {}
) {
  const { currentLevelName } = computeVipProgress(vipinfo)
  const fromVip = normalizeLevelDisplayName(currentLevelName)
  if (fromVip) return fromVip
  return getTierName(item)
}

function trimLevelName(name: unknown) {
  return name != null ? String(name).trim() : ''
}

export function calcProgressPercent(vipinfo: Record<string, any>, maxLevel = false) {
  if (maxLevel) return 100
  const next = pickNextVip(vipinfo)
  if (next) {
    const req = Number(next.required_consumed_diamonds ?? 0)
    const rem = Number(next.remaining_diamonds ?? 0)
    const total = req + rem
    if (total > 0) {
      return Math.min(100, Math.max(0, Math.round((req / total) * 100)))
    }
  }
  const { currentExp, currentLevelMin, nextLevelMin } = computeVipProgress(vipinfo)
  if (!vipinfo?.next_level && !vipinfo?.user_consume?.next_level) return 0
  if (!nextLevelMin) return 0
  const span = nextLevelMin - currentLevelMin
  if (span <= 0) return 100
  const cur = currentExp - currentLevelMin
  return Math.min(100, Math.max(0, Math.round((cur / span) * 100)))
}

export function calcRemainExp(vipinfo: Record<string, any>, maxLevel = false) {
  if (maxLevel) return 0
  const next = pickNextVip(vipinfo)
  if (next?.remaining_diamonds != null) {
    return Math.max(0, Number(next.remaining_diamonds) || 0)
  }
  const { currentExp, nextLevelMin } = computeVipProgress(vipinfo)
  if (!vipinfo?.next_level && !vipinfo?.user_consume?.next_level) return 0
  if (!nextLevelMin) return 0
  return Math.max(0, nextLevelMin - currentExp)
}

export type CardState = 'unlocked' | 'current' | 'locked'

export function getCardState(
  index: number,
  userLevelIndex: number,
  isUserMaxLevel: boolean
): CardState {
  if (userLevelIndex < 0) return index === 0 ? 'current' : 'locked'
  if (index < userLevelIndex) return 'unlocked'
  if (index > userLevelIndex) return 'locked'
  if (isUserMaxLevel) return 'unlocked'
  return 'current'
}
