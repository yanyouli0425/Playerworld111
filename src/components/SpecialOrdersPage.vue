<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { specialOrders } from '../data/specialOrders.js'
import { featuredGameIds, gameGroups, specialOrderGames, shopTierOptions } from '../data/games.js'
import { matchesPriceBounds, parsePriceBounds, pricePresets } from '../data/priceFilters.js'

const emit = defineEmits(['back', 'open-shop'])
const category = ref('all'), game = ref('delta'), shopTier = ref('all')
const sort = ref('recommended'), query = ref('')
const failedIcons = ref(new Set())
const allGamesDialog = ref(null), allGamesButton = ref(null), allGamesOpen = ref(false)
const gameSearch = ref(''), gameGroup = ref('all')
const priceBounds = ref({ min: null, max: null })
const priceOpen = ref(false), pricePicker = ref(null), priceButton = ref(null)
const draftMin = ref(''), draftMax = ref(''), priceError = ref('')
const selectedService = ref(null), detailsDialog = ref(null)
let detailTrigger

const selectedGame = computed(() => specialOrderGames.find(item => item.id === game.value) || specialOrderGames[0])
const primaryGames = computed(() => {
  const first = featuredGameIds.map(id => specialOrderGames.find(item => item.id === id))
  return first.some(item => item.id === game.value) ? first : [...first.slice(0, 8), selectedGame.value]
})
const catalogGames = computed(() => {
  const keyword = gameSearch.value.trim().toLocaleLowerCase()
  return specialOrderGames.filter(item => (gameGroup.value === 'all' || item.group === gameGroup.value) &&
    (!keyword || [item.name, item.shortName || '', ...(item.aliases || [])].join(' ').toLocaleLowerCase().includes(keyword)))
})
const orderTypes = computed(() => [{ id: 'all', label: '全部' }, ...selectedGame.value.orderTypes])
const hasPriceBounds = computed(() => priceBounds.value.min !== null || priceBounds.value.max !== null)
const priceLabel = computed(() => {
  const { min, max } = priceBounds.value
  if (min === null && max === null) return '价格区间'
  if (min === null || min === 0) return max === null ? '不限价格' : `¥${max}以内`
  return max === null ? `¥${min}起` : `¥${min}–${max}`
})
const visibleServices = computed(() => {
  const keyword = query.value.trim().toLocaleLowerCase()
  const result = specialOrders.filter(service =>
    (category.value === 'all' || service.category === category.value) && service.gameId === game.value &&
    (shopTier.value === 'all' || service.shopTier === shopTier.value) && matchesPriceBounds(service.price, priceBounds.value) &&
    (!keyword || [service.title, service.game, ...service.gameAliases, service.shop, service.shopTier, ...service.tags].join(' ').toLocaleLowerCase().includes(keyword)),
  )
  if (sort.value === 'price-low') result.sort((a, b) => a.price - b.price)
  if (sort.value === 'price-high') result.sort((a, b) => b.price - a.price)
  return result
})
const listTitle = computed(() => category.value === 'all' ? '精选服务' : orderTypes.value.find(item => item.id === category.value)?.label)
const hasFilters = computed(() => category.value !== 'all' || shopTier.value !== 'all' || hasPriceBounds.value || sort.value !== 'recommended' || query.value.trim())

function resetFilters() { category.value = 'all'; shopTier.value = 'all'; priceBounds.value = { min: null, max: null }; query.value = ''; sort.value = 'recommended'; closePricePicker() }
async function openAllGames() { gameSearch.value = ''; gameGroup.value = 'all'; allGamesOpen.value = true; await nextTick(); allGamesDialog.value.showModal() }
function closeAllGames() { allGamesDialog.value?.close() }
function afterAllGamesClose() { allGamesOpen.value = false; allGamesButton.value?.focus({ preventScroll: true }) }
function selectGame(id, close = false) { game.value = id; category.value = 'all'; if (close) closeAllGames() }
function togglePricePicker() {
  if (priceOpen.value) { closePricePicker(); return }
  draftMin.value = priceBounds.value.min ?? ''; draftMax.value = priceBounds.value.max ?? ''; priceError.value = ''; priceOpen.value = true
}
function closePricePicker(restore = false) { priceOpen.value = false; priceError.value = ''; if (restore) priceButton.value?.focus({ preventScroll: true }) }
function choosePricePreset(preset) { draftMin.value = preset.min; draftMax.value = preset.max; priceError.value = '' }
function applyPrice() {
  try { priceBounds.value = parsePriceBounds(draftMin.value, draftMax.value); closePricePicker(true) }
  catch (error) { priceError.value = error.message }
}
function closePriceOutside(event) { if (priceOpen.value && !pricePicker.value?.contains(event.target)) closePricePicker() }
function handlePageEscape(event) { if (priceOpen.value) { event.stopPropagation(); event.preventDefault(); closePricePicker(true) } }
onMounted(() => document.addEventListener('pointerdown', closePriceOutside))
onBeforeUnmount(() => document.removeEventListener('pointerdown', closePriceOutside))
async function openDetails(service, event) { selectedService.value = service; detailTrigger = event.currentTarget; await nextTick(); detailsDialog.value.showModal() }
function closeDetails() { detailsDialog.value?.close() }
function restoreFocus() { selectedService.value = null; detailTrigger?.focus({ preventScroll: true }) }
function closeOnBackdrop(event, dialog, close) {
  if (event.target !== dialog) return
  const rect = dialog.getBoundingClientRect()
  if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) close()
}
function enterShop() {
  const service = selectedService.value
  if (!service) return
  closeDetails()
  emit('open-shop', { shopName: service.shop, tier: service.shopTier, gameId: service.gameId, category: service.category })
}
</script>

<template>
  <div class="special-orders-page" @keydown.esc="handlePageEscape">
    <header class="special-header">
      <button type="button" class="round-button" aria-label="返回首页" @click="$emit('back')"><svg aria-hidden="true"><use href="#back" /></svg></button>
      <h1>特色订单</h1><span class="special-brand">ABC</span>
    </header>

    <section class="game-categories" aria-label="选择游戏">
      <div class="primary-games" role="group" aria-label="常用游戏">
        <button v-for="item in primaryGames" :key="item.id" type="button" class="game-category-button" :class="{ selected: game === item.id }" :aria-label="item.name" :aria-pressed="game === item.id" @click="selectGame(item.id)">
          <span class="game-category-icon" :style="{ '--game-color': item.color }"><img v-if="!failedIcons.has(item.id)" :src="item.icon" alt="" @error="failedIcons = new Set([...failedIcons, item.id])" /><span v-else>{{ item.name[0] }}</span></span><span class="game-category-name">{{ item.shortName || item.name }}</span>
        </button>
        <button ref="allGamesButton" type="button" class="game-category-button all-games-button" aria-haspopup="dialog" :aria-expanded="allGamesOpen" aria-controls="all-games-dialog" @click="openAllGames"><span class="all-games-icon" aria-hidden="true"><i /><i /><i /><i /></span><span class="game-category-name">全部</span></button>
      </div>
    </section>

    <div class="service-type-tags" role="group" :aria-label="`${selectedGame.name}订单类型`">
      <button v-for="item in orderTypes" :key="item.id" type="button" :class="{ selected: category === item.id }" :aria-pressed="category === item.id" @click="category = item.id">{{ item.label }}</button>
    </div>

    <label class="special-search"><svg aria-hidden="true"><use href="#search" /></svg><input v-model="query" type="search" placeholder="搜索玩法、服务或店铺" aria-label="搜索特色服务" /></label>
    <div class="special-filters">
      <label><span class="visually-hidden">店铺档次</span><select v-model="shopTier" :class="{ active: shopTier !== 'all' }" aria-label="按店铺档次筛选"><option value="all">店铺档次</option><option v-for="item in shopTierOptions" :key="item" :value="item">{{ item }}</option></select></label>
      <div ref="pricePicker" class="price-filter">
        <button ref="priceButton" type="button" class="price-filter-trigger" :class="{ active: hasPriceBounds || priceOpen }" :aria-expanded="priceOpen" aria-controls="price-filter-panel" :title="priceLabel" aria-label="按套餐价格筛选" @click="togglePricePicker"><span>{{ priceLabel }}</span><span class="filter-chevron" aria-hidden="true" /></button>
        <form v-if="priceOpen" id="price-filter-panel" class="price-filter-panel" aria-label="价格区间筛选" @submit.prevent="applyPrice">
          <h2>价格区间</h2>
          <div class="price-inputs"><input v-model="draftMin" type="number" min="0" step="1" inputmode="numeric" placeholder="最低价" aria-label="最低价格" /><span aria-hidden="true">–</span><input v-model="draftMax" type="number" min="0" step="1" inputmode="numeric" placeholder="最高价" aria-label="最高价格" /></div>
          <div class="price-presets"><button v-for="preset in pricePresets" :key="preset.label" type="button" :class="{ selected: Number(draftMin) === preset.min && Number(draftMax) === preset.max && draftMax !== '' }" @click="choosePricePreset(preset)"><strong>{{ preset.label }}</strong><span>{{ preset.caption }}</span></button></div>
          <p v-if="priceError" class="price-error" role="alert">{{ priceError }}</p>
          <div class="price-panel-actions"><button type="button" @click="draftMin = ''; draftMax = ''; priceError = ''">重置</button><button type="submit">确定</button></div>
        </form>
      </div>
      <label><span class="visually-hidden">排序</span><select v-model="sort" :class="{ active: sort !== 'recommended' }" aria-label="特色服务排序"><option value="recommended">综合排序</option><option value="price-low">价格从低到高</option><option value="price-high">价格从高到低</option></select></label>
    </div>

    <section class="special-services" aria-labelledby="special-services-title">
      <div class="services-heading"><h2 id="special-services-title">{{ listTitle }}</h2><div><button v-if="hasFilters" type="button" class="clear-service-filters" @click="resetFilters">重置</button><span role="status" aria-live="polite">{{ visibleServices.length }} 款服务</span></div></div>
      <div v-if="visibleServices.length" class="special-service-grid">
        <button v-for="service in visibleServices" :key="service.id" type="button" class="special-service-card" :aria-label="`${service.title}，套餐价${service.price}元，查看详情`" @click="openDetails(service, $event)">
          <span class="service-cover"><img :src="service.image" :alt="`${service.categoryLabel}示例封面`" loading="lazy" /><span class="service-game">{{ service.game }}</span></span>
          <span class="service-card-body"><strong class="service-name">{{ service.title }}</strong><span class="service-shop-line"><span class="service-shop">@{{ service.shop }}</span><span class="service-shop-tier">{{ service.shopTier }}</span></span><span class="service-tags"><span v-for="tag in service.tags" :key="tag">{{ tag }}</span></span><span class="service-card-footer"><span class="service-card-price"><small>¥</small>{{ service.price }}<span> / 套餐</span></span><span class="service-arrow" aria-hidden="true">↗</span></span><span class="service-spec">{{ service.people }} 位陪玩 · {{ service.hours }} 小时</span></span>
        </button>
      </div>
      <div v-else class="special-empty"><span aria-hidden="true">⌕</span><h3>暂时没有符合条件的服务</h3><p>试试其他分类，或换一个搜索词。</p><button type="button" @click="resetFilters">重置筛选</button></div>
    </section>
    <p class="special-demo-note">商品、店铺及金额均为演示内容。</p>

    <dialog ref="allGamesDialog" id="all-games-dialog" class="all-games-dialog" aria-labelledby="all-games-title" @close="afterAllGamesClose" @cancel.prevent="closeAllGames" @keydown.esc.stop.prevent="closeAllGames" @click="closeOnBackdrop($event, allGamesDialog, closeAllGames)">
      <div v-if="allGamesOpen" class="all-games-layout">
        <header class="all-games-heading"><div><h2 id="all-games-title">全部游戏</h2><span>{{ specialOrderGames.length }} 款游戏</span></div><button type="button" aria-label="关闭全部游戏" autofocus @click="closeAllGames">×</button></header>
        <label class="special-search game-catalog-search"><svg aria-hidden="true"><use href="#search" /></svg><input v-model="gameSearch" type="search" placeholder="搜索游戏" aria-label="搜索全部游戏" /></label>
        <div class="game-group-tags" role="group" aria-label="游戏类型分类"><button v-for="group in gameGroups" :key="group.id" type="button" :class="{ selected: gameGroup === group.id }" :aria-pressed="gameGroup === group.id" @click="gameGroup = group.id">{{ group.label }}</button></div>
        <div class="all-games-scroll"><div class="all-games-grid" role="group" aria-label="游戏选择列表"><button v-for="item in catalogGames" :key="item.id" type="button" class="game-category-button" :class="{ selected: game === item.id }" :aria-label="item.name" :aria-pressed="game === item.id" @click="selectGame(item.id, true)"><span class="game-category-icon" :style="{ '--game-color': item.color }"><img v-if="!failedIcons.has(item.id)" :src="item.icon" alt="" loading="lazy" @error="failedIcons = new Set([...failedIcons, item.id])" /><span v-else>{{ item.name[0] }}</span></span><span class="game-category-name">{{ item.shortName || item.name }}</span></button></div><p v-if="!catalogGames.length" class="catalog-empty" role="status">没有找到相关游戏，试试其他关键词。</p></div>
      </div>
    </dialog>

    <dialog ref="detailsDialog" class="special-service-dialog" aria-labelledby="special-service-detail-title" @close="restoreFocus" @cancel.prevent="closeDetails" @keydown.esc.stop.prevent="closeDetails" @click="closeOnBackdrop($event, detailsDialog, closeDetails)">
      <div v-if="selectedService" class="service-dialog-layout">
        <div class="service-dialog-heading"><span>{{ selectedService.categoryLabel }} · 服务详情</span><button type="button" class="service-dialog-close" aria-label="关闭服务详情" autofocus @click="closeDetails">×</button></div>
        <div class="service-dialog-content">
          <img class="service-detail-cover" :src="selectedService.image" :alt="`${selectedService.categoryLabel}示例封面`" />
          <div class="service-detail-title"><div><h2 id="special-service-detail-title">{{ selectedService.title }}</h2><span class="service-shop">@{{ selectedService.shop }}</span></div><strong><small>¥</small>{{ selectedService.price }}</strong></div>
          <p class="service-detail-description">{{ selectedService.description }}</p>
          <dl class="service-detail-spec"><div><dt>游戏</dt><dd>{{ selectedService.game }}</dd></div><div><dt>服务类型</dt><dd>{{ selectedService.categoryLabel }}</dd></div><div><dt>陪玩人数</dt><dd>{{ selectedService.people }} 位</dd></div><div><dt>服务时长</dt><dd>{{ selectedService.hours }} 小时</dd></div><div><dt>店铺档次</dt><dd>{{ selectedService.shopTier }}</dd></div><div><dt>套餐价格</dt><dd>¥{{ selectedService.price }}</dd></div></dl>
          <h3 class="service-includes-title">服务内容</h3><ul class="service-includes"><li v-for="item in selectedService.includes" :key="item">{{ item }}</li></ul>
          <p class="service-detail-note">演示商品，具体服务内容以双方沟通为准。</p>
        </div>
        <div class="service-dialog-footer"><button type="button" class="continue-browsing" @click="closeDetails">继续挑选</button><button type="button" @click="enterShop">进店点单</button></div>
      </div>
    </dialog>
  </div>
</template>

<style scoped>
.special-orders-page { color:#17233b; padding-bottom:12px; }
.special-header { min-height:66px; display:flex; align-items:center; gap:12px; margin-bottom:14px; }
.special-header h1 { font-size:22px; letter-spacing:-.02em; }
.special-brand { margin-left:auto; font-size:13px; letter-spacing:.16em; font-weight:700; color:#8793ac; }
.game-categories { position:relative; padding:17px 10px 13px; border:1px solid #fff; border-radius:21px; background:#ffffffb3; }
.primary-games { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); min-width:0; gap:17px 5px; }
.game-category-button { display:flex; align-items:center; flex-direction:column; gap:8px; min-width:0; padding:4px 2px; border:0; background:transparent; color:#8792a9; }
.game-category-icon { display:grid; place-items:center; width:48px; height:48px; flex:none; overflow:hidden; border-radius:9px; background:var(--game-color,#e5e9f3); color:#fff; box-shadow:0 3px 8px #25364c0d; }
.game-category-icon img { display:block; width:100%; height:100%; object-fit:cover; }
.game-category-icon img.contain { object-fit:contain; padding:5px; }
.game-category-name { max-width:100%; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:11px; line-height:16px; }
.game-category-button.selected { color:#705aab; font-weight:650; }
.game-category-button.selected .game-category-icon { outline:2px solid #b4a3da; outline-offset:3px; }
.all-games-icon { display:grid; grid-template-columns:repeat(2,18px); grid-template-rows:repeat(2,18px); align-content:center; justify-content:center; gap:6px; width:48px; height:48px; }
.all-games-icon i { display:block; border-radius:5px; background:linear-gradient(135deg,#6bd6ec,#62a8ee); }
.all-games-icon i:nth-child(2) { background:linear-gradient(135deg,#ffd170,#ffab64); }.all-games-icon i:nth-child(3) { background:linear-gradient(135deg,#ffb1a0,#ee7e9a); }.all-games-icon i:nth-child(4) { background:linear-gradient(135deg,#a2d9a1,#64b6a0); }
.all-games-dialog { width:min(calc(100% - 24px),456px); max-width:none; padding:18px; border:1px solid #fff; border-radius:24px; background:#fcfdff; color:#17233b; box-shadow:0 24px 80px #1f304b2e; }
.all-games-dialog::backdrop { background:#1e2d485c; -webkit-backdrop-filter:blur(5px); backdrop-filter:blur(5px); }
.all-games-layout { display:flex; flex-direction:column; max-height:calc(85dvh - 36px); }
.all-games-heading { display:flex; align-items:center; justify-content:space-between; margin-bottom:15px; }
.all-games-heading>div { display:flex; align-items:center; gap:9px; }.all-games-heading h2 { margin:0; font-size:19px; }.all-games-heading span { color:#9ba5b6; font-size:11px; }
.all-games-heading>button { display:grid; place-items:center; width:29px; height:29px; padding:0; border:0; border-radius:50%; color:#96a2b7; background:#eef1f7; font-size:22px; }
.game-catalog-search { flex:none; background:#f1f3f9!important; }
.game-group-tags { display:flex; gap:6px; overflow-x:auto; flex:none; padding:15px 0; scrollbar-width:none; }
.game-group-tags button { flex:none; padding:6px 10px; border:1px solid #e7e9f1; border-radius:16px; color:#939db1; background:transparent; font-size:10px; white-space:nowrap; }
.game-group-tags button.selected { color:#7962aa; background:#efebf9; border-color:#d5caed; }
.all-games-scroll { overflow:auto; min-height:0; padding:5px 2px 8px; overscroll-behavior:contain; scrollbar-width:none; }
.all-games-scroll::-webkit-scrollbar { display:none; }
.all-games-grid { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:17px 5px; }
.catalog-empty { padding:28px 0; color:#99a4b7; font-size:12px; text-align:center; }
.service-type-tags { display:flex; flex-wrap:wrap; align-items:center; gap:7px; margin:17px 1px 14px; }
.service-type-tags button { min-height:32px; padding:5px 13px; border:1px solid #e4e7f0; border-radius:18px; color:#939db1; background:#ffffff9c; font-size:12px; line-height:20px; transition:background .16s,color .16s,border-color .16s; }
.service-type-tags button.selected { border-color:#d5caed; color:#7a63aa; background:#efebf9; font-weight:600; }
.special-search { display:flex; align-items:center; gap:8px; min-height:42px; padding:0 12px; border:1px solid #fff; border-radius:13px; background:#ffffffb8; color:#98a3b7; }
.special-search svg { width:18px; height:18px; flex:none; fill:none; stroke:currentColor; stroke-width:1.7; stroke-linecap:round; }
.special-search input { flex:1; min-width:0; height:40px; padding:0; border:0; outline:0; background:transparent; color:#33425f; font-size:12px; }
.special-search:focus-within { outline:2px solid #b6c7f4; outline-offset:2px; }
.special-search input::placeholder { color:#a1aabc; }
.special-filters { position:relative; z-index:6; display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:8px; margin:12px 1px 20px; }
.special-filters label { display:flex; align-items:center; min-width:0; color:#a0a9ba; font-size:11px; }
.special-filters select { width:100%; min-width:0; border:0; padding:7px 0; background:transparent; color:#8b96ac; font:inherit; font-size:12px; text-overflow:ellipsis; }
.special-filters select.active { color:#7c64a9; font-weight:600; }
.special-filters select:focus-visible { outline:2px solid #719cff; outline-offset:3px; border-radius:4px; }

.price-filter { min-width:0; }
.price-filter-trigger { display:flex; align-items:center; justify-content:space-between; gap:5px; width:100%; min-width:0; padding:7px 0; border:0; background:transparent; color:#8b96ac; font-size:12px; text-align:left; }
.price-filter-trigger>span:first-child { min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.price-filter-trigger.active { color:#7c64a9; font-weight:600; }
.filter-chevron { width:6px; height:6px; border-right:1px solid currentColor; border-bottom:1px solid currentColor; transform:rotate(45deg) translateY(-2px); margin-right:3px; flex:none; }
.price-filter-trigger[aria-expanded="true"] .filter-chevron { transform:rotate(225deg); }
.price-filter-panel { position:absolute; z-index:15; top:calc(100% + 6px); left:0; right:0; padding:18px; border:1px solid #fff; border-radius:20px; background:#fffffff5; box-shadow:0 12px 35px #35426724; -webkit-backdrop-filter:blur(20px); backdrop-filter:blur(20px); }
.price-filter-panel h2 { margin:0 0 19px; color:#242938; font-size:17px; font-weight:650; }
.price-inputs { display:grid; grid-template-columns:minmax(0,1fr) auto minmax(0,1fr); align-items:center; gap:10px; color:#a9adba; }
.price-inputs input { width:100%; min-width:0; height:40px; padding:0 9px; border:0; border-radius:10px; background:#f2f3f8; color:#505970; font-size:13px; text-align:center; appearance:textfield; }
.price-inputs input::-webkit-inner-spin-button { display:none; }.price-inputs input::placeholder { color:#bdc3d0; }
.price-presets { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:8px; margin-top:13px; }
.price-presets button { min-width:0; padding:11px 3px; border:1px solid transparent; border-radius:11px; background:#f2f3f8; color:#5f687c; }
.price-presets button.selected { background:#f0ebfb; border-color:#d4c9eb; color:#8164ad; }
.price-presets strong { display:block; font-size:13px; font-weight:500; white-space:nowrap; }.price-presets span { display:block; margin-top:4px; color:#a2aab9; font-size:10px; }
.price-panel-actions { display:flex; gap:10px; margin-top:17px; }.price-panel-actions button { flex:1; min-height:37px; border:0; border-radius:20px; color:#9a8bb2; background:#f1eef8; font-size:12px; }.price-panel-actions button[type="submit"] { color:#fff; background:#ff5a13; }
.price-error { margin:10px 0 0; color:#bd635c; font-size:11px; }

.services-heading { display:flex; justify-content:space-between; align-items:center; margin:0 2px 12px; }
.services-heading h2 { margin:0; font-size:18px; }
.services-heading>div { display:flex; align-items:center; gap:10px; color:#a0aabd; font-size:11px; }
.clear-service-filters { padding:2px 0; border:0; background:transparent; color:#9b8bb9; font-size:11px; }
.special-service-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); align-items:stretch; gap:12px 10px; }
.special-service-card { min-width:0; padding:0; overflow:hidden; border:1px solid #fff; border-radius:18px; background:#ffffffe8; color:inherit; text-align:left; box-shadow:0 3px 14px #34466d03; }
.service-cover { display:block; position:relative; aspect-ratio:1.13; overflow:hidden; background:#253d5b; }
.service-cover img { display:block; width:100%; height:100%; object-fit:cover; }
.service-game { position:absolute; bottom:7px; left:8px; max-width:calc(100% - 16px); padding:4px 7px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; border:1px solid #ffffff36; border-radius:6px; color:#fff; font-size:9px; background:#243b54a6; -webkit-backdrop-filter:blur(10px); backdrop-filter:blur(10px); }
.service-card-body { display:flex; flex-direction:column; padding:11px 11px 12px; }
.service-shop { display:block; color:#98a2b4; font-size:10px; line-height:1.5; }
.service-shop-line { display:flex; align-items:center; justify-content:space-between; gap:4px; min-width:0; }
.service-shop-line .service-shop { min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.service-shop-tier { flex:none; padding:2px 4px; border-radius:4px; color:#9b8c76; background:#f6f1e7; font-size:8px; line-height:12px; }
.service-name { margin:0 0 6px; color:#171f30; font-size:15px; line-height:1.5; font-weight:700; letter-spacing:-.02em; }
.service-tags { display:flex; flex-wrap:wrap; gap:4px; margin:7px 0 11px; }
.service-tags>span { padding:3px 5px; border-radius:5px; background:#f1f3fa; color:#919bb1; font-size:9px; }
.service-card-footer { display:flex; justify-content:space-between; align-items:center; gap:3px; margin-top:auto; }
.service-card-price { font-size:23px; line-height:1.1; color:#f45b26; font-weight:700; letter-spacing:-.04em; font-variant-numeric:tabular-nums; }
.service-card-price>small { margin-right:2px; font-size:12px; }
.service-card-price>span { color:#a2aabd; font-size:9px; font-weight:400; letter-spacing:0; }
.service-arrow { display:grid; place-items:center; flex:none; width:25px; height:25px; border-radius:50%; color:#9b91bd; background:#f1eff9; font-size:17px; }
.service-spec { margin-top:5px; color:#a0aabd; font-size:10px; line-height:1.4; }
.special-demo-note { margin:18px 0 0; text-align:center; color:#a4adbd; font-size:10px; }
.special-empty { display:flex; align-items:center; flex-direction:column; padding:35px 15px; border:1px solid #fff; border-radius:20px; background:#ffffff9c; text-align:center; }
.special-empty>span { font-size:38px; color:#b1b8cb; }
.special-empty h3 { margin:12px 0 7px; font-size:15px; }
.special-empty p { margin:0 0 18px; color:#99a4b7; font-size:12px; }
.special-empty button { padding:9px 17px; border:0; border-radius:20px; background:#ece9fa; color:#73639f; font-size:12px; }
.visually-hidden { position:absolute; width:1px; height:1px; padding:0; overflow:hidden; clip-path:inset(50%); white-space:nowrap; }
.special-service-dialog { width:min(calc(100% - 24px),456px); max-width:none; max-height:calc(100dvh - 40px); margin:auto; padding:0; border:1px solid #fff; border-radius:25px; overflow:hidden; color:#17233b; background:#fafbff; box-shadow:0 24px 80px #1f304b2e; }
.special-service-dialog::backdrop { background:#1e2d485c; -webkit-backdrop-filter:blur(5px); backdrop-filter:blur(5px); }
.service-dialog-layout { display:flex; flex-direction:column; max-height:calc(100dvh - 42px); }
.service-dialog-heading { display:flex; align-items:center; justify-content:space-between; flex:none; padding:13px 16px; font-size:12px; color:#8995ab; }
.service-dialog-close { display:grid; place-items:center; width:30px; height:30px; padding:0; border:0; border-radius:50%; color:#8591a9; background:#eceff7; font-size:23px; }
.service-dialog-content { min-height:0; overflow:auto; padding:0 18px 4px; overscroll-behavior:contain; scrollbar-width:none; }
.service-dialog-content::-webkit-scrollbar { display:none; }
.service-detail-cover { display:block; width:100%; max-height:190px; aspect-ratio:1.8; object-fit:cover; object-position:50% 40%; border-radius:16px; }
.service-detail-title { display:flex; justify-content:space-between; align-items:center; gap:10px; margin-top:17px; }
.service-detail-title h2 { margin:0 0 5px; font-size:21px; }
.service-detail-title>strong { color:#f45b26; font-size:29px; letter-spacing:-.04em; white-space:nowrap; }
.service-detail-title>strong small { font-size:15px; margin-right:3px; }
.service-detail-description { margin:11px 0 16px; color:#8e9ab0; font-size:12px; line-height:1.7; }
.service-detail-spec { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px 18px; padding:15px; margin:0; border-radius:14px; background:#f0f3fa; }
.service-detail-spec>div { display:flex; justify-content:space-between; align-items:center; gap:5px; font-size:11px; }
.service-detail-spec dt { color:#95a1b5; }
.service-detail-spec dd { margin:0; color:#65748d; text-align:right; }
.service-includes-title { font-size:14px; margin:20px 0 10px; }
.service-includes { margin:0; padding-left:16px; color:#8997ad; font-size:12px; line-height:1.8; }
.service-includes li+li { margin-top:5px; }
.service-includes li::marker { color:#b5abcf; }
.service-detail-note { margin:18px 0 10px; color:#a6afbf; font-size:10px; line-height:1.6; }
.service-dialog-footer { display:flex; gap:9px; flex:none; padding:12px 18px 17px; }
.service-dialog-footer>button { width:100%; min-height:44px; border:0; border-radius:24px; color:#fff; background:#ff5a13; font-size:14px; font-weight:600; }
.service-dialog-footer>.continue-browsing { flex:0 0 34%; background:#eeebf7; color:#8d7ba9; }
@media(max-width:360px) { .game-categories { padding:15px 8px 12px; }.game-category-icon { width:40px; height:40px; border-radius:8px; }.game-category-name { font-size:9.5px; }.all-games-icon { width:40px; height:40px; grid-template-columns:repeat(2,15px); grid-template-rows:repeat(2,15px); gap:5px; }.all-games-dialog { padding:14px; }.all-games-grid { gap:15px 3px; }.service-type-tags { gap:6px; }.service-type-tags button { padding:4px 11px; font-size:11px; }.special-filters select { font-size:11px; }.service-card-body { padding:9px; }.service-name { font-size:13px; }.service-tags { gap:3px; }.service-tags>span { padding:3px 4px; font-size:8px; }.service-card-price { font-size:21px; }.service-arrow { width:22px; height:22px; }.service-detail-spec { gap:12px 10px; padding:12px; }.service-detail-spec>div { font-size:10px; } }
</style>
