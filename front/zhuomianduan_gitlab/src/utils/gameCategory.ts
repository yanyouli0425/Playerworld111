/** 游戏分类弹窗 / 入驻等场景共用 */

export type GamePickerRow = { id: string | number; name?: string; icon?: string }

export type GamePickerCategoryTab = { id?: string | number; name: string; children: GamePickerRow[] }

export function flattenGamesFromTree(list: any[]): GamePickerRow[] {
  const map = new Map<string, GamePickerRow>()
  for (const cat of list) {
    const children = Array.isArray(cat?.children) ? cat.children : []
    for (const g of children) {
      if (g?.id == null) continue
      const key = String(g.id)
      if (!map.has(key)) map.set(key, { id: g.id, name: g.name, icon: g.icon })
    }
  }
  return [...map.values()]
}

/** 将 getGameList 返回的 list 规范为左侧分类 + 右侧游戏（无「全部」时自动插入汇总 Tab） */
export function normalizeGameCategories(rawList: any[]): GamePickerCategoryTab[] {
  if (!rawList?.length) return []
  const hasChildren = rawList.some((x: any) => Array.isArray(x?.children) && x.children.length > 0)
  if (!hasChildren) {
    const games = rawList.map((g: any) => ({ id: g.id, name: g.name, icon: g.icon }))
    return [{ id: '__all__', name: '全部', children: games }]
  }
  const hasAllTab = rawList.some((x: any) => String(x?.name || '').trim() === '全部')
  const mapCat = (cat: any): GamePickerCategoryTab => ({
    id: cat.id,
    name: String(cat.name || ''),
    children: (cat.children || []).map((g: any) => ({ id: g.id, name: g.name, icon: g.icon }))
  })
  if (hasAllTab) return rawList.map(mapCat)
  const flat = flattenGamesFromTree(rawList)
  return [{ id: '__all__', name: '全部', children: flat }, ...rawList.map(mapCat)]
}
