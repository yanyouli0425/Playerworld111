// 原模板的示例资料，非平台真实陪玩信息。
export const companions = [
  { name: '小岚', body: '一起轻松组队，快乐开局。', img: 'https://cdn.21st.dev/assets/mirror/55/55cf6231499bcdc496f15ff1d28d4170ac9b99e9279495caa44fca70886d8b2e.jpg' },
  { name: '阿野', body: '边聊边玩，享受游戏时光。', img: 'https://cdn.21st.dev/assets/mirror/f0/f07b84f12ef125cbb837a7bd64da401992f5f62bd55fee10d01cd3dcc8abae80.jpg' },
  { name: '星河', body: '默契配合，一起探索地图。', img: 'https://cdn.21st.dev/assets/mirror/7c/7c0d2aa99715b15c218385f5679347782843c02f939d8eee6f9cb1cad6ba6ed0.jpg' },
  { name: '小满', body: '轻松开黑，分享游戏乐趣。', img: 'https://cdn.21st.dev/assets/mirror/f8/f8f2ddc445b6b2318430260bdebb665c9415865827230565aa42f57c9c794baf.jpg' },
  { name: '阿澈', body: '一起组队，记录精彩瞬间。', img: 'https://cdn.21st.dev/assets/mirror/ae/ae1d49872fdd6f8d9aa933f6ca8bce8cb1ba7e87dfb9d2926661184cb7bfe26d.jpg' },
  { name: '小舟', body: '自在交流，享受每一局。', img: 'https://cdn.21st.dev/assets/mirror/9a/9aac54d62e727561f6958213b8a3649230a3bba61ba5ddf63c69d3c6e4aecb0a.jpg' },
  { name: '清风', body: '一起出发，探索更多玩法。', img: 'https://cdn.21st.dev/assets/mirror/e5/e55f3cdab57eb4084f7006cfe9f7f047e638e1b257a53498aaed14b83087152a.jpg' },
  { name: '阿言', body: '组队同行，慢慢找到默契。', img: 'https://cdn.21st.dev/assets/mirror/03/03410c155320ba33ecb8d798807c6c9610f33b2b2acdd4ed961a68185806df79.jpg' },
  { name: '小北', body: '轻松陪玩，一起畅快游戏。', img: 'https://cdn.21st.dev/assets/mirror/b5/b58616f0d669595c9a42d60a0b9803364c9859f1c3db93a5e3dc408b603e03e8.jpg' },
].map((person, index) => ({
  ...person,
  userId: String(100201 + index * 17),
  gender: ['female', 'female', 'male', 'female', 'male', 'male', 'male', 'female', 'male'][index],
  shop: ['星序电竞', '同行电竞', '云间电竞'][index % 3],
  level: `LV${index % 8 + 1}`,
  schedule: index % 2 ? ['10:00 — 14:00', '18:00 — 22:00'] : ['14:00 — 18:00', '20:00 — 24:00'],
}))

// 独立的虚拟明星展陈资料，仅供欣赏，不作为订单响应候选。
export const featuredCompanions = [
  '星烁', '逐光', '北辰', '初晴', '凌云', '流火', '听澜', '暮雪', '长风',
].map((name, index) => ({
  ...companions[index],
  name,
  userId: String(900801 + index),
  shop: 'ABC 明星馆',
  level: 'LV8',
  body: ['每一次配合，都值得喝彩。', '和热爱一起，奔赴下一场精彩。', '默契在场，精彩开局。'][index % 3],
}))
