import { assetPath } from './assetPaths.js'
import { HOURLY_RATE } from './pricing.js'
import { specialOrderGames } from './games.js'

export const specialOrderCategories = [
  { id: 'all', label: '全部' },
  { id: 'experience', label: '体验单' },
  { id: 'escort', label: '护航单' },
  { id: 'fun', label: '趣味单' },
]

// 示例套餐；价格沿用当前原型的整数单价，不代表商家的真实报价。
const packageTemplates = [
  {
    id: 'experience-intro', category: 'experience', title: '轻松入门体验',
    game: '三角洲行动', shop: '星序电竞', people: 1, hours: 1,
    description: '从第一局开始，找到一起玩的节奏。',
    tags: ['新手友好', '轻松组队'],
    includes: ['一起熟悉基础操作与地图', '按照你的节奏体验组队玩法', '服务前沟通本次想体验的内容'],
  },
  {
    id: 'experience-map', category: 'experience', title: '地图探索体验',
    game: '三角洲行动', shop: '云间电竞', people: 1, hours: 2,
    description: '留一点时间，一起探索新的路线。',
    tags: ['地图探索', '耐心沟通'],
    includes: ['沟通本次想探索的地图', '一起了解路线与队伍配合', '两小时组队体验'],
  },
  {
    id: 'escort-team', category: 'escort', title: '组队协作护航',
    game: '三角洲行动', shop: '远航电竞', people: 2, hours: 1,
    description: '有人沟通，有人配合，一起行动。',
    tags: ['双人协作', '语音沟通'],
    includes: ['两位陪玩共同组队', '开局前沟通路线与分工', '服务过程中保持队伍沟通'],
  },
  {
    id: 'escort-tactics', category: 'escort', title: '战术路线护航',
    game: '三角洲行动', shop: '启程电竞', people: 3, hours: 1,
    description: '把分工说清楚，让这一局更有默契。',
    tags: ['多人配合', '路线沟通'],
    includes: ['三位陪玩共同组队', '按需求沟通地图与路线', '配合队伍节奏开展游戏'],
  },
  {
    id: 'fun-party', category: 'fun', title: '主题开黑派对',
    game: '三角洲行动', shop: '同行电竞', people: 1, hours: 1,
    description: '聊聊天，玩一玩，快乐就是主题。',
    tags: ['趣味互动', '轻松开黑'],
    includes: ['服务前确认本次玩法', '一起商量本次趣味主题', '一小时语音互动与组队'],
  },
  {
    id: 'fun-team', category: 'fun', title: '趣味双人组队',
    game: '三角洲行动', shop: '寻光电竞', people: 2, hours: 1,
    description: '和新的队友，一起解锁不同玩法。',
    tags: ['双人陪伴', '自由玩法'],
    includes: ['两位陪玩共同参与', '开局前确认想尝试的玩法', '在组队中交流与互动'],
  },
]

const shopTiers = { '星序电竞': '经济型', '云间电竞': '舒适型', '远航电竞': '高端型', '启程电竞': '尊享型', '同行电竞': '标准型', '寻光电竞': '标准型' }
export const specialOrders = specialOrderGames.flatMap(game => packageTemplates.map((service, index) => ({
  ...service,
  id: `${game.id}-${service.id}`,
  gameId: game.id,
  game: game.name,
  gameAliases: game.aliases || [],
  title: game.titles[index],
  shopTier: shopTiers[service.shop],
  categoryLabel: game.orderTypes.find(category => category.id === service.category).label,
  hours: game.id === 'delta' ? service.hours : service.category === 'escort' ? 2 : service.hours,
  image: assetPath(`/images/${service.category}.png`),
}))).map(service => ({ ...service, price: HOURLY_RATE * service.people * service.hours }))
