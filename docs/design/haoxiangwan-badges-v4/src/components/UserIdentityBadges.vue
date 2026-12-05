<script setup>
import { computed } from 'vue'
import { spendingBadge, shopFanBadge } from '../data/userIdentityBadges.js'
const props = defineProps({ consumptionLevel: { type:Number, default:0 }, fanLevel: { type:Number, default:0 }, shopName: { type:String, default:'' }, fanName: { type:String, default:'' }, compact:Boolean, shortFan:Boolean })
const spending = computed(() => spendingBadge(props.consumptionLevel))
const fan = computed(() => shopFanBadge(props.fanLevel, props.shopName, props.fanName, props.shortFan))
</script>

<template>
  <span v-if="spending || fan" class="user-identity-badges" :class="{'is-compact':compact,'has-short-fan':shortFan}" aria-label="用户等级身份">
    <span v-if="spending" class="user-spending-badge" role="img" :aria-label="spending.label" :title="spending.label"><img :src="spending.src" alt="" width="96" height="48"/></span>
    <span v-if="fan" class="user-fan-badge" role="img" :aria-label="fan.label" :title="fan.label"><img :src="fan.src" alt="" width="150" height="48"/><span>{{ fan.name }}</span></span>
  </span>
</template>

<style scoped>
.user-identity-badges { --identity-badge-height:24px;display:inline-flex;align-items:center;gap:4px;flex:none;max-width:100%;vertical-align:middle;line-height:1;isolation:isolate; }
.user-identity-badges.is-compact { --identity-badge-height:20px;gap:3px; }
.user-spending-badge,.user-fan-badge { position:relative;display:block;flex:none;height:var(--identity-badge-height);filter:none; }
.user-spending-badge { width:calc(var(--identity-badge-height) * 2); }.user-fan-badge { width:calc(var(--identity-badge-height) * 3.125); }
.user-identity-badges img { display:block;width:100%;height:100%;object-fit:contain;border:0;image-rendering:auto; }
.user-fan-badge>span { position:absolute;left:33%;right:5%;top:0;display:flex;align-items:center;justify-content:center;height:100%;font-size:calc(var(--identity-badge-height) * .39);font-weight:650;color:#fff;text-shadow:0 1px 1px #7b183a2b;white-space:nowrap; }
.user-fan-badge>span { color:#fff; }
.has-short-fan .user-fan-badge { width:calc(var(--identity-badge-height) * 2.416667); }
.has-short-fan .user-fan-badge>span { left:42%;font-size:calc(var(--identity-badge-height) * .41); }
</style>
