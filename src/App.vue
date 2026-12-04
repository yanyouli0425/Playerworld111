<script setup>
import { ref, watch } from 'vue'
import { assetPath } from './data/assetPaths.js'
import MerchantPage from './components/MerchantPage.vue'
import JuryPage from './components/JuryPage.vue'
import MessagesPage from './components/MessagesPage.vue'
import ProfilePage from './components/ProfilePage.vue'
import QuickOrderPage from './components/QuickOrderPage.vue'
import GlassIconButton from './components/GlassIconButton.vue'
import { GlassTabBar, GlassTab } from '../vendor/glassy-liquid/src/vue/index.ts'
import { usePressFeedback } from './pressFeedback.js'

const appRoot = ref(null)
usePressFeedback(appRoot)
import SpecialOrdersPage from './components/SpecialOrdersPage.vue'
import MerchantOrderPage from './components/MerchantOrderPage.vue'

const tabs = [
  { id: 'home', label: '首页', icon: 'home' },
  { id: 'shops', label: '商家', icon: 'shop' },
  { id: 'jury', label: '陪审团', icon: 'jury' },
  { id: 'messages', label: '消息', icon: 'message' },
  { id: 'profile', label: '我的', icon: 'person' },
]
const currentTab = ref('home')
const destination = ref(null)
const destinationHistory = ref([])
const query = ref('')
const searchSubmitted = ref(false)

function open(title, detail = '') {
  destinationHistory.value.push(destination.value)
  destination.value = { title, detail }
  query.value = ''
  searchSubmitted.value = false
  window.scrollTo({ top: 0, behavior: 'auto' })
}
function openShop(options = {}) {
  destinationHistory.value.push(destination.value)
  destination.value = { title: '商家店铺', shopName: options.shopName || '星序电竞', tier: options.tier || '经济型', gameId: options.gameId || 'delta', category: options.category || 'experience' }
  window.scrollTo({ top: 0, behavior: 'auto' })
}
function selectTab(id) {
  currentTab.value = id
  destination.value = null
  destinationHistory.value = []
  window.scrollTo({ top: 0, behavior: 'auto' })
}
function back() { destination.value = destinationHistory.value.pop() || null }
function handleKey(event) {
  if (event.key === 'Escape' && destination.value && !(event.target instanceof HTMLSelectElement)) back()
}
watch(destination, value => { document.title = value ? `${value.title} · 平台原型` : '平台首页原型' })
</script>

<template>
  <div ref="appRoot" class="app-shell" @keydown="handleKey">
    <svg class="symbol-bank" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
      <symbol id="search" viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="6.6"/><path d="m16 16 4.2 4.2"/></symbol>
      <symbol id="home" viewBox="0 0 24 24"><path d="M3 10.4 12 3l9 7.4M5.5 9.5v10h5v-6h3v6h5v-10"/></symbol>
      <symbol id="shop" viewBox="0 0 24 24"><path d="M4 9v10h16V9M3 9l2-5h14l2 5M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0M9 19v-5h6v5"/></symbol>
      <symbol id="jury" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3"/><path d="M5.5 20v-1a6.5 6.5 0 0 1 13 0v1zM5.5 5.8a2.8 2.8 0 0 0 0 5.5M18.5 5.8a2.8 2.8 0 0 1 0 5.5M2.5 19a5.6 5.6 0 0 1 2-4.3M21.5 19a5.6 5.6 0 0 0-2-4.3"/></symbol>
      <symbol id="message" viewBox="0 0 24 24"><path d="M20.5 11.5a8.5 8.5 0 0 1-8.7 8.5 9.2 9.2 0 0 1-3.5-.7L4 20.5l1.2-4A8.5 8.5 0 1 1 20.5 11.5Z"/><path d="M8 11.5h.01M12 11.5h.01M16 11.5h.01" stroke-width="3" stroke-linecap="round"/></symbol>
      <symbol id="person" viewBox="0 0 24 24"><circle cx="12" cy="7.6" r="3.5"/><path d="M4.5 20v-1a7.5 7.5 0 0 1 15 0v1z"/></symbol>
      <symbol id="back" viewBox="0 0 24 24"><path d="m14.5 5-7 7 7 7"/></symbol>
    </svg>

    <main id="main-content" class="page" :class="{ 'is-detail': destination }">
      <QuickOrderPage v-if="destination?.title === '快速下单'" @back="back" />
      <SpecialOrdersPage v-else-if="destination?.title === '特色订单'" @back="back" @open-shop="openShop" />
      <MerchantOrderPage v-else-if="destination?.title === '商家店铺'" :shop-name="destination.shopName" :tier="destination.tier" :game-id="destination.gameId" :initial-category="destination.category" @back="back" />
      <template v-else-if="destination">
        <header class="detail-header">
          <GlassIconButton aria-label="返回" @click="back" />
          <h1>{{ destination.title }}</h1>
        </header>
        <section class="detail-content" aria-live="polite">
          <template v-if="destination.title === '搜索'">
            <form class="search-form" @submit.prevent="searchSubmitted = true">
              <svg aria-hidden="true"><use href="#search" /></svg>
              <input v-model="query" aria-label="搜索" placeholder="搜索内容待确认" />
              <button type="submit">搜索</button>
            </form>
            <p class="detail-copy">{{ searchSubmitted ? '搜索范围和结果待确认' : '搜索范围待确认' }}</p>
          </template>
          <template v-else>
            <div class="placeholder-symbol" aria-hidden="true">···</div>
            <h2>页面内容待确认</h2>
            <p class="detail-copy">{{ destination.detail || '当前为交互原型，具体内容和业务规则待确认。' }}</p>
          </template>
        </section>
      </template>

      <template v-else-if="currentTab === 'home'">
        <header class="page-header">
          <h1>首页</h1>
          <GlassIconButton icon="search" aria-label="搜索" @click="open('搜索')" />
        </header>
        <section class="home-grid" aria-label="下单和商品">
          <div class="grid-column">
            <button class="entry-tile quick" type="button" @click="open('快速下单')"><span class="tile-title">快速下单</span><span class="tile-subtitle">按需求发起</span></button>
            <button class="product-tile" type="button" aria-label="体验单演示商品，查看商家店铺" @click="openShop({ category: 'experience' })"><img :src="assetPath('/images/experience.png')" alt="体验单演示商品" /></button>
            <button class="product-tile" type="button" aria-label="趣味单演示商品，查看商家店铺" @click="openShop({ category: 'fun', shopName: '同行电竞', tier: '标准型' })"><img :src="assetPath('/images/fun.png')" alt="趣味单演示商品" /></button>
            <button class="product-tile" type="button" aria-label="体验单演示商品，查看商家店铺" @click="openShop({ category: 'experience', shopName: '云间电竞', tier: '舒适型' })"><img :src="assetPath('/images/experience.png')" alt="体验单演示商品" /></button>
          </div>
          <div class="grid-column">
            <button class="entry-tile featured" type="button" @click="open('特色订单')"><span class="tile-title">特色订单</span><span class="tile-subtitle">体验单 · 护航单 · 趣味单</span></button>
            <button class="entry-tile deals" type="button" @click="open('特价团')"><span class="tile-title">特价团</span></button>
            <button class="product-tile" type="button" aria-label="护航单演示商品，查看商家店铺" @click="openShop({ category: 'escort', shopName: '远航电竞', tier: '高端型' })"><img :src="assetPath('/images/escort.png')" alt="护航单演示商品" /></button>
            <button class="product-tile" type="button" aria-label="陪玩单演示商品，查看商家店铺" @click="openShop({ category: 'companion' })"><img :src="assetPath('/images/companion.png')" alt="陪玩单演示商品" /></button>
          </div>
        </section>
      </template>

      <MerchantPage v-else-if="currentTab === 'shops'" @open-shop="openShop" />
      <JuryPage v-else-if="currentTab === 'jury'" />
      <MessagesPage v-else-if="currentTab === 'messages'" />
      <ProfilePage v-else-if="currentTab === 'profile'" />
    </main>

    <nav v-if="!destination" class="liquid-nav" aria-label="主导航">
      <GlassTabBar class="liquid-tabbar" :value="currentTab" @value-change="selectTab" appearance="light" material="regular" :blur="2" :refraction="16" :bezel="10" :specular="0.9" :dispersion="0.025" profile="squircle" aria-label="页面切换">
        <GlassTab v-for="tab in tabs" :key="tab.id" :value="tab.id" :aria-label="tab.label" aria-controls="main-content">
          <span class="liquid-tab-label"><svg aria-hidden="true"><use :href="`#${tab.icon}`" /></svg><span>{{ tab.label }}</span></span>
        </GlassTab>
      </GlassTabBar>
    </nav>
  </div>
</template>
