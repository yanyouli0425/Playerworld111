<template>
<view class="bg-fff h-full flex-col">
  <custom-navbar title="搜索"></custom-navbar>
  <!-- 顶部搜索栏 -->
  <view class="flex-row items-center p-20">
    <view class="flex-1 ml-20 flex-row items-center border round-full box-sizing-border"
      style="height: 80rpx; border-color: #000c17">
      <!-- 类型选择 -->
      <up-select :options="typeList" v-model:current="currentTypeValue" keyName="value" labelName="name"
        @select="onTypeSelect" :showOptionsLabel="false" :border="false">
        <template #text>
          <view class="flex-row items-center pl-30 pr-10">
            <text class="text-28 color-333">{{ searchType }}</text>
          </view>
        </template>
      </up-select>
      <!-- 分割线 -->
      <view class="bg-eee ml-30 mr-30" style="width: 1px; height: 40rpx; background-color: #eee"></view>
      <!-- 输入框 -->
      <up-input v-model="keyword" border="none" placeholder="请输入" confirm-type="search" @confirm="handleSearch" />
      <!-- 清除按钮 -->
      <up-icon v-if="keyword" name="close-circle-fill" size="16" color="#ccc" class="mr-10"
        @click="clearKeyword"></up-icon>
      <!-- 搜索按钮 -->
      <view class="h-full p-4">
        <custom-button text="搜索" width="160rpx" height="100%" weight="normal" size="28"
          @click="handleSearch"></custom-button>
      </view>
    </view>
  </view>

  <!-- 搜索结果列表 -->
  <view class="flex-1 h-0">
    <template v-if="showSearchResult">
      <z-paging ref="paging" v-model="list" @query="queryList" :fixed="false">
        <!-- 陪玩列表 -->
        <template v-if="currentTypeValue === 'accompany'">
          <view class="px-30 py-20">
            <view v-for="(item, index) in list" :key="index" class="bg-fff round-30 px-20 py-30 mb-30 flex gap-20"
              style="box-shadow: 0 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)" @click="navToDetail(item)">
              <!-- 左侧头像 -->
              <view class="relative flex-none round-20 overflow-hidden" style="width: 220rpx; height: 240rpx">
                <!-- <image :src="`${uni.$imageURL}${item.home_image}`" class="w-full h-full block" mode="aspectFill"></image> -->
                <custom-avatar :src="item.avatar" shape="square" size="220"></custom-avatar>
                <view class="absolute top-0 left-0 bg-blue text-20 color-fff px-12 py-4"
                  style="border-radius: 0 0 20rpx 0">{{ item.type_name }} {{ item.level_name || "" }}</view>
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
                      <text class="text-28 font-bold color-333 mr-20 up-line-1">{{ item.nickname }}</text>
                      <up-icon v-if="item.gender != 0" :name="item.gender === 1 ? 'man' : 'woman'"
                        :color="item.gender === 1 ? '#3c9cff' : '#FF008C'" size="28rpx"></up-icon>
                      <image v-else :src="`${uni.$imageURL}/app-static/common/gender.png`" mode="widthFix"
                        class="size-28"></image>
                      <text class="text-28 color-999 ml-10 word-break-keep-all pr-10">{{ item.age ? `${item.age}岁` :
                        "未知" }}</text>
                    </view>
                    <view v-if="item.game_name" class="flex items-center w-full min-w-0">
                      <image v-if="resolveGameIconSrc(item)" :src="resolveGameIconSrc(item)"
                        class="size-32 round-4 flex-none mr-8" mode="aspectFill"></image>
                      <text class="text-24 color-blue up-line-1 flex-1 min-w-0">{{ item.game_name }}</text>
                    </view>
                    <!-- 标签 -->
                    <view class="flex items-center" style="height: 40rpx">
                      <view class="bg-blue color-fff text-20 h-full flex items-center pl-12 pr-10"
                        style="border-radius: 20rpx 0 0 20rpx">{{ item.rating }}分</view>
                      <view class="px-20 bg-fff border border-blue color-blue round-6 text-20 h-full up-line-1"
                        style="border-radius: 0 20rpx 20rpx 0; line-height: 40rpx; max-width: 70%">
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
                    <text class="text-24 color-red font-bold">{{ item.price }}</text>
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
        </template>
        <!-- 帖子列表 -->
        <template v-else>
          <view class="pb-100 pt-20 flex items-start px-20 bg-fff justify-between">
            <!-- 左列 -->
            <view class="flex-col gap-20" style="width: 345rpx">
              <view v-for="item in leftList" :key="item.id"
                class="bg-fff round-16 overflow-hidden shadow flex-col w-full" @click="navToPostDetail(item)">
                <template v-if="item.type == 'post'">
                  <image :src="`${uni.$imageURL}${item.images[0]}`" mode="widthFix" class="w-full bg-fff block"
                    style="min-height: 200rpx"></image>
                  <view class="p-20">
                    <view class="text-24 color-1c mb-20 up-line-2">{{ item.title }}</view>
                    <view class="flex justify-between items-center">
                      <view class="flex items-center flex-1 overflow-hidden mr-20" @click.stop="navToUserHome(item)">
                        <custom-avatar :src="item.user_avatar" size="40"></custom-avatar>
                        <text class="text-24 color-333 up-line-1 ml-10">{{ item.user_nickname }}</text>
                      </view>
                      <view class="flex items-center flex-none" @click.stop="toggleItemLike(item)">
                        <image v-if="item.is_liked" :src="`${uni.$imageURL}/app-static/common/like_y.png`"
                          class="size-32 mr-10"></image>
                        <image v-else :src="`${uni.$imageURL}/app-static/common/like.png`" class="size-32 mr-10">
                        </image>
                        <text class="text-24 color-999">{{ item.like_count }}</text>
                      </view>
                    </view>
                  </view>
                </template>
                <template v-else-if="item.type == 'ad'">
                  <view class="flex-col relative w-full">
                    <view class="text-24 color-fff absolute top-0 right-0 z-10 px-20 py-4"
                      style="background-color: rgba(0, 0, 0, 0.3); border-bottom-left-radius: 20rpx">广告</view>
                    <image :src="`${uni.$imageURL}${item.images[0]}`" mode="widthFix" class="w-full"
                      style="min-height: 200rpx"></image>
                    <view class="p-20">
                      <text class="text-24 color-1c up-line-2">{{ item.title }}</text>
                    </view>
                  </view>
                </template>
              </view>
            </view>
            <!-- 右列 -->
            <view class="flex-col gap-20" style="width: 345rpx">
              <view v-for="item in rightList" :key="item.id"
                class="bg-fff round-16 overflow-hidden shadow flex-col w-full" @click="navToPostDetail(item)">
                <template v-if="item.type == 'post'">
                  <image :src="`${uni.$imageURL}${item.images[0]}`" mode="widthFix" class="w-full bg-fff block"
                    style="min-height: 200rpx"></image>
                  <view class="p-20">
                    <view class="text-24 color-1c mb-20 up-line-2">{{ item.title }}</view>
                    <view class="flex justify-between items-center">
                      <view class="flex items-center flex-1 overflow-hidden mr-20" @click.stop="navToUserHome(item)">
                        <custom-avatar :src="item.user_avatar" size="40"></custom-avatar>
                        <text class="text-24 color-333 up-line-1 ml-10">{{ item.user_nickname }}</text>
                      </view>
                      <view class="flex items-center flex-none" @click.stop="toggleItemLike(item)">
                        <image v-if="item.is_liked" :src="`${uni.$imageURL}/app-static/common/like_y.png`"
                          class="size-32 mr-10"></image>
                        <image v-else :src="`${uni.$imageURL}/app-static/common/like.png`" class="size-32 mr-10">
                        </image>
                        <text class="text-24 color-999">{{ item.like_count }}</text>
                      </view>
                    </view>
                  </view>
                </template>
                <template v-else-if="item.type == 'ad'">
                  <view class="flex-col relative w-full">
                    <view class="text-24 color-fff absolute top-0 right-0 z-10 px-20 py-4"
                      style="background-color: rgba(0, 0, 0, 0.3); border-bottom-left-radius: 20rpx">广告</view>
                    <image :src="`${uni.$imageURL}${item.images[0]}`" mode="widthFix" class="w-full"
                      style="min-height: 200rpx"></image>
                    <view class="p-20">
                      <text class="text-24 color-1c up-line-2">{{ item.title }}</text>
                    </view>
                  </view>
                </template>
              </view>
            </view>
          </view>
        </template>
      </z-paging>
    </template>

    <!-- 搜索历史 -->
    <template v-else>
      <view class="px-30 pt-60" v-if="historyList.length > 0">
        <view class="flex-row justify-between items-center mb-20">
          <text class="text-30 font-bold color-333">搜索历史</text>
          <up-icon name="trash" size="40rpx" color="#333" @click="clearHistory"></up-icon>
        </view>
        <view class="flex-row flex-wrap gap-30">
          <view v-for="(item, index) in historyList" :key="index" class="bg-page px-30 py-10 round-full"
            @click="onTagClick(item)">
            <text class="text-26 color-666">{{ item }}</text>
          </view>
        </view>
      </view>

      <!-- 热门搜索 -->
      <view class="px-30 mt-60" v-if="hotList.length > 0">
        <view class="flex-row items-center gap-10">
          <image :src="`${uni.$imageURL}/app-static/common/hot.png`" class="size-40" mode="widthFix" />
          <text class="text-30 font-bold color-333">热门搜索</text>
        </view>
        <view class="flex-col">
          <view v-for="(item, index) in hotList" :key="index" class="flex-row items-center py-30 border-b"
            @click="onTagClick(item.keyword)">
            <text class="text-32 font-bold mr-30" :class="index < 3 ? 'color-blue' : 'color-333'"
              style="width: 40rpx; text-align: center">
              {{ index + 1 }}
            </text>
            <text class="text-28 color-333 flex-1">{{ item.keyword }}</text>
            <text class="text-26 color-333">{{ item.search_count }}</text>
          </view>
        </view>
      </view>
    </template>
  </view>
  <custom-modal v-model:show="deleteConfirm" content="确定清空搜索历史吗？" @confirm="handleDelete" />
  <custom-modal v-model:show="showCancelListLikeModal" content="确认取消点赞吗？"
    @confirm="confirmCancelItemLike"></custom-modal>
  <custom-post-protocol-modal ref="postProtocolRef" />
</view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onLoad, onShow } from "@dcloudio/uni-app";
import { usePostStore } from "@/store/post";
import { toast } from "@/utils/common.js";
import storage from "@/utils/storage.js";
import navigateToPage from "@/utils/navigates";
import { resolveGameIconSrc } from "@/utils/gameDisplay";

const postStore = usePostStore();

const SEARCH_HISTORY_KEY = "team_search_history";

const keyword = ref("");
const searchType = ref("陪玩");

const typeList = ref([
  { name: "陪玩", value: "accompany" },
  { name: "帖子", value: "post" },
]);
const currentTypeValue = ref("accompany");

const onTypeSelect = (item) => {
  searchType.value = item.name;
  currentTypeValue.value = item.value;
  getHotList();
  if (keyword.value) {
    handleSearch();
  }
};
onLoad((options) => {
  searchType.value = typeList.value.find((item) => item.value === decodeURIComponent(options.type))?.name || "陪玩";
  currentTypeValue.value = decodeURIComponent(options.type) || "accompany";
});

const historyList = ref(storage.get(SEARCH_HISTORY_KEY, []));

const hotList = ref([]);

const getHotList = () => {
  uni.$api
    .getHotSearch({
      type: currentTypeValue.value,
      limit: 10,
      time_range: "month",
    })
    .then((res) => {
      hotList.value = res.data.list || [];
    });
};

onLoad(() => {
  getHotList();
});

onShow(() => {
  postStore.syncList(list.value);
});

// 搜索结果相关
const showSearchResult = ref(false);
const list = ref([]);
const paging = ref(null);

// 瀑布流双列数据
const leftList = computed(() => list.value.filter((_, index) => index % 2 === 0));
const rightList = computed(() => list.value.filter((_, index) => index % 2 !== 0));

// 跳转到用户主页
const navToUserHome = (item) => {
  if (!item.user_id && !item.uid) return;
  uni.navigateTo({
    url: "/pages/mine/user/user-home",
    params: {
      id: item.user_id || item.uid,
    },
  });
};

// 搜索结果查询方法
const queryList = async (pageNo, pageSize) => {
  const params = {
    keyword: keyword.value,
    page: pageNo,
    limit: pageSize,
  };

  try {
    let res;
    if (currentTypeValue.value === "accompany") {
      res = await uni.$api.getRecommendMasters(params);
    } else {
      res = await uni.$api.getPostList(params);
    }

    const list = Array.isArray(res.data) ? res.data : res.data.list || [];
    let formattedList = [];
    if (currentTypeValue.value === "accompany") {
      formattedList = list;
    } else {
      formattedList = list.map((item) => ({
        ...item,
        image: item.images?.[0] ? uni.$imageURL + item.images[0] : "",
      }));
    }
    paging.value.complete(formattedList);
  } catch (error) {
    paging.value.complete(false);
  }
};
const clearKeyword = () => {
  keyword.value = "";
  showSearchResult.value = false;
};
const handleSearch = () => {
  if (!keyword.value) return toast("请输入搜索内容");
  // 添加到历史，去重
  const index = historyList.value.indexOf(keyword.value);
  if (index !== -1) {
    historyList.value.splice(index, 1);
  }
  historyList.value.unshift(keyword.value);
  // 限制长度，例如20条
  if (historyList.value.length > 20) {
    historyList.value.pop();
  }
  storage.set(SEARCH_HISTORY_KEY, historyList.value);

  // 显示搜索结果
  showSearchResult.value = true;
  // 刷新列表
  paging.value?.reload();
};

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

const deleteConfirm = ref(false);
const clearHistory = () => {
  deleteConfirm.value = true;
};
const handleDelete = () => {
  deleteConfirm.value = false;
  historyList.value = [];
  storage.remove(SEARCH_HISTORY_KEY);
};
const onTagClick = (text) => {
  keyword.value = text;
  handleSearch();
};

const showCancelListLikeModal = ref(false);
const currentLikeItem = ref(null);
const postProtocolRef = ref(null);

const toggleItemLike = (item) => {
  if (!item.id) return;
  if (!item.is_liked) {
    uni.$api.postLike({ post_id: item.id }).then((res) => {
      item.is_liked = true;
      if (typeof item.like_count === "number") {
        item.like_count += 1;
      }
      // 更新 Store
      postStore.updatePostStatus(item.id, {
        is_liked: true,
        like_count: item.like_count,
      });
    });
    return;
  }
  currentLikeItem.value = item;
  showCancelListLikeModal.value = true;
};

const confirmCancelItemLike = async () => {
  const item = currentLikeItem.value;
  if (!item || !item.id) {
    showCancelListLikeModal.value = false;
    return;
  }
  try {
    await uni.$api.postLike({ post_id: item.id });
    item.is_liked = false;
    if (typeof item.like_count === "number" && item.like_count > 0) {
      item.like_count -= 1;
    }
    // 更新 Store
    postStore.updatePostStatus(item.id, {
      is_liked: false,
      like_count: item.like_count,
    });
  } catch (e) {
    toast("操作失败，请稍后重试");
  } finally {
    currentLikeItem.value = null;
    showCancelListLikeModal.value = false;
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

const navToPostDetail = (item) => {
  if (!item.id) return;
  if (item.type === "ad") {
    if (item.link_type === "none")
      return uni.navigateTo({
        url: "/pages/home/adDetail?id=" + item.id,
      });
    navigateToPage(item.link_type, item.link_value, item.link_name, item.id);
    return;
  }
  postProtocolRef.value?.open({
    url: "/pages/home/post-detail",
    params: { id: item.id },
  });
};
</script>

<style lang="scss" scoped>
/* 补充 atomic.scss 中可能缺少的样式，但尽量使用 style 内联以符合用户要求 */
</style>
