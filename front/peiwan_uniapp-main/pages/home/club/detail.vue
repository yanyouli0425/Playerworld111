<template>
<view class="h-full bg-fff flex-col">
  <z-paging ref="paging" v-model="dataList" @query="queryList" :refresher-enabled="false">
    <template #top>
      <custom-navbar title="俱乐部详情" bg-color="#59a3ff" color="#fff" :placeholder="false"
        :left-icon-color="'#fff'"></custom-navbar>
    </template>
    <view v-if="isNotFound" class="flex-1 flex-col items-center justify-center p-30" style="margin-top: 300rpx">
      <up-empty mode="data" :text="notFoundText">
        <view class="mt-30">
          <custom-button text="返回" width="240rpx" height="76rpx" @click="goBack"></custom-button>
        </view>
      </up-empty>
    </view>
    <view v-else>
      <image :src="`${uni.$imageURL}/app-static/home/bg_club.png`" mode="widthFix" class="w-full" />
      <view class="relative z-10" style="margin-top: -80rpx">
        <view class="flex items-start mb-30 px-30">
          <image :src="uni.$imageURL + clubInfo.logo" class="size-200 round-20 mr-20" mode="aspectFill"></image>
          <view class="flex-1">
            <view class="flex items-center mb-40">
              <text class="text-36 font-bold color-fff mr-20">{{ clubInfo.club_name || "Club Name" }}</text>
              <view class="px-16 py-10 flex items-center border round-10" style="border-color: rgba(255, 255, 255, 0.2)"
                @click="handleApplyClick" v-if="userinfo.is_accompany == 1 && applyBtnConfig.show">
                <up-icon :name="applyBtnConfig.icon" color="#fff" size="24rpx" class="mr-5"></up-icon>
                <text class="text-20 color-fff">{{ applyBtnConfig.text }}</text>
              </view>
            </view>
            <view class="text-24 color-666 article" style="margin-left: -220rpx">例{{ clubInfo.description || "暂无简介" }}
            </view>
          </view>
        </view>
        <view class="flex justify-end items-center gap-20 px-30">
          <view>
            <custom-button text="常见问题" width="160rpx" height="60rpx" size="24" @click="goClubQa"></custom-button>
          </view>
          <view>
            <custom-button text="联系客服" width="160rpx" height="60rpx" size="24" @click="toChat"></custom-button>
          </view>
        </view>

        <view v-if="activityList.length > 0">
          <view class="flex items-center mb-20 px-30">
            <view class="bg-blue round-4 mr-16" style="width: 8rpx; height: 32rpx"></view>
            <text class="text-32 font-bold color-333">近期活动</text>
          </view>
          <up-scroll-list :indicator="false">
            <view class="flex gap-30 py-20 px-30">
              <view class="flex-none bg-fff round-20 overflow-hidden shadow flex-col"
                v-for="(item, index) in activityList" :key="index" style="width: 500rpx"
                @click="goActivityDetail(item)">
                <view class="relative" style="height: 280rpx">
                  <image :src="item.cover ? uni.$imageURL + item.cover : ''" class="w-full h-full" mode="aspectFill">
                  </image>
                </view>
                <view class="py-20 px-30 flex-col gap-20 justify-between flex-1 h-0">
                  <view class="flex-col gap-20">
                    <view class="text-28 color-333 font-bold up-line-1">{{ item.title }}</view>
                    <view class="text-24 color-666 up-line-3">{{ item.description }}</view>
                  </view>
                  <view class="flex-col gap-20">
                    <view class="flex items-center">
                      <view class="flex items-center bg-page px-16 py-10 round-full">
                        <up-icon name="calendar" color="#999" size="28rpx" class="mr-5"></up-icon>
                        <text class="text-24 color-999 ml-10">{{ time_format(item.start_time, "yyyy/mm/dd") }} - {{
                          time_format(item.end_time, "yyyy/mm/dd") }}</text>
                      </view>
                    </view>
                    <view class="flex justify-end">
                      <view @click.stop>
                        <custom-button :text="item.is_registered ? '已报名' : getActivityStatusText(item.activity_status)"
                          width="160rpx" height="60rpx" size="24"
                          :disabled="item.activity_status === 'ended' || item.is_registered"
                          @click="handleRegisterClick(item)"></custom-button>
                      </view>
                    </view>
                  </view>
                </view>
              </view>
            </view>
          </up-scroll-list>
        </view>
      </view>

      <!-- Tab 切换 -->
      <view class="bg-fff overflow-hidden sticky" :style="{ top: stickyTop, zIndex: 10 }">
        <view class="flex px-30 gap-40 pt-10 pb-30">
          <view class="flex-col items-center" @click="currentTab = 0">
            <text class="text-30 mb-10 transition"
              :class="currentTab === 0 ? 'font-bold color-blue' : 'color-333'">玩法专区</text>
          </view>
          <view class="flex-col items-center" @click="currentTab = 1">
            <text class="text-30 mb-10 transition"
              :class="currentTab === 1 ? 'font-bold color-blue' : 'color-333'">店铺陪玩</text>
          </view>
        </view>
        <!-- <view class="px-30">
          <up-scroll-list :indicator="false" class="mb-10" v-if="clubInfo.tags && clubInfo.tags.length">
            <view class="flex">
              <view class="flex-none px-30 py-10 round-full mr-20 bg-page text-26 color-666 transition" :class="{ 'bg-blue-10 color-blue font-bold': activeTagId === 0 }" @click="handleTagClick(0)">
                热门
              </view>
              <view
                class="flex-none px-30 py-10 round-full mr-20 bg-page text-26 color-666 transition"
                :class="{ 'bg-blue-10 color-blue font-bold': activeTagId === tag.id }"
                v-for="(tag, index) in clubInfo.tags"
                :key="index"
                @click="handleTagClick(tag.id)">
                {{ tag.name }}
              </view>
            </view>
          </up-scroll-list>
        </view> -->
      </view>

      <!-- Tab 内容 -->
      <view class="px-30">
        <!-- 玩法专区 -->
        <view v-if="currentTab === 0">
          <!-- 列表 -->
          <view class="flex-col gap-20">
            <view v-for="(item, index) in dataList" :key="index" class="bg-fff round-30 px-20 py-30 mb-30 flex"
              style="box-shadow: 0 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)" @click="goGameZoneDetail(item)">
              <image :src="`${uni.$imageURL}${item.image}`" class="flex-none round-20 mr-20"
                style="width: 220rpx; height: 240rpx" mode="aspectFill"></image>
              <view class="flex-1 flex-col">
                <text class="text-28 color-333 up-line-2 mb-20" style="height: 80rpx; line-height: 40rpx">{{
                  item.title
                }}</text>
                <text class="text-24 color-666 up-line-3" style="line-height: 40rpx">{{ item.description || "暂无描述"
                }}</text>
              </view>
            </view>
          </view>
        </view>

        <!-- 店铺陪玩 -->
        <view v-if="currentTab === 1">
          <view class="flex-col gap-20">
            <view v-for="(item, index) in dataList" :key="index" class="bg-fff round-30 px-20 py-30 mb-30 flex gap-20"
              style="box-shadow: 0 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)" @click="goGameCardDetail(item)">
              <view class="relative flex-none round-20 overflow-hidden" style="width: 220rpx; height: 240rpx">
                <!-- <image :src="`${uni.$imageURL}${item.home_image}`" class="w-full h-full block" mode="aspectFill"></image> -->
                <custom-avatar :src="item.avatar" shape="square" size="220"></custom-avatar>
                <view class="absolute top-0 left-0 bg-blue text-20 color-fff px-12 py-4"
                  style="border-radius: 0 0 20rpx 0">
                  {{ item.type_name }} {{ item.level_name || "" }}</view>
                <!-- 语音条 -->
                <view class="absolute bottom-0 left-0 right-0">
                  <custom-audio-bar :voice="item.voice_intro" :duration="item.voice_intro_duration" :id="item.id" />
                </view>
              </view>

              <!-- 右侧信息 -->
              <view class="flex-1 flex-col justify-between py-4">
                <!-- 第一行：昵称+性别+年龄+在线状态 -->
                <view class="flex justify-between items-start gap-20">
                  <view class="flex-col gap-10 flex-1 w-0">
                    <view class="flex items-center w-full">
                      <!-- 昵称区域：设置最大宽度，超出一行省略 -->
                      <text class="text-28 font-bold color-333 mr-20 up-line-1">{{ item.nickname }}</text>
                      <up-icon v-if="item.gender != 0" :name="item.gender === 1 ? 'man' : 'woman'"
                        :color="item.gender === 1 ? '#3c9cff' : '#FF008C'" size="28rpx"></up-icon>
                      <image v-else :src="`${uni.$imageURL}/app-static/common/gender.png`" mode="widthFix"
                        class="size-28">
                      </image>
                      <text class="text-28 color-999 ml-10">{{ item.age ? `${item.age}岁` : "未知" }}</text>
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
                      <view
                        class="px-20 bg-fff border border-blue color-blue round-6 text-20 h-full flex items-center up-line-1"
                        style="max-width: 100%; border-radius: 0 20rpx 20rpx 0">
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
                    <text class="text-32 color-red font-bold">{{ item.price }}</text>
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
      </view>
      <!-- 常见问题（手风琴） -->
      <!-- <view v-if="qaLoading || qaList.length" class="px-30 mt-30">
          <view class="flex items-center mb-20">
            <view class="bg-blue round-4 mr-16" style="width: 8rpx; height: 32rpx"></view>
            <text class="text-32 font-bold color-333">常见问题</text>
          </view>
          <view v-if="qaLoading" class="bg-fff round-20 py-40 flex items-center justify-center" style="box-shadow: 0 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)">
            <up-loading-icon mode="circle" text="加载中" />
          </view>
          <view v-else class="bg-fff round-20 overflow-hidden" style="box-shadow: 0 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)">
            <up-collapse v-model="qaActiveName" accordion :border="false">
              <up-collapse-item v-for="(item, index) in qaList" :key="String(item.id ?? index)" :name="String(item.id ?? index)" :title="item.question">
                <view class="text-26 color-666 qa-answer">{{ item.answer }}</view>
              </up-collapse-item>
            </up-collapse>
          </view>
        </view> -->
      <custom-modal v-model:show="showModal" title="填写报名信息" showCancelButton showConfirmButton @confirm="submitRegister"
        :loading="submitting" asyncClose>
        <view class="w-full flex-col gap-30 mt-20">
          <up-input v-model="form.name" placeholder="请输入姓名" border="none" :customStyle="customInputStyle"></up-input>
          <up-input v-model="form.mobile" placeholder="请输入手机号" border="none" type="number"
            :customStyle="customInputStyle" maxlength="11"></up-input>
        </view>
      </custom-modal>
    </view>
  </z-paging>
</view>
</template>

<script setup>
import { ref, watch, computed } from "vue";
import { onLoad, onShow } from "@dcloudio/uni-app";
import { resolveGameIconSrc } from "@/utils/gameDisplay";
import { toast } from "@/utils/common";
import { is_phone, is_null, time_format } from "@/utils/mixins.js";
import { useLoginStore } from "@/store/login";
import { useUserStore } from "@/store/user";
import { useModalStore } from "@/store/modal";
const userStore = useUserStore();
const paging = ref(null);
const clubId = ref(null);
const clubInfo = ref({});
const isNotFound = ref(false);
const notFoundText = ref("俱乐部不存在或已下架");
const activityList = ref([]);
const currentTab = ref(0);
const dataList = ref([]);

// 计算 sticky 吸顶高度：状态栏高度 + 导航栏高度(44px)
const stickyTop = computed(() => {
  const sys = uni.getSystemInfoSync();
  return `${sys.statusBarHeight + 44}px`;
});
const userinfo = computed(() => userStore.userinfo);
onLoad((options) => {
  if (options.id) {
    clubId.value = options.id;
  }
});

onShow(() => {
  if (clubId.value) {
    getClubDetail();
    getClubActivityList();
    if (userinfo.value.is_accompany == 1) {
      getMyClubStatus();
    }
  }
});

const getClubDetail = async () => {
  try {
    const res = await uni.$api.getClubDetail({ id: clubId.value });
    const info = res?.data?.info || {};
    if (res?.code === 1 && info && (info.id || info.club_name)) {
      clubInfo.value = info;
      isNotFound.value = false;
      return;
    }
    clubInfo.value = {};
    isNotFound.value = true;
    notFoundText.value = res?.msg || "俱乐部不存在或已下架";
  } catch (e) {
    clubInfo.value = {};
    isNotFound.value = true;
    notFoundText.value = "俱乐部不存在或已下架";
  }
};
const getClubActivityList = () => {
  uni.$api.getClubActivityList({ merchant_id: clubId.value }).then((res) => {
    activityList.value = res.data.list || [];
  });
};
const myClubStatus = ref({ status: "none", data: null });

const getMyClubStatus = () => {
  uni.$api.getMyClubStatus().then((res) => {
    myClubStatus.value = res.data;
    clubInfo.value.is_member = res.data.status == "club" && res.data.data?.id == clubId.value;
  });
};
watch(
  () => userinfo.value,
  (newVal) => {
    console.log(newVal);
    if (newVal.is_accompany == 1) {
      getMyClubStatus();
    }
  },
  { deep: true, immediate: true },
);
const applyBtnConfig = computed(() => {
  const { status, data } = myClubStatus.value;
  const currentId = clubId.value;

  if (status === "none") {
    return { show: true, text: "申请入驻", icon: "checkmark-circle-fill", action: "apply" };
  }

  // Check if related to current club
  if (data?.id != currentId) {
    return { show: false };
  }

  if (status === "club") {
    return { show: true, text: "已加入", icon: "checkmark-circle-fill", action: "leave" };
  }
  if (status === "pending") {
    return { show: true, text: "审核中", icon: "clock-fill", action: "pending" };
  }
  if (status === "rejected") {
    return { show: true, text: "已驳回", icon: "close-circle-fill", action: "rejected" };
  }

  return { show: false };
});

const handleApplyClick = () => {
  const config = applyBtnConfig.value;
  if (!config.show) return;

  if (config.action === "apply") {
    goApply();
  } else if (config.action === "leave") {
    uni.navigateTo({
      url: `/pages/home/club/leave`,
    });
  } else if (config.action === "pending") {
    uni.navigateTo({
      url: "/pages/mine/certification/result",
      params: {
        details: JSON.stringify({
          status: 0,
          mainTitle: "已提交申请",
          type: "back",
          subText: "返回上一页",
          subTitle: "请耐心等待审核",
        }),
      },
    });
  } else if (config.action === "rejected") {
    uni.navigateTo({
      url: "/pages/mine/certification/result",
      params: {
        details: {
          status: 2,
          mainTitle: "您的入驻申请已被拒绝",
          subTitle: myClubStatus.value.data.audit_remark,
          type: "back",
          url: "/pages/home/club/apply",
          mainText: "重新入驻",
          subText: "返回上一页",
          params: { id: clubId.value },
        },
      },
    });
  }
};

const activeTagId = ref(0);

// 监听 tab 切换
watch(currentTab, () => {
  activeTagId.value = 0;
  dataList.value = []; // 切换 Tab 时立即清空列表，避免展示上一个 Tab 的数据
  if (paging.value) {
    paging.value.clear(); // 通知 z-paging 清空内部数据
    paging.value.reload();
  }
});

const handleTagClick = (id) => {
  activeTagId.value = id;
  paging.value.reload();
};

const queryList = (pageNo, pageSize) => {
  if (!clubId.value) {
    paging.value.complete(false);
    return;
  }
  if (isNotFound.value) {
    paging.value.complete([]);
    return;
  }

  // 记录当前请求的 Tab 索引，防止请求返回时 Tab 已切换导致的“串台”问题
  const requestTab = currentTab.value;

  const params = {
    merchant_id: clubId.value,
    page: pageNo,
    limit: pageSize,
    // game_id: activeTagId.value === 0 ? undefined : activeTagId.value,
  };

  let req;
  if (requestTab === 0) {
    // 玩法专区
    // if (activeTagId.value === 0) params.is_hot = 1; // 是否热门
    req = uni.$api.getClubGameZoneList(params);
  } else {
    // 店铺陪玩
    req = uni.$api.getClubGameCardList(params);
  }

  req
    .then((res) => {
      // 如果请求返回时，Tab 已经发生变化，则忽略该结果
      if (requestTab !== currentTab.value) {
        return;
      }
      if (res.code === 1) {
        paging.value.complete(res.data.list || []);
      } else {
        paging.value.complete(false);
      }
    })
    .catch(() => {
      // 同样需要校验 Tab 状态
      if (requestTab !== currentTab.value) {
        return;
      }
      paging.value.complete(false);
    });
};

const getActivityStatusText = (status) => {
  const map = {
    ongoing: "立即报名",
    upcoming: "即将开始",
    ended: "已结束",
  };
  return map[status] || "立即报名";
};

const showModal = ref(false);
const submitting = ref(false);
const form = ref({
  name: "",
  mobile: "",
});
const currentActivityId = ref("");

const goActivityDetail = (item) => {
  uni.navigateTo({
    url: `/pages/home/club/activity_detail?id=${item.id}`,
  });
};

const goGameZoneDetail = (item) => {
  uni.navigateTo({
    url: `/pages/home/zone-detail?id=${item.id}`,
  });
};

const goGameCardDetail = (item) => {
  uni.navigateTo({
    url: `/pages/team/detail?id=${item.user_id}&gameId=${item.game_id}`,
  });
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

const goApply = () => {
  uni.navigateTo({
    url: `/pages/home/club/apply?id=${clubId.value}`,
  });
};

const handleRegisterClick = (item) => {
  const loginStore = useLoginStore();
  if (!loginStore.isLogin) {
    const modalStore = useModalStore();
    // 检查是否已经显示了授权弹窗
    if (!modalStore.status) modalStore.isOpen();
    return;
  }
  if (item.is_registered) {
    toast("您已报名该活动");
    return;
  }
  currentActivityId.value = item.id;
  showModal.value = true;
};

const submitRegister = () => {
  if (is_null(form.value.name)) {
    toast("请输入姓名");
    submitting.value = false;
    return;
  }
  if (!is_phone(form.value.mobile)) {
    toast("请输入正确的手机号");
    submitting.value = false;
    return;
  }

  submitting.value = true;
  uni.$api
    .registerActivity({
      activity_id: currentActivityId.value,
      name: form.value.name,
      mobile: form.value.mobile,
    })
    .then(() => {
      toast("报名成功");
      showModal.value = false;
      getClubActivityList(); // Refresh list to update status
    })
    .finally(() => {
      submitting.value = false;
    });
};
const goClubQa = () => {
  if (!clubId.value) return;
  uni.navigateTo({
    url: `/pages/home/club/qa`,
    params: {
      merchant_id: clubId.value,
      club_name: clubInfo.value.club_name || "",
    },
  });
};

const toChat = () => {
  uni.navigateTo({
    url: `/pages/message/privateChat`,
    params: {
      to: clubInfo.value.id,
      type: "cs",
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

<style lang="scss" scoped>
.article::first-letter {
  font-size: 8em;
  float: left;
  line-height: 0.5;
  margin: 0.1em 0.15em 0 0;
  color: transparent;
  font-weight: bold;
}

.transition {
  transition: all 0.3s;
}
</style>
