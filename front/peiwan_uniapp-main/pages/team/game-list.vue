<template>
<view class="h-full bg-page">
  <z-paging ref="paging" v-model="list" @query="queryList" :auto-clean-list-when-reload="false" :default-page-size="10">
    <!-- 顶部自定义导航栏 -->
    <template #top>
      <custom-navbar :title="gameName" bg-color="#ffffff"></custom-navbar>
      <!-- 推荐大神 Header -->
      <view class="px-30 py-26 flex justify-between items-center sticky top-0 z-10 bg-page">
        <view class="text-40 color-333" style="font-family: youshebiaoti; letter-spacing: 4rpx">推荐大神</view>
        <view class="flex items-center" @click="openFilter">
          <image :src="`${uni.$imageURL}/app-static/common/filter.png`" class="size-40 flex-none"></image>
          <text class="color-333 text-28 ml-10">筛选</text>
        </view>
      </view>
    </template>

    <!-- 页面内容 -->
    <view class="pb-20">
      <!-- 大神列表 -->
      <view class="p-30 bg-fff">
        <view v-for="(item, index) in list" :key="index"
          class="bg-fff round-30 px-20 py-30 mb-30 flex gap-20 box-sizing-border"
          style="box-shadow: 0 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)" @click="navToDetail(item)">
          <!-- 左侧头像 -->
          <view class="relative flex-none round-20 overflow-hidden" style="width: 220rpx; height: 240rpx">
            <!-- <image :src="`${uni.$imageURL}${item.home_image}`" class="w-full h-full block" mode="aspectFill"></image> -->
            <custom-avatar :src="item.avatar" shape="square" size="220"></custom-avatar>
            <view class="absolute top-0 left-0 bg-blue text-20 color-fff px-12 py-4" style="border-radius: 0 0 20rpx 0">
              {{
                item.type_name }} {{ item.level_name || "" }}</view>
            <!-- 语音条 -->
            <view class="absolute bottom-0 left-0 right-0">
              <custom-audio-bar :voice="item.voice_intro" :duration="item.voice_intro_duration" :id="item.id" />
            </view>
          </view>

          <!-- 右侧信息 -->
          <view class="flex-1 w-0 flex-col justify-between py-4 box-sizing-border">
            <!-- 第一行：昵称+性别+年龄+在线状态 -->
            <view class="flex justify-between items-start box-sizing-border">
              <view class="flex-col gap-10 box-sizing-border flex-1 w-0">
                <view class="flex items-center">
                  <!-- 昵称区域：设置最大宽度，超出一行省略 -->
                  <text class="text-28 font-bold color-333 mr-20 up-line-1" style="max-width: 240rpx">{{ item.nickname
                  }}</text>
                  <up-icon v-if="item.gender != 0" :name="item.gender === 1 ? 'man' : 'woman'"
                    :color="item.gender === 1 ? '#3c9cff' : '#FF008C'" size="28rpx"></up-icon>
                  <image v-else :src="`${uni.$imageURL}/app-static/common/gender.png`" mode="widthFix" class="size-28">
                  </image>
                  <text class="text-28 color-999 ml-10 word-break-keep-all pr-10">{{ item.age ? `${item.age}岁` : "未知"
                  }}</text>
                </view>
                <view v-if="item.game_name" class="flex items-center w-full min-w-0 box-sizing-border">
                  <image v-if="resolveGameIconSrc(item)" :src="resolveGameIconSrc(item)"
                    class="size-32 round-4 flex-none mr-8" mode="aspectFill"></image>
                  <text class="text-24 color-blue up-line-1 flex-1 min-w-0">{{ item.game_name }}</text>
                </view>
                <!-- 标签 -->
                <view class="flex items-center box-sizing-border w-full" style="height: 40rpx">
                  <view class="bg-blue color-fff text-20 h-full flex items-center pl-12 pr-10"
                    style="border-radius: 20rpx 0 0 20rpx; min-width: max-content">{{ item.rating }}分</view>
                  <view
                    class="px-20 bg-fff border border-blue color-blue round-6 text-20 h-full up-line-1 box-sizing-border"
                    style="max-width: 70%; border-radius: 0 20rpx 20rpx 0; line-height: 40rpx">
                    {{ item.rank_tag }}
                  </view>
                </view>
              </view>
              <custom-online-status :state="item.online_state" />
            </view>

            <!-- 简介 -->
            <view class="text-24 color-666 up-line-1 my-10 box-sizing-border">
              {{ item.intro || "暂无简介" }}
            </view>

            <!-- 底部：价格+按钮 -->
            <view class="flex justify-between items-end">
              <view class="flex items-baseline color-red">
                <text class="text-32 font-bold">{{ item.price }}</text>
                <text class="text-24 font-bold mx-4">钻石</text>
                <text class="text-24 color-333">/ {{ item.price_unit == "hour" ? "小时" : "局" }}</text>
              </view>
              <view class="flex-none">
                <custom-button text="立即下单" size="24" weight="normal" width="160" height="60"
                  @click.stop="onOrder(item)"></custom-button>
              </view>
            </view>
          </view>
        </view>
      </view>
    </view>
  </z-paging>

  <!-- 筛选弹窗 -->
  <up-popup v-model:show="showFilter" mode="left" @close="closeFilter" closeIconPos="top-right"
    customStyle="width: 80vw; background-color: #fff;">
    <scroll-view class="flex-col h-full bg-fff" scroll-y="true" style="height: 100vh">
      <!-- 顶部安全区占位 -->
      <up-status-bar></up-status-bar>
      <view class="p-30 pt-20 flex-1">
        <!-- 标题 -->
        <view class="text-32 font-bold mb-40 mt-20">筛选</view>

        <!-- 性别要求 -->
        <view class="mb-40">
          <view class="text-28 font-bold mb-20">性别要求</view>
          <view class="flex flex-wrap gap-20">
            <view v-for="(item, index) in filterOptions.genders" :key="item.value"
              class="flex items-center justify-center px-30 py-16 round-12 border bg-page"
              :class="filterForm.genderIndex === index ? 'bg-blue-10 border-blue' : 'bg-page border-transparent'"
              @click="filterForm.genderIndex = index">
              <up-icon v-if="item.icon" :name="item.icon" :color="item.color" size="32rpx" class="mr-8"></up-icon>
              <text class="text-28 color-333">{{ item.name }}</text>
            </view>
          </view>
        </view>

        <!-- 陪玩类型 -->
        <view class="mb-40">
          <view class="text-28 font-bold mb-20">陪玩类型</view>
          <view class="grid grid-cols-3 gap-20">
            <view v-for="(item, index) in filterOptions.playTypes" :key="item.value"
              class="grid place-items-center py-16 round-16 border bg-page"
              :class="filterForm.playTypeIndex === index ? 'bg-blue-10 border-blue' : 'bg-page border-transparent'"
              @click="filterForm.playTypeIndex = index">
              <text class="text-28 color-333">{{ item.name }}</text>
            </view>
          </view>
        </view>

        <!-- 单价范围 -->
        <view class="mb-40">
          <view class="text-28 font-bold mb-20">单价范围</view>
          <view class="grid grid-cols-2 gap-20">
            <view v-for="(item, index) in filterOptions.prices" :key="item.value"
              class="grid place-items-center py-20 round-16 border bg-page"
              :class="filterForm.priceIndex === index ? 'bg-blue-10 border-blue' : 'bg-page border-transparent'"
              @click="filterForm.priceIndex = index">
              <text class="text-28 color-333">{{ item.name }}</text>
            </view>
          </view>

          <view class="flex items-center mt-20 justify-between gap-20">
            <up-input v-model="filterForm.minPrice" placeholder="最低价" type="number" border="surround"
              @focus="onPriceInputFocus"></up-input>
            <view class="color-999">-</view>
            <up-input v-model="filterForm.maxPrice" placeholder="最高价" type="number" border="surround"
              @focus="onPriceInputFocus"></up-input>
          </view>
        </view>
      </view>

      <!-- 底部按钮 -->
      <view>
        <view class="p-30 flex gap-20 bg-fff">
          <custom-button text="取消" plain height="78rpx" color="#ffffff" weight="normal" size="28rpx" font-color="#333"
            border-color="#999" @click="cancelFilter"></custom-button>
          <custom-button text="确定" height="78rpx" weight="normal" size="28rpx" @click="confirmFilter"></custom-button>
        </view>
        <up-safe-bottom></up-safe-bottom>
      </view>
    </scroll-view>
  </up-popup>
</view>
</template>

<script setup>
import { ref, reactive, watch } from "vue";
import { onLoad, onHide } from "@dcloudio/uni-app";
import { useAudioStore } from "@/store/audio";
import storage from "@/utils/storage";
import { resolveGameIconSrc } from "@/utils/gameDisplay";
// 游戏名称
const gameName = ref("游戏名称");
const currentGameId = ref("");

const audioStore = useAudioStore();
onHide(() => {
  audioStore.stop();
});
// 分页组件
const paging = ref(null);
const list = ref([]);

// 筛选相关
const showFilter = ref(false);
const filterOptions = reactive({
  genders: [
    { name: "不限", value: 0, icon: "" },
    { name: "男", value: 1, icon: "man", color: "#3c9cff" },
    { name: "女", value: 2, icon: "woman", color: "#FF008C" },
  ],
  playTypes: [],
  prices: [
    { name: "0-20", min: 0, max: 20 },
    { name: "21-50", min: 21, max: 50 },
    { name: "51-100", min: 51, max: 100 },
    { name: "100+", min: 100, max: 9999 },
  ],
});

const filterForm = reactive({
  genderIndex: 0,
  playTypeIndex: -1,
  priceIndex: -1, // -1 means custom or none
  minPrice: "",
  maxPrice: "",
  typeId: "",
});

watch([() => filterForm.minPrice, () => filterForm.maxPrice], ([min, max]) => {
  const hasCustom = String(min || "").trim() !== "" || String(max || "").trim() !== "";
  if (hasCustom) filterForm.priceIndex = -1;
});

const onPriceInputFocus = () => {
  filterForm.priceIndex = -1;
};

const activeFilter = reactive({
  gameId: "",
  typeId: "",
  genderIndex: 0,
  priceIndex: -1,
  minPrice: "",
  maxPrice: "",
});

// Load filter data (Only Types for this page)
const loadFilterData = async () => {
  try {
    // Get Type List
    const typeRes = await uni.$api.getAccompanyTypeList();
    if (typeRes.code === 1) {
      filterOptions.playTypes = (typeRes.data.list || typeRes.data || []).map((t) => ({
        name: t.name,
        value: t.id,
      }));
    }

    // Restore Filter Form from Storage
    const savedForm = storage.get("TEAM_FILTER_FORM");
    if (savedForm) {
      const savedMin = savedForm.minPrice || "";
      const savedMax = savedForm.maxPrice || "";
      filterForm.minPrice = savedMin;
      filterForm.maxPrice = savedMax;
      filterForm.genderIndex = savedForm.genderIndex !== undefined ? savedForm.genderIndex : 0;
      filterForm.priceIndex = String(savedMin || "").trim() !== "" || String(savedMax || "").trim() !== "" ? -1 : savedForm.priceIndex !== undefined ? savedForm.priceIndex : -1;
      filterForm.typeId = savedForm.typeId || "";

      if (filterForm.typeId) {
        const typeIndex = filterOptions.playTypes.findIndex((t) => t.value == filterForm.typeId);
        filterForm.playTypeIndex = typeIndex !== -1 ? typeIndex : -1;
      }
    }
  } catch (e) {
    console.error(e);
  }
};

// 查询列表
const rand_token = ref();
const queryList = async (pageNo, pageSize) => {
  const params = {
    page: pageNo,
    limit: pageSize,
    gender: filterOptions.genders[activeFilter.genderIndex]?.value || 0,
    game_id: activeFilter.gameId || currentGameId.value,
    type_id: activeFilter.typeId,
    min_price: activeFilter.priceIndex !== -1 ? filterOptions.prices[activeFilter.priceIndex].min : activeFilter.minPrice,
    max_price: activeFilter.priceIndex !== -1 ? filterOptions.prices[activeFilter.priceIndex].max : activeFilter.maxPrice,
    rand_token: rand_token.value,
  };

  try {
    const res = await uni.$api.getRecommendMasters(params);
    if (res.code === 1) {
      paging.value.complete(res.data.list);
      rand_token.value = res.data.rand_token;
    } else {
      paging.value.complete(false);
    }
  } catch (e) {
    paging.value.complete(false);
  }
};

// 打开筛选
const openFilter = () => {
  showFilter.value = true;
};

// 关闭筛选
const closeFilter = () => {
  showFilter.value = false;
};

// 取消筛选
const cancelFilter = () => {
  showFilter.value = false;
};

// 确认筛选
const confirmFilter = () => {
  // Handle price logic
  let min = filterForm.minPrice;
  let max = filterForm.maxPrice;

  if (filterForm.priceIndex !== -1) {
    const selectedPrice = filterOptions.prices[filterForm.priceIndex];
    min = selectedPrice.min;
    max = selectedPrice.max;
  }

  // Set IDs based on index
  if (filterForm.playTypeIndex !== -1) {
    filterForm.typeId = filterOptions.playTypes[filterForm.playTypeIndex].value;
  } else {
    filterForm.typeId = "";
  }

  // Apply to active filter
  activeFilter.typeId = filterForm.typeId;
  activeFilter.genderIndex = filterForm.genderIndex;
  activeFilter.priceIndex = filterForm.priceIndex;
  activeFilter.minPrice = filterForm.minPrice;
  activeFilter.maxPrice = filterForm.maxPrice;

  // Reload list
  showFilter.value = false;
  paging.value.reload();
};

// 跳转到详情
const navToDetail = (item) => {
  uni.navigateTo({
    url: `/pages/team/detail`,
    params: {
      id: item.user_id,
      gameId: item.game_id,
    },
  });
};

// 立即下单
const onOrder = (item) => {
  uni.navigateTo({
    url: `/pages/team/immediate-team`,
    params: {
      accompany_id: item.accompany_id || item.user_id || item.uid,
      gameName: item.game_name,
      gameCardId: item.id,
      priceUnit: item.price_unit,
      price: item.price,
    },
  });
};

onLoad((options) => {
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
  // 接收游戏名称参数
  if (options.gameName) {
    gameName.value = decodeURIComponent(options.gameName);
  }
  if (options.gameId) {
    currentGameId.value = options.gameId;
    activeFilter.gameId = options.gameId;
  }
  loadFilterData();
});
</script>

<style lang="scss" scoped></style>
