import gameIcons from './gameIcons.js'

// 游戏品牌素材来自官网与发行方商店页面，来源记录在 public/images/games/SOURCES.md。
const featuredGames = [
  {
    id: 'delta', name: '三角洲行动', icon: '/images/games/delta.ico', iconFit: 'cover', color: '#203a32',
    types: ['体验单', '护航单', '趣味单'],
    titles: ['轻松入门体验', '地图探索体验', '组队协作护航', '战术路线护航', '主题开黑派对', '趣味双人组队'],
  },
  {
    id: 'league', name: '英雄联盟', icon: '/images/games/league.png', iconFit: 'contain', color: '#16313b',
    types: ['峡谷体验', '组队开黑', '大乱斗'],
    titles: ['峡谷入门体验', '英雄熟悉体验', '双人默契开黑', '团队协作开黑', '欢乐大乱斗', '双人极地开黑'],
  },
  {
    id: 'valorant', name: '瓦罗兰特', aliases: ['无畏契约', 'VALORANT'], icon: '/images/games/valorant.png', iconFit: 'contain', color: '#18232d',
    types: ['入门体验', '战术组队', '娱乐开黑'],
    titles: ['基础射击体验', '地图路线体验', '双人战术组队', '小队沟通开黑', '轻松娱乐开黑', '主题玩法组队'],
  },
  {
    id: 'naraka', name: '永劫无间', icon: '/images/games/naraka.png', iconFit: 'contain', color: '#20242b',
    types: ['新手体验', '组队同行', '娱乐挑战'],
    titles: ['振刀入门体验', '武器连招体验', '双人组队同行', '三人团队配合', '娱乐玩法挑战', '趣味双人组队'],
  },
  {
    id: 'honor', name: '王者荣耀', icon: '/images/games/honor.ico', iconFit: 'cover', color: '#b09356',
    types: ['峡谷体验', '双人开黑', '趣味组队'],
    titles: ['峡谷入门体验', '英雄操作体验', '双人默契开黑', '组队配合练习', '趣味开黑派对', '主题娱乐组队'],
  },
  {
    id: 'peace', name: '和平精英', icon: '/images/games/peace.jpg', iconFit: 'cover', color: '#d4b970',
    types: ['新手体验', '小队同行', '趣味组队'],
    titles: ['基础操作体验', '地图路线体验', '双人小队同行', '团队沟通配合', '趣味开黑派对', '自由玩法组队'],
  },
  {
    id: 'counterstrike', name: 'CS2', icon: '/images/games/counterstrike.jpg', iconFit: 'cover', color: '#e4b56a',
    types: ['入门体验', '战术组队', '休闲开黑'],
    titles: ['射击入门体验', '地图路线体验', '双人战术组队', '团队沟通配合', '休闲开黑体验', '趣味双人组队'],
  },
]

export const gameGroups = [
  { id: 'all', label: '全部' },
  { id: 'shooter', label: '射击竞技' },
  { id: 'moba', label: 'MOBA策略' },
  { id: 'rpg', label: '角色冒险' },
  { id: 'casual', label: '休闲社交' },
]

const packageStyles = {
  shooter: { types: ['入门体验', '战术组队', '娱乐开黑'], titles: ['基础操作体验', '地图路线体验', '双人默契开黑', '团队协作开黑', '休闲组队体验', '趣味双人组队'] },
  moba: { types: ['新手体验', '组队练习', '娱乐玩法'], titles: ['基础玩法体验', '策略入门体验', '双人组队练习', '默契配合练习', '娱乐玩法体验', '轻松双人组队'] },
  rpg: { types: ['入门体验', '一起探索', '趣味互动'], titles: ['新手入门体验', '世界探索体验', '双人同行探索', '组队交流体验', '主题互动体验', '趣味同行体验'] },
  casual: { types: ['入门体验', '好友组队', '趣味挑战'], titles: ['轻松入门体验', '玩法熟悉体验', '双人好友组队', '默契配合体验', '趣味主题挑战', '自由玩法组队'] },
}
const additionalGames = [
  { id: 'genshin', name: '原神', group: 'rpg' },
  { id: 'starrail', name: '崩坏：星穹铁道', shortName: '星穹铁道', group: 'rpg' },
  { id: 'zenless', name: '绝区零', group: 'rpg' },
  { id: 'wuthering', name: '鸣潮', group: 'rpg' },
  { id: 'fantasy', name: '梦幻西游', group: 'rpg' },
  { id: 'justice', name: '逆水寒', group: 'rpg' },
  { id: 'tft', name: '金铲铲之战', group: 'moba' },
  { id: 'crossfire', name: '穿越火线', group: 'shooter' },
  { id: 'identity', name: '第五人格', group: 'casual' },
  { id: 'eggy', name: '蛋仔派对', group: 'casual' },
  { id: 'wherewinds', name: '燕云十六声', group: 'rpg' },
  { id: 'lifeafter', name: '明日之后', group: 'rpg' },
  { id: 'sky', name: '光·遇', group: 'casual' },
]
const featuredGroups = { delta: 'shooter', league: 'moba', valorant: 'shooter', naraka: 'rpg', honor: 'moba', peace: 'shooter', counterstrike: 'shooter' }

export const specialOrderGames = [...featuredGames, ...additionalGames].map(game => {
  const group = game.group || featuredGroups[game.id]
  const style = packageStyles[group]
  const types = game.types || style.types
  return {
    ...game,
    group,
    icon: gameIcons[game.id],
    iconFit: 'cover',
    color: game.color || '#edf0f6',
    types,
    titles: game.titles || style.titles,
    orderTypes: types.map((label, index) => ({ id: ['experience', 'escort', 'fun'][index], label })),
  }
})

export const featuredGameIds = ['delta', 'league', 'valorant', 'naraka', 'honor', 'peace', 'counterstrike', 'genshin', 'identity']

export const shopTierOptions = ['经济型', '标准型', '舒适型', '高端型', '尊享型']
