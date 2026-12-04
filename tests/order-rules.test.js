import assert from 'node:assert/strict'
import test from 'node:test'
import { companions } from '../src/data/companions.js'
import { DEMO_RESPONSE_LIMIT, MAX_ORDER_HOURS, missingOrderFields } from '../src/data/orderRules.js'
import { playerLevels } from '../src/data/playerLevels.js'

const validOrder = { game: '三角洲行动', playerLevel: '一级陪玩', gameInfo: 'player-123', people: 1, hours: 1 }

test('演示人数上限不超过可响应人数，合法人数和时长均可下单', () => {
  assert.equal(DEMO_RESPONSE_LIMIT, 5)
  assert.ok(DEMO_RESPONSE_LIMIT <= companions.length)
  for (let people = 1; people <= DEMO_RESPONSE_LIMIT; people++) {
    for (const hours of [1, 2, MAX_ORDER_HOURS]) {
      assert.deepEqual(missingOrderFields({ ...validOrder, people, hours }), [])
    }
  }
})

test('超过模拟响应上限的需求不能进入付款流程', () => {
  for (const people of [0, -1, 1.5, DEMO_RESPONSE_LIMIT + 1, Infinity, NaN, '1']) {
    assert.ok(missingOrderFields({ ...validOrder, people }).some(message => message.includes('陪玩人数')))
  }
})

test('必填项、八个等级及服务时长边界均被校验', () => {
  assert.equal(missingOrderFields({ ...validOrder, game: '', playerLevel: '', gameInfo: '   ' }).length, 3)
  assert.ok(missingOrderFields({ ...validOrder, gameInfo: undefined }).includes('填写游戏 ID / 组队码'))
  for (const level of playerLevels) assert.deepEqual(missingOrderFields({ ...validOrder, playerLevel: level.value }), [])
  assert.ok(missingOrderFields({ ...validOrder, playerLevel: '九级陪玩' }).length)
  for (const hours of [0, -1, 1.5, MAX_ORDER_HOURS + 1, Infinity, NaN, '1']) {
    assert.ok(missingOrderFields({ ...validOrder, hours }).some(message => message.includes('服务时长')))
  }
})
