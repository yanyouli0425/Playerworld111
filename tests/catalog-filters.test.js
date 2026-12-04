import assert from 'node:assert/strict'
import { existsSync } from 'node:fs'
import test from 'node:test'
import { featuredGameIds, specialOrderGames, shopTierOptions } from '../src/data/games.js'
import { playerLevels } from '../src/data/playerLevels.js'
import { HOURLY_RATE } from '../src/data/pricing.js'
import { matchesPriceBounds, parsePriceBounds, pricePresets } from '../src/data/priceFilters.js'
import { getShopCompanions, filterShopCompanions } from '../src/data/shopCompanions.js'
import { shopMenuCategories, shopMenuItems } from '../src/data/shopMenu.js'
import { specialOrders } from '../src/data/specialOrders.js'

test('价格区间支持空边界、零和包含边界的整数筛选', () => {
  assert.deepEqual(parsePriceBounds('', ''), { min: null, max: null })
  assert.deepEqual(parsePriceBounds('0', '50'), { min: 0, max: 50 })
  assert.ok(matchesPriceBounds(0, parsePriceBounds(0, 50)))
  assert.ok(matchesPriceBounds(50, parsePriceBounds(0, 50)))
  assert.ok(!matchesPriceBounds(51, parsePriceBounds(0, 50)))
  assert.ok(matchesPriceBounds(10000, parsePriceBounds(101, '')))
  assert.ok(matchesPriceBounds(0, parsePriceBounds('', 0)))
  for (const preset of pricePresets) {
    const bounds = parsePriceBounds(preset.min, preset.max)
    assert.ok(matchesPriceBounds(preset.min, bounds) && matchesPriceBounds(preset.max, bounds))
  }
})

test('负数、小数、倒置及非有限价格区间会被拒绝', () => {
  for (const bounds of [[-1, 50], [0.5, 50], ['bad', 50], [100, 50], [0, Infinity], [NaN, 50], [0, Number.MAX_SAFE_INTEGER + 1]]) {
    assert.throws(() => parsePriceBounds(...bounds))
  }
})

test('20款游戏、五档店铺与八级徽章的数据和本地素材完整', () => {
  assert.equal(specialOrderGames.length, 20)
  assert.equal(new Set(specialOrderGames.map(game => game.id)).size, 20)
  assert.equal(shopTierOptions.length, 5)
  assert.equal(playerLevels.length, 8)
  assert.ok(!shopTierOptions.includes('中高端店铺'))
  for (const game of specialOrderGames) assert.ok(existsSync(new URL(`../public${game.icon}`, import.meta.url)), game.icon)
  for (const level of playerLevels) assert.ok(existsSync(new URL(`../public${level.badge}`, import.meta.url)), level.badge)
  for (const id of featuredGameIds) assert.ok(specialOrderGames.some(game => game.id === id))
})

test('特色套餐人数、时长和总价一致，店铺菜单没有已删除的推荐分区', () => {
  assert.equal(specialOrders.length, specialOrderGames.length * 6)
  for (const service of specialOrders) {
    assert.equal(service.price, HOURLY_RATE * service.people * service.hours)
    assert.ok(Number.isInteger(service.price) && service.price > 0)
    assert.ok(shopTierOptions.includes(service.shopTier))
  }
  assert.ok(!shopMenuCategories.some(group => group.id === 'recommend'))
  assert.ok(!shopMenuItems.some(item => item.category === 'recommend'))
  for (const item of shopMenuItems) {
    assert.ok(shopMenuCategories.some(group => group.id === item.category))
    assert.equal(item.variants[0].price, item.price)
    assert.ok(item.variants.every(variant => Number.isInteger(variant.price) && variant.price > 0))
    for (const variant of item.variants) assert.equal(variant.price, HOURLY_RATE * variant.people * variant.hours)
  }
  for (const category of ['experience', 'escort', 'fun']) assert.ok(shopMenuItems.find(item => item.category === category && item.configurable))
})

test('多人套餐每位加时一小时，不能只收取一人的加时费', () => {
  const pair = shopMenuItems.find(item => item.title === '主题挑战双人单')
  const extended = pair.variants.find(variant => variant.id === 'extended')
  assert.equal(pair.price, 60)
  assert.equal(extended.people, 2)
  assert.equal(extended.hours, 2)
  assert.equal(extended.price, 120)
  for (const item of shopMenuItems) {
    assert.equal(item.variants.find(variant => variant.id === 'extended').price - item.price, item.people * HOURLY_RATE)
  }
})

test('店内陪玩等级和游戏可交叉筛选，搜索昵称及UID不混入其他人', () => {
  for (const shop of ['星序电竞', '同行电竞', '云间电竞', '远航电竞', '启程电竞', '寻光电竞']) {
    for (const game of specialOrderGames) {
      const players = getShopCompanions(shop, game.id)
      assert.equal(new Set(players.map(player => player.userId)).size, players.length)
      assert.ok(players.every(player => player.shop === shop && player.games.includes(game.id)))
      assert.deepEqual(filterShopCompanions(players), players)
      for (const level of playerLevels) {
        assert.ok(filterShopCompanions(players, { level: level.number }).length)
        for (const gameId of new Set(players.flatMap(player => player.games))) {
          assert.deepEqual(filterShopCompanions(players, { level: level.number, gameId }), players.filter(player => player.level === level.number && player.games.includes(gameId)))
        }
      }
      assert.deepEqual(filterShopCompanions(players, { keyword: ` ${players[0].userId} ` }), [players[0]])
      assert.ok(filterShopCompanions(players, { keyword: players[0].name }).some(player => player.id === players[0].id))
      assert.deepEqual(filterShopCompanions(players, { keyword: '不存在的昵称-xyz' }), [])
      const aliases = filterShopCompanions(players, { keyword: 'VALORANT' })
      assert.ok(aliases.length && aliases.every(player => player.games.includes('valorant')))
    }
  }
})
