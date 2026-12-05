<template>
<view class="h-full bg-fff relative flex-col">
  <!-- 顶部导航栏 (透明/白色切换) -->
  <custom-navbar title="陪玩详情" bg-color="transparent" color="#ffffff"></custom-navbar>
  <view v-if="isNotFound" class="flex-1 flex-col items-center justify-center bg-page p-30" style="margin-top: 300rpx">
    <up-empty mode="data" :text="notFoundText">
      <view class="mt-30">
        <custom-button text="返回" width="240rpx" height="76rpx" @click="goBack"></custom-button>
      </view>
    </up-empty>
  </view>
  <template v-else>
    <!-- <image :src="`${uni.$imageURL}/app-static/common/bg_user_home.png`" class="w-full absolute top-0 left-0" mode="widthFix" /> -->
    <image :src="userBackgroundSrc" mode="widthFix" class="w-full absolute top-0 left-0" @error="onBackgroundError" />
    <view class="round-30 py-40 px-30 z-4">
      <!-- 第一行：昵称、关注、分享 -->
      <view class="flex justify-between items-center">
        <!-- <view class="bg-fff round-full overflow-hidden flex items-center justify-center" style="width: 160rpx; height: 160rpx"> -->
        <custom-avatar :src="detail.accompany?.avatar" size="120"></custom-avatar>
        <!-- </view> -->
        <view class="flex-1 w-0 ml-20 mr-20 flex-col justify-center gap-6">
          <view class="flex items-center" style="height: 50rpx">
            <text class="text-32 color-fff mr-16 up-line-1" style="font-family:">{{ detail.accompany?.nickname
            }}</text>
            <view class="flex items-center gap-20" style="height: 50rpx">
              <custom-online-status :state="detail?.accompany?.online_state" theme="glass" />
            </view>
          </view>
          <view class="flex items-center">
            <text class="text-22 color-fff up-line-1" style="opacity: 0.8">ID：{{ detail.accompany?.invite_code
            }}</text>
            <image :src="`${uni.$imageURL}/app-static/common/copy_1.png`" mode="widthFix" class="size-40"
              @click.stop="copyId" />
          </view>
        </view>
      </view>
    </view>
    <view class="flex-1 h-0 bg-fff z-4 round-30">
      <scroll-view scroll-y class="h-full" @scroll="onScroll">
        <view class="pb-120 pt-40">
          <view class="flex items-center justify-between px-30">
            <view style="width: 220rpx" v-if="detail.game_card?.voice_intro">
              <custom-audio-bar :voice="detail.game_card?.voice_intro"
                :duration="detail.game_card?.voice_intro_duration" :id="detail.game_card?.id" />
            </view>
            <view class="flex items-center gap-20">
              <view class="flex-col items-center" @click="toggleFollow" v-if="!isMe">
                <view class="flex items-center justify-center px-24 py-10 round-full"
                  :class="detail.accompany?.is_followed ? 'bg-page color-999' : 'bg-primary color-fff'">
                  <text class="text-24 ml-4">{{ detail.accompany?.is_followed ? "已关注" : "关注" }}</text>
                </view>
              </view>
              <up-icon name="chat" size="48rpx" color="#333333" @click="toChat"></up-icon>
              <up-icon name="share-square" size="48rpx" color="#333" @click="shareShow = true"></up-icon>
            </view>
          </view>
          <view class="flex items-center gap-10 px-30 mt-40" @click="navToUserHome(detail.accompany?.user_id)">
            <image src="/static/images/icon_user.png" class="size-40" mode="widthFix" />
            <text class="text-24 color-333">Ta的个人主页</text>
            <up-icon name="arrow-right" size="26rpx" color="#666666"></up-icon>
          </view>
          <view class="flex items-center gap-10 px-30 mt-30" v-if="detail?.accompany?.club_id"
            @click="navToClubHome(detail?.accompany?.club_id)">
            <image src="/static/images/icon_shop.png" class="size-40" mode="widthFix" />
            <text class="text-24 color-333">Ta的店铺</text>
            <up-icon name="arrow-right" size="26rpx" color="#666666"></up-icon>
          </view>
          <view class="flex items-center gap-16 px-30 mt-30 mb-40">
            <view class="bg-page flex items-center gap-10 px-22 py-8 round-full">
              <image src="/static/images/icon_age.png" class="size-32" mode="widthFix" />
              <text class="text-28 color-666">{{ detail.accompany?.age }}</text>
            </view>
            <view class="bg-page flex items-center gap-10 px-22 py-8 round-full">
              <view v-if="detail.accompany?.gender != 0" class="pt-4">
                <up-icon :name="detail.accompany?.gender === 1 ? 'man' : 'woman'"
                  :color="detail.accompany?.gender === 1 ? '#fff' : '#fff'" size="28rpx"></up-icon>
              </view>
              <image v-else :src="`${uni.$imageURL}/app-static/common/gender.png`" mode="widthFix" class="size-28">
              </image>
              <text class="text-28 color-666">
                <template v-if="detail.accompany?.gender != 0">{{ detail.accompany?.gender === 1 ? "男" : "女"
                }}</template>
                <template v-else>保密</template>
              </text>
            </view>
          </view>
          <view class="border-b px-10 sticky top-0 bg-fff z-10">
            <up-tabs :list="gameTabs" :current="currentGameIndex" lineWidth="60rpx" lineHeight="6rpx" :scrollable="true"
              lineColor="#1A1C1E" :activeStyle="{ color: '#333333', fontSize: '32rpx', fontWeight: 'bold' }"
              :inactiveStyle="{ color: '#999999', fontSize: '32rpx', fontWeight: 'normal' }"
              @click="onGameTabClick"></up-tabs>
          </view>
          <view class="bg-fff pb-30" v-if="detail.game_cards && detail.game_cards.length">
            <view class="pt-20 px-30" v-if="currentGameSkill">
              <view class="flex justify-between items-end">
                <view class="flex items-baseline color-red">
                  <text class="text-40 font-bold">{{ detail.game_card?.price }}</text>
                  <text class="text-24 font-bold mx-4">钻石</text>
                  <text class="text-24 color-333">/ {{ detail.game_card?.price_unit === "hour" ? "小时" : "局" }}</text>
                </view>
              </view>
              <view class="flex items-center flex-wrap gap-10 mt-20">
                <view class="flex-col items-center justify-center">
                  <image src="/static/images/one.png" v-if="detail.game_card?.level_code == 'level1'"
                    class="size-108 flex-none">
                  </image>
                  <image src="/static/images/two.png" v-else-if="detail.game_card?.level_code == 'level2'"
                    class="size-108 flex-none"></image>
                  <image src="/static/images/three.png" v-else-if="detail.game_card?.level_code == 'level3'"
                    class="size-108 flex-none"></image>
                  <image src="/static/images/ming.png" v-else-if="detail.game_card?.level_code == 'star'"
                    class="size-108 flex-none"></image>
                  <!-- <text class="color-blue text-24">{{ currentGameSkill?.type_name }} {{ currentGameSkill?.level_name }}</text> -->
                </view>
                <!-- <view class="bg-blue-10 color-blue text-24 px-20 py-10 round-6" v-if="currentGameSkill?.rank_tag">{{ currentGameSkill?.rank_tag }}</view> -->
              </view>
              <view class="text-24 color-999 my-20">介绍：{{ detail.game_card?.intro }}</view>
              <template v-if="currentGameSkill.form_data">
                <template v-for="(item, key, index) in currentGameSkill.form_data" :key="index">
                  <view v-if="item && (Array.isArray(item) ? item.length > 0 : true)" class="mb-30">
                    <view class="text-28 font-bold color-333 mb-20">{{ key }}</view>
                    <!-- 如果是数组，显示图片列表 -->
                    <view v-if="Array.isArray(item)" class="flex flex-wrap gap-20">
                      <view v-for="(img, imgIndex) in item" :key="imgIndex" class="relative round-12 overflow-hidden"
                        style="width: 200rpx; height: 200rpx">
                        <image :src="`${uni.$imageURL}${img}`" class="w-full h-full block" mode="aspectFill"
                          @click="previewImage(item, imgIndex)"></image>
                      </view>
                    </view>
                    <!-- 否则显示文本 -->
                    <view v-else class="text-28 color-666 leading-48">
                      {{ item }}
                    </view>
                  </view>
                </template>
              </template>
              <template v-if="bannerList && bannerList.length">
                <view class="flex flex-wrap gap-20">
                  <view v-for="(item, imgIndex) in bannerList" :key="imgIndex"
                    class="relative round-12 overflow-hidden w-full h-full">
                    <image :src="item.url" class="w-full h-full" mode="widthFix"
                      @click="previewImage(bannerList, imgIndex)"></image>
                  </view>
                </view>
              </template>
            </view>
          </view>

          <!-- 用户评价 -->
          <view class="mt-20 bg-fff px-30 py-30">
            <view class="flex justify-between items-center mb-30">
              <view class="text-28 font-bold">用户评价</view>
              <view class="flex items-center" @click="navigateToReviewList">
                <text class="text-28 color-999">全部评价</text>
                <up-icon name="arrow-right" size="28rpx" color="#999"></up-icon>
              </view>
            </view>
            <view class="flex items-center mb-30 bg-page px-30 py-24 round-20">
              <up-icon name="star-fill" color="#ff9900" size="36rpx"></up-icon>
              <text class="text-28 color-333 ml-10">{{ detail.accompany?.rating || 5.0 }}分</text>
              <text class="text-28 color-333 ml-30">共{{ reviewTotal }}条评价</text>
            </view>

            <!-- 评价标签 -->
            <up-scroll-list :indicator="false" class="mb-30" v-if="reviewTags && reviewTags.length">
              <view class="flex gap-20">
                <view class="px-30 py-14 round-full text-24 flex-none border"
                  :class="[!currentTagId ? 'bg-blue color-fff border-blue' : 'bg-fff color-333 border-ccc']"
                  @click="onTagClick({})">
                  全部 {{ reviewTotal }}
                </view>
                <view class="px-30 py-14 round-full text-24 flex-none border"
                  :class="[currentTagId == tag.id ? 'bg-blue color-fff border-blue' : 'bg-fff color-333 border-ccc']"
                  v-for="(tag, index) in reviewTags" :key="index" @click="onTagClick(tag)">
                  {{ tag.name }} {{ tag.count }}
                </view>
              </view>
            </up-scroll-list>

            <!-- 评价列表 -->
            <view class="flex-col gap-30">
              <view v-for="(item, index) in reviewList" :key="index" class="border-b pb-30">
                <view class="flex gap-20">
                  <view @click.stop="navToUserHome(item.user_id, item.user_nickname)">
                    <custom-avatar :src="item.user_avatar" size="80"></custom-avatar>
                  </view>
                  <view class="flex-1 w-0 flex-col">
                    <view class="flex justify-between items-center mb-10" @click.stop="navToUserHome(item.user_id)">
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
          <!-- 相关推荐 -->
          <view class="text-32 font-bold p-30" v-if="relatedList && relatedList.length">陪玩推荐</view>
          <view class="bg-fff px-30 py-30" v-if="relatedList && relatedList.length">
            <view class="flex-col gap-30">
              <view v-for="(item, index) in relatedList" :key="index" class="flex gap-20" @click="navToDetail(item)">
                <view class="relative flex-none round-20 overflow-hidden" style="width: 220rpx; height: 240rpx">
                  <!-- <image :src="`${uni.$imageURL}${item.home_image}`" class="w-full h-full block" mode="aspectFill"></image> -->
                  <custom-avatar :src="item.avatar" shape="square" size="220"></custom-avatar>
                  <view class="absolute top-0 left-0 bg-blue text-20 color-fff px-12 py-4"
                    style="border-radius: 0 0 20rpx 0">{{
                      item.type_name }} {{ item.level_name || "" }}</view>
                  <!-- 语音条 -->
                  <view class="absolute bottom-0 left-0 right-0">
                    <custom-audio-bar :voice="item.voice_intro" :duration="item.voice_intro_duration" :id="item.id" />
                  </view>
                </view>

                <!-- 右侧信息 -->
                <view class="flex-1 flex-col justify-between py-4">
                  <!-- 第一行：昵称+性别+年龄+在线状态 -->
                  <view class="flex justify-between items-start">
                    <view class="flex-col gap-10 flex-1 w-0">
                      <view class="flex items-center">
                        <!-- 昵称区域：设置最大宽度，超出一行省略 -->
                        <text class="text-28 font-bold color-333 mr-20 up-line-1" style="max-width: 240rpx">{{
                          item.nickname
                        }}</text>
                        <up-icon v-if="item.gender != 0" :name="item.gender === 1 ? 'man' : 'woman'"
                          :color="item.gender === 1 ? '#3c9cff' : '#FF008C'" size="28rpx"></up-icon>
                        <image v-else :src="`${uni.$imageURL}/app-static/common/gender.png`" mode="widthFix"
                          class="size-28">
                        </image>
                        <text class="text-28 color-999 ml-10 word-break-keep-all pr-10">{{ item.age ? `${item.age}岁` :
                          "未知"
                        }} </text>
                      </view>
                      <view v-if="item.game_name" class="flex items-center w-full min-w-0">
                        <image v-if="resolveGameIconSrc(item)" :src="resolveGameIconSrc(item)"
                          class="size-32 round-4 flex-none mr-8" mode="aspectFill"></image>
                        <text class="text-24 color-blue up-line-1 flex-1 min-w-0">{{ item.game_name }}</text>
                      </view>
                      <!-- 标签 -->
                      <view class="flex items-center" style="height: 40rpx">
                        <view class="bg-blue color-fff text-20 h-full flex items-center pl-12 pr-10"
                          style="border-radius: 20rpx 0 0 20rpx; min-width: max-content">{{ item.rating }}分</view>
                        <view class="px-20 bg-fff border border-blue color-blue round-6 text-20 h-full up-line-1"
                          style="max-width: 100%; border-radius: 0 20rpx 20rpx 0; line-height: 40rpx">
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
                    <view class="flex items-baseline color-red">
                      <text class="text-32 font-bold">{{ item.price }}</text>
                      <text class="text-24 font-bold mx-4">钻石</text>
                      <text class="text-2 color-333">/ {{ item.price_unit == "hour" ? "小时" : "局" }}</text>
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
        </view>
      </scroll-view>
    </view>

    <view class="bg-fff" style="border-radius: 40rpx 40rpx 0 0; box-shadow: 0rpx 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)">
      <view class="px-30 py-20 flex items-center gap-30">
        <custom-button text="预约下单" color="#f7f8fa" font-color="#333333"
          @click="onOrder({ accompany_id: detail.accompany.id, ...detail.game_card }, 'reserve')"></custom-button>
        <custom-button text="立即下单"
          @click="onOrder({ accompany_id: detail.accompany.id, ...detail.game_card }, 'now')"></custom-button>
      </view>
      <up-safe-bottom />
    </view>

    <custom-modal v-model:show="showUnfollowModal" content="确定不再关注TA了吗？" @confirm="confirmUnfollow"></custom-modal>
    <view>
      <up-popup v-model:show="shareShow" mode="bottom" round="30rpx">
        <view class="p-50 flex-row items-center">
          <view class="flex-col items-center flex-1" @click="shareClick('WXSceneSession')">
            <image :src="`${uni.$imageURL}/app-static/common/wechat.png`" class="size-88" mode="widthFix" />
            <text class="text-28 color-333 pt-20">分享给朋友</text>
          </view>
          <view class="flex-col items-center flex-1" @click="shareClick('WXSceneTimeline')">
            <image :src="`${uni.$imageURL}/app-static/common/wechat.png`" class="size-88" mode="widthFix" />
            <text class="text-28 color-333 pt-20">分享到朋友圈</text>
          </view>
        </view>
      </up-popup>
    </view>
  </template>
</view>
</template>

<script setup>
import { ref, computed, watch, nextTick } from "vue";
import { onLoad, onHide } from "@dcloudio/uni-app";
import { getPx } from "@/uni_modules/uview-plus";
import { toast, copyText } from "@/utils/common";
import { resolveGameIconSrc } from "@/utils/gameDisplay";
import { useAudioStore } from "@/store/audio";
import { useUserStore } from "@/store/user";
import { shareLandingUrl } from "@/config";
const shareShow = ref(false);
const detail = ref({});
const relatedList = ref([]);
const targetGameId = ref("");

const audioStore = useAudioStore();
const userStore = useUserStore();
const isNotFound = ref(false);
const notFoundText = ref("陪玩不存在或已注销");
onHide(() => {
  audioStore.stop();
});
const isMe = computed(() => {
  return detail.value.accompany && detail.value.accompany.user_id === userStore.userinfo.id;
});

// 轮播图数据
const bannerList = computed(() => {
  const list = detail.value.home_photos || [];
  return list.map((url) => ({ url }));
});

// 游戏技能Tabs
const gameTabs = computed(() => {
  return (detail.value.game_cards || []).map((g) => ({ name: g.game_name, ...g }));
});
const currentGameIndex = ref(0);
const currentGameSkill = computed(() => {
  return gameTabs.value[currentGameIndex.value] || null;
});

// 处理轮播图数据
const processHomePhotos = (card) => {
  if (card.home_photos && card.home_photos.length) {
    return card.home_photos.map((img) => (img.startsWith("http") ? img : uni.$imageURL + img));
  } else if (card.home_image) {
    return [card.home_image.startsWith("http") ? card.home_image : uni.$imageURL + card.home_image];
  }
  return [];
};
const defaultBackground = `${uni.$imageURL}/app-static/common/bg_user_home.png`;
const backgroundFailed = ref(false);
const userBackgroundSrc = computed(() => {
  if (backgroundFailed.value) return defaultBackground;
  if (userStore.userinfo?.accompany_home_background) return `${uni.$imageURL}${userStore.userinfo.accompany_home_background}`;
  return defaultBackground;
});
const onBackgroundError = () => {
  backgroundFailed.value = true;
};
const onGameTabClick = (item) => {
  currentGameIndex.value = item.index;
  const skill = gameTabs.value[item.index];
  if (skill && skill.game_id && detail.value.game_cards) {
    const card = detail.value.game_cards.find((c) => c.game_id == skill.game_id);
    if (card) {
      detail.value.game_card = card;
      detail.value.home_photos = processHomePhotos(card);
    }
  }
};
const copyId = () => copyText(detail.value?.accompany?.user_id);

// 预览图片
const previewImage = (images, current) => {
  if (!Array.isArray(images)) return;
  const urls = images.map((img) => (img.startsWith("http") ? img : uni.$imageURL + img));
  uni.previewImage({
    current,
    urls,
  });
};

const extraFullHeight = ref(0);
const marginTop = ref(0);
const extraProgress = ref(1);
const extraVisible = computed(() => {
  return !!detail.value?.accompany?.club_name || (detail.value?.benefits?.length || 0) > 0;
});

const measureExtraHeight = () => {
  if (!extraVisible.value) {
    extraFullHeight.value = 0;
    marginTop.value = 0;
    return;
  }
  nextTick(() => {
    const prev = extraProgress.value;
    extraProgress.value = 1;
    nextTick(() => {
      uni
        .createSelectorQuery()
        .select("#team-detail-extra-inner")
        .boundingClientRect((rect) => {
          extraFullHeight.value = rect?.height || 0;
          marginTop.value = detail.value?.benefits?.length ? getPx("30rpx") : "0rpx";
          extraProgress.value = prev;
        })
        .exec();
    });
  });
};

watch(
  () => [detail.value?.accompany?.club_name, detail.value?.benefits?.length],
  () => {
    measureExtraHeight();
  },
  { immediate: true },
);

const onScroll = (event) => {
  const maxScroll = 53;
  const scrollTop = Number(event?.detail?.scrollTop || 0);
  const ratio = Math.max(0, Math.min(1, scrollTop / maxScroll));
  extraProgress.value = 1 - ratio;
};

const reviewList = ref([]);
const reviewTotal = ref(0);
const reviewTags = ref([]);
const currentTagId = ref("");
const showUnfollowModal = ref(false);

// 标签点击
const onTagClick = (tag) => {
  const id = tag.id || "";
  if (currentTagId.value === id) return;
  currentTagId.value = id;
  // 重新获取评价
  if (detail.value.accompany && detail.value.accompany.user_id) {
    getReviews(detail.value.accompany.user_id);
  }
};

// 获取评价
const getReviews = async (userId) => {
  try {
    const res = await uni.$api.getReviewList({
      accompany_user_id: userId,
      limit: 10,
      page: 1,
      tag_id: currentTagId.value,
    });
    if (res.code === 1) {
      reviewList.value = (res.data.list || []).map((item) => ({ ...item, tags_text: (item.tags || []).map((t) => t.name).join(" | ") }));
      reviewTotal.value = res.data.total || 0;
      if (res.data.tags) {
        reviewTags.value = res.data.tags;
      }
    }
  } catch (e) {
    console.error(e);
  }
};

// 获取详情
const getDetail = async (id) => {
  try {
    const res = await uni.$api.getAccompanyDetail({ user_id: id });
    if (res?.code !== undefined && res?.code !== 1) {
      detail.value = {};
      relatedList.value = [];
      isNotFound.value = true;
      notFoundText.value = res?.msg || "陪玩不存在或已注销";
      return;
    }
    const data = res?.data || {};
    if (!data || !data.accompany || !data.accompany.user_id) {
      detail.value = {};
      relatedList.value = [];
      isNotFound.value = true;
      notFoundText.value = "陪玩不存在或已注销";
      return;
    }

    isNotFound.value = false;

    let selectedGameCard = {};
    if (data.game_cards && data.game_cards.length > 0) {
      if (targetGameId.value) {
        selectedGameCard = data.game_cards.find((card) => card.game_id == targetGameId.value) || data.game_cards[0];
      } else {
        selectedGameCard = data.game_cards[0];
      }
    } else {
      selectedGameCard = data.game_card || {};
    }

    data.game_card = selectedGameCard;
    data.home_photos = processHomePhotos(selectedGameCard);
    detail.value = data;

    if (targetGameId.value && Array.isArray(data.game_cards) && data.game_cards.length) {
      const index = data.game_cards.findIndex((g) => String(g.game_id) === String(targetGameId.value));
      currentGameIndex.value = index !== -1 ? index : 0;
    } else {
      currentGameIndex.value = 0;
    }

    getReviews(data.accompany.user_id);
    getRelated(data.accompany.id);
  } catch (e) {
    detail.value = {};
    relatedList.value = [];
    isNotFound.value = true;
    notFoundText.value = "陪玩不存在或已注销";
  }
};

// 获取相关推荐
const getRelated = async (id) => {
  const res = await uni.$api.getRelatedAccompany({ accompany_id: id, limit: 10 });
  relatedList.value = res.data.list || [];
};
const shareClick = (scene) => {
  const title = detail.value.accompany?.nickname || "陪玩详情";
  const cover = detail.value.accompany?.avatar ? `${uni.$imageURL}${detail.value.accompany?.avatar}` : "";
  const params = {
    id: detail.value.accompany?.user_id || "",
    gameId: detail.value.game_card?.game_id || "",
  };
  const href = `${shareLandingUrl}?route=${encodeURIComponent("/pages/team/detail")}&params=${encodeURIComponent(JSON.stringify(params))}`;
  /*#ifdef APP-PLUS*/
  uni.share({
    provider: "weixin",
    scene,
    type: 0,
    title,
    summary: "陪玩详情",
    imageUrl: cover,
    href,
    success: (ret) => {
      console.log(5, "ret", JSON.stringify(ret));
      shareShow.value = false;
    },
    fail: (error) => {
      console.log(5, "error", error);
      shareShow.value = false;
    },
  });
  /*#endif*/
};
// 关注/取消关注
const toggleFollow = () => {
  if (detail.value.accompany.is_followed) {
    showUnfollowModal.value = true;
  } else {
    handleFollow();
  }
};

const confirmUnfollow = () => {
  handleFollow();
};

const handleFollow = async () => {
  const res = await uni.$api.followUser({
    followed_user_id: detail.value.accompany.user_id,
  });
  if (res.code === 1) {
    detail.value.accompany.is_followed = !detail.value.accompany.is_followed;
    showUnfollowModal.value = false;
    toast(res.msg);
  }
};
const toChat = () => {
  uni.navigateTo({ url: `/pages/message/privateChat`, params: { to: detail.value.accompany.user_id } });
};
// 下单
const onOrder = (item, type) => {
  uni.navigateTo({
    url: `/pages/team/immediate-team`,
    params: {
      accompany_id: item.accompany_id,
      gameName: item.game_name,
      gameCardId: item.id,
      priceUnit: item.price_unit,
      price: item.price,
      type,
    },
  });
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
const navigateToReviewList = () => {
  uni.navigateTo({
    url: `/pages/team/review-list`,
    params: {
      id: detail.value.accompany.user_id,
      type: "accompany",
    },
  });
};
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
  if (options.id) {
    if (options.gameId) {
      targetGameId.value = options.gameId;
    }
    getDetail(options.id);
  } else {
    isNotFound.value = true;
  }
});

const goBack = () => {
  const pages = getCurrentPages();
  if (pages.length > 1) {
    uni.navigateBack();
    return;
  }
  uni.switchTab({ url: "/pages/home/index" });
};
const navToClubHome = (clubId) => {
  uni.navigateTo({
    url: `/pages/home/club/detail`,
    params: {
      id: clubId,
    },
  });
};
</script>

<style lang="scss" scoped>
.shadow-sm {
  box-shadow: 0 4rpx 16rpx rgba(0, 0, 0, 0.04);
}

.shadow-lg {
  box-shadow: 0 -4rpx 16rpx rgba(0, 0, 0, 0.06);
}

:deep(.audio-bar) {
  border-radius: 999rpx !important;
}
</style>
