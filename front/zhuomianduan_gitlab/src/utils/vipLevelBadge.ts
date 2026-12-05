import { get_vip_list } from '@/api/vip'

import vip1Icon from '@/assets/profile/vip/vip_1_icon.png'
import vip2Icon from '@/assets/profile/vip/vip_2_icon.png'
import vip3Icon from '@/assets/profile/vip/vip_3_icon.png'
import vip4Icon from '@/assets/profile/vip/vip_4_icon.png'
import vip5Icon from '@/assets/profile/vip/vip_5_icon.png'
import vip6Icon from '@/assets/profile/vip/vip_6_icon.png'
import vip7Icon from '@/assets/profile/vip/vip_7_icon.png'

/** VIP 等级徽章：图标与渐变（设计稿色值已纠正方向） */
export const VIP_BADGE_ICONS = [
  vip1Icon,
  vip2Icon,
  vip3Icon,
  vip4Icon,
  vip5Icon,
  vip6Icon,
  vip7Icon
]

export const VIP_BADGE_GRADIENTS = [
  'linear-gradient(226deg, #B5BDD9 0%, #DEE1F1 100%)',
  'linear-gradient(226deg, #64AAFF 0%, #A6D1FF 100%)',
  'linear-gradient(226deg, #FCAB08 0%, #FFDAB1 100%)',
  'linear-gradient(226deg, #085AFF 0%, #11DBC4 100%)',
  'linear-gradient(226deg, #A180FF 0%, #C9B7FF 100%)',
  'linear-gradient(43deg, #6E61FF 0%, #FF138D 100%)',
  'linear-gradient(90deg, #E21B41 0%, #A54438 97.14%)'
]

export type VipBadgeProps = {
  vipId: string
  levelName: string
  levelId: string
}

const VIP_LIST_CACHE_KEY = 'vip_badge_list_cache'
const VIP_LIST_CACHE_TTL = 24 * 60 * 60 * 1000

let vipListCache: Record<string, unknown>[] | null = null
let vipListPromise: Promise<Record<string, unknown>[]> | null = null

export function sortVipList(list: Record<string, unknown>[] = []) {
  return [...list].sort(
    (a, b) =>
      Number((a?.consume_level as any)?.min_consumed_diamonds ?? 0) -
      Number((b?.consume_level as any)?.min_consumed_diamonds ?? 0)
  )
}

function readVipListCache() {
  try {
    const raw = localStorage.getItem(VIP_LIST_CACHE_KEY)
    if (!raw) return null

    const payload = JSON.parse(raw) as { list?: Record<string, unknown>[]; expireAt?: number }
    if (!payload?.list || !payload?.expireAt) return null
    if (Date.now() > payload.expireAt) {
      localStorage.removeItem(VIP_LIST_CACHE_KEY)
      return null
    }

    return sortVipList(payload.list)
  } catch {
    return null
  }
}

function writeVipListCache(list: Record<string, unknown>[]) {
  try {
    localStorage.setItem(
      VIP_LIST_CACHE_KEY,
      JSON.stringify({
        list,
        expireAt: Date.now() + VIP_LIST_CACHE_TTL
      })
    )
  } catch {
    /* ignore */
  }
}

export function clearVipBadgeListCache() {
  vipListCache = null
  vipListPromise = null
  try {
    localStorage.removeItem(VIP_LIST_CACHE_KEY)
  } catch {
    /* ignore */
  }
}

export async function fetchVipBadgeList(force = false) {
  if (!force) {
    if (vipListCache) return vipListCache

    const cached = readVipListCache()
    if (cached?.length) {
      vipListCache = cached
      return vipListCache
    }
  } else {
    clearVipBadgeListCache()
  }

  if (vipListPromise) return vipListPromise

  vipListPromise = get_vip_list({})
    .then((res: any) => {
      const list = res?.list ?? res?.data?.list ?? []
      vipListCache = sortVipList(list)
      writeVipListCache(vipListCache)
      return vipListCache
    })
    .catch(() => {
      vipListCache = []
      return vipListCache
    })
    .finally(() => {
      vipListPromise = null
    })

  return vipListPromise
}

/** 按 VIP 档位 id（getVipList 项 id）匹配图标索引 */
export function matchVipTierById(list: Record<string, unknown>[], vipId: string | number | null | undefined) {
  if (vipId == null || vipId === '' || !list?.length) return null

  const targetId = String(vipId)
  const index = list.findIndex(item => String(item?.id) === targetId)
  if (index < 0) return null

  const levelIndex = Math.min(Math.max(index, 0), VIP_BADGE_ICONS.length - 1)
  return { index: levelIndex, item: list[index] }
}

export function matchVipLevelById(list: Record<string, unknown>[], id: string | number | null | undefined) {
  if (id == null || id === '' || !list?.length) return null

  const targetId = String(id)
  const index = list.findIndex(
    item => String((item?.consume_level as any)?.id ?? item?.consume_level_id) === targetId
  )
  if (index < 0) return null

  const item = list[index]
  const levelIndex = Math.min(Math.max(index, 0), VIP_BADGE_ICONS.length - 1)

  return {
    index: levelIndex,
    level: levelIndex + 1,
    item
  }
}

export function getVipBadgeMeta(levelIndex: number) {
  const idx = Math.min(Math.max(Number(levelIndex) || 0, 0), VIP_BADGE_ICONS.length - 1)
  return {
    icon: VIP_BADGE_ICONS[idx],
    gradient: VIP_BADGE_GRADIENTS[idx]
  }
}

function trimLevelName(name: unknown) {
  return name != null ? String(name).trim() : ''
}

function normalizeLevelId(value: unknown) {
  return value != null && value !== '' ? String(value) : ''
}

/** getUserVip：vipId=res.data.vip_id；等级名=user_consume.consume_level.name */
export function pickVipBadgePropsFromUserVip(source?: Record<string, any> | null): VipBadgeProps {
  if (!source || typeof source !== 'object') {
    return { vipId: '', levelName: '', levelId: '' }
  }

  const consume = source.user_consume || {}
  const consumeLevel = consume.consume_level || source.consume_level || {}
  const levelName = trimLevelName(consume.consume_level?.name ?? consumeLevel?.name)

  return {
    vipId: normalizeLevelId(source.vip_id),
    levelName: levelName || '普通',
    levelId: normalizeLevelId(
      consume.consume_level?.id ??
        consume.consume_level_id ??
        consumeLevel?.id ??
        source.consume_level_id
    )
  }
}

/** getProfile：vipId=res.data.vip.consume_level.id；等级名=res.data.consume_level.name */
export function pickVipBadgePropsFromProfile(source?: Record<string, any> | null): VipBadgeProps {
  if (!source || typeof source !== 'object') {
    return { vipId: '', levelName: '', levelId: '' }
  }

  const profileLevelId = source.vip?.consume_level?.id ?? ''

  return {
    vipId: normalizeLevelId(profileLevelId),
    levelName: trimLevelName(source.consume_level?.name),
    levelId: normalizeLevelId(profileLevelId)
  }
}

/** IM 会话 data（与手机端 privateChat 一致） */
export function pickVipBadgePropsFromConversation(source?: Record<string, any> | null): VipBadgeProps {
  if (!source || typeof source !== 'object') {
    return { vipId: '', levelName: '', levelId: '' }
  }

  let levelId = source.vip_level_id ?? source.levelId ?? ''
  if (!levelId && source.vip != null && typeof source.vip !== 'object') {
    levelId = source.vip
  }

  return {
    vipId: normalizeLevelId(source.vip_id ?? source.vipId),
    levelName: trimLevelName(source.vip_level_name ?? source.levelName),
    levelId: normalizeLevelId(levelId)
  }
}

export function pickVipBadgeProps(
  source?: Record<string, any> | null,
  type: 'userVip' | 'profile' | 'conversation' = 'profile'
): VipBadgeProps {
  if (type === 'userVip') return pickVipBadgePropsFromUserVip(source)
  if (type === 'conversation') return pickVipBadgePropsFromConversation(source)
  return pickVipBadgePropsFromProfile(source)
}

/** @deprecated 使用 pickVipBadgeProps */
export function resolveProfileVipLevelId(profile?: Record<string, any> | null) {
  return pickVipBadgePropsFromProfile(profile).levelId
}
