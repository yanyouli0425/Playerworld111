<script setup>
import { computed, nextTick, ref } from 'vue'
import { specialOrderGames } from '../data/games.js'
import { getPlayerLevel, playerLevels } from '../data/playerLevels.js'
import { filterShopCompanions, getShopCompanions } from '../data/shopCompanions.js'

const props = defineProps({
  shopName: { type: String, required: true },
  gameId: { type: String, default: 'delta' },
  keyword: { type: String, default: '' },
})
const emit = defineEmits(['clear-search'])
const dimension = ref('level'), selectedLevel = ref(0), selectedGame = ref('')
const detail = ref(null), selectedPlayer = ref(null)
let detailTrigger
const players = computed(() => getShopCompanions(props.shopName, props.gameId))
const games = computed(() => specialOrderGames.filter(game => players.value.some(player => player.games.includes(game.id))))
const visiblePlayers = computed(() => filterShopCompanions(players.value, { level: selectedLevel.value, gameId: selectedGame.value, keyword: props.keyword }))
const selectedGameName = computed(() => specialOrderGames.find(game => game.id === selectedGame.value)?.name)
const filtered = computed(() => Boolean(selectedLevel.value || selectedGame.value || props.keyword.trim()))
const nameOfGame = id => specialOrderGames.find(game => game.id === id)?.name || id
const iconOfGame = id => specialOrderGames.find(game => game.id === id)?.icon

function resetFilters() { selectedLevel.value = 0; selectedGame.value = ''; emit('clear-search') }
async function showPlayer(player, event) {
  selectedPlayer.value = player
  detailTrigger = event.currentTarget
  await nextTick()
  detail.value.showModal()
}
function closeDetail() { detail.value?.close() }
function afterClose() {
  selectedPlayer.value = null
  if (detailTrigger?.isConnected) detailTrigger.focus({ preventScroll: true })
}
function closeOnBackdrop(event) {
  if (event.target !== detail.value) return
  const box = detail.value.getBoundingClientRect()
  if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) closeDetail()
}
</script>

<template>
  <section class="shop-companions" aria-label="店内陪玩列表">
    <aside class="companion-filter-nav" aria-label="陪玩分类筛选">
      <button type="button" class="filter-all" :class="{ selected: !filtered }" :aria-pressed="!filtered" @click="resetFilters">全部陪玩</button>
      <div class="filter-dimensions" role="group" aria-label="筛选方式">
        <button type="button" :class="{ active: dimension === 'level' }" :aria-pressed="dimension === 'level'" @click="dimension = 'level'">陪玩等级<span v-if="selectedLevel" class="filter-dot" /><span aria-hidden="true">{{ dimension === 'level' ? '⌄' : '›' }}</span></button>
        <button type="button" :class="{ active: dimension === 'game' }" :aria-pressed="dimension === 'game'" @click="dimension = 'game'">服务游戏<span v-if="selectedGame" class="filter-dot" /><span aria-hidden="true">{{ dimension === 'game' ? '⌄' : '›' }}</span></button>
      </div>
      <div v-if="dimension === 'level'" class="filter-options" role="group" aria-label="按陪玩等级筛选">
        <button type="button" :class="{ selected: !selectedLevel }" :aria-pressed="!selectedLevel" @click="selectedLevel = 0">全部等级</button>
        <button v-for="level in playerLevels" :key="level.number" type="button" :class="{ selected: selectedLevel === level.number }" :aria-pressed="selectedLevel === level.number" @click="selectedLevel = level.number"><img :src="level.badge" alt="" />{{ level.value.replace('陪玩', '') }}</button>
      </div>
      <div v-else class="filter-options game-options" role="group" aria-label="按服务游戏筛选">
        <button type="button" :class="{ selected: !selectedGame }" :aria-pressed="!selectedGame" @click="selectedGame = ''">全部游戏</button>
        <button v-for="game in games" :key="game.id" type="button" :class="{ selected: selectedGame === game.id }" :aria-pressed="selectedGame === game.id" @click="selectedGame = game.id">{{ game.shortName || game.name }}</button>
      </div>
    </aside>

    <div class="shop-companion-content">
      <header class="companion-list-heading"><h2>{{ filtered ? '筛选结果' : '店内陪玩' }}</h2><span aria-live="polite">{{ visiblePlayers.length }} 位陪玩</span></header>
      <div v-if="filtered" class="companion-filter-chips" aria-label="已选筛选条件">
        <button v-if="selectedLevel" type="button" :aria-label="`取消${getPlayerLevel(selectedLevel).value}筛选`" @click="selectedLevel = 0">{{ getPlayerLevel(selectedLevel).value }}<span aria-hidden="true">×</span></button>
        <button v-if="selectedGame" type="button" :aria-label="`取消${selectedGameName}筛选`" @click="selectedGame = ''">{{ selectedGameName }}<span aria-hidden="true">×</span></button>
        <button v-if="keyword.trim()" type="button" aria-label="清除陪玩搜索" @click="emit('clear-search')">{{ keyword.trim() }}<span aria-hidden="true">×</span></button>
        <button type="button" class="clear-filters" @click="resetFilters">重置</button>
      </div>
      <button v-for="player in visiblePlayers" :key="player.id" type="button" class="shop-companion-card" :aria-label="`查看${player.name}的陪玩资料`" @click="showPlayer(player, $event)">
        <span class="companion-portrait"><img :src="player.img" :alt="player.name" loading="lazy" /><small :class="{ available: player.available }">{{ player.available ? '可接单' : '可预约' }}</small></span>
        <span class="companion-card-info">
          <span class="companion-card-name"><strong>{{ player.name }}</strong><span class="player-gender" :class="player.gender" role="img" :aria-label="player.gender === 'female' ? '女' : '男'">{{ player.gender === 'female' ? '♀' : '♂' }}</span><img :src="getPlayerLevel(player.level).badge" :alt="getPlayerLevel(player.level).value" /></span>
          <span class="companion-card-shop">@{{ shopName }}</span>
          <span class="companion-game-tags"><span v-for="id in player.games" :key="id">{{ nameOfGame(id) }}</span></span>
          <span class="companion-card-intro">{{ player.body }}</span>
          <span class="companion-card-bottom"><strong><small>¥</small>{{ player.rate }}<span>/ 小时</span></strong><span class="profile-link">查看资料<span aria-hidden="true">›</span></span></span>
        </span>
      </button>
      <div v-if="!visiblePlayers.length" class="companion-empty" role="status"><strong>暂时没有符合条件的陪玩</strong><p>试试其他等级、游戏或关键词</p><button type="button" @click="resetFilters">查看全部陪玩</button></div>
      <p class="companion-list-note">陪玩资料与接待状态为演示内容</p>
    </div>

    <dialog ref="detail" class="companion-detail" aria-labelledby="companion-detail-name" @click="closeOnBackdrop" @close="afterClose" @cancel.prevent="closeDetail" @keydown.esc.stop.prevent="closeDetail">
      <template v-if="selectedPlayer">
        <header><span>陪玩资料</span><button type="button" autofocus aria-label="关闭陪玩资料" @click="closeDetail">×</button></header>
        <div class="companion-profile-scroll">
          <div class="companion-profile-identity"><img :src="selectedPlayer.img" :alt="selectedPlayer.name" /><div><h2 id="companion-detail-name">{{ selectedPlayer.name }}<span class="player-gender" :class="selectedPlayer.gender" role="img" :aria-label="selectedPlayer.gender === 'female' ? '女' : '男'">{{ selectedPlayer.gender === 'female' ? '♀' : '♂' }}</span></h2><p>@{{ shopName }}</p><small>UID {{ selectedPlayer.userId }}</small></div><img class="profile-rank" :src="getPlayerLevel(selectedPlayer.level).badge" :alt="getPlayerLevel(selectedPlayer.level).value" /></div>
          <div class="companion-profile-facts"><span><strong>{{ getPlayerLevel(selectedPlayer.level).value }}</strong>陪玩等级</span><span><strong>{{ selectedPlayer.available ? '可接单' : '可预约' }}</strong>接待状态</span><span><strong class="profile-rate">¥{{ selectedPlayer.rate }}</strong>每小时</span></div>
          <p class="companion-profile-intro">{{ selectedPlayer.body }}</p>
          <div class="companion-traits"><span v-for="tag in selectedPlayer.tags" :key="tag">{{ tag }}</span></div>
          <h3>可服务游戏</h3><div class="companion-profile-games"><div v-for="id in selectedPlayer.games" :key="id"><img :src="iconOfGame(id)" alt="" /><span>{{ nameOfGame(id) }}</span></div></div>
          <h3>接待时段</h3><p class="companion-schedule" v-for="time in selectedPlayer.schedule" :key="time">{{ time }}</p>
          <p class="companion-profile-note">服务前请先沟通游戏 ID、玩法与时间。</p>
          <button type="button" class="profile-return" @click="closeDetail">返回陪玩列表</button>
        </div>
      </template>
    </dialog>
  </section>
</template>

<style scoped>
.shop-companions { display:grid; grid-template-columns:82px minmax(0,1fr); align-items:start; min-height:calc(100dvh - var(--shop-header-height) - 53px); }
.companion-filter-nav { position:sticky; top:calc(var(--shop-header-height) + 53px); max-height:calc(100dvh - var(--shop-header-height) - 135px); overflow-y:auto; overscroll-behavior:contain; background:#f7f7f7; scrollbar-width:none; }
.companion-filter-nav::-webkit-scrollbar { display:none; }
.companion-filter-nav button { position:relative; display:flex; align-items:center; justify-content:center; gap:3px; width:100%; min-height:43px; border:0; padding:8px 4px; background:transparent; color:#777; font-size:11px; line-height:1.4; }
.companion-filter-nav .filter-all { min-height:52px; font-size:12px; font-weight:600; }
.companion-filter-nav button.selected { color:#262626; font-weight:700; background:#fff; }
.filter-dimensions { border-block:1px solid #ededed; }
.filter-dimensions button.active { color:#252525; font-weight:600; }
.filter-dimensions button>span:last-child { margin-left:2px; color:#999; }
.filter-dot { width:4px; height:4px; flex:none; border-radius:50%; background:#f63e43; }
.filter-options { padding:4px 0; }
.filter-options img { width:19px; height:19px; object-fit:contain; }
.filter-options button.selected::before { content:''; position:absolute; inset:12px auto 12px 0; width:3px; border-radius:0 2px 2px 0; background:#fb343d; }
.game-options button { min-height:47px; font-size:10px; }
.shop-companion-content { min-width:0; padding:16px 12px 20px; }
.companion-list-heading { display:flex; align-items:center; justify-content:space-between; gap:6px; margin-bottom:13px; }
.companion-list-heading h2 { margin:0; color:#252525; font-size:15px; }
.companion-list-heading>span { color:#aaa; font-size:10px; white-space:nowrap; }
.companion-filter-chips { display:flex; flex-wrap:wrap; align-items:center; gap:6px; margin:0 0 12px; }
.companion-filter-chips button { display:flex; align-items:center; gap:5px; max-width:100%; overflow-wrap:anywhere; padding:4px 6px; border:1px solid #f0e1b9; border-radius:6px; background:#fff9e9; color:#8d743c; font-size:9px; }
.companion-filter-chips button>span { font-size:12px; }
.companion-filter-chips .clear-filters { border-color:transparent; background:none; color:#999; }
.shop-companion-card { display:flex; gap:10px; width:100%; padding:0 0 16px; margin-bottom:16px; border:0; border-bottom:1px solid #f2f2f2; background:white; text-align:left; font:inherit; color:#292929; }
.companion-portrait { position:relative; flex:none; display:block; width:76px; height:100px; overflow:hidden; border-radius:10px; background:#eef0f4; }
.companion-portrait>img { width:100%; height:100%; object-fit:cover; }
.companion-portrait small { position:absolute; inset:auto 0 0; padding:4px 2px; text-align:center; color:white; background:#685c56bd; font-size:9px; }
.companion-portrait small.available { background:#35755dcc; }
.companion-card-info { display:block; flex:1; min-width:0; }
.companion-card-name { display:flex; align-items:center; gap:5px; margin-bottom:4px; }
.companion-card-name strong { overflow:hidden; white-space:nowrap; text-overflow:ellipsis; font-size:16px; }
.player-gender { flex:none; font-size:16px; font-weight:400; line-height:1; }
.player-gender.female { color:#d89bb4; }.player-gender.male { color:#87afd1; }
.companion-card-name>img { margin-left:auto; width:24px; height:24px; object-fit:contain; }
.companion-card-shop { display:block; color:#999; font-size:10px; }
.companion-game-tags { display:flex; flex-wrap:wrap; gap:4px; margin:7px 0; }
.companion-game-tags>span { padding:3px 4px; border-radius:4px; background:#f4f5f8; color:#7e8796; font-size:8px; }
.companion-card-intro { display:block; overflow:hidden; white-space:nowrap; text-overflow:ellipsis; color:#aaa; font-size:10px; }
.companion-card-bottom { display:flex; justify-content:space-between; align-items:baseline; gap:4px; margin-top:9px; }
.companion-card-bottom>strong { color:#fa3538; font-size:22px; letter-spacing:-.03em; white-space:nowrap; }
.companion-card-bottom>strong small { margin-right:1px; font-size:12px; }.companion-card-bottom>strong>span { margin-left:4px; color:#aaa; font-size:9px; font-weight:400; letter-spacing:0; }
.profile-link { color:#9c9c9c; font-size:9px; white-space:nowrap; }.profile-link>span { margin-left:3px; font-size:14px; }
.companion-empty { padding:30px 0; text-align:center; }.companion-empty strong { color:#777; font-size:12px; }.companion-empty p { color:#aaa; font-size:10px; }.companion-empty button { margin-top:8px; padding:8px 14px; border:0; border-radius:18px; background:#ffdf3b; color:#514622; font-size:11px; }
.companion-list-note { margin:15px 0; text-align:center; color:#bbb; font-size:9px; }
.companion-detail { width:min(calc(100% - 24px),440px); max-width:none; max-height:85dvh; padding:0; border:0; border-radius:21px; color:#292929; background:#fff; box-shadow:0 20px 70px #0003; }
.companion-detail::backdrop { background:#0006; }.companion-detail[open] { display:flex; flex-direction:column; }
.companion-detail>header { display:flex; align-items:center; justify-content:space-between; flex:none; padding:16px 18px; font-size:14px; font-weight:600; }
.companion-detail>header button { width:27px; height:27px; padding:0; border:0; border-radius:50%; color:#999; background:#f3f3f3; font-size:22px; }
.companion-profile-scroll { overflow-y:auto; padding:0 20px 20px; overscroll-behavior:contain; }
.companion-profile-identity { display:flex; align-items:center; gap:12px; padding:5px 0 18px; }
.companion-profile-identity>img:first-child { width:70px; height:78px; border-radius:12px; object-fit:cover; }
.companion-profile-identity>div { flex:1; min-width:0; }.companion-profile-identity h2 { display:flex; align-items:center; gap:7px; margin:0; font-size:22px; }
.companion-profile-identity p { margin:7px 0; color:#888; font-size:12px; }.companion-profile-identity small { color:#aaa; font-size:10px; }.companion-profile-identity>.profile-rank { width:37px; height:37px; object-fit:contain; }
.companion-profile-facts { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); padding:14px 0; border-block:1px solid #f1f1f1; }
.companion-profile-facts>span { color:#aaa; font-size:10px; text-align:center; }.companion-profile-facts>span+span { border-left:1px solid #f1f1f1; }.companion-profile-facts strong { display:block; margin-bottom:7px; color:#333; font-size:14px; }.companion-profile-facts .profile-rate { color:#f3393c; }
.companion-profile-intro { margin:18px 0 12px; color:#777; font-size:12px; line-height:1.7; }.companion-traits { display:flex; flex-wrap:wrap; gap:6px; }.companion-traits span { padding:4px 7px; border-radius:5px; background:#fff8e5; color:#9b834d; font-size:10px; }
.companion-profile-scroll h3 { margin:23px 0 13px; font-size:14px; }.companion-profile-games { display:flex; flex-wrap:wrap; gap:12px; }.companion-profile-games>div { display:flex; align-items:center; gap:6px; color:#777; font-size:11px; }.companion-profile-games img { width:29px; height:29px; border-radius:7px; object-fit:cover; }
.companion-schedule { margin:8px 0; color:#888; font-size:12px; }.companion-profile-note { margin:23px 0 13px; color:#aaa; font-size:10px; line-height:1.6; }.profile-return { width:100%; min-height:42px; border:0; border-radius:22px; background:#ffdf3b; color:#514622; font-weight:600; font-size:13px; }
button:focus-visible { outline:2px solid #edbd36; outline-offset:2px; }
@media(max-width:360px) { .shop-companions { grid-template-columns:70px minmax(0,1fr); }.shop-companion-content { padding:14px 9px 18px; }.companion-portrait { width:62px; height:88px; }.shop-companion-card { gap:7px; }.companion-card-name strong { font-size:14px; }.companion-card-name>img { width:20px; height:20px; }.companion-card-bottom>strong { font-size:19px; }.profile-link { font-size:8px; }.companion-game-tags>span { font-size:7px; }.companion-card-bottom>strong>span { font-size:8px; margin-left:2px; } }
</style>
