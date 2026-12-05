<template>
  <router-view v-slot="{ Component, route }">
    <transition name="fade-transform" mode="out-in">
      <div v-if="Component" :key="route.fullPath" class="w-full h-full">
        <suspense>
          <template #default>
            <keep-alive :include="layoutKeepAliveIncludes">
              <component :is="Component" />
            </keep-alive>
          </template>
          <template #fallback>
            <div>Loading...</div>
          </template>
        </suspense>
      </div>
    </transition>
  </router-view>
</template>

<script lang="ts" setup>
const layoutKeepAliveIncludes = [
  'HomeCompanion',
  'HomeCompanionDetail',
  'HomeUserDetail',
  'HomeCompanionReviews',
  'HomePlayer',
  'HomeShop',
  'HomeOrder',
  'HomeOrderConfirm',
  'PointsShop',
  'PointsAddress',
  'PointsOrderConfirm',
  'PointsOrderList',
  'SettingsPassword',
  'SettingsProtocol',
  'SettingsCancelAccount',
  'DynamicRecommend',
  'DynamicFollow',
  'AnnouncementActivity',
  'AnnouncementPlatform',
  'ProfileAccountSettings',
  'ProfileUserHome',
  'ProfileWalletOverview',
  'ServiceOrderList',
  'UserOrderList',
  'AccompanyOrderList',
  'MessageIndex'
]
</script>

<style lang="scss">
.el-popup-parent--hidden {
  width: 100% !important;

  .fixed-header {
    padding-right: 15px;
  }
}
</style>
