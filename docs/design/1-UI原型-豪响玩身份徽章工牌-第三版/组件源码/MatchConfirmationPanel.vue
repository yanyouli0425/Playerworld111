<script setup>
defineProps({ title: { type:String, default:'确认订单' }, amountLabel: { type:String, default:'合计' }, amount: { type:[String,Number], default:0 }, amountDetail: { type:String, default:'' }, actionLabel: { type:String, default:'立即支付' }, disabled:Boolean, configuring:Boolean })
defineEmits(['confirm'])
</script>

<template>
  <section class="match-confirmation-panel" :class="{'is-configuring':configuring,'has-status':!!$slots.status}" aria-labelledby="match-confirmation-title">
    <header class="match-confirmation-heading"><h2 id="match-confirmation-title">{{ title }}</h2><slot name="heading"/></header>
    <div class="match-confirmation-body"><slot/></div>
    <div v-if="$slots.status" class="match-confirmation-status"><slot name="status"/></div>
    <div class="match-confirmation-action"><div><span>{{ amountLabel }} <small v-if="amountDetail">{{ amountDetail }}</small></span><strong><small>¥</small>{{ amount }}</strong></div><button type="button" :disabled="disabled" @click="$emit('confirm')">{{ actionLabel }}</button></div>
    <p class="match-confirmation-note"><slot name="note"/></p>
  </section>
</template>

<style>
/* The original quick-order confirmation is the shared visual baseline. */
.match-confirmation-panel { --match-roster-height:clamp(100px,calc((var(--app-width) - 52px) / 3),128px);position:relative;z-index:4;display:grid;grid-template-rows:22px var(--match-roster-height) 46px 14px;row-gap:3px;align-content:start;min-height:0;height:calc(var(--match-roster-height) + 107px + env(safe-area-inset-bottom,0px));box-sizing:border-box;padding:8px 16px calc(6px + env(safe-area-inset-bottom,0px));border:1px solid #fff;border-radius:22px 22px 0 0;background:#ffffffed;box-shadow:0 -8px 30px #263c6c06;color:#17233b; }
.match-confirmation-panel.is-configuring { --match-roster-height:93px; }
.match-confirmation-panel.has-status { height:calc(var(--match-roster-height) + 124px + env(safe-area-inset-bottom,0px));grid-template-rows:22px var(--match-roster-height) 14px 46px 14px; }
.match-confirmation-heading { display:flex;align-items:center;justify-content:space-between;gap:7px;min-width:0;min-height:0;margin:0; }
.match-confirmation-heading h2 { flex:none;margin:0;font-size:17px;line-height:22px;white-space:nowrap; }
.match-confirmation-heading>span { margin-left:auto;min-width:0;overflow:hidden;text-overflow:ellipsis;font-size:11px;color:#71809a;white-space:nowrap; }
.match-confirmation-heading>button { flex:none;margin-left:auto;padding:2px 0;border:0;background:transparent;color:#71809a;font:inherit;font-size:12px;white-space:nowrap;cursor:pointer; }
.match-confirmation-heading>span+button { margin-left:0; }
.match-confirmation-body { min-width:0;min-height:0;height:100%; }
.match-confirmation-status { min-width:0; }
.match-confirmation-status p { margin:0;color:#7495b8;font-size:10px;line-height:14px; }
.match-confirmation-status [role="alert"] { color:#d9546d; }
.match-confirmation-action { display:flex;align-items:center;justify-content:space-between;gap:12px;min-width:0;min-height:0; }
.match-confirmation-action>div { min-width:0; }
.match-confirmation-action span { display:block;color:#75839c;font-size:11px;white-space:nowrap; }
.match-confirmation-action span>small { margin-left:6px;font-size:12px;color:#8b96a8; }
.match-confirmation-action strong { display:block;color:var(--brand-red);font-size:26px;letter-spacing:-.04em;line-height:1.2;font-variant-numeric:tabular-nums; }
.match-confirmation-action strong>small { margin-right:4px;font-size:17px; }
.match-confirmation-action>button { flex:none;width:auto;min-height:40px;padding:0 24px;margin:0;font:inherit;font-weight:600;font-size:14px;border:0;border-radius:26px;background:var(--brand-red);color:#fff;transition:transform .2s,box-shadow .2s;cursor:pointer; }
.match-confirmation-action>button:disabled { opacity:.42;cursor:default; }
.match-confirmation-action>button:not(:disabled):hover { transform:translateY(-2px); }
.match-confirmation-action>button:not(:disabled):active { transform:scale(.97); }
.match-confirmation-heading>button:focus-visible,.match-confirmation-action>button:focus-visible { outline:2px solid #5c9ef1;outline-offset:3px; }
.match-confirmation-note { margin:0;min-width:0;overflow:hidden;text-overflow:ellipsis;color:#8c97aa;font-size:10px;line-height:14px;white-space:nowrap; }
@media(max-width:374px) { .match-confirmation-heading>span { font-size:10px; }.match-confirmation-heading>button { font-size:11px; }.match-confirmation-action>button { padding-inline:18px;font-size:13px; }.match-confirmation-action span>small { font-size:10px; } }
@media(prefers-reduced-motion:reduce) { .match-confirmation-action>button { transition:none; } }
</style>
