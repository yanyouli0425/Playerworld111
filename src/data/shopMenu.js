import { assetPath } from './assetPaths.js'
import { HOURLY_RATE } from './pricing.js'

export const shopMenuCategories = [
  { id: 'experience', label: '体验单', badge: '新客' },
  { id: 'escort', label: '护航单' },
  { id: 'fun', label: '趣味单' },
  { id: 'companion', label: '陪玩单' },
  { id: 'duo', label: '双人同行' },
  { id: 'team', label: '多人组队' },
  { id: 'combo', label: '组合套餐', badge: '优选' },
  { id: 'manager', label: '店长精选' },
]

const templates = [
  ['experience', '新手入门体验单', 'experience', 1, 1, '1 位陪玩 · 1 小时 · 新手友好', true],
  ['experience', '地图探索体验单', 'experience', 1, 2, '1 位陪玩 · 2 小时 · 耐心沟通', false],
  ['escort', '双人协作护航', 'escort', 2, 1, '2 位陪玩 · 1 小时 · 语音沟通', true],
  ['escort', '战术路线护航', 'escort', 3, 1, '3 位陪玩 · 1 小时 · 组队配合', true],
  ['fun', '自由玩法趣味单', 'fun', 1, 1, '1 位陪玩 · 1 小时 · 趣味互动', false],
  ['fun', '主题挑战双人单', 'fun', 2, 1, '2 位陪玩 · 1 小时 · 一起开黑', true],
  ['companion', '轻松语音陪玩', 'companion', 1, 1, '1 位陪玩 · 1 小时 · 轻松交流', false],
  ['companion', '长时陪伴套餐', 'companion', 1, 3, '1 位陪玩 · 3 小时 · 按需沟通', true],
  ['duo', '双人同行体验', 'experience', 2, 1, '2 位陪玩 · 1 小时 · 默契组队', false],
  ['duo', '双人两小时套餐', 'escort', 2, 2, '2 位陪玩 · 2 小时 · 快乐开局', true],
  ['team', '三人协作开黑', 'escort', 3, 1, '3 位陪玩 · 1 小时 · 团队沟通', true],
  ['team', '多人趣味小队', 'fun', 4, 1, '4 位陪玩 · 1 小时 · 趣味互动', false],
  ['combo', '体验＋陪玩组合', 'experience', 1, 2, '入门体验与语音陪玩，共 2 小时', true],
  ['combo', '周末开黑组合', 'fun', 5, 1, '5 位陪玩 · 1 小时 · 服务前确认玩法', true],
  ['manager', '店长推荐体验', 'experience', 1, 1, '1 位陪玩 · 1 小时 · 轻松体验', false],
  ['manager', '人气组队组合', 'escort', 3, 2, '3 位陪玩 · 2 小时 · 按需求沟通', true],
]

export const shopMenuItems = templates.map(([category, title, image, people, hours, description, configurable], index) => ({
  id: `menu-${index + 1}`, category, title, image: assetPath(`/images/${image}.png`), people, hours, price: HOURLY_RATE * people * hours,
  description, configurable, sold: 38 + (index * 37) % 220,
  badge: index % 3 === 0 ? '套餐' : '',
  variants: [
    { id: 'standard', label: '标准套餐', detail: `${people} 位陪玩 · ${hours} 小时`, people, hours, price: HOURLY_RATE * people * hours },
    { id: 'extended', label: '加时套餐', detail: `${people} 位陪玩 · ${hours + 1} 小时（每位加时 1 小时）`, people, hours: hours + 1, price: HOURLY_RATE * people * (hours + 1) },
    { id: 'double', label: '双份套餐', detail: '包含 2 份标准套餐内容', people: people * 2, hours, price: HOURLY_RATE * people * hours * 2 },
  ],
}))

export const shopCoupons = [
  { threshold: 60, discount: 5 },
  { threshold: 120, discount: 10 },
  { threshold: 180, discount: 15 },
]
