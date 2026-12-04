<script setup>
import { computed, ref, onMounted, onBeforeUnmount, nextTick } from 'vue'
import { HOURLY_RATE, formatPrice as money } from '../data/pricing.js'
import { getPlayerLevel } from '../data/playerLevels.js'
import { missingOrderFields } from '../data/orderRules.js'
const props = defineProps({ order: { type: Object, required: true }, players: { type: Array, required: true } })
const emit = defineEmits(['back'])
const method = ref('wechat')
const paid = ref(false)
const title = ref(null)
const failedImages = ref(new Set())
const total = computed(() => props.players.length * props.order.hours * HOURLY_RATE)
const canPay = computed(() => !missingOrderFields(props.order).length && props.players.length === props.order.people && new Set(props.players.map(player => player.userId)).size === props.players.length && total.value > 0)
const methods = [{ id: 'wechat', label: '微信支付', detail: '使用微信完成付款', mark: '微' }, { id: 'alipay', label: '支付宝', detail: '使用支付宝完成付款', mark: '支' }]
const methodName = computed(() => methods.find(item => item.id === method.value)?.label)
const previousTitle = document.title
onMounted(() => { document.title = '付款 · ABC'; title.value?.focus({ preventScroll: true }) })
onBeforeUnmount(() => { document.title = previousTitle })
async function pay() {
  if (paid.value || !canPay.value) return
  paid.value = true
  document.title = '演示付款完成 · ABC'
  await nextTick()
  title.value?.focus({ preventScroll: true })
}
</script>

<template>
  <div class="payment-page" @keydown.esc.stop.prevent="emit('back')">
    <header class="payment-header"><button type="button" class="payment-back" aria-label="返回选择陪玩" @click="emit('back')"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14.5 5-7 7 7 7" /></svg></button><h1 ref="title" tabindex="-1">{{ paid ? '付款结果' : '付款' }}</h1><span class="payment-brand">ABC</span></header>
    <div v-if="!paid" class="payment-content">
      <section class="payment-amount" aria-label="待付款金额"><span>待付款</span><strong><small>¥</small>{{ money(total) }}</strong><p>陪玩服务 · {{ order.game }}</p></section>
      <section class="payment-card" aria-labelledby="payment-order-title">
        <div class="payment-card-heading"><h2 id="payment-order-title">订单信息</h2><span>{{ players.length }} 位陪玩 · {{ order.hours }} 小时</span></div>
        <div class="payment-players" aria-label="已确认陪玩">
          <article v-for="player in players" :key="player.userId" class="payment-player">
            <span class="payment-avatar"><img v-if="!failedImages.has(player.userId)" :src="player.img" :alt="player.name" @error="failedImages = new Set([...failedImages, player.userId])" /><span v-else>{{ player.name[0] }}</span></span>
            <div><strong>{{ player.name }} <span class="companion-gender" :class="player.gender" role="img" :aria-label="player.gender === 'female' ? '女' : '男'">{{ player.gender === 'female' ? '♀' : '♂' }}</span></strong><span class="payment-shop">@{{ player.shop }}</span></div>
            <img class="payment-level" :src="getPlayerLevel(order.playerLevel).badge" :alt="order.playerLevel" />
          </article>
        </div>
        <dl class="payment-order-info"><div><dt>游戏信息</dt><dd>{{ order.gameInfo }}</dd></div><div v-if="order.requirement"><dt>服务要求</dt><dd class="payment-requirement">{{ order.requirement }}</dd></div><div><dt>陪玩费用 <small>¥{{ HOURLY_RATE }} × {{ players.length }} 人 × {{ order.hours }} 小时</small></dt><dd>¥{{ money(total) }}</dd></div><div><dt>其他费用</dt><dd>¥0</dd></div></dl>
      </section>
      <fieldset class="payment-card payment-methods"><legend>支付方式</legend><label v-for="item in methods" :key="item.id" class="payment-method" :class="{ chosen: method === item.id }"><span class="method-icon" :class="item.id" aria-hidden="true">{{ item.mark }}</span><span class="method-copy"><strong>{{ item.label }}</strong><small>{{ item.detail }}</small></span><input v-model="method" type="radio" name="payment-method" :value="item.id" :aria-label="item.label" /></label></fieldset>
    </div>
    <section v-else class="payment-result" aria-labelledby="payment-result-title" role="status">
      <div class="payment-result-check" aria-hidden="true">✓</div><span class="payment-result-tag">演示付款完成</span><h2 id="payment-result-title">这一局，准备开场</h2><strong class="payment-result-amount">¥{{ money(total) }}</strong><p>{{ methodName }} · {{ players.map(player => player.name).join('、') }}</p><div class="payment-result-info">{{ order.game }}<span>{{ players.length }} 位陪玩 · {{ order.hours }} 小时</span></div><p class="payment-result-note">这是付款流程演示，没有实际扣款或创建真实订单。</p>
    </section>
    <footer class="payment-footer">
      <template v-if="!paid"><div class="payment-footer-summary"><span>实付款 <strong>¥{{ money(total) }}</strong></span><small>{{ methodName }}</small></div><button type="button" class="payment-submit" :disabled="!canPay" @click="pay">确认支付 ¥{{ money(total) }}</button><p>演示模式 · 不会实际扣款</p></template>
      <template v-else><button type="button" class="payment-submit" @click="emit('back')">返回订单</button><p>演示付款结果</p></template>
    </footer>
  </div>
</template>

<style scoped>
.payment-page { position:fixed; inset:0 auto 0 50%; transform:translateX(-50%); z-index:30; width:min(100%,480px); height:100dvh; display:grid; grid-template-rows:auto minmax(0,1fr) auto; background:radial-gradient(ellipse at 90% 0%,#e9eafb 0%,transparent 45%),#f4f6fb; color:#17233b; }
.payment-header { display:flex; align-items:center; gap:12px; padding:calc(12px + env(safe-area-inset-top)) 16px 6px; }.payment-header h1 { margin:0; font-size:18px; font-weight:650; outline:none; }.payment-brand { margin-left:auto; color:#8290a9; font-size:13px; letter-spacing:.15em; font-weight:650; }
.payment-back { display:grid; place-items:center; width:40px; height:40px; padding:0; border:1px solid #fff; border-radius:50%; background:#ffffff9c; color:#26344c; }.payment-back svg { width:22px; fill:none; stroke:currentColor; stroke-width:1.8; stroke-linecap:round; stroke-linejoin:round; }
.payment-content { display:flex; flex-direction:column; min-height:0; overflow:auto; padding:0 16px 16px; gap:12px; scrollbar-width:thin; }
.payment-amount { text-align:center; padding:12px 0 6px; }.payment-amount>span { color:#7f8ca3; font-size:13px; }.payment-amount>strong { display:block; margin-top:6px; color:#f25720; font-size:44px; line-height:1.1; letter-spacing:-.04em; font-variant-numeric:tabular-nums; }.payment-amount small { font-size:23px; margin-right:5px; }.payment-amount p { margin:8px 0 0; color:#8591a7; font-size:12px; }
.payment-card { padding:14px; margin:0; border:1px solid #fff; border-radius:20px; background:#ffffffda; min-width:0; }.payment-card-heading { display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:12px; }.payment-card-heading h2 { margin:0; font-size:16px; }.payment-card-heading>span { font-size:12px; color:#8793a7; }
.payment-players { display:flex; gap:8px; overflow-x:auto; padding-bottom:8px; scrollbar-width:none; -ms-overflow-style:none; }.payment-player { display:flex; align-items:center; gap:8px; flex:0 0 auto; min-width:180px; padding:10px; border:1px solid #e8edf6; border-radius:12px; background:#f6f8fd; }.payment-avatar { display:grid; place-items:center; width:34px; height:38px; flex:none; overflow:hidden; border-radius:9px; background:#e8edf6; color:#8291a8; }.payment-avatar img { width:100%; height:100%; object-fit:cover; }.payment-player strong { font-size:14px; }.payment-player .companion-gender { font-size:11px; }.payment-shop { display:block; color:#8995aa; font-size:11px; margin-top:4px; }.payment-level { width:23px; height:23px; margin-left:auto; }
.payment-order-info { margin:4px 0 0; border-top:1px solid #edf0f6; padding-top:5px; }.payment-order-info>div { display:flex; justify-content:space-between; gap:12px; padding:6px 0; font-size:12px; line-height:1.5; }.payment-order-info dt { flex:none; color:#8591a7; }.payment-order-info dt small { font-size:11px; margin-left:3px; }.payment-order-info dd { margin:0; color:#4f607a; text-align:right; overflow-wrap:anywhere; }.payment-requirement { max-height:36px; overflow:auto; }
.payment-methods { position:relative; padding-top:36px; }.payment-methods legend { float:left; padding:0; position:absolute; top:14px; left:14px; font-size:16px; font-weight:650; }.payment-method { display:flex; align-items:center; gap:11px; padding:11px 0; cursor:pointer; }.payment-method+.payment-method { border-top:1px solid #edf0f6; }.method-icon { display:grid; place-items:center; width:35px; height:35px; flex:none; border-radius:11px; color:#fff; font-size:20px; font-weight:650; }.wechat { background:#32b971; }.alipay { background:#319de8; }.method-copy { flex:1; }.method-copy strong { font-size:14px; font-weight:600; }.method-copy small { display:block; margin-top:3px; color:#96a0b2; font-size:11px; }.payment-method input { width:18px; height:18px; accent-color:#ff5a13; margin:0; }
.payment-footer { padding:10px 16px calc(10px + env(safe-area-inset-bottom)); border-top:1px solid #fff; border-radius:22px 22px 0 0; background:#ffffffe8; box-shadow:0 -6px 24px #263c6c04; }.payment-footer-summary { display:flex; justify-content:space-between; align-items:center; margin-bottom:9px; color:#7f8da4; font-size:12px; }.payment-footer-summary strong { color:#f25720; font-size:21px; margin-left:6px; font-variant-numeric:tabular-nums; }.payment-footer-summary small { color:#8e9baf; font-size:12px; }.payment-submit { width:100%; min-height:46px; border:0; border-radius:25px; background:#ff5a13; color:#fff; font-size:16px; font-weight:650; }.payment-submit:disabled { opacity:.5; cursor:not-allowed; }.payment-footer p { text-align:center; margin:7px 0 0; color:#9ba6b7; font-size:11px; }
.payment-result { display:flex; flex-direction:column; align-items:center; justify-content:center; min-height:0; overflow:auto; padding:20px 24px; text-align:center; }.payment-result-check { display:grid; place-items:center; width:70px; height:70px; margin-bottom:17px; border-radius:50%; color:#4c9671; background:#e2f1e9; font-size:34px; }.payment-result-tag { color:#6f937f; font-size:13px; }.payment-result h2 { font-size:25px; margin:10px 0 14px; }.payment-result-amount { font-size:38px; color:#f25720; letter-spacing:-.04em; }.payment-result>p { color:#8693a9; font-size:13px; line-height:1.7; }.payment-result-info { width:100%; padding:17px; border-radius:16px; border:1px solid #fff; background:#ffffffa6; margin-top:15px; color:#52647f; font-size:15px; }.payment-result-info span { display:block; color:#94a0b2; font-size:12px; margin-top:7px; }.payment-result .payment-result-note { max-width:260px; margin-top:22px; font-size:12px; }
@media(max-height:700px) { .payment-amount { padding-top:5px; }.payment-amount>strong { font-size:36px; }.payment-card { padding:11px 12px; }.payment-content { gap:9px; }.payment-card-heading { margin-bottom:8px; }.payment-methods { padding-top:32px; }.payment-method { padding:8px 0; }.payment-methods legend { top:11px; left:12px; }.payment-footer { padding-top:8px; }.payment-submit { min-height:42px; } }
.payment-players::-webkit-scrollbar { display:none; width:0; height:0; }
</style>
