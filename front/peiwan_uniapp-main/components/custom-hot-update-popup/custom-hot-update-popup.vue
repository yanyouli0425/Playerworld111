<template>
  <up-popup v-model:show="hotUpdateStore.modalVisible" mode="center" round="28rpx" :z-index="zIndex" :safe-area-inset-bottom="false" :close-on-click-overlay="!hotUpdateStore.isForce">
    <view class="bg-fff round-28 overflow-hidden" style="width: 620rpx">
      <view class="w-full relative">
        <image class="h-full w-full" src="/static/images/bg_update.png" mode="aspectFill" />
        <view class="hu-close absolute" v-if="!hotUpdateStore.isForce" @click="hotUpdateStore.cancelUpdate">
          <up-icon name="close-circle-fill" size="48rpx" color="#999"></up-icon>
        </view>
      </view>
      <view class="px-40 pt-20 pb-30">
        <view class="flex items-center justify-center">
          <view class="hu-version-badge px-20 py-10 round-full flex items-center justify-center">
            <text class="text-22 color-fff font-bold">V {{ latestVersion }}</text>
          </view>
        </view>

        <view class="flex items-center justify-center mt-20">
          <text class="text-36 color-333 font-bold">发现新版本啦！</text>
        </view>
        <view class="flex items-center justify-center mt-10">
          <text class="text-24 color-999">更懂你的陪玩体验，快来升级吧</text>
        </view>

        <view class="mt-26 hu-desc bg-page round-20 p-24">
          <view v-if="updateDescText" class="flex">
            <view class="flex-1">
              <text class="text-26 color-666 hu-desc-text">{{ updateDescText }}</text>
            </view>
          </view>
          <view v-else class="flex items-center justify-center py-20">
            <text class="text-26 color-999">本次更新优化体验</text>
          </view>
        </view>

        <view class="mt-30">
          <custom-button :loading="hotUpdateStore.installing" height="96rpx" radius="9999rpx" color="linear-gradient( 0deg, #92C3FF 0%, #59A3FF 100%)" @click="hotUpdateStore.downloadAndInstall">
            <view class="flex items-center justify-center">
              <text class="text-30 color-fff font-bold ml-10">立即升级体验</text>
            </view>
          </custom-button>
        </view>

        <view class="flex items-center justify-between mt-18">
          <text class="text-22 color-999" v-if="currentVersion">当前版本：V{{ currentVersion }}</text>
          <text class="text-22 color-999" v-if="latestVersion">最新版本：V{{ latestVersion }}</text>
        </view>

        <view class="flex items-center justify-center mt-20" v-if="!hotUpdateStore.isForce">
          <text class="text-24 color-999" @click="hotUpdateStore.cancelUpdate">残忍拒绝，下次再说</text>
        </view>
      </view>
    </view>
  </up-popup>

  <up-popup v-model:show="updateStore.modalVisible" mode="center" round="28rpx" :z-index="zIndex" :safe-area-inset-bottom="false" :close-on-click-overlay="false">
    <view class="bg-fff round-28 overflow-hidden" style="width: 620rpx">
      <view class="w-full relative">
        <image class="h-full w-full" src="/static/images/bg_update.png" mode="aspectFill" />
      </view>

      <view class="px-40 pt-20 pb-30">
        <view class="flex items-center justify-center">
          <view class="hu-version-badge px-20 py-10 round-full flex items-center justify-center">
            <text class="text-22 color-fff font-bold">V {{ storeLatestVersion }}</text>
          </view>
        </view>

        <view class="flex items-center justify-center mt-20">
          <text class="text-36 color-333 font-bold">发现新版本啦！</text>
        </view>
        <view class="flex items-center justify-center mt-10">
          <text class="text-24 color-999">大版本更新，请前往应用商店升级</text>
        </view>

        <view class="mt-26 hu-desc bg-page round-20 p-24">
          <view v-if="storeUpdateDescText" class="flex">
            <view class="flex-1">
              <text class="text-26 color-666 hu-desc-text">{{ storeUpdateDescText }}</text>
            </view>
          </view>
          <view v-else class="flex items-center justify-center py-20">
            <text class="text-26 color-999">本次更新优化体验</text>
          </view>
        </view>

        <view class="mt-30">
          <custom-button height="96rpx" radius="9999rpx" color="linear-gradient( 0deg, #92C3FF 0%, #59A3FF 100%)" @click="updateStore.confirmUpdate">
            <view class="flex items-center justify-center">
              <text class="text-30 color-fff font-bold ml-10">前往应用商店更新</text>
            </view>
          </custom-button>
        </view>

        <view class="flex items-center justify-between mt-18">
          <text class="text-22 color-999" v-if="currentVersion">当前版本：V{{ currentVersion }}</text>
          <text class="text-22 color-999" v-if="storeLatestVersion">最新版本：V{{ storeLatestVersion }}</text>
        </view>
      </view>
    </view>
  </up-popup>
</template>

<script setup>
import { computed } from "vue";
import { useHotUpdateStore } from "@/store/hot-update";
import { useUpdateStore } from "@/store/update";
import { useVersionStore } from "@/store/version";
import { toast } from "@/utils/common";
const hotUpdateStore = useHotUpdateStore();
const updateStore = useUpdateStore();
const versionStore = useVersionStore();
const zIndex = computed(() => 10080);
const latestVersion = computed(() => String(hotUpdateStore.latest?.version || "").trim());
const currentVersion = computed(() => String(hotUpdateStore.currentVersion || "").trim());
const updateDescText = computed(() => String(hotUpdateStore.latest?.update_desc || "").trim());
const storeLatestVersion = computed(() => String(updateStore.update?.latest_version || "").trim());
const storeUpdateDescText = computed(() => String(updateStore.update?.update_desc || "").trim());

const normalizeVersion = (v) =>
  String(v || "")
    .trim()
    .replace(/^v/i, "");
const compareVersion = (a, b) => {
  const va = normalizeVersion(a);
  const vb = normalizeVersion(b);
  if (!va && !vb) return 0;
  if (!va) return -1;
  if (!vb) return 1;
  const pa = va.split(".").map((n) => parseInt(n, 10) || 0);
  const pb = vb.split(".").map((n) => parseInt(n, 10) || 0);
  const len = Math.max(pa.length, pb.length);
  for (let i = 0; i < len; i++) {
    const na = pa[i] ?? 0;
    const nb = pb[i] ?? 0;
    if (na > nb) return 1;
    if (na < nb) return -1;
  }
  return 0;
};

const openUpdate = async () => {
  await new Promise((resolve) => {
    uni.$emit("__APP_UPDATE_PREFETCH__", { done: resolve });
    setTimeout(resolve, 1200);
  });
  if (!versionStore.getState) return;
  await updateStore.syncLocalVersion();
  const local = String(updateStore.localVersion || hotUpdateStore.currentVersion || "");
  const hotV = String(hotUpdateStore.latest?.version || "");
  const storeV = String(updateStore.update?.latest_version || "");

  const hotNewer = hotUpdateStore.canPopup && hotV && local ? compareVersion(hotV, local) > 0 : false;
  const storeNewer = storeV && local ? compareVersion(storeV, local) > 0 : false;

  if (!hotNewer && !storeNewer) {
    toast("已是最新版本");
    return;
  }

  if (hotNewer && (!storeNewer || compareVersion(hotV, storeV) > 0)) {
    updateStore.modalVisible = false;
    hotUpdateStore.modalVisible = true;
    return;
  }
  hotUpdateStore.modalVisible = false;
  updateStore.modalVisible = true;
};

defineExpose({ openUpdate });
</script>

<style lang="scss" scoped>
.hu-close {
  top: 16rpx;
  right: 16rpx;
  width: 64rpx;
  height: 64rpx;
  border-radius: 9999rpx;
  background-color: rgba(255, 255, 255, 0.8);
  display: flex;
  align-items: center;
  justify-content: center;
}

.hu-version-badge {
  background-image: linear-gradient(90deg, #92c3ff 0%, #59a3ff 100%);
}

.hu-dot {
  width: 10rpx;
  height: 10rpx;
  border-radius: 9999rpx;
  background-color: #59a3ff;
}

.hu-desc-text {
  white-space: pre-wrap;
  line-height: 40rpx;
}
</style>
