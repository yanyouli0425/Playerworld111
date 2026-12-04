import { companions } from './companions.js'
import { specialOrderGames } from './games.js'
import { getPlayerLevel } from './playerLevels.js'

const serviceGameIds = ['delta', 'league', 'valorant', 'naraka', 'honor', 'peace', 'counterstrike', 'genshin']

// 店铺演示名册：复用现有头像素材，每位陪玩有独立等级和可接待游戏。
export function getShopCompanions(shopName, gameId) {
  const primaryGameId = specialOrderGames.some(game => game.id === gameId) ? gameId : 'delta'
  const shopCode = [...shopName].reduce((total, character) => total + character.charCodeAt(0), 0) % 8000
  const roster = [...companions.filter(player => player.shop === shopName), ...companions.filter(player => player.shop !== shopName)]
  return roster.map((player, index) => {
    const level = getPlayerLevel(player.level)
    const games = [...new Set([primaryGameId, serviceGameIds[index % serviceGameIds.length], serviceGameIds[(index + 3) % serviceGameIds.length]])]
    return {
      ...player,
      id: `${shopName}-${index + 1}`,
      userId: String(200000 + shopCode * 10 + index),
      shop: shopName,
      level: level.number,
      rate: 25 + level.number * 5,
      games,
      available: index % 4 !== 3,
      tags: [index % 2 ? '默契组队' : '耐心沟通', index % 3 ? '语音互动' : '新手友好'],
    }
  })
}

export function filterShopCompanions(players, { level = 0, gameId = '', keyword = '' } = {}) {
  const query = keyword.trim().toLocaleLowerCase()
  return players.filter(player => {
    if (Number(level) && player.level !== Number(level)) return false
    if (gameId && !player.games.includes(gameId)) return false
    if (!query) return true
    const games = player.games.map(id => specialOrderGames.find(game => game.id === id))
    const searchable = [player.name, player.userId, player.body, ...games.flatMap(game => [game?.name, ...(game?.aliases || [])])].join(' ').toLocaleLowerCase()
    return searchable.includes(query)
  })
}
