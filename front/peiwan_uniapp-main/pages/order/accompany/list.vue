<template>
<view class="h-full bg-page flex-col">
  <custom-navbar title="我的订单" />
  <!-- Tabs -->
  <view class="bg-fff">
    <up-tabs :list="tabs" :current="currentTab" @change="onTabChange" :scrollable="true"
      :activeStyle="{ fontSize: '28rpx', color: '#333', fontWeight: 'bold' }"
      :inactiveStyle="{ fontSize: '28rpx', color: '#333' }" lineWidth="16rpx" lineHeight="8rpx" lineColor="#59A3FF" />
  </view>

  <swiper class="flex-1 h-0 w-full" :current="currentTab" @change="onSwiperChange">
    <swiper-item v-for="(tab, index) in tabs" :key="index">
      <z-paging ref="paging" v-model="dataList[index]" @query="(p, s) => queryList(p, s, index)" :fixed="false"
        height="100%" :auto-show-back-to-top="true" :auto="index === currentTab">
        <view v-for="(item, itemIndex) in dataList[index]" :key="itemIndex" class="bg-fff p-30 mb-20">
          <!-- Header: Time + Status -->
          <view class="flex justify-between items-center mb-30">
            <text class="text-28 color-999">{{
              time_format(item.create_time, "yyyy-mm-dd hh:MM:ss")
            }}</text>
            <text class="text-32 font-bold" :style="{ color: getStatusColor(item.order_status) }">
              {{ getStatusText(item.order_status) }}
            </text>
          </view>

          <!-- Content -->
          <view class="flex-col gap-20 mb-30">
            <view class="flex-col gap-20" @click="goDetail(item)">
              <view class="text-28 color-333" v-if="item.appointment_time">预约时间：{{
                time_format(item.appointment_time, "yyyy-mm-dd hh:MM:ss")
              }}</view>
              <template v-if="item.order_type === 'game_zone'">
                <view class="order-sub-card flex gap-20 px-30 py-30 round-30">
                  <image :src="`${uni.$imageURL}${getGameZoneIcon(item)}`" class="size-100 round-20 flex-none bg-page"
                    mode="aspectFill"></image>
                  <view class="flex-1 w-0 flex-col justify-between min-h-100">
                    <view class="flex items-center justify-between gap-20">
                      <text class="text-30 color-333 font-bold flex-1 up-line-1">{{
                        getZoneTitle(item) || item.gameZone?.title
                      }}</text>
                      <text class="text-28 color-333 font-bold">{{
                        formatGameZonePriceSpec(item)
                      }}</text>
                    </view>
                    <view class="flex items-center justify-between gap-20">
                      <text class="text-28 color-999">{{
                        item.game?.name || getOrderGameName(item)
                      }}</text>
                      <text class="text-28 font-bold color-red">
                        {{ getGameZoneOrderAmount(item) }} 钻石
                      </text>
                    </view>
                  </view>
                </view>
                <view class="order-sub-card flex gap-20 px-30 py-30 round-30 items-center">
                  <custom-avatar :src="item.user?.avatar" size="100" />
                  <text class="text-32 font-bold color-333 up-line-1 flex-1">{{
                    item.user?.nickname || "无"
                  }}</text>
                </view>
              </template>
              <template v-else>
                <view class="order-sub-card flex gap-20 px-30 py-30 round-30">
                  <custom-avatar :src="item.user?.avatar" size="100" />
                  <view class="flex-1 w-0 flex-col h-100 justify-between">
                    <view class="flex justify-between items-center gap-20">
                      <text class="text-32 font-bold color-333 up-line-1">{{
                        item.user?.nickname || "无"
                      }}</text>
                      <text class="text-28 color-333 font-bold">{{ item.unit_price }}*{{ item.duration
                      }}{{ item.price_unit === "hour" ? "小时" : "局" }}</text>
                    </view>
                    <view class="flex justify-between items-center gap-20">
                      <text class="text-28 color-999 mr-10">{{
                        item.game?.name || "无"
                      }}</text>
                      <text class="text-28 font-bold color-red">
                        {{ item.unit_price }} 钻石
                      </text>
                    </view>
                  </view>
                </view>
              </template>
            </view>

            <view
              v-if="item.order_type === 'game_zone' && isGameZoneTeamOrder(item) && getAccompanyParticipants(item).length"
              class="order-sub-card  round-30" @click.stop>
              <up-collapse :border="false">
                <up-collapse-item :title="`组队单 · 陪玩信息（${getAccompanyParticipants(item).length}人）`"
                  :name="String(item.id || itemIndex)">
                  <view class="team-participant-list flex-col gap-20">
                    <view v-for="(ele, pIndex) in getAccompanyParticipants(item)"
                      :key="ele.id || ele.accompany_user_id || pIndex" class=" flex gap-20 items-center">
                      <custom-avatar :src="ele.accompany_avatar" size="80" />
                      <text class="text-28 color-333 font-bold flex-1 up-line-1">{{
                        ele.accompany_nickname || "陪玩"
                      }}</text>
                    </view>
                  </view>
                </up-collapse-item>
              </up-collapse>
            </view>
          </view>

          <!-- Footer: Buttons -->
          <view class="flex justify-end items-center gap-20 flex-wrap">
            <template v-if="
              [
                'pending',
                'accepted',
                'playing',
                'waiting_confirmation',
              ].includes(item.order_status)
            ">
              <view>
                <custom-button :text="getAccompanyOrderChatButtonText(item)" size="26" width="160rpx" height="60rpx"
                  color="#f7f8fa" fontColor="#333" @click.stop="handleAction('chat', item)"></custom-button>
              </view>
            </template>
            <template v-if="item.order_status === 'pending'">
              <view>
                <custom-button text="立即接单" size="26" width="160rpx" height="60rpx"
                  @click.stop="handleAction('accept', item)"></custom-button>
              </view>
            </template>
            <template v-if="item.order_status === 'accepted'">
              <view>
                <custom-button text="开始服务" size="26" width="160rpx" height="60rpx"
                  @click.stop="handleAction('start', item)"></custom-button>
              </view>
            </template>

            <template v-if="
              item.order_status === 'playing' &&
              item.order_type !== 'game_zone'
            ">
              <!-- 对方申请了提前结束 -->
              <template v-if="
                item.early_end &&
                item.early_end.status === 'pending' &&
                item.early_end.applicant_type === 'user'
              ">
                <view>
                  <custom-button text="拒绝结束" size="26" width="160rpx" height="60rpx" color="#f7f8fa" fontColor="#333"
                    @click.stop="handleAction('reject_end', item)"></custom-button>
                </view>
                <view>
                  <custom-button text="同意结束" size="26" width="160rpx" height="60rpx"
                    @click.stop="handleAction('agree_end', item)"></custom-button>
                </view>
              </template>
              <!-- 正常流程 -->
              <template v-else>
                <view v-if="
                  !item.early_end || item.early_end.status !== 'pending'
                ">
                  <custom-button text="提前结束" size="26" width="160rpx" height="60rpx" color="#f7f8fa" fontColor="#333"
                    @click.stop="handleAction('early_end', item)"></custom-button>
                </view>
                <view v-else>
                  <custom-button text="等待确认" size="26" width="160rpx" height="60rpx" color="#f7f8fa" fontColor="#999"
                    :disabled="true"></custom-button>
                </view>
                <view>
                  <custom-button text="结束订单" size="26" width="160rpx" height="60rpx"
                    @click.stop="handleAction('end', item)"></custom-button>
                </view>
              </template>
            </template>
            <template v-if="item.order_status === 'waiting_confirmation'">
              <view>
                <custom-button text="联系客服" size="26" width="160rpx" height="60rpx" color="#f7f8fa" fontColor="#333"
                  @click.stop="handleAction('contact_service', item)"></custom-button>
              </view>
            </template>

            <template v-if="item.order_status === 'completed'">
              <view>
                <custom-button text="联系客服" size="26" width="160rpx" height="60rpx" color="#f7f8fa" fontColor="#333"
                  @click.stop="handleAction('contact_service', item)"></custom-button>
              </view>
              <view>
                <custom-button text="删除订单" size="26" width="160rpx" height="60rpx" color="#f7f8fa" fontColor="#333"
                  @click.stop="handleAction('delete', item)"></custom-button>
              </view>
            </template>

            <template v-if="item.order_status === 'cancelled'">
              <view>
                <custom-button text="删除订单" size="26" width="160rpx" height="60rpx" color="#f7f8fa" fontColor="#333"
                  @click.stop="handleAction('delete', item)"></custom-button>
              </view>
            </template>
          </view>
        </view>
      </z-paging>
    </swiper-item>
  </swiper>

  <!-- Modal -->
  <custom-modal v-model:show="showModal" :title="modalTitle" :content="modalContent" @confirm="onModalConfirm">
    <view v-if="currentAction === 'reject_end'" class="w-full flex-col gap-30 mt-20">
      <up-textarea v-model="formData.reject_reason" placeholder="请输入拒绝原因" count maxlength="200" height="200rpx"
        autoHeight border="none" :customStyle="customInputStyle"></up-textarea>
    </view>
  </custom-modal>
</view>
</template>

<script setup>
import { ref, reactive, computed } from "vue";
import { onLoad, onShow } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";
import { time_format } from "@/utils/mixins.js";
import { useOrderStore } from "@/store/order";
import {
  getAccompanyOrderChatButtonText,
  navigateOrderChat,
  navigateOrderGroupChat,
  canShowUserOrderGroupChat,
} from "@/utils/orderChat.js";
import {
  getAccompanyParticipants,
  formatGameZonePriceSpec,
  getGameZoneIcon,
  getGameZoneOrderAmount,
  getOrderGameName,
  getZoneTitle,
  isGameZoneTeamOrder,
} from "@/utils/orderParticipants.js";
import { navigateOrderContactService } from "@/utils/orderContactService.js";
const orderStore = useOrderStore();
const paging = ref(null);
const currentTab = ref(0);
const showModal = ref(false);
const modalTitle = ref("");
const modalContent = ref("");
const currentItem = ref(null);
const currentAction = ref("");
const formData = reactive({
  reject_reason: "",
});

const tabs = [
  { name: "全部", value: "" },
  // { name: "待接单", value: "pending" },
  { name: "待服务", value: "accepted" },
  { name: "服务中", value: "playing" },
  { name: "待确认", value: "waiting_confirmation" },
  { name: "已完成", value: "completed" },
];

const dataList = ref(tabs.map(() => []));

onLoad((options) => {
  if (options && options.order_status) {
    const index = tabs.findIndex(
      (item) => item.value === decodeURIComponent(options.order_status),
    );
    if (index !== -1) {
      currentTab.value = index;
    }
  }
});

const updateLocalList = (updated) => {
  if (updated.orderType !== "accompany_order") return;
  const targetId = updated.id || updated.order_id;
  dataList.value.forEach((list, tabIndex) => {
    const idx = list.findIndex((item) => item.id == targetId);
    if (idx !== -1) {
      if (updated._delete) {
        list.splice(idx, 1);
      } else {
        const item = list[idx];
        if (updated.early_end) {
          item.early_end = { ...(item.early_end || {}), ...updated.early_end };
          const { early_end, ...rest } = updated;
          Object.assign(item, rest);
        } else {
          Object.assign(item, updated);
        }

        // 检查是否需要从当前 tab 移除 (除了"全部" tab)
        if (tabIndex !== 0) {
          const tabValue = tabs[tabIndex].value;
          // 如果该 tab 有特定的状态要求，且 item 的新状态不符合
          if (tabValue && item.order_status && tabValue !== item.order_status) {
            list.splice(idx, 1);
          }
        }
      }
    }
  });
};

onShow(() => {
  if (orderStore.updatedOrder) {
    updateLocalList(orderStore.updatedOrder);
    orderStore.clearUpdatedOrder();
  }
});

const onTabChange = (item) => {
  currentTab.value = item.index;
  paging.value[item.index].reload();
};

const onSwiperChange = (e) => {
  currentTab.value = e.detail.current;
  if (e.detail.source === "touch") {
    paging.value[e.detail.current]?.reload();
  }
};

const queryList = (pageNo, pageSize, tabIndex) => {
  const params = {
    page: pageNo,
    limit: pageSize,
    user_type: "accompany",
    order_status: tabs[tabIndex].value,
  };
  uni.$api
    .getOrderList(params)
    .then((res) => {
      if (paging.value && paging.value[tabIndex]) {
        paging.value[tabIndex].complete(res.data.list);
      }
    })
    .catch((err) => {
      if (paging.value && paging.value[tabIndex]) {
        paging.value[tabIndex].complete(false);
      }
    });
};

const getStatusText = (status) => {
  const map = {
    pending: "待接单",
    accepted: "待服务",
    playing: "服务中",
    waiting_confirmation: "待确认",
    completed: "已完成",
    cancelled: "已取消",
  };
  return map[status] || status;
};

const getStatusColor = (status) => {
  const map = {
    pending: "#EA0018",
    accepted: "#59A3FF",
    playing: "#FF8D28",
    waiting_confirmation: "#FF8D28",
    completed: "#999999",
    cancelled: "#999999",
  };
  return map[status] || "#333";
};

const goDetail = (item) => {
  // Assuming there is a detail page
  uni.navigateTo({
    url: "/pages/order/accompany/detail",
    params: { order_id: item.id },
  });
};

const handleAction = (action, item) => {
  currentItem.value = item;
  currentAction.value = action;
  switch (action) {
    case "chat":
      if (canShowUserOrderGroupChat(item)) {
        if (!navigateOrderGroupChat(item)) {
          toast("暂无法进入订单群聊");
        }
      } else if (!navigateOrderChat(item, "accompany")) {
        toast("暂无法进入聊天");
      }
      break;
    case "accept":
      modalTitle.value = "温馨提示";
      modalContent.value = "确定要接单吗？";
      showModal.value = true;
      break;
    case "start":
      modalTitle.value = "温馨提示";
      modalContent.value = "确定要开始服务吗？开始后订单状态将变更为服务中";
      showModal.value = true;
      break;
    case "end":
      uni.navigateTo({
        url: "/pages/order/accompany/detail",
        params: { order_id: item.id, auto_scroll: 1 },
      });
      break;
    case "delete":
      modalTitle.value = "提示";
      modalContent.value = "确定要删除该订单吗？";
      showModal.value = true;
      break;
    case "contact_service":
      navigateOrderContactService(item);
      break;
    case "early_end":
      uni.navigateTo({
        url: "/pages/order/accompany/applyEarlyEnd",
        params: { order_id: item.id, item: item },
      });
      break;
    case "agree_end":
      modalTitle.value = "同意结束";
      modalContent.value = "确定同意提前结束吗？";
      showModal.value = true;
      break;
    case "reject_end":
      modalTitle.value = "拒绝结束";
      modalContent.value = "";
      formData.reject_reason = "";
      showModal.value = true;
      break;
  }
};

const onModalConfirm = async () => {
  if (!currentItem.value) return;
  const item = currentItem.value;
  uni.showLoading({ title: "处理中" });

  try {
    if (currentAction.value === "start") {
      await uni.$api.startService({ order_id: item.id });
      toast("服务已开始");
      updateLocalList({
        order_id: item.id,
        order_status: "playing",
        orderType: "accompany_order",
      });
    } else if (currentAction.value === "accept") {
      await uni.$api.acceptOrder({ order_id: item.id });
      toast("接单成功");
      updateLocalList({
        order_id: item.id,
        order_status: "accepted",
        orderType: "accompany_order",
      });
      orderStore.setUpdatedOrder(
        { order_id: item.id, order_status: "accepted" },
        "accompany_order",
      );
    } else if (currentAction.value === "delete") {
      await uni.$api.deleteOrder({ order_id: item.id, user_type: "accompany" });
      toast("删除成功");
      updateLocalList({ order_id: item.id, _delete: true });
    } else if (currentAction.value === "agree_end") {
      await uni.$api.agreeEarlyEnd({ early_end_id: item.early_end.id });
      toast("已同意结束");
      updateLocalList({
        order_id: item.id,
        order_status: "completed",
        early_end: { ...item.early_end, status: "agreed" },
      });
      // 同步Store，以防进入详情页
      orderStore.setUpdatedOrder({
        order_id: item.id,
        order_status: "completed",
        early_end: { ...item.early_end, status: "agreed" },
      });
    } else if (currentAction.value === "reject_end") {
      if (!formData.reject_reason) {
        toast("请输入拒绝原因");
        return;
      }
      await uni.$api.rejectEarlyEnd({
        early_end_id: item.early_end.id,
        reject_reason: formData.reject_reason,
      });
      toast("已拒绝结束");
      updateLocalList({
        order_id: item.id,
        early_end: { ...item.early_end, status: "rejected" },
      });
      // 同步Store
      orderStore.setUpdatedOrder({
        order_id: item.id,
        early_end: { ...item.early_end, status: "rejected" },
      });
    }

    showModal.value = false;
  } catch (e) {
    console.error(e);
  } finally {
    uni.hideLoading();
  }
};
</script>

<style lang="scss" scoped>
.border-bottom {
  border-bottom: 1rpx solid #f5f5f5;
}

.border-top {
  border-top: 1rpx solid #f5f5f5;
}

.order-sub-card {
  background-color: #f4f9ff;
}

.order-sub-card :deep(.u-collapse-item__content__text) {
  padding-top: 0 !important;
}

.team-participant-list {
  padding-top: 8rpx;
}

.team-participant-row {
  padding: 10rpx 0;
}

.team-participant-row--border {
  border-top: 1rpx solid #e8f2ff;
}
</style>
