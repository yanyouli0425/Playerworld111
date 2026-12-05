import type { Router } from 'vue-router'
import { ElMessage } from 'element-plus'
import { checkLogin } from '@/utils/common'

export type CompanionOrderSource = {
  accompany_id?: string | number
  accompanyId?: string | number
  user_id?: string | number
  userId?: string | number
  game_card_id?: string | number
  gameCardId?: string | number
  id?: string | number
  game_id?: string | number
  gameId?: string | number
  game_name?: string
  gameName?: string
  nickname?: string
  name?: string
  avatar?: string
  cover?: string
  intro?: string
  desc?: string
  signature?: string
  type_name?: string
  typeName?: string
  level_name?: string
  levelName?: string
  rating?: string | number
  rank_tag?: string
  game_card_rank_tag?: string
  gender?: string | number
  age?: string | number
  price?: string | number
  unit_price?: string | number
  price_unit?: string
  priceUnit?: string
}

export function navigateCompanionOrder(
  router: Router,
  item: CompanionOrderSource,
  orderType: 'now' | 'reserve' = 'now'
) {
  if (!checkLogin()) return

  const accompanyId = item.accompany_id ?? item.accompanyId ?? ''
  const gameCardId = item.game_card_id ?? item.gameCardId ?? item.id ?? ''
  if (!accompanyId && !gameCardId) {
    ElMessage.warning('无法下单，请稍后重试')
    return
  }

  router.push({
    name: 'home-companion-order-confirm',
    query: {
      type: orderType,
      accompany_id: String(accompanyId),
      user_id: String(item.user_id ?? item.userId ?? ''),
      game_card_id: String(gameCardId),
      game_name: String(item.game_name ?? item.gameName ?? ''),
      nickname: String(item.nickname ?? item.name ?? ''),
      avatar: String(item.avatar ?? item.cover ?? ''),
      intro: String(item.intro ?? item.desc ?? item.signature ?? ''),
      type_name: String(item.type_name ?? item.typeName ?? ''),
      level_name: String(item.level_name ?? item.levelName ?? ''),
      rating: String(item.rating ?? ''),
      rank_tag: String(item.rank_tag ?? item.game_card_rank_tag ?? ''),
      gender: String(item.gender ?? 0),
      age: String(item.age ?? ''),
      price: String(item.price ?? item.unit_price ?? 0),
      price_unit: String(item.price_unit ?? item.priceUnit ?? 'hour')
    }
  })
}
