<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue'
import ThreeDMarquee from './ThreeDMarquee.vue'
import OrderConfirmationPage from './OrderConfirmationPage.vue'
import { playerLevels } from '../data/playerLevels.js'
import { HOURLY_RATE, formatPrice } from '../data/pricing.js'
import { DEMO_RESPONSE_LIMIT, MAX_ORDER_HOURS, missingOrderFields } from '../data/orderRules.js'

const emit = defineEmits(['back'])
const game = ref('')
const people = ref(1)
const gameMenuOpen = ref(false)
const gameMenu = ref(null)
const hours = ref(1)
const requirement = ref('')
const gameInfo = ref('')
const playerLevel = ref('')
const missingFields = computed(() => missingOrderFields({ game: game.value, playerLevel: playerLevel.value, gameInfo: gameInfo.value, people: people.value, hours: hours.value }))
const canPublish = computed(() => missingFields.value.length === 0)
const formHint = computed(() => canPublish.value
  ? '必填项已完成，可以确认订单。'
  : `请先${missingFields.value[0]}。${missingFields.value.length > 1 ? `还有 ${missingFields.value.length} 项必填内容待完成。` : ''}`)
const reviewing = ref(false)
const gameOptions = ['三角洲行动', '其他游戏']
const estimatedPrice = computed(() => formatPrice(HOURLY_RATE * people.value * hours.value))
function changeHours(value) { hours.value = Math.max(1, Math.min(MAX_ORDER_HOURS, hours.value + value)) }
function changePeople(value) { people.value = Math.max(1, Math.min(DEMO_RESPONSE_LIMIT, people.value + value)) }
function selectGame(item) { game.value = item; gameMenuOpen.value = false }
function closeGameMenu(event) {
  if (gameMenuOpen.value && !gameMenu.value?.contains(event.target)) gameMenuOpen.value = false
}
function closeOnEscape(event) {
  if (event.key === 'Escape' && gameMenuOpen.value) { event.stopPropagation(); gameMenuOpen.value = false }
}
onMounted(() => { document.addEventListener('pointerdown', closeGameMenu); document.addEventListener('keydown', closeOnEscape, true) })
onUnmounted(() => { document.removeEventListener('pointerdown', closeGameMenu); document.removeEventListener('keydown', closeOnEscape, true) })
function review() {
  if (!canPublish.value) return
  gameInfo.value = gameInfo.value.trim()
  reviewing.value = true
  window.scrollTo({ top: 0, behavior: 'auto' })
}
</script>

<template>
  <div class="quick-order" :class="{ reviewing }">
    <header v-if="!reviewing" class="header">
      <button class="back" type="button" aria-label="返回首页" @click="reviewing ? reviewing = false : emit('back')">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14.5 5-7 7 7 7" /></svg>
      </button>
    </header>

    <template v-if="!reviewing">
      <ThreeDMarquee />

      <form class="form compact-form" novalidate @submit.prevent="review">
        <div class="service-title-row"><h2 class="service-heading" id="service-heading">陪玩服务</h2><span class="required-legend">* 为必填项</span></div>
        <section class="compact-fields" aria-labelledby="service-heading">
          <div class="compact-row game-row"><span class="field-label required-label">选择游戏<span class="required-mark" aria-hidden="true">*</span></span><div class="compact-options" role="group" aria-label="选择游戏（必填）" aria-describedby="quick-form-hint"><button v-for="item in gameOptions" :key="item" type="button" :class="{selected: game === item}" :aria-pressed="game === item" @click="selectGame(item)">{{ item }}</button></div><div ref="gameMenu" class="game-menu"><button type="button" class="dropdown-trigger" :aria-expanded="gameMenuOpen" aria-label="展开游戏选项" aria-haspopup="menu" @click="gameMenuOpen = !gameMenuOpen"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg></button><div v-if="gameMenuOpen" class="dropdown-panel" role="menu" aria-label="游戏选项"><button v-for="item in gameOptions" :key="item" type="button" role="menuitemradio" :aria-checked="game === item" @click="selectGame(item)">{{ item }}<span v-if="game === item">✓</span></button></div></div></div>
          <div class="compact-row"><span class="field-label">陪玩人数</span><div class="compact-duration people" role="group" aria-label="陪玩人数"><button type="button" aria-label="减少陪玩人数" :disabled="people <= 1" @click="changePeople(-1)">−</button><span>{{ people }}人</span><button type="button" aria-label="增加陪玩人数" :disabled="people >= DEMO_RESPONSE_LIMIT" @click="changePeople(1)">+</button></div><div class="compact-duration"><span>时长</span><button type="button" aria-label="减少一小时" :disabled="hours <= 1" @click="changeHours(-1)">−</button><span>{{ hours }}小时</span><button type="button" aria-label="增加一小时" :disabled="hours >= MAX_ORDER_HOURS" @click="changeHours(1)">+</button></div></div>
          <div class="compact-row split-row">
            <div class="split-item"><label class="field-label" for="quick-player-level">陪玩级别<span class="required-mark" aria-hidden="true">*</span></label><select id="quick-player-level" v-model="playerLevel" required aria-describedby="quick-form-hint"><option value="">请选择</option><option v-for="level in playerLevels" :key="level.number" :value="level.value">{{ level.value }}</option></select></div>
            <div class="split-item"><label class="field-label" for="quick-game-info">游戏信息<span class="required-mark" aria-hidden="true">*</span></label><input id="quick-game-info" v-model="gameInfo" required aria-describedby="quick-form-hint" maxlength="80" placeholder="游戏 ID / 组队码" /></div>
          </div>
          <div class="compact-row"><label class="field-label" for="quick-requirement">服务要求</label><input id="quick-requirement" v-model="requirement" maxlength="200" placeholder="填写需求（选填）" /></div>
        </section>
        <p v-if="people >= DEMO_RESPONSE_LIMIT" class="compact-limit-hint" role="status">本次演示最多选择 {{ DEMO_RESPONSE_LIMIT }} 位陪玩。</p>
        <p id="quick-form-hint" class="compact-error" :class="{ 'form-ready': canPublish }" role="status" aria-live="polite" aria-atomic="true">{{ formHint }}</p>
        <div class="compact-action">
          <div class="estimate" :aria-label="`预估价格，示例金额 ${estimatedPrice} 元`">
            <span class="estimate-label">预估价格</span>
            <strong class="estimate-price"><small>¥</small> {{ estimatedPrice }}</strong>
            <span class="estimate-note">示例金额 · 价格规则待确认</span>
          </div>
          <button type="submit" :disabled="!canPublish" aria-describedby="quick-form-hint">确认订单</button>
        </div>
      </form>
    </template>
    <OrderConfirmationPage v-else :order="{ game, people, hours, playerLevel, gameInfo, requirement }" @back="reviewing = false" />
  </div>
</template>

<style scoped>
.quick-order { padding-bottom: 85px; color:#17233b; }
.header { display:flex; gap:12px; align-items:center; min-height:66px; margin-bottom:12px; }.header h1 { flex:1; font-size:22px; }.back { display:grid; place-items:center; width:42px; height:42px; border:1px solid #ffffffb3; border-radius:50%; background:#ffffffa8; color:#17233b; -webkit-backdrop-filter:blur(20px); backdrop-filter:blur(20px); }.back svg { width:22px; fill:none; stroke:currentColor; stroke-width:1.8; stroke-linecap:round; stroke-linejoin:round; }.prototype-label,.section-heading > span { color:#8d98aa; font-size:11px; }
.players-section { padding:19px 0 14px; overflow:hidden; border-radius:22px; background:linear-gradient(145deg,#e2ecff,#edeafb); }.section-heading { display:flex; justify-content:space-between; align-items:flex-start; padding:0 18px; }.section-heading h2,.form-heading h2,.review-card h2 { margin:0; font-size:18px; }.section-heading p,.form-heading p { margin:5px 0 0; color:#8090a8; font-size:12px; }.marquee { overflow:hidden; padding:18px 0 0; }.marquee-track { display:flex; width:max-content; animation:drift 30s linear infinite; }.marquee:hover .marquee-track,.marquee:focus-within .marquee-track { animation-play-state:paused; }.player-group { display:flex; gap:15px; padding-right:15px; }.player { display:flex; flex-direction:column; align-items:center; gap:6px; width:60px; border:0; padding:0; background:transparent; color:#445471; }.player-avatar { display:grid; place-items:center; flex:none; width:58px; height:58px; border:2px solid #ffffffb8; border-radius:50%; background:#adc2e8; color:#fff; }.player-avatar svg { width:38px; height:38px; fill:none; stroke:currentColor; stroke-width:2; stroke-linecap:round; }.player-avatar.two { background:#b5a9d4; }.player-avatar.three { background:#93bdc5; }.player-avatar.four { background:#d8b39d; }.player-avatar.five { background:#a7b3d0; }.player-avatar.six { background:#a2c4b6; }.player-name { font-size:12px; }.players-note { margin:10px 18px 0; color:#91a0b6; font-size:10px; }@keyframes drift { to { transform:translateX(-50%); } }
.profile-sheet { display:flex; gap:12px; align-items:center; margin-top:10px; padding:14px; border-radius:18px; background:#fff; }.profile-sheet .player-avatar { width:48px; height:48px; }.profile-sheet .player-avatar svg { width:30px; }.profile-sheet div { flex:1; }.profile-sheet strong { font-size:14px; }.profile-sheet p { margin:5px 0 0; color:#8490a3; font-size:12px; }.profile-sheet button { align-self:flex-start; padding:0 4px; border:0; background:transparent; color:#8792a4; font-size:23px; }
.form-heading { margin:25px 2px 12px; }.form-card { padding:2px 17px; margin-bottom:10px; border-radius:20px; background:#fff; }fieldset { min-width:0; margin:0; padding:17px 0; border:0; }fieldset+fieldset { border-top:1px solid #edf0f5; }legend { float:left; width:100%; margin-bottom:12px; font-size:14px; font-weight:650; }legend span,label span { margin-left:3px; color:#a2adbd; font-size:11px; font-weight:400; }.chips { display:flex; flex-wrap:wrap; gap:8px; clear:both; }.chips button { min-height:38px; padding:0 14px; border:1px solid transparent; border-radius:11px; background:#f3f5f9; color:#69758b; font-size:13px; }.chips button.selected { color:#2868dc; border-color:#bed2ff; background:#edf3ff; font-weight:600; }.helper { clear:both; margin:9px 0 0; color:#a0aaba; font-size:11px; }.duration-row { display:flex; align-items:center; justify-content:space-between; padding:17px 0; border-top:1px solid #edf0f5; font-size:14px; }.duration-row strong { font-weight:650; }.duration-row small { display:block; margin-top:4px; color:#a1acbb; font-size:11px; }.stepper { display:flex; align-items:center; gap:14px; }.stepper button { width:34px; height:34px; border:0; border-radius:10px; color:#5b6c85; background:#f2f5fa; font-size:22px; }.stepper button:disabled { opacity:.35; }.stepper span { width:20px; text-align:center; font-weight:600; }.details { padding-top:18px; padding-bottom:18px; }.details label { display:block; margin-bottom:10px; font-size:14px; font-weight:650; }.details textarea,.details input { display:block; width:100%; border:0; border-radius:12px; padding:12px; background:#f5f7fa; color:#17233b; font:inherit; font-size:13px; resize:vertical; }.details textarea { min-height:82px; margin-bottom:20px; }.details input { height:44px; }.details ::placeholder { color:#a7b0bf; }.error { color:#bd4545; font-size:12px; }.bottom-action { display:flex; align-items:center; justify-content:space-between; gap:10px; position:sticky; bottom:0; margin:16px -16px -85px; padding:13px 16px calc(13px + env(safe-area-inset-bottom)); background:#ffffffdc; -webkit-backdrop-filter:blur(20px); backdrop-filter:blur(20px); }.bottom-action strong,.bottom-action small { display:block; }.bottom-action strong { font-size:14px; }.bottom-action small { margin-top:4px; font-size:10px; color:#9aa4b3; }.bottom-action button,.edit-button { border:0; border-radius:14px; background:#547fe6; color:#fff; padding:13px 23px; font-weight:600; }
.review-card { padding:20px; border-radius:20px; background:#fff; }.review-heading { display:flex; justify-content:space-between; align-items:center; }.review-heading span { font-size:11px; color:#93a0b4; }.review-card dl { margin:12px 0 0; }.review-card dl div { display:flex; justify-content:space-between; gap:18px; padding:13px 0; border-bottom:1px solid #edf0f5; font-size:13px; }.review-card dl div:last-child { border:0; }.review-card dt { flex:none; color:#8996a9; }.review-card dd { margin:0; text-align:right; overflow-wrap:anywhere; }.review-note { margin:16px 3px; color:#8996a9; font-size:12px; line-height:1.6; }.edit-button { width:100%; }
.marquee-columns { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:8px; padding:14px 18px 0; }
.marquee { height:150px; padding:0; touch-action:pan-y; }
.marquee-track { display:flex; flex-direction:column; width:100%; height:max-content; animation:drift-vertical 18s linear infinite; }
.player-group { display:flex; flex-direction:column; align-items:center; gap:12px; padding:0 0 12px; }
.player { width:100%; gap:5px; }
.player-avatar { width:50px; height:50px; }
.player-avatar svg { width:34px; height:34px; }
.marquee:nth-child(2) .marquee-track { animation-duration:21s; }
.marquee:nth-child(3) .marquee-track { animation-duration:24s; }
@keyframes drift-vertical { to { transform:translateY(-50%); } }
.marquee.paused .marquee-track { animation-play-state:paused; }
@media (hover: hover) { .marquee:hover .marquee-track { animation-play-state:paused; } }
@media (hover: none) { .marquee:hover:not(.paused) .marquee-track { animation-play-state:running; } }
@media (prefers-reduced-motion:reduce) { .marquee-track { animation:none !important; } .marquee { overflow-y:auto; } }

/* Compact form keeps the current player display intact. */
.quick-order { padding-bottom: 0; }
.compact-form { margin-top: 14px; }
.service-heading { margin: 0 0 9px; font-size: 18px; line-height: 1.4; font-weight: 700; }
.compact-fields { padding: 0; background: transparent; }
.compact-row { display: flex; align-items: center; min-height: 51px; gap: 9px; }
.compact-row + .compact-row { border-top: 1px solid #dfe5ef; }
.field-label { flex: 0 0 56px; font-size: 13px; font-weight: 600; color: #26344d; white-space: nowrap; }
.compact-options { display: flex; align-items: center; gap: 5px; min-width: 0; }
.compact-options button { min-height: 34px; border: 1px solid transparent; border-radius: 9px; padding: 0 8px; background: #f3f5f9; color: #69758b; font-size: 12px; white-space: nowrap; }
.compact-options button.selected { color: #2868dc; border-color: #bed2ff; background: #edf3ff; font-weight: 600; }
.compact-duration { display: flex; flex: 1; align-items: center; justify-content: flex-end; gap: 4px; color: #6d7b92; font-size: 12px; white-space: nowrap; }
.compact-duration button { width: 30px; height: 34px; padding: 0; border: 0; border-radius: 9px; color: #5b6c85; background: #f2f5fa; font-size: 20px; }
.compact-duration button:disabled { opacity: .35; }
.compact-row input { width: 100%; min-width: 0; height: 38px; padding: 0 12px; border: 0; border-radius: 9px; background: rgba(255,255,255,.65); color: #17233b; font: inherit; font-size: 13px; }
.compact-row input::placeholder { color: #a7b0bf; }
.split-row { gap: 8px; }
.split-item { display:flex; align-items:center; flex:1 1 0; min-width:0; gap:4px; }
.split-item .field-label { flex:0 0 auto; }
.split-item input, .split-item select { flex:1 1 0; min-width:0; width:0; }
.split-item select { height:38px; padding:0 22px 0 10px; border:0; border-radius:9px; background:rgba(255,255,255,.65) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2371809a' stroke-width='2'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E") no-repeat right 7px center; color:#53647e; font:inherit; font-size:12px; appearance:none; text-overflow:ellipsis; }
.compact-error { margin: 5px 2px 0; color: #bd4545; font-size: 12px; }
.compact-action { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin: 14px -16px 0; padding: 10px 16px calc(10px + env(safe-area-inset-bottom)); border-radius: 18px 18px 0 0; background: rgba(255,255,255,.92); }
.estimate { min-width: 0; display: flex; flex-direction: column; align-items: flex-start; gap: 1px; }
.estimate-label { color: #7c899f; font-size: 10px; line-height: 1.15; }
.estimate-price { color: #f25720; font-size: 23px; line-height: 1.05; letter-spacing: -.02em; }
.estimate-price small { font-size: 14px; }
.estimate-note { color: #9aa4b3; font-size: 10px; line-height: 1.2; }
.compact-action button { min-height: 44px; min-width: 118px; padding: 0 20px; border: 0; border-radius: 24px; color: #fff; background: #ff5a13; font-size: 15px; font-weight: 600; white-space: nowrap; }
.header { min-height: 52px; margin-bottom: 8px; }
.quick-order { position: relative; }
.header { position: absolute; top: 8px; left: 8px; z-index: 5; min-height: 0; margin: 0; }
.header.header-review { position: relative; top: auto; left: auto; min-height: 52px; margin-bottom: 8px; }
.back { width:44px; height:44px; background:rgba(255,255,255,.48); border:1px solid rgba(255,255,255,.72); box-shadow:0 4px 16px rgba(34,48,78,.08), inset 0 1px rgba(255,255,255,.7); -webkit-backdrop-filter:blur(24px) saturate(180%); backdrop-filter:blur(24px) saturate(180%); }
.back:active { background:rgba(255,255,255,.75); }
.game-row { position:relative; }
.game-menu { margin-left:auto; position:relative; flex:none; }
.dropdown-trigger { display:grid; place-items:center; width:34px; height:34px; border:0; border-radius:10px; color:#71809a; background:#f3f5f9; }
.dropdown-trigger svg { width:18px; height:18px; fill:none; stroke:currentColor; stroke-width:1.8; stroke-linecap:round; stroke-linejoin:round; }
.dropdown-panel { position:absolute; z-index:20; top:calc(100% + 5px); right:0; min-width:150px; padding:5px; border:1px solid rgba(255,255,255,.8); border-radius:14px; background:rgba(249,251,255,.92); box-shadow:0 8px 25px rgba(34,48,78,.16); -webkit-backdrop-filter:blur(24px); backdrop-filter:blur(24px); }
.dropdown-panel button { display:flex; justify-content:space-between; align-items:center; gap:12px; width:100%; min-height:40px; padding:0 10px; border:0; border-radius:9px; background:transparent; color:#26344d; text-align:left; font-size:13px; }
.dropdown-panel button:hover,.dropdown-panel button:focus-visible { background:#edf2fb; }
.dropdown-panel span { color:#2868dc; }
.compact-duration.people { flex:none; justify-content:flex-start; }
.quick-order :deep(.marquee-scene) { --marquee-height: min(384px, max(180px, calc(100dvh - 385px))); }
@media (max-width: 360px) { .field-label { flex-basis: 52px; font-size: 12px; } .compact-options button { padding: 0 5px; font-size: 11px; } .compact-row { gap: 5px; } .compact-duration { gap: 2px; } .compact-duration button { width: 26px; } }
.service-title-row { display:flex; align-items:baseline; justify-content:space-between; gap:8px; }
.required-legend { color:#7c899f; font-size:12px; }
.required-mark { margin-left:2px; color:#c84b36; font-size:12px; font-weight:600; }
.compact-row .field-label { position:relative; }
.compact-row .required-mark { position:absolute; top:-2px; right:-5px; }
.split-item { gap:8px; }
.compact-error { min-height:20px; margin:7px 2px 0; font-size:12px; line-height:1.6; }
.compact-limit-hint { margin:5px 2px 0; color:#7c899f; font-size:11px; }
.form-ready { color:#4e8067; }
.compact-action button:disabled { background:#f1d8cd; color:#916b5c; cursor:not-allowed; }
.quick-order :deep(.marquee-scene) { --marquee-height:min(384px, max(160px, calc(100dvh - 415px))); }
</style>
