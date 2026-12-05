import { assetPath } from './assetPaths.js'

const names = ['一', '二', '三', '四', '五', '六', '七', '八']
export const playerLevels = names.map((name, index) => ({
  value: `${name}级陪玩`, number: index + 1, badge: assetPath(`/images/levels/level-${index + 1}.svg`),
}))
export function getPlayerLevel(value) {
  return playerLevels.find(level => level.value === value || String(level.number) === String(value) || `LV${level.number}` === value) || playerLevels[0]
}

// Badge silhouettes and level numbers are shared; only the gender palette changes.
export function getPlayerLevelBadge(value, gender) {
  const level = getPlayerLevel(value)
  return gender === 'male' || gender === 'female'
    ? assetPath(`/images/levels/${gender}/level-${level.number}.svg`)
    : level.badge
}
