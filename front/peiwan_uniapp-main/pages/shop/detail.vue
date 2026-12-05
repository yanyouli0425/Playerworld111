<template>
  <view class="h-full bg-page flex-col">
    <!-- Navbar -->
    <custom-navbar title="商品详情" :bg-color="nav.bg" :color="nav.color" :left-color="nav.color" :placeholder="false"></custom-navbar>

    <view v-if="isNotFound" class="flex-1 flex-col items-center justify-center p-30" style="margin-top: 300rpx">
      <up-empty mode="data" :text="notFoundText">
        <view class="mt-30">
          <custom-button text="返回" width="240rpx" height="76rpx" @click="goBack"></custom-button>
        </view>
      </up-empty>
    </view>
    <template v-else>
      <scroll-view scroll-y class="flex-1 h-0" @scroll="onScroll">
        <view class="relative w-full">
          <up-swiper :list="bannerList" keyName="url" height="800rpx" indicator indicatorMode="dot" radius="0"></up-swiper>
        </view>

        <view class="relative z-4 -mt-40">
          <view class="bg-fff round-30 px-30 py-40">
            <view class="text-32 color-333 font-bold mb-20" style="line-height: 48rpx">{{ goodsInfo.name }}</view>
            <view class="flex items-end justify-between">
              <text class="text-32 color-red font-bold">{{ goodsInfo.price }}积分</text>
              <text class="text-28 color-999">库存：{{ goodsInfo.stock }}</text>
            </view>
          </view>
        </view>

        <view class="mt-20">
          <view class="bg-fff round-30 px-30 py-40">
            <view class="text-32 color-333 font-bold mb-30">商品详情</view>

            <view class="text-28 color-666" style="line-height: 48rpx">
              <up-parse :content="goodsInfo.description"></up-parse>
            </view>
          </view>
        </view>
      </scroll-view>

      <view class="bg-fff px-30 py-20">
        <up-goods-sku :goodsInfo="goodsInfo" :skuTree="skuTree" :skuList="skuList" :maxBuy="10" confirmText="立即兑换" @confirm="confirmSku">
          <template #price="{ price }">
            <text class="up-goods-sku__header__info__price__value">{{ price }}</text>
            <text class="up-goods-sku__header__info__price__symbol">积分</text>
          </template>
          <template #trigger>
            <up-button :stop="false" shape="circle" color="linear-gradient( 0deg, #92C3FF 0%,#59A3FF 100%)" :custom-style="{ height: '88rpx' }">
              <text class="text-32 color-fff">立即兑换</text>
            </up-button>
          </template>
        </up-goods-sku>
        <up-safe-bottom />
      </view>
    </template>
  </view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";

const goodsId = ref("");
const goodsInfo = ref({});
const isNotFound = ref(false);
const notFoundText = ref("商品不存在或已下架");
const bannerList = ref([]);
const skuTree = ref([]);
const skuList = ref([]);
onLoad((options) => {
  if (options.id) {
    goodsId.value = options.id;
    getDetail();
  } else {
    isNotFound.value = true;
  }
});

const getDetail = async () => {
  try {
    const res = await uni.$api.getScoreMallGoodsDetail({ id: goodsId.value });
    const info = res?.data?.goodsInfo || {};
    if (res?.code === 1 && info && (info.id || info.name)) {
      goodsInfo.value = info;
      isNotFound.value = false;
    } else {
      goodsInfo.value = {};
      isNotFound.value = true;
      notFoundText.value = res?.msg || "商品不存在或已下架";
      return;
    }
    goodsInfo.value.image = getImageUrl(goodsInfo.value.image);
    if (goodsInfo.value.images && goodsInfo.value.images.length > 0) {
      bannerList.value =
        goodsInfo.value.images.map((url) => ({
          url: getImageUrl(url),
        })) || [];
    }
    skuTree.value = res.data.skuTree || [];
    skuList.value = res.data.skuList || [];
  } catch (e) {
    goodsInfo.value = {};
    isNotFound.value = true;
    notFoundText.value = "商品不存在或已下架";
  }
};

const getImageUrl = (url) => {
  if (!url) return "";
  if (url.startsWith("http")) return url;
  return uni.$imageURL + url;
};

const nav = ref({
  bg: "transparent",
  color: "#fff",
});
const onScroll = (event) => {
  let maxScroll = 400;
  let scrollTop = event.detail.scrollTop;
  nav.value.bg = `rgba(255,255,255,${1 - (maxScroll - scrollTop) / maxScroll})`;
  const value = Math.max(0, Math.min(255, 255 - (scrollTop / maxScroll) * 255));
  nav.value.color = `rgba(${value},${value},${value},1)`;
};

const confirmSku = (sku) => {
  uni.navigateTo({
    url: `/pages/shop/confirm-order`,
    params: { goodsInfo: sku },
  });
};

const goBack = () => {
  const pages = getCurrentPages();
  if (pages.length > 1) {
    uni.navigateBack();
    return;
  }
  uni.switchTab({ url: "/pages/home/index" });
};
</script>

<style lang="scss" scoped>
.-mt-40 {
  margin-top: -40rpx;
}
</style>
