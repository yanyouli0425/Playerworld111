<template>
<view class="h-full bg-page">
  <z-paging ref="paging" v-model="list" :refresher-enabled="false" @query="queryList">
    <template #top>
      <up-status-bar></up-status-bar>
      <view class="flex items-center px-30 py-8">
        <up-icon name="arrow-left" size="22" color="#333" @click="goBack"></up-icon>
        <view class="flex-1 bg-fff round-full pl-30 flex items-center justify-between ml-20"
          style="height: 72rpx; border: 1px solid #000c17" @click="onSearch">
          <image :src="`${uni.$imageURL}/app-static/home/search.png`" class="size-32 flex-none"></image>
          <text class="flex-1 text-32 ml-20 color-333" placeholder="搜索" placeholder-class="color-999">搜索</text>
          <custom-button text="搜索" width="120rpx" size="28" weight="normal" height="72rpx"
            @click.stop="onSearch"></custom-button>
        </view>
      </view>
      <custom-login-modal />
    </template>

    <view class="px-30 pt-10 pb-30">
      <view class="mb-40 round-20 overflow-hidden bg-fff">
        <up-swiper :list="bannerList" keyName="img_path" height="166rpx" radius="20" indicator indicatorMode="dot"
          @click="swiperClick"></up-swiper>
      </view>
      <template v-for="(item, index) in displayGameList" :key="item.id">
        <view class="flex justify-between items-center mb-20" v-if="index == 0">
          <text class="text-40 color-333" style="font-family: youshebiaoti; letter-spacing: 4rpx">{{ item.name }}</text>
        </view>
        <view class="bg-fff round-30 mb-40 flex" v-if="index == 0">
          <view class="flex-1 w-0 py-40 pl-30">
            <up-scroll-list :indicator="false">
              <view class="flex">
                <view class="flex-col items-center mr-30 flex-none" v-for="ele in item.children" :key="ele.id"
                  @click="toGamePlayZone(ele)">
                  <image :src="`${uni.$imageURL}${ele.icon}`" class="size-96 round-20 mb-10" mode="aspectFill"></image>
                  <text class="text-24 color-333 up-line-1" style="max-width: 140rpx">{{ ele.name }}</text>
                </view>
              </view>
            </up-scroll-list>
          </view>
          <view class="flex items-center px-20 round-40 bg-blue" @click.stop="toggleExpand" v-if="gameList.length > 1">
            <text class="text-24 color-fff" style="width: 30rpx; line-height: 36rpx">
              {{ expanded ? "收起列表" : "展开列表" }}
            </text>
            <image
              :src="expanded ? `${uni.$imageURL}/app-static/home/playing_down.png` : `${uni.$imageURL}/app-static/home/playing_up.png`"
              class="size-40 flex-none" mode="widthFix" />
          </view>
        </view>
        <view v-else-if="expanded">
          <view class="flex justify-between items-center mb-20">
            <text class="text-32 color-333 font-bold">{{ item.name }}</text>
          </view>
          <view class="bg-fff round-20 px-30 py-40 mb-30">
            <up-scroll-list :indicator="false">
              <view class="flex">
                <view v-for="ele in item.children" :key="ele.id" class="flex-col items-center mr-30 flex-none"
                  @click="toGamePlayZone(ele)">
                  <image :src="`${uni.$imageURL}${ele.icon}`" class="size-96 round-20 mb-10" mode="aspectFill"></image>
                  <text class="text-24 color-333 up-line-1" style="max-width: 140rpx">{{ ele.name }}</text>
                </view>
              </view>
            </up-scroll-list>
          </view>
        </view>
      </template>

      <view class="text-40 color-333 mb-16" style="font-family: youshebiaoti; letter-spacing: 4rpx">玩法专区</view>
      <view v-for="item in list" :key="item.id" class="mb-30">
        <view v-for="ele in item.children" :key="ele.id" class="bg-fff round-30 px-20 py-30 mb-30 flex"
          style="box-shadow: 0 2rpx 40rpx 0rpx rgba(0, 0, 0, 0.04)" @click="toPlayDetail(ele)">
          <image :src="`${uni.$imageURL}${ele.image}`" class="flex-none round-20 mr-20"
            style="width: 220rpx; height: 240rpx" mode="aspectFill"></image>
          <view class="flex-1 flex-col">
            <text class="text-28 color-333 up-line-2 mb-20" style="height: 80rpx; line-height: 40rpx">{{ ele.title
            }}</text>
            <view class="flex items-baseline color-red">
              <text class="text-40 font-bold">{{ ele.price }}</text>
              <text class="text-24 font-bold mx-4">钻石</text>
              <text class="text-24 color-999">/ {{ ele.price_unit == "hour" ? "小时" : "局" }}</text>
            </view>
            <text class="text-24 color-666 up-line-3" style="line-height: 40rpx">{{ ele.description || "暂无描述" }}</text>
          </view>
        </view>
      </view>
    </view>
  </z-paging>
</view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onPageShow } from "@dcloudio/uni-app";
import navigateToPage from "@/utils/navigates";
onPageShow(() => {
  uni.hideTabBar();
  uni.loadFontFace({
    family: "youshebiaoti",
    source: `url("${uni.$imageURL}/static/fonts/ttfs/YouSheBiaoTiHei-2.ttf")`,
    success() {
      console.log("success");
    },
    fail(err) {
      console.log("fail", err);
    },
  });
});

const paging = ref(null);
const list = ref([]);
const bannerList = ref([]);
const expanded = ref(false);
const gameList = ref([]);

const displayGameList = computed(() => {
  if (expanded.value) return gameList.value;
  return gameList.value.slice(0, 5); // 默认显示前5个
});

const toggleExpand = () => {
  expanded.value = !expanded.value;
};

// 获取轮播图
const getBannerList = () => {
  uni.$api.getBannerList({ position: "game_zone" }).then((res) => {
    // 假设返回的 res.data 是数组，并且包含 img_path 字段
    // 需要拼接图片地址
    bannerList.value = (res.data.list || []).map((item) => ({
      ...item,
      img_path: uni.$imageURL + item.image,
    }));
  });
};

// 获取游戏列表
const getGameList = () => {
  uni.$api.getGameList().then((res) => {
    // 假设 res.data 是游戏列表数组
    gameList.value = res.data.list || [];
  });
};

const queryList = (pageNo, pageSize) => {
  // 获取Banner和GameList，这里放在queryList里或者onLoad里都可以，但queryList支持下拉刷新
  if (pageNo === 1) {
    getBannerList();
    getGameList();
  }

  uni.$api
    .getGameZoneTree()
    .then((res) => {
      paging.value.complete(res.data.list);
    })
    .catch(() => {
      paging.value.complete(false);
    });
};

const goBack = () => {
  uni.navigateBack();
};

const onSearch = () => {
  uni.navigateTo({ url: "/pages/home/zone-list" });
};

const toGamePlayZone = (item) => {
  uni.navigateTo({
    url: `/pages/home/zone-list`,
    params: {
      id: item.id,
      title: item.name,
      hideSearch: true,
    },
  });
};

const toPlayDetail = (item) => {
  // 跳转到 zone-list 并隐藏搜索
  uni.navigateTo({
    url: `/pages/home/zone-detail`,
    params: {
      id: item.id,
    },
  });
};
const swiperClick = (index) => {
  const params = bannerList.value[index];
  navigateToPage(params.link_type, params.link_value, params.link_name, params.id);
};
</script>

<style scoped>
.size-96 {
  width: 96rpx;
  height: 96rpx;
}
</style>
