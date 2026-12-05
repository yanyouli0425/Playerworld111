<template>
<view class="h-full bg-fff flex-col">
  <z-paging ref="paging" v-model="reviewList" @query="queryReviews" :auto="false" :fixed="false" @scroll="onScroll"
    :refresher-enabled="false">
    <template #top>
      <custom-navbar title="玩法详情" :bg-color="navBgColor" :color="navColor" :placeholder="false"></custom-navbar>
    </template>

    <view v-if="isNotFound" class="flex-1 flex-col items-center justify-center p-30" style="margin-top: 300rpx">
      <up-empty mode="data" :text="notFoundText">
        <view class="mt-30">
          <custom-button text="返回" width="240rpx" height="76rpx" @click="goBack"></custom-button>
        </view>
      </up-empty>
    </view>

    <template v-else-if="detail && (detail.id || detail.title)">
      <view class="absolute w-full">
        <up-swiper :list="bannerList" height="416rpx" :autoplay="true" indicator indicatorMode="dot"
          imgMode="aspectFill" @click="onSwiperClick"></up-swiper>
      </view>
      <view class="px-30 py-20 relative" style="z-index: 10">
        <up-status-bar></up-status-bar>
        <view class="flex justify-between items-center bg-page px-30 py-20 round-30" style="margin-top: 100rpx">
          <view class="flex items-center gap-20 flex-1 w-0">
            <image :src="`${uni.$imageURL}${detail.merchant_logo}`" mode="scaleToFill" class="size-100" />
            <text class="text-28 font-bold color-333 up-line-1">{{ detail.merchant_name }}</text>
          </view>
          <custom-button text="进入店铺" width="160rpx" height="60rpx" size="24" round
            @click="toShop(detail.merchant_id)"></custom-button>
        </view>
      </view>
      <view class="relative bg-page" style="border-radius: 30rpx 30rpx 0 0">
        <view class="bg-fff p-30 mb-30" style="border-radius: 30rpx 30rpx 0 0">
          <view class="text-28 color-333 mb-20">{{ detail.title }}</view>
          <!-- <view class="text-28 color-333 mb-20">{{ detail.description }}</view> -->
          <view class="flex justify-between items-center mb-30 flex-wrap gap-16">
            <view class="flex items-baseline color-red">
              <text class="text-40 font-bold">{{ detail.price }}</text>
              <text class="text-24 font-bold mx-4">钻石</text>
              <text class="text-24 color-999">/ {{ detail.price_unit == "hour" ? "小时" : "局" }}</text>
            </view>
            <view class="px-20 py-8 round-full bg-blue-10" v-if="minAccompanyCount > 0">
              <text class="text-26 color-blue">至少 {{ minAccompanyCount }} 位陪玩</text>
            </view>
          </view>
        </view>

        <view class="bg-fff p-30 mb-30">
          <view class="text-32 font-bold color-333 mb-30">玩法说明</view>
          <view class="text-28 color-333">
            <up-parse :content="detail.detail"></up-parse>
          </view>
        </view>

        <view class="bg-fff p-30">
          <view class="flex justify-between items-center mb-30">
            <view class="text-32 font-bold color-333">用户评价</view>
            <view class="flex items-center" @click="toAllReviews">
              <text class="text-28 color-999 mr-4">全部评价</text>
              <up-icon name="arrow-right" size="36rpx" color="#999"></up-icon>
            </view>
          </view>

          <view class="flex items-center mb-30 bg-page px-20 py-16 round-20">
            <up-icon name="star-fill" color="#ff9900" size="36rpx"></up-icon>
            <text class="text-28 font-bold color-333 ml-10">{{ reviewRating }}分</text>
            <text class="text-24 color-666 ml-20">共{{ reviewTotal }}条评价</text>
          </view>

          <up-scroll-list :indicator="false" class="mb-30" v-if="reviewTags && reviewTags.length">
            <view class="flex gap-20 pb-10">
              <view class="px-24 py-10 round-full text-24 border flex-none"
                :class="currentTagId === '' ? 'bg-blue-light color-blue border-blue' : 'bg-f5 color-666 border-transparent'"
                @click="changeTag('')">
                全部 {{ reviewTotal }}
              </view>
              <view v-for="(tag, index) in reviewTags" :key="index"
                class="px-24 py-10 round-full text-24 border flex-none"
                :class="currentTagId === tag.id ? 'bg-blue-light color-blue border-blue' : 'bg-f5 color-666 border-transparent'"
                @click="changeTag(tag.id)">
                {{ tag.name }} {{ tag.count }}
              </view>
            </view>
          </up-scroll-list>

          <view class="flex-col gap-30">
            <view v-for="(item, index) in reviewList" :key="index" class="border-b pb-30">
              <view class="flex gap-20">
                <view @click="navToUserHome(item.user_id, item.user_nickname)">
                  <custom-avatar :src="item.user_avatar" size="80"></custom-avatar>
                </view>
                <view class="flex-1 w-0 flex-col">
                  <view class="flex justify-between items-center mb-10"
                    @click="navToUserHome(item.user_id, item.user_nickname)">
                    <view class="text-32 font-bold color-333">{{ item.user_nickname }}</view>
                    <view class="text-28 color-999">{{ item.create_time }}</view>
                  </view>
                  <view class="text-28 color-666 mb-20" v-if="item.tags_text">{{ item.tags_text }}</view>
                  <view class="text-28 color-333">{{ item.content }}</view>
                </view>
              </view>
            </view>
            <view v-if="reviewList.length === 0" class="text-center py-30 text-28 color-999">暂无评价</view>
          </view>
        </view>
      </view>
    </template>

    <template #bottom>
      <view v-if="!isNotFound" class="bg-fff"
        style="border-radius: 40rpx 40rpx 0 0; box-shadow: 0rpx 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)">
        <view class="flex items-center gap-30 px-30 py-20">
          <view class="flex-col items-center justify-center" @click="toShop(detail.merchant_id)">
            <image :src="`${uni.$imageURL}/app-static/home/shop.png`" mode="widthFix" class="size-48" />
            <text class="text-20 color-666 mt-4">进入店铺</text>
          </view>
          <view class="flex-col items-center justify-center mr-20" @click="contactService">
            <image :src="`${uni.$imageURL}/app-static/home/custom.png`" mode="widthFix" class="size-48" />
            <text class="text-20 color-666 mt-4">联系客服</text>
          </view>
          <view class="flex-1">
            <custom-button text="立即下单" shape="circle" height="88rpx" size="32" @click="handleOrder"></custom-button>
          </view>
        </view>
        <up-safe-bottom />
      </view>
    </template>
  </z-paging>
</view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";

const paging = ref(null);
const zoneId = ref("");
const detail = ref({});
const isNotFound = ref(false);
const notFoundText = ref("玩法专区不存在或已下架");
const reviewList = ref([]);
const reviewTags = ref([]);
const reviewTotal = ref(0);
const reviewRating = ref("5.0");
const currentTagId = ref("");
const navBgColor = ref("transparent");
const navColor = ref("#333333");

/** 玩法所需最少陪玩人数（后台 required_accompany_count / accompany_count） */
const minAccompanyCount = computed(() => {
  const n = parseInt(detail.value?.required_accompany_count ?? detail.value?.accompany_count, 10);
  return Number.isFinite(n) && n > 0 ? n : 1;
});

// 立即下单 → 玩法扣单页
const handleOrder = () => {
  if (!zoneId.value) return toast("玩法信息异常");
  uni.navigateTo({
    url: "/pages/home/zone-withhold-order",
    params: {
      zone_id: zoneId.value,
      title: detail.value.title || "",
      price: String(detail.value.price ?? ""),
      price_unit: detail.value.price_unit || "hour",
      image: detail.value.images?.[0] || "",
      description: detail.value.description || "",
      gender_requirement: detail.value.gender_requirement || "none",
      merchant_id: detail.value.merchant_id || "",
      required_accompany_count: String(minAccompanyCount.value),
    },
  });
};

// 轮播图数据
const bannerList = computed(() => {
  if (detail.value.images && detail.value.images.length > 0) {
    return detail.value.images.map((img) => `${uni.$imageURL}${img}`);
  }
  return [];
});
// 跳转用户首页
const navToUserHome = (userId, name) => {
  if (name && name.indexOf("匿名用户") !== -1) {
    toast("匿名用户无法查看个人主页");
    return;
  }
  uni.navigateTo({
    url: `/pages/mine/user/user-home`,
    params: {
      id: userId,
    },
  });
};
// 轮播图点击
const onSwiperClick = (index) => {
  uni.previewImage({
    current: index,
    urls: bannerList.value,
  });
};

// 页面加载
onLoad((options) => {
  if (options.id) {
    zoneId.value = options.id;
    getDetail().finally(() => {
      if (!isNotFound.value) {
        setTimeout(() => {
          paging.value?.reload();
        }, 100);
      }
    });
  } else {
    toast("参数错误");
    setTimeout(() => uni.navigateBack(), 1500);
  }
});

// 页面滚动监听
const onScroll = (event) => {
  let maxScroll = 400;
  let scrollTop = event.detail.scrollTop;
  navBgColor.value = `rgba(255,255,255,${1 - (maxScroll - scrollTop) / maxScroll})`;
  // const value = Math.max(0, Math.min(255, 255 - (scrollTop / maxScroll) * 255));
  // navColor.value = `rgba(${value},${value},${value},1)`;
};
// 获取详情
const getDetail = async () => {
  try {
    const res = await uni.$api.getGameZoneDetail({ id: zoneId.value });
    const info = res?.data?.info || {};
    if (res?.code === 1 && info && (info.id || info.title)) {
      detail.value = info;
      isNotFound.value = false;
      return;
    }
    detail.value = {};
    isNotFound.value = true;
    notFoundText.value = res?.msg || "玩法专区不存在或已下架";
  } catch (e) {
    detail.value = {};
    isNotFound.value = true;
    notFoundText.value = "玩法专区不存在或已下架";
  }
};

// 获取评论列表 (z-paging)
const queryReviews = (pageNo, pageSize) => {
  if (!zoneId.value) return paging.value.complete([]);
  if (isNotFound.value) return paging.value.complete([]);

  const params = {
    zone_id: zoneId.value,
    page: pageNo,
    limit: pageSize,
    tag_id: currentTagId.value || undefined,
  };

  uni.$api
    .getGameZoneReviews(params)
    .then((res) => {
      if (res.code === 1) {
        const list = (res.data.list || []).map((item) => ({ ...item, tags_text: (item.tags || []).map((t) => t.name).join(" | ") }));
        paging.value.complete(list);
        reviewTotal.value = res.data.total || 0;
        reviewRating.value = res.data.rating;
        // 仅在第一页且有tags数据时更新tags
        if (pageNo === 1 && res.data.tags) {
          reviewTags.value = res.data.tags;
        }
      } else {
        paging.value.complete(false);
      }
    })
    .catch(() => {
      paging.value.complete(false);
    });
};

// 切换评价标签
const changeTag = (id) => {
  if (currentTagId.value === id) return;
  currentTagId.value = id;
  paging.value.reload();
};

// 进入店铺
const toShop = (shopId) => {
  if (!shopId) return;
  uni.navigateTo({
    url: `/pages/home/club/detail`, // 假设店铺详情页路径
    params: {
      id: shopId,
    },
  });
};

// 联系客服
const contactService = () => {
  // 简单实现，可能需要跳转到聊天页
  uni.navigateTo({
    url: `/pages/message/privateChat`,
    params: {
      to: detail.value.merchant_id,
      type: "cs",
    },
  });
};

// 查看全部评价
const toAllReviews = () => {
  uni.navigateTo({
    url: `/pages/team/review-list`,
    params: {
      id: zoneId.value,
      type: "zone",
    },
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
