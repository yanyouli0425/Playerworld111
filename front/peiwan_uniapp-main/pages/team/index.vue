<template>
<view class="h-full bg-page" :style="{ backgroundImage: `url(${uni.$imageURL}/app-static/home/bg.png)` }" style="
      background-size: 100% auto;
      background-position: top center;
      background-repeat: no-repeat;
    ">
  <z-paging ref="paging" v-model="list" @query="queryList" :default-page-size="10">
    <!-- 顶部自定义导航栏 -->
    <template #top>
      <up-status-bar></up-status-bar>
      <view class="flex items-center px-30 py-8">
        <!-- Logo区域，假设有一个Logo，这里用占位或者文字代替 -->
        <!-- <image :src="`${uni.$imageURL}/app-static/team/play.png`" class="flex-none size-60 mr-20 round-full" mode="aspectFill"></image> -->
        <text class="text-40 color-333" style="font-family: youshebiaoti; letter-spacing: 4rpx">
          组队
        </text>
        <!-- 搜索框 -->
        <view class="flex-1 bg-fff round-full pl-30 pr-6 flex items-center justify-between ml-20" style="height: 64rpx"
          @click="onSearch">
          <image :src="`${uni.$imageURL}/app-static/home/search.png`" class="size-32 flex-none"></image>
          <text class="flex-1 text-28 ml-20 color-999" placeholder="搜索" placeholder-class="color-999">搜索</text>
          <custom-button text="搜索" width="120rpx" size="28" weight="normal" height="52rpx"
            @click="onSearch"></custom-button>
        </view>
      </view>
      <custom-login-modal />
    </template>

    <!-- 页面内容 -->
    <view class="pb-20">
      <!-- Banner 轮播图 -->
      <view class="px-30 pt-20 mb-20">
        <up-swiper :list="bannerList" keyName="url" height="166rpx" radius="16" indicator indicatorMode="dot"
          @click="swiperClick"></up-swiper>
      </view>

      <!-- 游戏分类宫格 -->
      <view class="bg-fff py-30 pt-20">
        <up-grid :col="5" :border="false">
          <up-grid-item v-for="(item, index) in gameList" :key="index" @click="onGameClick(item)">
            <view class="flex-col items-center gap-10">
              <image :src="item.icon" class="size-88 round-16" mode="aspectFill"></image>
              <text class="text-24 color-333">{{ item.name }}</text>
            </view>
          </up-grid-item>
        </up-grid>
      </view>

      <!-- 推荐大神 Header -->
      <view class="px-30 py-26 flex justify-between items-center sticky top-0 z-10 bg-page">
        <view class="text-40 color-333" style="font-family: youshebiaoti; letter-spacing: 4rpx">推荐大神</view>
        <view class="flex items-center" @click="openFilter">
          <image :src="`${uni.$imageURL}/app-static/common/filter.png`" class="size-40 flex-none"></image>
          <text class="color-333 text-28 ml-10">筛选</text>
        </view>
      </view>

      <!-- 大神列表 -->
      <view class="p-30 bg-fff">
        <view v-for="(item, index) in list" :key="index" class="bg-fff round-30 px-20 py-30 mb-30 flex gap-20"
          style="box-shadow: 0 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)" @click="navToDetail(item)">
          <!-- 左侧头像 -->
          <view class="relative flex-none round-20 overflow-hidden" style="width: 220rpx; height: 240rpx">
            <!-- <image :src="`${uni.$imageURL}${item.avatar}`" class="w-full h-full block" mode="aspectFill"></image> -->
            <custom-avatar :src="item.avatar" shape="square" size="220"></custom-avatar>
            <view class="absolute top-0 left-0 bg-blue px-12 py-4" style="border-radius: 0 0 20rpx 0">
              <text class="text-20 color-fff">{{ item.type_name }} {{ item.level_name || "" }}</text>
            </view>
            <!-- 语音条 -->
            <view class="absolute bottom-0 left-0 right-0">
              <custom-audio-bar :voice="item.voice_intro" :duration="item.voice_intro_duration" :id="item.id" />
            </view>
          </view>

          <!-- 右侧信息 -->
          <view class="flex-1 w-0 flex-col justify-between py-4">
            <!-- 第一行：昵称+性别+年龄+在线状态 -->
            <view class="flex justify-between items-start gap-20">
              <view class="flex-col gap-10 flex-1 w-0">
                <view class="flex items-center w-full">
                  <!-- 昵称区域：设置最大宽度，超出一行省略 -->
                  <text class="text-28 font-bold color-333 mr-20 up-line-1">{{
                    item.nickname
                  }}</text>
                  <up-icon v-if="item.gender != 0" :name="item.gender === 1 ? 'man' : 'woman'"
                    :color="item.gender === 1 ? '#3c9cff' : '#FF008C'" size="28rpx"></up-icon>
                  <image v-else :src="`${uni.$imageURL}/app-static/common/gender.png`" mode="widthFix" class="size-28">
                  </image>
                  <text class="text-28 color-999 ml-10 word-break-keep-all pr-10">{{ item.age ? `${item.age}岁` : "未知"
                  }}</text>
                </view>
                <view v-if="item.game_name" class="flex items-center w-full min-w-0">
                  <image v-if="resolveGameIconSrc(item)" :src="resolveGameIconSrc(item)"
                    class="size-32 round-4 flex-none mr-8" mode="aspectFill"></image>
                  <text class="text-24 color-blue up-line-1 flex-1 min-w-0">{{ item.game_name }}</text>
                </view>
                <!-- 标签 -->
                <view class="flex items-center" style="height: 40rpx">
                  <view class="bg-blue color-fff text-20 h-full flex items-center pl-12 pr-10" style="
                        border-radius: 20rpx 0 0 20rpx;
                        min-width: max-content;
                      ">{{ item.rating }}分</view>
                  <view class="px-20 bg-fff border border-blue color-blue round-6 text-20 h-full up-line-1" style="
                        max-width: 100%;
                        border-radius: 0 20rpx 20rpx 0;
                        line-height: 40rpx;
                      ">
                    {{ item.rank_tag }}
                  </view>
                </view>
              </view>
              <custom-online-status :state="item.online_state" />
            </view>

            <!-- 简介 -->
            <view class="text-24 color-666 up-line-1 my-10">
              {{ item.intro || "暂无简介" }}
            </view>

            <!-- 底部：价格+按钮 -->
            <view class="flex justify-between items-end">
              <view class="flex items-baseline">
                <text class="text-24 color-red font-bold">{{
                  item.price
                }}</text>
                <text class="text-24 color-red font-bold mx-4">钻石</text>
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

  <!-- 底部 TabBar -->
  <custom-tabbar current="team"></custom-tabbar>

  <!-- 筛选弹窗 -->
  <up-popup v-model:show="showFilter" mode="left" @close="closeFilter" closeIconPos="top-right"
    customStyle="width: 80vw; background-color: #fff;">
    <scroll-view class="flex-col h-full bg-fff" scroll-y="true" style="height: 100vh">
      <!-- 顶部安全区占位 -->
      <up-status-bar></up-status-bar>
      <view class="p-30 pt-20 flex-1">
        <!-- 标题 -->
        <view class="text-32 font-bold mb-40 mt-20">筛选</view>
        <!-- 游戏类型 -->
        <view class="mb-40">
          <view class="text-28 font-bold mb-20">游戏类型</view>
          <view class="grid grid-cols-3 gap-20">
            <view v-for="(item, index) in filterOptions.games" :key="item.value"
              class="flex-col items-center justify-center py-20 round-16"
              :class="filterForm.gameIndex === index ? 'bg-blue-10' : ''" @click="onFilterGameClick(item, index)">
              <image :src="item.icon" class="size-60 mb-10 round-12" mode="aspectFill"></image>
              <text class="text-24" :class="filterForm.gameIndex === index
                ? 'text-primary font-bold'
                : 'color-333'
                ">{{ item.name }}</text>
            </view>
          </view>
        </view>

        <!-- 性别要求 -->
        <view class="mb-40">
          <view class="text-28 font-bold mb-20">性别要求</view>
          <view class="flex flex-wrap gap-20">
            <view v-for="(item, index) in filterOptions.genders" :key="item.value"
              class="flex items-center justify-center px-30 py-16 round-12 border bg-page" :class="filterForm.genderIndex === index
                ? 'bg-blue-10 border-blue'
                : 'bg-page border-transparent'
                " @click="filterForm.genderIndex = index">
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
              class="grid place-items-center py-16 round-16 border bg-page" :class="filterForm.playTypeIndex === index
                ? 'bg-blue-10 border-blue'
                : 'bg-page border-transparent'
                " @click="filterForm.playTypeIndex = index">
              <text class="text-28 color-333">{{ item.name }}</text>
            </view>
          </view>
        </view>

        <!-- 单价范围 -->
        <view class="mb-40">
          <view class="text-28 font-bold mb-20">单价范围</view>
          <view class="grid grid-cols-2 gap-20">
            <view v-for="(item, index) in filterOptions.prices" :key="item.value"
              class="grid place-items-center py-20 round-16 border bg-page" :class="filterForm.priceIndex === index
                ? 'bg-blue-10 border-blue'
                : 'bg-page border-transparent'
                " @click="filterForm.priceIndex = index">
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
import { ref, reactive, computed, getCurrentInstance, watch } from "vue";
import { onPageShow, onLoad, onHide } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";
import storage from "@/utils/storage";
import { useAudioStore } from "@/store/audio";
import navigateToPage from "@/utils/navigates";
import { resolveGameIconSrc } from "@/utils/gameDisplay";
onPageShow(() => {
  uni.hideTabBar();
});

const instance = getCurrentInstance().proxy;
const list = ref([]);
const paging = ref(null);
const audioStore = useAudioStore();

onHide(() => {
  audioStore.stop();
});
// Filter Logic
const showFilter = ref(false);
const filterOptions = reactive({
  games: [],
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
  gameIndex: -1, // -1 means no selection
  genderIndex: 0,
  playTypeIndex: -1,
  priceIndex: -1, // -1 means custom or none
  minPrice: "",
  maxPrice: "",
  keyword: "",
  gameId: "", // Store actual ID if selected
  typeId: "", // Store actual ID if selected
});

watch([() => filterForm.minPrice, () => filterForm.maxPrice], ([min, max]) => {
  const hasCustom =
    String(min || "").trim() !== "" || String(max || "").trim() !== "";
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
  keyword: "",
});

// Load filter data
const loadFilterData = async () => {
  try {
    // 1. Get Game List
    const gameRes = await uni.$api.getRecommendGames({ limit: 5 });
    if (gameRes.code === 1) {
      const allGames = gameRes.data || [];
      const more = {
        name: "更多游戏",
        icon: `${uni.$imageURL}/app-static/team/more_game.png`,
        id: -1,
      };

      // Page Grid: Top 4 + More
      const top4 = allGames.slice(0, 4).map((g) => ({
        ...g,
        icon: g.icon
          ? g.icon.startsWith("http")
            ? g.icon
            : uni.$imageURL + g.icon
          : "",
      }));
      gameList.value = [...top4, more];

      // Filter Popup: All 5 + Custom Games + More
      const customGames = storage.get("TEAM_FILTER_CUSTOM_GAMES") || [];
      const apiGames = allGames.map((g) => ({
        ...g,
        icon: g.icon
          ? g.icon.startsWith("http")
            ? g.icon
            : uni.$imageURL + g.icon
          : "",
      }));

      // Merge: API games first, then custom games, ensuring no duplicates
      const mergedGames = [...apiGames];
      customGames.forEach((custom) => {
        if (!mergedGames.find((g) => g.id == custom.id)) {
          mergedGames.push(custom);
        }
      });

      filterOptions.games = [...mergedGames, more];
    }

    // 2. Get Type List
    const typeRes = await uni.$api.getAccompanyTypeList();
    if (typeRes.code === 1) {
      filterOptions.playTypes = (typeRes.data.list || typeRes.data || []).map(
        (t) => ({
          name: t.name,
          value: t.id,
        }),
      );
    }

    // 3. Restore Filter Form
    const savedForm = storage.get("TEAM_FILTER_FORM");
    if (savedForm) {
      // Restore simple values
      const savedMin = savedForm.minPrice || "";
      const savedMax = savedForm.maxPrice || "";
      filterForm.minPrice = savedMin;
      filterForm.maxPrice = savedMax;
      filterForm.genderIndex =
        savedForm.genderIndex !== undefined ? savedForm.genderIndex : 0;
      filterForm.priceIndex =
        String(savedMin || "").trim() !== "" ||
          String(savedMax || "").trim() !== ""
          ? -1
          : savedForm.priceIndex !== undefined
            ? savedForm.priceIndex
            : -1;
      filterForm.gameId = savedForm.gameId || "";
      filterForm.typeId = savedForm.typeId || "";

      // Restore indices based on IDs
      if (filterForm.gameId) {
        const gameIndex = filterOptions.games.findIndex(
          (g) => g.id == filterForm.gameId,
        );
        filterForm.gameIndex = gameIndex !== -1 ? gameIndex : -1;
      }

      if (filterForm.typeId) {
        const typeIndex = filterOptions.playTypes.findIndex(
          (t) => t.value == filterForm.typeId,
        );
        filterForm.playTypeIndex = typeIndex !== -1 ? typeIndex : -1;
      }
    }
  } catch (e) {
    console.error(e);
  }
};

onLoad(() => {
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
  getBannerData();
  loadFilterData();
});

const openFilter = () => {
  showFilter.value = true;
};

const closeFilter = () => {
  showFilter.value = false;
};

const cancelFilter = () => {
  showFilter.value = false;
};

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
  if (filterForm.gameIndex !== -1) {
    const game = filterOptions.games[filterForm.gameIndex];
    if (game.name !== "更多游戏") {
      filterForm.gameId = game.id;
    }
  } else {
    filterForm.gameId = "";
  }

  if (filterForm.playTypeIndex !== -1) {
    filterForm.typeId = filterOptions.playTypes[filterForm.playTypeIndex].value;
  } else {
    filterForm.typeId = "";
  }

  // Apply to active filter
  activeFilter.gameId = filterForm.gameId;
  activeFilter.typeId = filterForm.typeId;
  activeFilter.genderIndex = filterForm.genderIndex;
  activeFilter.priceIndex = filterForm.priceIndex;
  activeFilter.minPrice = filterForm.minPrice;
  activeFilter.maxPrice = filterForm.maxPrice;
  activeFilter.keyword = filterForm.keyword;

  // Reload list
  showFilter.value = false;

  // Save Filter Form
  storage.set("TEAM_FILTER_FORM", {
    gameId: filterForm.gameId,
    typeId: filterForm.typeId,
    minPrice: filterForm.minPrice,
    maxPrice: filterForm.maxPrice,
    genderIndex: filterForm.genderIndex,
    priceIndex: filterForm.priceIndex,
  });

  paging.value.reload();
};

// Banner Mock Data
const bannerList = ref([]);

// Game Grid Data
const gameList = ref([]);
// 获取轮播图
const getBannerData = () => {
  uni.$api.getBannerList({ position: "team" }).then((res) => {
    if (res.code === 1) {
      // 假设接口返回的是 image 字段，处理完整路径
      const list = res.data.list || res.data || [];
      bannerList.value = list.map((item) => ({
        ...item,
        url: item.image ? uni.$imageURL + item.image : "",
      }));
    }
  });
};
// Query List
const rand_token = ref();
const queryList = async (pageNo, pageSize) => {
  const params = {
    page: pageNo,
    limit: pageSize,
    gender: filterOptions.genders[activeFilter.genderIndex]?.value || 0,
    game_id: activeFilter.gameId,
    type_id: activeFilter.typeId,
    min_price:
      activeFilter.priceIndex !== -1
        ? filterOptions.prices[activeFilter.priceIndex].min
        : activeFilter.minPrice,
    max_price:
      activeFilter.priceIndex !== -1
        ? filterOptions.prices[activeFilter.priceIndex].max
        : activeFilter.maxPrice,
    keyword: activeFilter.keyword,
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

// Actions
const onSearch = () => {
  uni.navigateTo({ url: "/pages/team/search", params: { type: "accompany" } });
};

const onGameClick = (item) => {
  if (item.name === "更多游戏") {
    uni.navigateTo({
      url: "/pages/team/game-category",
    });
    return;
  }
  // 其他游戏跳转到陪玩列表页面
  uni.navigateTo({
    url: `/pages/team/game-list`,
    params: {
      gameName: item.name,
      gameId: item.id,
    },
  });
};

// Handle Filter Popup Game Click
const onFilterGameClick = (item, index) => {
  if (item.name === "更多游戏") {
    uni.navigateTo({
      url: "/pages/team/game-category",
      params: {
        isChoose: 1,
      },
      events: {
        selectGame: (game) => {
          // Check if exists
          const index = filterOptions.games.findIndex((g) => g.id == game.id);
          if (index !== -1) {
            filterForm.gameIndex = index;
            filterForm.gameId = game.id;
          } else {
            // Add to list (before More button)
            const newGame = {
              ...game,
              icon: game.icon
                ? game.icon.startsWith("http")
                  ? game.icon
                  : uni.$imageURL + game.icon
                : "",
            };
            const moreBtn = filterOptions.games.pop();
            filterOptions.games.push(newGame);
            filterOptions.games.push(moreBtn);

            filterForm.gameIndex = filterOptions.games.length - 2;
            filterForm.gameId = newGame.id;

            // Persist to Custom Games
            const customGames = storage.get("TEAM_FILTER_CUSTOM_GAMES") || [];
            if (!customGames.find((g) => g.id == newGame.id)) {
              customGames.push(newGame);
              storage.set("TEAM_FILTER_CUSTOM_GAMES", customGames);
            }
          }
          toast(`已选择: ${game.name}`);
        },
      },
    });
  } else {
    filterForm.gameIndex = index;
    filterForm.gameId = item.id;
  }
};

const navToDetail = (item) => {
  uni.navigateTo({
    url: `/pages/team/detail`,
    params: {
      id: item.user_id,
      gameId: item.game_id,
    },
  });
};

const onOrder = (item) => {
  uni.navigateTo({
    url: `/pages/team/immediate-team`,
    params: {
      accompany_id: item.accompany_id,
      gameName: item.game_name,
      gameCardId: item.id,
      priceUnit: item.price_unit,
      price: item.price,
    },
  });
};
const swiperClick = (index) => {
  const params = bannerList.value[index];
  navigateToPage(
    params.link_type,
    params.link_value,
    params.link_name,
    params.id,
  );
};
</script>

<style lang="scss" scoped>
/* 可以在这里添加一些特定样式，但尽量使用 atomic class */
@keyframes wave {
  0% {
    height: 20%;
  }

  50% {
    height: 90%;
  }

  100% {
    height: 20%;
  }
}

.animate-wave {
  animation: wave 0.8s infinite ease-in-out;
}
</style>
