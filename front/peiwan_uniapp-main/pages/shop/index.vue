<template>
  <view class="h-full bg-fff flex-col">
    <!-- Custom Navbar -->
    <custom-navbar title="积分商城" bgColor="transparent" right-icon="user" right-size="40" @rightClick="goRecord"></custom-navbar>

    <!-- Top Gradient Background -->
    <image :src="`${uni.$imageURL}/app-static/home/bg.png`" mode="widthFix" class="w-full absolute top-0 left-0 z-0" />
    <!-- Content -->
    <z-paging ref="paging" v-model="dataList" @query="queryList" :default-page-size="10" :fixed="false" class="flex-1 h-0 relative z-1">
      <template #top>
        <!-- Search Bar -->
        <view class="px-30 mb-20 w-full flex items-center box-sizing-border">
          <view class="bg-fff w-full round-full flex items-center justify-between pl-30 gap-30 pr-4" style="height: 72rpx; border: 1px solid #000c17">
            <image :src="`${uni.$imageURL}/app-static/home/search.png`" class="size-32 flex-none"></image>
            <up-input v-model="searchText" placeholder="输入搜索词" border="none" :placeholderStyle="{ color: '#aaa' }" @confirm="handleSearch"></up-input>
            <custom-button text="搜索" width="120rpx" size="28" weight="normal" height="60rpx" @click="handleSearch"></custom-button>
          </view>
        </view>

        <!-- Banner -->
        <view class="px-30 mb-30" v-if="bannerList.length">
          <up-swiper :list="bannerList" keyName="url" height="166rpx" radius="16" indicator indicatorMode="dot" @click="swiperClick"></up-swiper>
        </view>

        <!-- Category Tabs -->
        <view class="px-30 bg-page pt-20">
          <up-scroll-list :indicator="false">
            <view class="flex items-center h-80">
              <view class="mr-40 flex-col items-center justify-center relative" style="flex-shrink: 0" @click="handleCategoryChange(0)">
                <text class="text-32" :class="currentCategoryId === 0 ? 'color-333 font-bold' : 'color-666'">全部</text>
              </view>
              <view v-for="item in categoryList" :key="item.id" class="mr-40 flex-col items-center justify-center relative" style="flex-shrink: 0" @click="handleCategoryChange(item.id)">
                <text class="text-32" :class="currentCategoryId === item.id ? 'color-333 font-bold' : 'color-666'">{{ item.name }}</text>
              </view>
            </view>
          </up-scroll-list>
        </view>
      </template>

      <!-- Goods Grid (Waterfall) -->
      <view class="py-30 bg-fff">
        <up-waterfall v-model="dataList" ref="waterfall">
          <template v-slot="{ item }">
            <view class="bg-fff round-20 overflow-hidden shadow mb-20" @click="goDetail(item)">
              <image :src="getImageUrl(item.image)" mode="aspectFill" class="w-full bg-fff block" style="height: 340rpx"></image>
              <view class="p-20">
                <view class="text-28 color-333 up-line-2 mb-30">{{ item.name }}</view>
                <view class="flex items-center justify-between">
                  <text class="text-24 color-red font-bold">{{ item.price }}积分</text>
                  <text class="text-24 color-999">已兑换{{ item.sales }}</text>
                </view>
              </view>
            </view>
          </template>
        </up-waterfall>
      </view>
    </z-paging>
  </view>
</template>

<script setup>
import { ref } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import navigateToPage from "@/utils/navigates";

const paging = ref(null);
const dataList = ref([]);
const bannerList = ref([]);
const categoryList = ref([]);
const currentCategoryId = ref(0);
const keyword = ref("");

onLoad(() => {
  getBanner();
  getCategory();
});

const getBanner = async () => {
  const res = await uni.$api.getBannerList({ position: "product" });
  if (res.code === 1) {
    bannerList.value = (res.data.list || []).map((item) => ({
      ...item,
      url: item.image ? uni.$imageURL + item.image : "",
    }));
  }
};

const getCategory = async () => {
  const res = await uni.$api.getScoreMallCategoryList();
  if (res.code === 1) {
    categoryList.value = res.data.list || [];
  }
};

const queryList = async (pageNo, pageSize) => {
  try {
    const params = {
      page: pageNo,
      limit: pageSize,
      keyword: keyword.value,
    };
    if (currentCategoryId.value !== 0) {
      params.category_id = currentCategoryId.value;
    }
    const res = await uni.$api.getScoreMallGoodsList(params);
    paging.value.complete(res.data.list || []);
  } catch (e) {
    paging.value.complete(false);
  }
};

const handleCategoryChange = (id) => {
  if (currentCategoryId.value === id) return;
  currentCategoryId.value = id;
  paging.value.reload();
};

const handleSearch = () => {
  paging.value.reload();
};

const getImageUrl = (url) => {
  if (!url) return "";
  if (url.startsWith("http")) return url;
  return uni.$imageURL + url;
};

const goRecord = () => {
  uni.navigateTo({ url: "/pages/shop/mine" });
};

const goDetail = (item) => {
  uni.navigateTo({ url: `/pages/shop/detail`, params: { id: item.id } });
};
const swiperClick = (index) => {
  const params = bannerList.value[index];
  navigateToPage(params.link_type, params.link_value, params.link_name, params.id);
};
</script>
