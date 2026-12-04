import assert from 'node:assert/strict'
import test from 'node:test'
import { assetPath } from '../src/data/assetPaths.js'

test('本地根路径和GitHub Pages子目录下的图片、徽章均使用部署前缀', () => {
  assert.equal(assetPath('/images/experience.png'), '/images/experience.png')
  assert.equal(assetPath('/images/experience.png', '/Playerworld111/'), '/Playerworld111/images/experience.png')
  assert.equal(assetPath('images/levels/level-8.svg', '/Playerworld111'), '/Playerworld111/images/levels/level-8.svg')
  assert.equal(assetPath('/images/games/delta.jpg', './'), './images/games/delta.jpg')
})

test('部署路径处理保留外部头像地址和内联资源', () => {
  for (const path of ['https://cdn.example.com/avatar.jpg', '//cdn.example.com/avatar.jpg', 'data:image/svg+xml,test', 'blob:https://example.com/id', '#icon']) {
    assert.equal(assetPath(path, '/Playerworld111/'), path)
  }
})
