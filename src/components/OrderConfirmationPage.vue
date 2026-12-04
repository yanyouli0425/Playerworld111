<script setup>
import { computed, ref, onMounted, onBeforeUnmount, watch, nextTick } from 'vue'
import CompanionBadgeShowcase from './CompanionBadgeShowcase.vue'
import PaymentPage from './PaymentPage.vue'
import { companions, featuredCompanions } from '../data/companions.js'
import { getPlayerLevel } from '../data/playerLevels.js'
import { HOURLY_RATE, formatPrice as money } from '../data/pricing.js'
import { DEMO_RESPONSE_LIMIT } from '../data/orderRules.js'
const props = defineProps({ order: { type: Object, required: true } })
defineEmits(['back'])
const paying = ref(false)
const paymentPlayers = ref([])
// 明星仅供展示；演示响应单独到达，只有响应的陪玩可以加入订单。
const responders = ref([])
const demoMatchLimit = DEMO_RESPONSE_LIMIT
let responseTimer
function simulateResponse() {
  if (paying.value) return
  const next = companions.find(player => !responders.value.some(responder => responder.userId === player.userId))
  if (next && responders.value.length < demoMatchLimit) responders.value = [...responders.value, next]
  if (responders.value.length >= demoMatchLimit) clearInterval(responseTimer)
}
onMounted(() => { responseTimer = setInterval(simulateResponse, 5000) })
onBeforeUnmount(() => clearInterval(responseTimer))
const selectedSlots = ref(Array.from({ length: props.order.people }, () => null))
const selected = computed(() => selectedSlots.value.filter(Boolean))
const companionSlots = computed(() => selectedSlots.value.map(name => companions.find(player => player.name === name) || null))
const failed = ref(new Set())
const notice = ref('')
const complete = computed(() => selected.value.length === props.order.people)
const subtotal = computed(() => selected.value.length * props.order.hours * HOURLY_RATE)
const roster = ref(null)
const canScrollBack = ref(false)
const canScrollMore = ref(props.order.people > 4)
const draggingRoster = ref(false)
let rosterDrag = null
let suppressRosterClick = false
function startRosterDrag(event) {
  suppressRosterClick = false
  if (event.pointerType !== 'mouse' || event.button !== 0 || event.target.closest('input,button:not(.selected-player-card),label,a')) return
  rosterDrag = { id: event.pointerId, x: event.clientX, scroll: roster.value.scrollLeft }
}
function moveRosterDrag(event) {
  if (!rosterDrag || rosterDrag.id !== event.pointerId) return
  const distance = event.clientX - rosterDrag.x
  if (!draggingRoster.value && Math.abs(distance) < 5) return
  if (!draggingRoster.value) {
    draggingRoster.value = true
    suppressRosterClick = true
    roster.value.setPointerCapture(event.pointerId)
  }
  event.preventDefault()
  roster.value.scrollLeft = rosterDrag.scroll - distance
  updateRosterNavigation()
}
function endRosterDrag(event) {
  if (!rosterDrag || rosterDrag.id !== event.pointerId) return
  rosterDrag = null
  draggingRoster.value = false
  if (roster.value?.hasPointerCapture(event.pointerId)) roster.value.releasePointerCapture(event.pointerId)
  updateRosterNavigation()
}
function handleRosterClick(event) {
  if (suppressRosterClick && event.detail !== 0) { event.preventDefault(); event.stopPropagation(); suppressRosterClick = false }
}
let rosterObserver
function updateRosterNavigation() {
  const element = roster.value
  if (!element) return
  canScrollBack.value = element.scrollLeft > 2
  canScrollMore.value = element.scrollWidth - element.clientWidth - element.scrollLeft > 2
}
function slideRoster(direction) {
  const element = roster.value
  if (!element) return
  element.scrollBy({ left: direction * (element.clientWidth + 6), behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })
}
onMounted(() => {
  rosterObserver = new ResizeObserver(updateRosterNavigation)
  if (roster.value) rosterObserver.observe(roster.value)
  updateRosterNavigation()
})
onBeforeUnmount(() => rosterObserver?.disconnect())
watch(selectedSlots, async () => { await nextTick(); updateRosterNavigation() }, { deep: true })
function toggle(player) {
  if (!responders.value.some(responder => responder.userId === player.userId)) return
  notice.value = ''
  const index = selectedSlots.value.indexOf(player.name)
  if (index !== -1) selectedSlots.value[index] = null
  else if (selected.value.length < props.order.people) selectedSlots.value[selectedSlots.value.indexOf(null)] = player.name
  else notice.value = `已选满 ${props.order.people} 人，请先取消一位再选择。`
}
function confirm() {
  if (!complete.value) return
  paymentPlayers.value = companionSlots.value.filter(Boolean).map(player => ({ ...player }))
  paying.value = true
}
</script>

<template>
  <PaymentPage v-if="paying" :order="order" :players="paymentPlayers" @back="paying = false" />
  <div v-show="!paying" class="confirmation-page">
    <section class="companion-showcase" aria-label="陪玩工牌展示">
      <header class="confirmation-header">
        <button type="button" class="glass-back" aria-label="返回" @click="$emit('back')"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14.5 5-7 7 7 7" /></svg></button>
      </header>
      <CompanionBadgeShowcase :players="featuredCompanions" :responders="responders" :selected="selected" :game="order.game" :level="order.playerLevel" :active="!paying" @toggle="toggle" />
      <p v-if="notice" class="selection-hint" role="status">{{ notice }}</p>
    </section>

    <section class="order-panel" aria-labelledby="order-title">
      <div class="panel-heading"><h2 id="order-title">确认订单</h2></div>
      <div class="selected-roster-shell">
      <div ref="roster" class="selected-roster" :class="{ 'is-dragging': draggingRoster }" @pointerdown="startRosterDrag" @pointermove="moveRosterDrag" @pointerup="endRosterDrag" @pointercancel="endRosterDrag" @lostpointercapture="endRosterDrag" @click.capture="handleRosterClick" aria-label="已选陪玩确认，可左右滑动查看更多" tabindex="0" @scroll.passive="updateRosterNavigation" @keydown.right.prevent="slideRoster(1)" @keydown.left.prevent="slideRoster(-1)">
        <template v-for="(player, index) in companionSlots" :key="index">
        <button v-if="player" type="button" class="selected-player-card is-selected" :aria-label="`取消选择${player.name}`" title="点击取消选择" @click="toggle(player)">
          <div class="selected-card-header">
            <span class="selected-portrait"><img v-if="!failed.has(player.name)" :src="player.img" :alt="player.name" draggable="false" @error="failed = new Set([...failed, player.name])" /><span v-else>{{ player.name[0] }}</span></span>
            <div class="selected-card-identity"><div class="selected-name-row"><strong class="selected-card-name">{{ player.name }}</strong><span class="companion-gender" :class="player.gender" role="img" :aria-label="player.gender === 'female' ? '女' : '男'">{{ player.gender === 'female' ? '♀' : '♂' }}</span></div><span class="selected-card-shop">@{{ player.shop }}</span></div>
          </div>
          <div class="selected-card-meta"><img class="selected-level-badge" :src="getPlayerLevel(order.playerLevel).badge" :alt="getPlayerLevel(order.playerLevel).value" :title="getPlayerLevel(order.playerLevel).value" /></div>
          <div class="selected-card-price" :aria-label="`${order.hours} 小时，单价${HOURLY_RATE}元，合计${money(HOURLY_RATE * order.hours)}元`"><span class="selected-rate">¥{{ HOURLY_RATE }} / 小时</span><strong>¥{{ money(HOURLY_RATE * order.hours) }}</strong></div>
        </button>
        <div v-else class="pending-player-card" :aria-label="`第 ${index + 1} 位陪玩待选择`"><span class="pending-plus" aria-hidden="true">+</span><span class="pending-label">待选择</span></div>
        </template>
      </div>
      <div v-if="companionSlots.length > 4" class="roster-overflow roster-overflow-left"><button type="button" class="roster-more" :disabled="!canScrollBack" aria-label="向左查看前面的陪玩" title="向左查看前面的陪玩" @click="slideRoster(-1)"><span aria-hidden="true" class="roster-triangle" /></button></div>
      <div v-if="companionSlots.length > 4" class="roster-overflow roster-overflow-right"><button type="button" class="roster-more" :disabled="!canScrollMore" aria-label="向右滑动查看更多陪玩" title="向右滑动查看更多陪玩" @click="slideRoster(1)"><span aria-hidden="true" class="roster-triangle" /></button></div>
      </div>
      <div class="confirm-action"><div><span class="total-label">合计 <small>已选 {{ selected.length }}/{{ order.people }} 人</small></span><strong class="total-price"><small>¥</small>{{ money(subtotal) }}</strong></div><button type="button" :disabled="!complete" @click="confirm">{{ complete ? '立即支付' : `请选择 ${order.people} 位陪玩` }}</button></div>
      <p class="demo-note">陪玩资料及金额均为演示，付款页不会实际扣款。</p>
    </section>
  </div>
</template>

<style scoped>
.confirmation-page { margin:calc(-14px - env(safe-area-inset-top)) -16px -30px; min-height:100dvh; display:flex; flex-direction:column; color:#17233b; }
.companion-showcase { position:relative; height:66.67dvh; flex:none; overflow:hidden; padding:0; background:radial-gradient(ellipse at 90% 0%,#e6e7fb 0%,transparent 65%),#f4f6fb; }
.confirmation-header { display:flex; align-items:center; gap:12px; font-size:15px; font-weight:600; }
.glass-back { display:grid; place-items:center; width:42px; height:42px; flex:none; border:1px solid #fff; border-radius:50%; background:#ffffff85; color:#17233b; box-shadow:0 4px 16px #22304e08; backdrop-filter:blur(20px); }
.glass-back svg { width:22px; fill:none; stroke:currentColor; stroke-width:1.8; stroke-linecap:round; stroke-linejoin:round; }
.step-label { margin-left:auto; color:#78859e; font-size:13px; font-weight:400; }
.showcase-heading { display:flex; align-items:flex-end; justify-content:space-between; gap:10px; margin:12px 0 8px; }
.eyebrow { margin:0 0 7px; color:#74839d; font-size:13px; }
h1 { font-size:25px; line-height:1.3; letter-spacing:-.03em; }
.selection-count { padding:6px 9px; border-radius:20px; background:#e5edfc; color:#3b65a7; font-size:13px; white-space:nowrap; }
.request-chips { display:flex; flex-wrap:wrap; gap:6px; margin-bottom:4px; }
.request-chips span { padding:5px 10px; border:1px solid #ffffffb3; background:#ffffff80; border-radius:8px; color:#64738e; font-size:13px; }
.companion-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); align-content:start; gap:10px; overflow-y:auto; min-height:0; padding:3px 3px 8px; margin:0 -3px; scrollbar-width:thin; }
.companion-card { position:relative; cursor:pointer; min-width:0; padding:15px 12px 12px; border:1px solid #e2e7f0; border-radius:16px; background:#ffffffeb; box-shadow:0 3px 8px #27396004; transition:border-color .15s,background .15s; }
.companion-card.chosen { border-color:#ff8d5b; background:#fff8f3; box-shadow:0 0 0 1px #ff8d5b; }
.companion-card input { position:absolute; opacity:0; width:1px; height:1px; }
.companion-card:has(input:focus-visible) { outline:3px solid #719cff; outline-offset:2px; }
.choice-mark { position:absolute; top:10px; right:10px; display:grid; place-items:center; width:18px; height:18px; border:1px solid #d9e0eb; border-radius:50%; font-size:12px; color:#fff; }
.chosen .choice-mark { background:#ff5a13; border-color:#ff5a13; }
.companion-identity { display:flex; align-items:center; gap:8px; padding-right:12px; }
.portrait { width:38px; height:38px; flex:none; border-radius:50%; overflow:hidden; background:#e9edf8; display:grid; place-items:center; color:#6a7c9a; }
.portrait img { width:100%; height:100%; object-fit:cover; }
.companion-identity strong { font-size:15px; }.shop { display:block; color:#7b879b; font-size:12px; margin-top:3px; }
.companion-intro { color:#5b6880; font-size:13px; line-height:1.5; margin:12px 0; }
.card-footer { display:flex; align-items:center; justify-content:space-between; gap:4px; border-top:1px solid #edf0f5; padding-top:9px; font-size:12px; color:#7d8ba1; }
.card-footer strong { color:#e96530; font-size:14px; white-space:nowrap; }.card-footer small { font-size:11px; color:#8994a5; font-weight:400; }
.selection-hint { margin:8px 0 10px; color:#76839a; font-size:12px; line-height:1.5; }
.order-panel { flex:1; padding:12px 16px calc(10px + env(safe-area-inset-bottom)); background:#ffffffed; border:1px solid #fff; border-radius:24px 24px 0 0; box-shadow:0 -8px 30px #263c6c06; }
.panel-heading { display:flex; justify-content:space-between; align-items:center; margin-bottom:6px; }.panel-heading h2 { margin:0; font-size:19px; }.panel-heading button { border:0; background:transparent; color:#71809a; font-size:13px; padding:4px 0; }
.empty-selection { margin:0; padding:12px; background:#f5f7fb; color:#7c899e; border-radius:10px; font-size:13px; }
.selected-roster { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; margin:12px 0; }.selected-player { display:flex; align-items:center; gap:9px; padding:4px 0; font-size:14px; }.selected-player input { width:18px; height:18px; accent-color:#ff5a13; }.selected-player span { color:#8590a3; font-size:13px; }.selected-player b { margin-left:auto; font-weight:500; }
.order-details { border-bottom:1px solid #edf0f5; margin:2px 0 6px; }.order-details summary { cursor:pointer; display:flex; align-items:center; justify-content:space-between; gap:8px; padding:7px 0; font-size:13px; list-style:none; }.order-details summary::-webkit-details-marker { display:none; }.order-details summary span:last-child { color:#8290a6; font-size:12px; }.order-details summary span:last-child::after { content:'⌄'; margin-left:5px; }.order-details[open] summary span:last-child::after { content:'⌃'; }
dl { margin:0 0 10px; font-size:13px; }dl div { display:flex; justify-content:space-between; gap:12px; padding:5px 0; }dt { color:#8290a6; flex:none; }dd { margin:0; text-align:right; overflow-wrap:anywhere; }
.price-breakdown { display:flex; align-items:center; justify-content:space-between; gap:8px; margin:4px 0; font-size:13px; color:#748198; }.price-breakdown small { margin-left:4px; font-size:12px; color:#909aad; }.price-breakdown strong { font-weight:500; color:#4f5c73; }
.confirm-action { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-top:8px; }.total-label { display:block; color:#75839c; font-size:12px; }.total-label small { margin-left:6px; font-size:12px; color:#8b96a8; }.total-price { display:block; color:#f25720; font-size:29px; letter-spacing:-.04em; line-height:1.2; }.total-price small { margin-right:4px; font-size:17px; }
.confirm-action button { min-height:46px; padding:0 24px; border:0; border-radius:26px; background:#ff5a13; color:#fff; font-weight:600; font-size:15px; }.confirm-action button:disabled { background:#ffe0cf; color:#af7151; cursor:default; }
.demo-note { color:#8c97aa; font-size:12px; line-height:1.5; margin:6px 0 0; }.demo-note.success { color:#417f60; }
.selected-portrait { display:grid; place-items:center; width:26px; height:26px; flex:none; border-radius:50%; overflow:hidden; background:#e9edf8; }.selected-portrait img { width:100%; height:100%; object-fit:cover; }
@media(max-width:360px) { h1 { font-size:22px; }.companion-card { padding:14px 9px 10px; }.card-footer { flex-wrap:wrap; }.price-breakdown small { display:block; margin:3px 0 0; }.confirm-action button { padding:0 18px; } }
.selected-roster { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); grid-auto-rows:auto; gap:6px; margin:10px 0; overflow:visible; container-type:inline-size; container-name:selected-strip; }
.selected-player-card { position:relative; min-width:0; aspect-ratio:1; padding:7px 5px 6px; border:1px solid #e3e8f0; border-radius:11px; background:#fafbfe; display:flex; flex-direction:column; align-items:center; overflow:hidden; }
.selected-card-header { display:flex; flex-direction:column; align-items:center; gap:3px; min-width:0; width:100%; }
.selected-card-header .selected-portrait { width:24px; height:24px; flex:none; border-radius:7px; }
.selected-card-name { display:block; max-width:100%; font-size:13px; line-height:16px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.selected-check { position:absolute; top:3px; right:3px; display:grid; place-items:center; width:20px; height:20px; cursor:pointer; }
.selected-check input { width:12px; height:12px; margin:0; accent-color:#ff5a13; cursor:pointer; }
.selected-card-meta { width:100%; display:flex; flex-direction:column; align-items:center; gap:0; min-width:0; margin-top:2px; color:#7e899c; text-align:center; }
.selected-card-meta>span { display:block; width:100%; font-size:10px; line-height:12px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.selected-card-meta>span:last-child { color:#96a0b2; }
.selected-card-price { width:100%; display:flex; justify-content:center; margin-top:auto; padding-top:2px; }
.selected-card-price strong { color:#f25720; font-size:15px; line-height:17px; letter-spacing:-.03em; white-space:nowrap; }
.empty-selection { grid-column:1/-1; align-self:start; }
@container selected-strip (max-width:360px) { .selected-player-card { padding:5px 3px; }.selected-card-header { gap:1px; }.selected-card-header .selected-portrait { width:18px; height:18px; }.selected-card-name { font-size:11px; line-height:13px; }.selected-card-meta { margin-top:1px; }.selected-card-meta>span { font-size:9px; line-height:10px; }.selected-card-price strong { font-size:12px; line-height:14px; }.selected-check { top:1px; right:1px; width:17px; height:17px; }.selected-check input { width:11px; height:11px; } }
.confirmation-header { position:absolute; inset:calc(12px + env(safe-area-inset-top)) 16px auto; z-index:5; pointer-events:none; color:#8290a9; }
.confirmation-header .glass-back { position:relative; z-index:5; pointer-events:auto; }
.confirmation-header>span { opacity:.35; filter:blur(.7px); font-size:13px; }
.showcase-heading { position:absolute; top:66px; left:18px; right:18px; margin:0; opacity:.23; filter:blur(1.5px); pointer-events:none; }
.showcase-heading h1 { font-size:23px; }
.request-chips { position:absolute; top:106px; left:18px; right:18px; margin:0; opacity:.25; filter:blur(1px); pointer-events:none; }
.selection-hint { position:absolute; bottom:34px; left:16px; right:16px; z-index:4; margin:0; padding:7px 10px; border-radius:10px; background:#fff3e9ef; color:#b96236; font-size:12px; pointer-events:none; }
.companion-showcase :deep(.react-badge-host) { position:absolute; inset:0; z-index:3; display:block; }
.confirmation-page { position:fixed; inset:0 auto 0 50%; transform:translateX(-50%); width:min(100%,480px); height:100dvh; min-height:0; margin:0; z-index:20; display:grid; grid-template-rows:minmax(0,1fr) auto; overflow:hidden; background:#f4f6fb; }
.companion-showcase { height:auto; min-height:0; }
.order-panel { position:relative; min-height:0; padding:10px 16px calc(8px + env(safe-area-inset-bottom)); border-radius:22px 22px 0 0; }
.panel-heading { margin-bottom:4px; }.panel-heading h2 { font-size:17px; }.panel-heading button { font-size:12px; padding:2px 0; }
.selected-roster { margin:6px 0; }
.order-details { position:relative; margin:0; border-bottom:0; }
.order-details summary { padding:5px 0; font-size:12px; }
.order-detail-popover { position:absolute; z-index:10; bottom:calc(100% + 6px); left:0; right:0; padding:14px; border:1px solid #e4e9f2; border-radius:16px; background:#fffffff5; box-shadow:0 -6px 30px #263c6c1a; backdrop-filter:blur(20px); max-height:min(360px,65dvh); overflow:auto; }
.order-detail-popover h3 { margin:0 0 8px; font-size:15px; }
.confirm-action { margin-top:4px; }.confirm-action button { min-height:40px; font-size:14px; }.total-price { font-size:26px; }.total-label { font-size:11px; }
.demo-note { margin-top:4px; font-size:10px; line-height:1.3; }
@media(max-height:650px) { .order-panel { padding-top:7px; padding-bottom:calc(6px + env(safe-area-inset-bottom)); }.selected-roster { margin:4px 0; }.panel-heading h2 { font-size:15px; }.confirm-action button { min-height:36px; }.total-price { font-size:23px; } }
.confirmation-page { --slot-size:calc((min(100vw, 480px) - 52px) / 4); grid-template-rows:minmax(0,1fr) calc(var(--slot-size) + 107px + env(safe-area-inset-bottom)); }
.order-panel { height:100%; box-sizing:border-box; display:grid; grid-template-rows:22px var(--slot-size) 46px 14px; row-gap:3px; align-content:start; padding:8px 16px calc(6px + env(safe-area-inset-bottom)); }
.panel-heading { margin:0; }.panel-heading h2 { line-height:22px; }
.selected-roster { grid-template-columns:none; grid-auto-flow:column; grid-auto-columns:var(--slot-size); grid-template-rows:var(--slot-size); gap:6px; margin:0; min-width:0; overflow-x:auto; overflow-y:hidden; scrollbar-width:none; }
.selected-roster::-webkit-scrollbar { display:none; }
.selected-player-card, .pending-player-card { width:100%; height:100%; aspect-ratio:1; box-sizing:border-box; }
.pending-player-card { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:3px; border:1px dashed #cbd3e1; border-radius:11px; background:linear-gradient(145deg,#f4f6fb9c,#edf1f833); }
.pending-plus { color:#adb9ce; font-size:30px; line-height:1; font-weight:300; opacity:.6; filter:blur(.6px); }
.pending-label { color:#a3aec0; font-size:11px; opacity:.7; }
.confirm-action { margin:0; }.demo-note { margin:0; align-self:center; }
@media(max-height:650px) { .order-panel { padding-top:8px; padding-bottom:calc(6px + env(safe-area-inset-bottom)); }.selected-roster { margin:0; } }
.selected-player-card { padding:8px 7px 7px; align-items:stretch; gap:5px; background:#f9fbff; border-color:#e0e7f2; }
.selected-card-header { flex-direction:row; justify-content:flex-start; align-items:center; gap:5px; }
.selected-card-header .selected-portrait { width:23px; height:27px; border-radius:6px; }
.selected-card-identity { flex:1; min-width:0; }
.selected-card-name { padding-right:9px; font-size:12px; line-height:16px; text-align:left; }
.selected-card-shop { display:block; width:100%; color:#8794aa; font-size:9px; line-height:12px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.selected-check { top:3px; right:2px; width:16px; height:16px; }.selected-check input { width:11px; height:11px; }
.selected-card-meta { flex-direction:row; justify-content:space-between; align-items:center; gap:3px; margin:0; text-align:left; }
.selected-card-meta>span { width:auto; font-size:9px; line-height:14px; }
.selected-card-meta>span:first-child { min-width:0; padding:0 3px; border-radius:4px; color:#7f91ad; background:#edf2fa; }
.selected-card-meta>span:last-child { flex:none; color:#99a5b8; }
.selected-card-price { flex-direction:column; align-items:flex-end; justify-content:flex-end; gap:2px; margin-top:auto; padding-top:4px; border-top:1px solid #e8edf5; }
.selected-rate { color:#a3adbc; font-size:8px; line-height:10px; }
.selected-card-price strong { font-size:15px; line-height:17px; }
@container selected-strip (max-width:360px) { .selected-player-card { padding:5px 4px; gap:3px; }.selected-card-header { gap:3px; }.selected-card-header .selected-portrait { width:17px; height:22px; }.selected-card-name { font-size:11px; line-height:13px; padding-right:7px; }.selected-card-shop { font-size:8px; line-height:10px; }.selected-card-meta>span { font-size:8px; line-height:11px; }.selected-card-price { gap:1px; padding-top:2px; }.selected-rate { font-size:7px; line-height:8px; }.selected-card-price strong { font-size:12px; line-height:14px; } }
.selected-roster-shell { position:relative; height:var(--slot-size); min-width:0; }
.selected-roster-shell .selected-roster { height:100%; scroll-snap-type:x proximity; overscroll-behavior-x:contain; touch-action:pan-x; -webkit-overflow-scrolling:touch; }
.selected-player-card, .pending-player-card { scroll-snap-align:start; }
.roster-overflow { position:absolute; top:0; bottom:0; width:29px; display:flex; align-items:center; pointer-events:none; }
.roster-overflow-right { right:-6px; justify-content:flex-end; background:linear-gradient(to right,transparent,#f7f9fff0); }
.roster-overflow-left { left:-6px; justify-content:flex-start; background:linear-gradient(to left,transparent,#f7f9fff0); }
.roster-more { display:grid; place-items:center; width:24px; height:32px; padding:0; border:1px solid #e0e6f0; border-radius:10px; color:#788aa8; background:#fffffff5; box-shadow:0 2px 7px #263c6c12; cursor:pointer; pointer-events:auto; }
.roster-triangle { width:0; height:0; border-top:6px solid transparent; border-bottom:6px solid transparent; border-left:7px solid currentColor; }
.roster-overflow-left .roster-triangle { transform:rotate(180deg); }
.selected-roster-shell .selected-roster { cursor:grab; user-select:none; -webkit-user-select:none; }
.selected-roster-shell .selected-roster.is-dragging { cursor:grabbing; scroll-snap-type:none; scroll-behavior:auto; }
.selected-roster img { -webkit-user-drag:none; }
.roster-more:disabled { opacity:.25; cursor:default; pointer-events:none; box-shadow:none; }
.selected-player-card { padding:8px 7px 7px; gap:4px; }
.selected-card-meta { min-height:22px; justify-content:flex-start; align-items:center; }
.selected-level-badge { display:block; width:22px; height:22px; object-fit:contain; flex:none; }
.selected-card-price { margin-top:auto; gap:2px; padding-top:4px; border-top:1px solid #e6ecf4; }
.selected-rate { font-size:8px; line-height:10px; letter-spacing:0; color:#97a4b8; }
.selected-card-price strong { font-size:16px; line-height:18px; font-variant-numeric:tabular-nums; }
@container selected-strip (max-width:360px) { .selected-player-card { padding:5px 4px; gap:2px; }.selected-card-meta { min-height:17px; }.selected-level-badge { width:17px; height:17px; }.selected-rate { font-size:7px; line-height:8px; }.selected-card-price { padding-top:2px; gap:1px; }.selected-card-price strong { font-size:12px; line-height:14px; } }
.selected-name-row { display:flex; align-items:center; gap:2px; min-width:0; padding-right:7px; }
.selected-name-row .selected-card-name { min-width:0; padding-right:0; flex:0 1 auto; }
.selected-name-row .companion-gender { font-size:10px; width:10px; height:12px; line-height:12px; }
.selected-card-meta { position:absolute; left:7px; bottom:7px; width:auto; height:25px; min-height:0; margin:0; }
.selected-level-badge { width:25px; height:25px; }
.selected-card-price { margin-top:auto; min-height:34px; border-top:0; padding-top:3px; }
@container selected-strip (max-width:360px) { .selected-name-row { gap:1px; padding-right:5px; }.selected-name-row .companion-gender { font-size:9px; width:8px; }.selected-card-meta { left:4px; bottom:5px; height:20px; }.selected-level-badge { width:20px; height:20px; }.selected-card-price { min-height:27px; } }
.confirmation-header { color:#52647e; z-index:auto; }
.confirmation-header>span { position:relative; z-index:1; opacity:.7; filter:blur(.2px); }
.showcase-heading { z-index:1; opacity:.6; filter:blur(.35px); top:64px; }
.showcase-heading h1 { font-size:21px; color:#25344d; }
.selection-count { background:#ffffffbd; color:#637898; }
.request-chips { z-index:1; opacity:.58; filter:blur(.3px); top:102px; }
.request-chips span { color:#61738f; background:#ffffffb5; }
.selected-player-card.is-selected { border-color:#f4a079; background:linear-gradient(145deg,#fffaf6,#fff2e8); box-shadow:inset 0 0 0 1px #ffb79340; }
.selected-player-card.is-selected .selected-card-name { color:#26344b; }
.selected-player-card { appearance:none; font:inherit; color:inherit; text-align:left; cursor:pointer; }
.selected-player-card:focus-visible { outline:2px solid #719cff; outline-offset:-2px; }
.selected-name-row { padding-right:0; }
@container selected-strip (max-width:360px) { .selected-name-row { padding-right:0; } }
</style>
