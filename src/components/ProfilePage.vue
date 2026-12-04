<script setup>
import GlassIconButton from './GlassIconButton.vue'
import { ref } from 'vue'

const view = ref('')
const menu = [
  { label: '订单', icon: 'orders', color: 'blue' },
  { label: '动态', icon: 'moments', color: 'indigo' },
  { label: '收藏', icon: 'favorites', color: 'purple' },
  { label: '足迹', icon: 'history', color: 'sky' },
]
const settings = [
  { label: '客服', icon: 'service', color: 'green' },
  { label: '设置', icon: 'settings', color: 'slate' },
]
const posts = [
  { name: '用户 A', time: '今天 14:20', text: '今天和队友配合得很默契，记录一下这次游戏体验。' },
  { name: '用户 B', time: '昨天 20:10', text: '分享一个轻松愉快的游戏时刻。' },
]
function show(label) { view.value = label; window.scrollTo({ top: 0, behavior: 'auto' }) }
function goBack() { view.value = ''; window.scrollTo({ top: 0, behavior: 'auto' }) }
</script>

<template>
  <div class="profile">
    <svg class="profile-symbols" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
      <symbol id="p-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path d="M4.5 20v-1a7.5 7.5 0 0 1 15 0v1"/></symbol>
      <symbol id="p-orders" viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/></symbol>
      <symbol id="p-moments" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/><path d="M8 11h.01M12 11h.01M16 11h.01M9 15c1.8 1.4 4.2 1.4 6 0"/></symbol>
      <symbol id="p-favorites" viewBox="0 0 24 24"><path d="M6 4h12v16l-6-4-6 4z"/></symbol>
      <symbol id="p-history" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/><path d="M12 7v5l3 2"/></symbol>
      <symbol id="p-service" viewBox="0 0 24 24"><path d="M4 13v-2a8 8 0 0 1 16 0v2M4 13v3h3v-5H5a1 1 0 0 0-1 1m16 1v3h-3v-5h2a1 1 0 0 1 1 1M17 19h-4"/></symbol>
      <symbol id="p-settings" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6 7 7m10 10 1.4 1.4M18.4 5.6 17 7M7 17l-1.4 1.4"/><circle cx="12" cy="12" r="7"/></symbol>
    </svg>

    <template v-if="!view">
      <header class="identity">
        <span class="avatar"><svg><use href="#p-user"/></svg></span>
        <span><strong>用户昵称</strong><small>平台用户 · 示例账号</small></span>
      </header>
      <section class="membership" aria-label="会员信息示例">
        <div class="membership-title"><span class="shield">✦</span><strong>会员等级</strong><span class="demo">示例</span></div>
        <div class="benefits">
          <button type="button" @click="show('钱包')"><span>钱包 ›</span><b>1280 <small>金币</small></b></button>
          <button type="button" @click="show('卡包')"><span>卡包 ›</span><b>6 <small>张</small></b></button>
          <button type="button" @click="show('成长')"><span>成长</span><i><em></em></i><b>1250</b></button>
        </div>
      </section>
      <div class="shortcuts">
        <button type="button" @click="show('订单动态')"><strong>订单动态</strong><span>服务已开始</span><i>›</i></button>
        <button type="button" @click="show('待评价')"><strong>待评价</strong><span>查看待评价订单</span><i>›</i></button>
      </div>
      <div v-for="(group, index) in [menu, settings]" :key="index" class="menu-group" :aria-label="index === 0 ? '常用功能' : '客服与设置'">
        <button v-for="item in group" :key="item.label" type="button" class="menu-row" @click="show(item.label)">
          <span class="menu-icon" :class="item.color"><svg><use :href="`#p-${item.icon}`"/></svg></span>
          <span class="menu-label">{{ item.label }}</span><span class="chevron">›</span>
        </button>
      </div>
    </template>
    <template v-else>
      <header class="subhead"><GlassIconButton aria-label="返回我的" @click="goBack" /><h1>{{ view }}</h1></header>
      <template v-if="view === '动态'">
        <div class="feed-intro"><strong>平台动态</strong><span>全平台公开动态 · 示例内容</span></div>
        <article v-for="post in posts" :key="post.name" class="post">
          <div class="post-heading"><span class="post-avatar"><svg><use href="#p-user"/></svg></span><span><strong>{{ post.name }}</strong><small>{{ post.time }}</small></span></div>
          <p>{{ post.text }}</p>
        </article>
      </template>
      <div v-else class="placeholder"><strong>{{ view }}</strong><p>这是交互原型，相关功能尚未接入。</p></div>
    </template>
  </div>
</template>

<style scoped>
.profile { padding-top: 16px; color: #17233b; }
.profile-symbols { position: absolute; width: 0; height: 0; overflow: hidden; }
.identity { display: flex; gap: 14px; align-items: center; padding: 12px 2px 22px; }
.avatar { width: 64px; height: 64px; flex: none; display: grid; place-items: center; border-radius: 50%; color: #536c94; background: #dbe5f5; }
.avatar svg { width: 34px; height: 34px; fill: none; stroke: currentColor; stroke-width: 1.6; }
.identity strong { display: block; font-size: 24px; }.identity small { display: block; margin-top: 5px; color: #78869c; font-size: 13px; }
.membership { padding: 20px; color: white; border-radius: 24px; background: linear-gradient(145deg,#8baad1,#506e9f); box-shadow: 0 10px 24px #506e9f24; }
.membership-title { display: flex; gap: 9px; align-items: center; padding-bottom: 16px; border-bottom: 1px solid #ffffff45; font-size: 19px; }
.shield { display: grid; place-items: center; width: 28px; height: 28px; background: #ffffff35; border-radius: 10px; }.demo { font-size: 11px; opacity: .75; margin-left: auto; }
.benefits { display: grid; grid-template-columns: repeat(3,1fr); padding-top: 14px; gap: 8px; }.benefits button { min-width: 0; padding: 0; border: 0; color: white; text-align: left; background: transparent; }.benefits span { display: block; opacity: .87; font-size: 13px; }.benefits b { display: block; margin-top: 7px; font-size: 24px; }.benefits small { font-size: 12px; font-weight: 400; }.benefits i { display: block; width: 100%; height: 4px; border-radius: 4px; background: #ffffff55; margin-top: 8px; }.benefits em { display: block; width: 62%; height: 4px; border-radius: 4px; background: #e1f1ff; }.benefits i + b { margin-top: 3px; }
.shortcuts { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin: 14px 0; }.shortcuts button { position: relative; min-height: 94px; padding: 16px; border: 0; border-radius: 20px; text-align: left; color: #17233b; background: #e4ecfb; }.shortcuts button + button { background: #f9eae9; }.shortcuts strong,.shortcuts span { display: block; }.shortcuts strong { font-size: 18px; }.shortcuts span { margin-top: 8px; font-size: 13px; color: #7b879b; }.shortcuts i { position: absolute; right: 14px; bottom: 14px; font-style: normal; color: #8e9aae; font-size: 25px; }
.menu-group { padding: 2px 15px; margin-top: 12px; border-radius: 20px; background: rgba(255,255,255,.78); }.menu-row { display: flex; align-items: center; gap: 13px; width: 100%; min-height: 59px; padding: 8px 0; border: 0; background: transparent; color: inherit; text-align: left; }.menu-row + .menu-row { border-top: 1px solid #e9edf4; }.menu-icon { display: grid; place-items: center; flex: none; width: 37px; height: 37px; color: white; border-radius: 12px; background: #809fc9; }.menu-icon svg,.post-avatar svg { width: 22px; height: 22px; fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }.indigo { background: #8292d0; }.purple { background: #a095d9; }.sky { background: #7db5e8; }.green { background: #74bda7; }.slate { background: #a0adbf; }.menu-label { flex: 1; font-size: 16px; font-weight: 600; }.chevron { color: #9ba6b8; font-size: 25px; }
.subhead { display: flex; align-items: center; gap: 12px; min-height: 60px; }.subhead button { display: grid; place-items: center; width: 40px; height: 40px; border: 0; border-radius: 50%; background: white; color: #17233b; font-size: 28px; }.subhead h1 { font-size: 22px; }.feed-intro { display: flex; justify-content: space-between; align-items: baseline; margin: 24px 2px 12px; }.feed-intro strong { font-size: 18px; }.feed-intro span { color: #8793a6; font-size: 12px; }.post,.placeholder { padding: 19px; margin-bottom: 10px; border-radius: 20px; background: #fff; }.post-heading { display: flex; gap: 10px; align-items: center; }.post-heading strong,.post-heading small { display: block; }.post-heading small { margin-top: 3px; font-size: 12px; color: #99a3b2; }.post-avatar { display: grid; place-items: center; width: 38px; height: 38px; border-radius: 50%; color: #6683ad; background: #e9effa; }.post p,.placeholder p { margin: 14px 0 0; color: #647189; font-size: 14px; line-height: 1.6; }.placeholder { margin-top: 24px; }

/* Keep the overview compact while leaving the detail pages unchanged. */
.profile { padding-top: 4px; }
.identity { padding: 8px 2px 14px; gap: 12px; }
.avatar { width: 52px; height: 52px; }
.avatar svg { width: 28px; height: 28px; }
.identity strong { font-size: 20px; }
.identity small { margin-top: 3px; font-size: 12px; }
.membership { padding: 14px 16px; border-radius: 20px; }
.membership-title { padding-bottom: 10px; font-size: 16px; }
.shield { width: 24px; height: 24px; border-radius: 8px; }
.benefits { padding-top: 10px; }
.benefits b { font-size: 20px; margin-top: 4px; }
.benefits i { margin-top: 6px; }
.shortcuts { gap: 10px; margin: 10px 0; }
.shortcuts button { min-height: 68px; padding: 11px 14px; border-radius: 16px; }
.shortcuts strong { font-size: 15px; }
.shortcuts span { margin-top: 4px; font-size: 12px; }
.shortcuts i { right: 12px; bottom: 9px; font-size: 21px; }
.menu-group { padding: 2px 15px; margin-top: 0; border-radius: 18px; }
.menu-group + .menu-group { margin-top: 10px; }
.menu-row { min-height: 48px; padding: 5px 0; }
.menu-icon { width: 34px; height: 34px; border-radius: 11px; }
</style>
