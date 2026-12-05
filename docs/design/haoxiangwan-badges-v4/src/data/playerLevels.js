import { assetPath } from './assetPaths.js'

const names = ['一', '二', '三', '四', '五', '六', '七', '八']
// A smaller numbered rank is higher. Star is independent and never represented as level 9.
export const regularPlayerLevels = names.map((name, index) => ({
  value: `${name}级陪玩`, number: index + 1, rank: index + 1, isStar: false,
  label: `${index + 1}级`, badge: assetPath(`/images/levels/level-${index + 1}.svg`),
}))
export const starPlayerLevel = { value: '明星陪玩', number: 'star', rank: 0, isStar: true, label: '明星', badge: assetPath('/images/levels/level-star.svg') }
export const playerLevels = [starPlayerLevel, ...regularPlayerLevels]
export function findPlayerLevel(value) {
  const key = String(value ?? '').trim()
  if (['star', '明星', '明星级', '明星级陪玩', '明星陪玩'].includes(key.toLowerCase())) return starPlayerLevel
  return regularPlayerLevels.find(level => level.value === key || String(level.number) === key || `LV${level.number}` === key.toUpperCase() || `LV.${level.number}` === key.toUpperCase() || `${level.number}级` === key)
}
export function getPlayerLevel(value) { return findPlayerLevel(value) || regularPlayerLevels[7] }
export function getPlayerLevelBadge(value, gender) {
  const level = getPlayerLevel(value)
  return gender === 'male' || gender === 'female'
    ? assetPath(`/images/levels/${gender}/level-${level.number}.svg`)
    : level.badge
}
