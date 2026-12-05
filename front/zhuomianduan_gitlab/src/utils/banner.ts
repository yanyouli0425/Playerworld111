import type { Router } from 'vue-router'
import { get_banner_list } from '@/api/home'
import { normalizeImg } from '@/utils/normalizeImg'

export type BannerItem = {
  id?: string | number
  image: string
  link_type?: string
  link_value?: string
  link_name?: string
}

export async function loadBanners(position: string, fallbackImage: string) {
  const fallback: BannerItem[] = [{ image: fallbackImage }]
  try {
    const res: any = await get_banner_list({ position })
    const rows: any[] = res?.list || res?.data?.list || res?.data || []
    if (!Array.isArray(rows) || !rows.length) {
      return { items: fallback }
    }
    const items: BannerItem[] = rows
      .map(r => ({
        id: r?.id,
        image: normalizeImg(String(r?.image ?? '')),
        link_type: r?.link_type,
        link_value: r?.link_value,
        link_name: r?.link_name
      }))
      .filter(i => Boolean(i.image))
    return { items: items.length ? items : fallback }
  } catch {
    return { items: fallback }
  }
}

function resolveBannerFrom(router: Router) {
  const path = router.currentRoute.value.path
  if (path.startsWith('/dynamic')) return 'dynamic'
  if (path.startsWith('/home/player')) return 'player'
  if (path.startsWith('/home/clubs') || path.startsWith('/home/shop')) return 'shop'
  return 'companion'
}

/** 轮播点击跳转，与手机端 navigateToPage 逻辑对齐 */
export function navigateByBanner(router: Router, item: BannerItem) {
  const type = String(item.link_type || '')
  const value = String(item.link_value || '')
  const id = item.id

  if (!type || type === 'none') {
    if (id != null && id !== '') {
      router.push({
        name: 'home-banner-detail',
        params: { id: String(id) },
        query: { from: resolveBannerFrom(router) }
      })
    }
    return
  }

  switch (type) {
    case 'product':
      if (value) router.push({ path: `/points/shop/${value}` })
      else router.push('/points/shop')
      break
    case 'post':
      if (value) router.push({ name: 'dynamic-detail', params: { id: value } })
      else router.push('/dynamic/recommend')
      break
    case 'merchant':
      if (value) router.push({ name: 'home-club-detail', params: { id: value } })
      else router.push('/home/clubs')
      break
    case 'game':
      router.push({
        path: '/home/companion',
        query: value ? { gameId: value } : undefined
      })
      break
    case 'game_zone':
      if (value) router.push({ name: 'home-player-detail', params: { id: value } })
      else router.push('/home/player')
      break
    case 'page':
      if (/^https?:\/\//i.test(value)) window.open(value, '_blank')
      else if (value) router.push(value)
      break
    default:
      break
  }
}

/** 动态流广告点击跳转，与 App `home/index.vue` `navToDetail` 广告分支对齐 */
export function navigateByFeedAd(router: Router, item: BannerItem) {
  const type = String(item.link_type || '')
  if (type === 'none') {
    if (item.id != null && item.id !== '') {
      router.push({
        name: 'dynamic-ad-detail',
        params: { id: String(item.id) }
      })
    }
    return
  }
  if (!type) return
  navigateByBanner(router, item)
}
