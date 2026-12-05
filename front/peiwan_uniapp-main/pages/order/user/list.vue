<template>
<view class="h-full bg-page flex-col">
  <custom-navbar title="我的订单" bg-color="#ffffff"></custom-navbar>
  <view class="bg-fff">
    <up-tabs :list="tabs" :current="current" @change="onTabChange"
      :activeStyle="{ fontSize: '28rpx', color: '#333', fontWeight: 'bold' }"
      :inactiveStyle="{ fontSize: '28rpx', color: '#333' }" lineWidth="16rpx" lineHeight="8rpx" lineColor="#59A3FF"
      :scrollable="true"></up-tabs>
  </view>

  <swiper class="flex-1 h-0 w-full" :current="current" @change="onSwiperChange">
    <swiper-item v-for="(tab, index) in tabs" :key="index">
      <z-paging ref="paging" v-model="dataList[index]" @query="(p, s) => queryList(p, s, index)" :fixed="false"
        height="100%" :auto="index === current">
        <view v-for="(item, itemIndex) in dataList[index]" :key="itemIndex" class="bg-fff p-30 mb-20">
          <!-- Header -->
          <view class="flex items-center justify-between mb-30">
            <text class="text-28 color-999">{{
              time_format(item.create_time, "yyyy-mm-dd hh:MM:ss")
            }}</text>
            <text class="text-32 font-bold" v-if="current == 5" :style="{ color: getStatusColor(item.status) }">
              {{ getStatusText(item.status) }}
            </text>
            <view v-else>
              <text class="text-32 font-bold" :style="{ color: getStatusColor(item.order_status) }">{{
                getStatusText(item.order_status) }}</text>
              <text v-if="item.has_processing_after_sale" class="color-red font-bold">-售后中</text>
            </view>
          </view>

          <!-- Body -->
          <view class="flex-col gap-20 mb-30">
            <view class="flex-col gap-20" @click="goDetail(item)">
              <template v-if="current == 5">
                <template v-if="item.order_type === 'accompany'">
                  <view class="text-28 color-333" v-if="item.appointment_time">预约时间：{{
                    time_format(item.appointment_time, "yyyy-mm-dd hh:MM:ss")
                  }}</view>
                  <template v-if="!shouldCollapseAccompanyParticipants(item)">
                    <view class="flex gap-20 px-30 py-40 bg-page round-30"
                      v-for="(ele, pIndex) in getAccompanyParticipants(item)"
                      :key="ele.id || ele.accompany_user_id || pIndex">
                      <custom-avatar :src="ele.accompany_avatar" size="100"></custom-avatar>
                      <view class="flex-1 w-0 flex-col justify-between">
                        <view class="flex items-center justify-between gap-20">
                          <text class="text-30 color-333 font-bold flex-1 up-line-1">{{ ele.accompany_nickname
                          }}</text>
                          <text class="text-28 color-333 font-bold">{{ ele.unit_price }}*{{ ele.duration
                          }}{{ ele.price_unit == "hour" ? "小时" : "局" }}</text>
                        </view>
                        <view class="flex items-center justify-between gap-20">
                          <text class="text-28 color-999">{{ getOrderGameName(item) }}</text>
                          <text class="text-28 font-bold color-red">
                            {{ ele.total_amount ?? ele.pay_amount }} 钻石
                          </text>
                        </view>
                      </view>
                    </view>
                  </template>
                </template>
                <template v-else-if="item.order_type === 'game_zone'">
                  <view class="text-28 color-333" v-if="item.appointment_time">预约时间：{{
                    time_format(item.appointment_time, "yyyy-mm-dd hh:MM:ss")
                  }}</view>
                  <view class="flex gap-20 px-30 py-40 bg-page round-30">
                    <image :src="`${uni.$imageURL}${getGameZoneIcon(item)}`" class="size-100 round-20 flex-none bg-page"
                      mode="aspectFill"></image>
                    <view class="flex-1 w-0 flex-col justify-between min-h-100">
                      <view class="flex items-center justify-between gap-20">
                        <text class="text-30 color-333 font-bold flex-1 up-line-1">{{
                          getZoneTitle(item) || item.order_info?.zone_title
                        }}</text>
                        <text class="text-28 color-333 font-bold">{{
                          formatGameZonePriceSpec(item)
                        }}</text>
                      </view>
                      <view class="flex items-center justify-between gap-20">
                        <text class="text-28 color-999">{{
                          getOrderGameName(item) || item.order_info?.game_name
                        }}</text>
                        <text class="text-28 font-bold color-red">
                          {{ getGameZoneOrderAmount(item) }} 钻石
                        </text>
                      </view>
                    </view>
                  </view>
                </template>
              </template>
              <template v-else>
                <template v-if="item.order_type === 'accompany'">
                  <view class="text-28 color-333" v-if="item.appointment_time">预约时间：{{
                    time_format(item.appointment_time, "yyyy-mm-dd hh:MM:ss")
                  }}</view>
                  <template v-if="!shouldCollapseAccompanyParticipants(item)">
                    <view class="flex gap-20 px-30 py-40 bg-page round-30"
                      v-for="(ele, pIndex) in getAccompanyParticipants(item)"
                      :key="ele.id || ele.accompany_user_id || pIndex">
                      <custom-avatar :src="ele.accompany_avatar" size="100"></custom-avatar>
                      <view class="flex-1 w-0 flex-col justify-between">
                        <view class="flex items-center justify-between gap-20">
                          <text class="text-30 color-333 font-bold flex-1 up-line-1">{{ ele.accompany_nickname
                          }}</text>
                          <text class="text-28 color-333 font-bold">{{ ele.unit_price }}*{{ ele.duration
                          }}{{ ele.price_unit == "hour" ? "小时" : "局" }}</text>
                        </view>
                        <view class="flex items-center justify-between gap-20">
                          <text class="text-28 color-999">{{ getOrderGameName(item) }}</text>
                          <text class="text-28 font-bold color-red">
                            {{ ele.total_amount ?? ele.pay_amount }} 钻石
                          </text>
                        </view>
                      </view>
                    </view>
                  </template>
                </template>
                <template v-else-if="item.order_type === 'game_zone'">
                  <view class="text-28 color-333" v-if="item.appointment_time">预约时间：{{
                    time_format(item.appointment_time, "yyyy-mm-dd hh:MM:ss")
                  }}</view>
                  <view class="flex gap-20 px-30 py-40 bg-page round-30">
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
                </template>
              </template>
            </view>

            <!-- 玩法订单：陪玩信息手风琴 -->
            <view v-if="item.order_type === 'game_zone' && getAccompanyParticipants(item).length"
              class=" order-sub-card bg-page round-30" @click.stop>
              <up-collapse :border="false">
                <up-collapse-item :title="`组队单 · 陪玩信息（${getAccompanyParticipants(item).length}人）`"
                  :name="`zone-team-${item.id || itemIndex}`">
                  <view class="team-participant-list flex-col gap-20">
                    <view v-for="(ele, pIndex) in getAccompanyParticipants(item)"
                      :key="ele.id || ele.accompany_user_id || pIndex" class=" flex gap-20 items-center">
                      <custom-avatar :src="ele.accompany_avatar" size="80"></custom-avatar>
                      <text class="text-28 color-333 font-bold flex-1 up-line-1">{{
                        ele.accompany_nickname || "陪玩"
                      }}</text>
                    </view>
                  </view>
                </up-collapse-item>
              </up-collapse>
            </view>

            <!-- 陪玩订单：超过3人手风琴（默认折叠） -->
            <view v-if="item.order_type === 'accompany' && shouldCollapseAccompanyParticipants(item)"
              class="px-30 py-20 bg-page round-30" @click.stop>
              <up-collapse :border="false">
                <up-collapse-item :title="`组队单 · 陪玩信息（${getAccompanyParticipants(item).length}人）`"
                  :name="`acc-team-${item.id || itemIndex}`">
                  <view class="flex-col gap-20">
                    <view class="flex gap-20 py-24" v-for="(ele, pIndex) in getAccompanyParticipants(item)"
                      :key="ele.id || ele.accompany_user_id || pIndex" :class="{ 'border-top pt-24': pIndex > 0 }">
                      <custom-avatar :src="ele.accompany_avatar" size="100"></custom-avatar>
                      <view class="flex-1 w-0 flex-col justify-between">
                        <view class="flex items-center justify-between gap-20">
                          <text class="text-30 color-333 font-bold flex-1 up-line-1">{{ ele.accompany_nickname
                          }}</text>
                          <text class="text-28 color-333 font-bold">{{ ele.unit_price }}*{{ ele.duration
                          }}{{ ele.price_unit == "hour" ? "小时" : "局" }}</text>
                        </view>
                        <view class="flex items-center justify-between gap-20">
                          <text class="text-28 color-999">{{ getOrderGameName(item) }}</text>
                          <text class="text-28 font-bold color-red">
                            {{ ele.total_amount ?? ele.pay_amount }} 钻石
                          </text>
                        </view>
                      </view>
                    </view>
                  </view>
                </up-collapse-item>
              </up-collapse>
            </view>
          </view>
          <!-- Footer Buttons -->
          <view class="flex justify-end items-center gap-20 flex-wrap">
            <template v-if="item.order_status === 'pending'">
              <view>
                <custom-button text="取消订单" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                  @click.stop="handleAction('cancel', item)"></custom-button>
              </view>
            </template>

            <template v-if="item.order_status === 'accepted'">
              <view v-if="!item.has_processing_after_sale">
                <custom-button text="售后投诉" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                  @click.stop="handleAction('complaint', item)"></custom-button>
              </view>
              <view v-if="canShowUserOrderGroupChat(item)">
                <custom-button text="订单群聊" size="26" height="60rpx"
                  @click.stop="handleAction('chat_group', item)"></custom-button>
              </view>
              <view v-if="canShowUserMerchantChat(item)">
                <custom-button text="联系店铺" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                  @click.stop="handleAction('chat_merchant', item)"></custom-button>
              </view>
              <view v-else-if="
                item.order_type === 'accompany' &&
                !canShowUserOrderGroupChat(item)
              ">
                <custom-button :text="getUserOrderChatButtonText(item)" size="26" height="60rpx"
                  @click.stop="handleAction('chat', item)"></custom-button>
              </view>
            </template>

            <template v-if="
              item.order_status === 'playing' ||
              item.order_status === 'waiting_confirmation'
            ">
              <view v-if="!item.has_processing_after_sale">
                <custom-button text="售后投诉" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                  @click.stop="handleAction('complaint', item)"></custom-button>
              </view>
              <!-- Early End Logic -->
              <!-- If applicant is accompany, show agree/reject -->
              <template v-if="item.order_status === 'waiting_confirmation'">
                <view>
                  <custom-button text="确认完成" size="26" height="60rpx"
                    @click.stop="handleAction('confirm_complete', item)"></custom-button>
                </view>
              </template>
              <template v-else-if="item.order_type !== 'game_zone'">
                <template v-if="
                  item.early_end &&
                  item.early_end.status === 'pending' &&
                  item.early_end.applicant_type === 'accompany'
                ">
                  <view>
                    <custom-button text="同意结束" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                      @click.stop="handleAction('agree_end', item)"></custom-button>
                  </view>
                  <view>
                    <custom-button text="拒绝结束" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                      @click.stop="handleAction('reject_end', item)"></custom-button>
                  </view>
                </template>
                <template v-else>
                  <view v-if="
                    !item.early_end || item.early_end.status !== 'pending'
                  ">
                    <custom-button text="提前结束" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                      @click.stop="handleAction('early_end', item)"></custom-button>
                  </view>
                  <view v-else>
                    <custom-button text="等待确认" size="26" width="160rpx" height="60rpx" color="#f7f8fa" fontColor="#999"
                      :disabled="true"></custom-button>
                  </view>
                </template>
              </template>
              <view v-if="canShowUserOrderGroupChat(item)">
                <custom-button text="订单群聊" size="26" height="60rpx"
                  @click.stop="handleAction('chat_group', item)"></custom-button>
              </view>
              <view v-if="canShowUserMerchantChat(item)">
                <custom-button text="联系店铺" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                  @click.stop="handleAction('chat_merchant', item)"></custom-button>
              </view>
              <view v-else-if="
                item.order_type === 'accompany' &&
                !canShowUserOrderGroupChat(item)
              ">
                <custom-button :text="getUserOrderChatButtonText(item)" size="26" height="60rpx"
                  @click.stop="handleAction('chat', item)"></custom-button>
              </view>
            </template>
            <template v-if="item.order_status === 'completed'">
              <view v-if="!item.has_processing_after_sale">
                <custom-button text="售后投诉" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                  @click.stop="handleAction('complaint', item)"></custom-button>
              </view>
              <view v-if="canShowUserOrderReorder(item)">
                <custom-button text="再来一单" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                  @click.stop="handleAction('reorder', item)"></custom-button>
              </view>
              <view v-if="item.is_reviewed != 1">
                <custom-button text="评价" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                  @click.stop="handleAction('review', item)"></custom-button>
              </view>
              <view>
                <custom-button text="删除订单" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                  @click.stop="handleAction('delete', item)"></custom-button>
              </view>
            </template>

            <template v-if="item.order_status === 'cancelled'">
              <view>
                <custom-button text="删除订单" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                  @click.stop="handleAction('delete', item)"></custom-button>
              </view>
            </template>
            <template v-if="
              item.handler_type == 'club' && item.status !== 'cancelled'
            ">
              <view>
                <custom-button text="售后上诉" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                  @click.stop="goAppeal(item)"></custom-button>
              </view>
            </template>
            <template v-if="item.status === 'processing'">
              <view>
                <custom-button text="取消售后" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                  @click.stop="handleAction('cancel_after_sale', item)"></custom-button>
              </view>
            </template>
            <template v-if="
              item.status === 'processed' || item.status === 'cancelled'
            ">
              <view>
                <custom-button text="删除售后" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                  @click.stop="handleAction('delete_after_sale', item)"></custom-button>
              </view>
            </template>
          </view>
        </view>
      </z-paging>
    </swiper-item>
  </swiper>
  <custom-modal v-model:show="showModal" :title="modalTitle" :content="modalContent" @confirm="onModalConfirm">
    <view v-if="currentAction === 'reject_end'" class="w-full flex-col gap-30 mt-20">
      <up-textarea v-model="formData.reject_reason" placeholder="请输入拒绝原因" count maxlength="200" height="200rpx"
        autoHeight border="none" :customStyle="customInputStyle"></up-textarea>
    </view>
  </custom-modal>
</view>
</template>

<script setup>
import { ref, reactive } from "vue";
import { onLoad, onShow } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";
import { time_format } from "@/utils/mixins.js";
import { useOrderStore } from "@/store/order";
import {
  getAccompanyParticipants,
  getOrderGameName,
  getZoneTitle,
  getGameZoneIcon,
  getGameZoneOrderAmount,
  formatGameZonePriceSpec,
  shouldCollapseAccompanyParticipants,
} from "@/utils/orderParticipants.js";
import {
  getUserOrderChatButtonText,
  navigateOrderChat,
  canShowUserOrderGroupChat,
  canShowUserMerchantChat,
  navigateOrderGroupChat,
  navigateMerchantChat,
} from "@/utils/orderChat.js";
import { canShowUserOrderReorder, navigateUserOrderReorder } from "@/utils/orderReorder.js";

const orderStore = useOrderStore();
const paging = ref(null);
const current = ref(0);
const showModal = ref(false);
const modalTitle = ref("提示");
const modalContent = ref("");
const currentAction = ref("");
const currentItem = ref(null);
const formData = reactive({
  reject_reason: "",
});

// Initialize dataList as array of arrays
const tabs = [
  { name: "全部", value: "" },
  { name: "待接单", value: "pending" },
  { name: "待服务", value: "accepted" },
  { name: "服务中", value: "playing,waiting_confirmation" },
  { name: "已完成", value: "completed" },
  { name: "投诉售后", value: "after_sales" },
];

const dataList = ref(tabs.map(() => []));

onLoad((options) => {
  if (options && options.order_status) {
    const index = tabs.findIndex(
      (item) => item.value === decodeURIComponent(options.order_status),
    );
    console.log(index, 123456);
    if (index !== -1) {
      current.value = index;
    }
  }
});

onShow(() => {
  if (orderStore.updatedOrder) {
    updateLocalList(orderStore.updatedOrder);
    orderStore.clearUpdatedOrder();
  }
});

const onTabChange = (item) => {
  current.value = item.index;
  paging.value[item.index].reload();
};

const onSwiperChange = (e) => {
  current.value = e.detail.current;
  if (e.detail.source === "touch") {
    paging.value[e.detail.current]?.reload();
  }
};

const queryList = async (pageNo, pageSize, tabIndex) => {
  try {
    const tab = tabs[tabIndex];
    const status = tab.value;
    let res;
    if (status === "after_sales") {
      res = await uni.$api.getMyAfterSaleList({
        page: pageNo,
        limit: pageSize,
        user_type: "user",
      });
    } else {
      res = await uni.$api.getOrderList({
        page: pageNo,
        limit: pageSize,
        user_type: "user",
        order_status: status,
      });
    }
    // Access the correct paging instance from the array
    if (paging.value && paging.value[tabIndex]) {
      paging.value[tabIndex].complete(res.data.list || []);
    }
  } catch (e) {
    if (paging.value && paging.value[tabIndex]) {
      paging.value[tabIndex].complete(false);
    }
  }
};

const getStatusColor = (status) => {
  const map = {
    pending: "#EA0018",
    accepted: "#59A3FF",
    playing: "#FF8D28",
    waiting_confirmation: "#FF8D28",
    completed: "#999999",
    cancelled: "#999999",
    processing: "#FF8D28",
    processed: "#59A3FF",
  };
  return map[status] || "#333";
};

const getStatusText = (status) => {
  const map = {
    pending: "待接单",
    accepted: "待服务",
    playing: "服务中",
    waiting_confirmation: "待确认",
    completed: "已完成",
    cancelled: "已取消",
    processing: "处理中",
    processed: "已处理",
  };
  return map[status] || status;
};

const goDetail = (item) => {
  if (current.value === 5) {
    uni.navigateTo({
      url: `/pages/order/user/after-sale-detail`,
      params: { after_sale_id: item.id },
    });
  } else {
    uni.navigateTo({
      url: `/pages/order/user/detail`,
      params: { order_id: item.id },
    });
  }
};

const goAppeal = (item) => {
  uni.navigateTo({
    url: `/pages/order/user/after-sale-appeal`,
    params: {
      after_sale_id: item.id,
      process_remark: item.process_remark || "",
    },
  });
};

const handleAction = (action, item) => {
  currentItem.value = item;
  currentAction.value = action;
  switch (action) {
    case "chat":
      if (!navigateOrderChat(item, "user")) {
        toast("暂无法进入聊天");
      }
      break;
    case "chat_group":
      if (!navigateOrderGroupChat(item)) {
        toast("暂无法进入订单群聊");
      }
      break;
    case "chat_merchant":
      if (!navigateMerchantChat(item)) {
        toast("暂无法联系店铺");
      }
      break;
    case "reorder":
      navigateUserOrderReorder(item);
      break;
    case "early_end":
      uni.navigateTo({
        url: "/pages/order/user/applyEarlyEnd",
        params: { order_id: item.id, item: item },
      });
      break;
    case "cancel":
      modalTitle.value = "取消订单";
      modalContent.value = "确定要取消该订单吗？";
      showModal.value = true;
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
    case "confirm_complete":
      modalTitle.value = "确认完成";
      modalContent.value = "确定订单已完成吗？";
      showModal.value = true;
      break;
    case "delete":
      modalTitle.value = "删除订单";
      modalContent.value = "确定要删除该订单吗？";
      showModal.value = true;
      break;
    case "review":
      {
        const params = {
          order_id: item.id,
          order_type: item.order_type,
          pay_amount: `应付${item.pay_amount}钻石`,
        };

        if (item.order_type === "accompany") {
          params.avatar = item.accompanyUser?.avatar;
          params.name = item.accompanyUser?.nickname;
          params.price_info = `${item.unit_price}*${item.duration}${item.price_unit == "hour" ? "小时" : "局"}`;
        } else {
          params.avatar = item.game?.icon;
          params.name = item.gameZone?.title;
          params.price_info = `${item.unit_price}*${item.duration}${item.price_unit == "hour" ? "小时" : "局"}`;
        }
        params.gameName = item.game?.name;

        uni.navigateTo({
          url: `/pages/order/user/review`,
          params: params,
        });
      }
      break;
    case "complaint":
      {
        const params = {
          order_id: item.id,
          order_no: item.order_no,
        };
        uni.navigateTo({
          url: `/pages/order/user/after-sale`,
          params: params,
        });
      }
      break;
    case "cancel_after_sale":
      modalTitle.value = "取消售后";
      modalContent.value = "确定要取消售后申请吗？";
      showModal.value = true;
      break;
    case "delete_after_sale":
      modalTitle.value = "删除售后";
      modalContent.value = "确定要删除该售后记录吗？";
      showModal.value = true;
      break;
    default:
      toast("功能开发中");
      break;
  }
};

const updateLocalList = (updated) => {
  if (updated.orderType !== "user_order" && updated.orderType !== "after_sale")
    return;
  const targetId = updated.id || updated.order_id;
  dataList.value.forEach((list, tabIndex) => {
    const isAfterSaleTab = tabs[tabIndex].value === "after_sales";
    if (updated.orderType === "user_order" && isAfterSaleTab) return;
    if (updated.orderType === "after_sale" && !isAfterSaleTab) return;

    const idx = list.findIndex((item) => item.id == targetId);
    if (idx !== -1) {
      if (updated._delete) {
        list.splice(idx, 1);
      } else {
        const item = list[idx];
        if (updated.early_end) {
          item.early_end = { ...item.early_end, ...updated.early_end };
          const { early_end, ...rest } = updated;
          Object.assign(item, rest);
        } else {
          Object.assign(item, updated);
        }

        if (tabIndex !== 0 && tabs[tabIndex].value !== "after_sales") {
          const tabValue = tabs[tabIndex].value;
          if (
            tabValue &&
            updated.order_status &&
            !tabValue.split(",").includes(updated.order_status)
          ) {
            list.splice(idx, 1);
          }
        }
      }
    }
  });
};

const onModalConfirm = async () => {
  try {
    const item = currentItem.value;
    if (currentAction.value === "cancel") {
      await uni.$api.cancelOrder({ order_id: item.id, user_type: "user" });
      toast("订单已取消");
      // 更新状态
      orderStore.setUpdatedOrder(
        { order_id: item.id, order_status: "cancelled" },
        "user_order",
      );
      // 触发本地更新逻辑 (直接调用onShow中的逻辑或手动更新)
      // 由于已经在当前页面，直接调用store更新逻辑最简单，但store是用于跨页面的。
      // 这里手动更新本地数据
      updateLocalList({
        order_id: item.id,
        order_status: "cancelled",
        orderType: "user_order",
      });
    } else if (currentAction.value === "agree_end") {
      await uni.$api.agreeEarlyEnd({ early_end_id: item.early_end.id });
      toast("已同意");
      updateLocalList({
        order_id: item.id,
        order_status: "completed",
        early_end: { ...item.early_end, status: "agreed" },
        orderType: "user_order",
      });
      orderStore.setUpdatedOrder(
        {
          order_id: item.id,
          order_status: "completed",
          early_end: { ...item.early_end, status: "agreed" },
        },
        "user_order",
      );
    } else if (currentAction.value === "reject_end") {
      if (!formData.reject_reason) {
        toast("请输入拒绝原因");
        return;
      }
      await uni.$api.rejectEarlyEnd({
        early_end_id: item.early_end.id,
        reject_reason: formData.reject_reason,
      });
      toast("已拒绝");
      updateLocalList({
        order_id: item.id,
        early_end: { ...item.early_end, status: "rejected" },
        orderType: "user_order",
      });
      orderStore.setUpdatedOrder(
        {
          order_id: item.id,
          early_end: { ...item.early_end, status: "rejected" },
        },
        "user_order",
      );
    } else if (currentAction.value === "confirm_complete") {
      await uni.$api.confirmComplete({ order_id: item.id });
      toast("已确认完成");
      updateLocalList({
        order_id: item.id,
        order_status: "completed",
        orderType: "user_order",
      });
      orderStore.setUpdatedOrder(
        { order_id: item.id, order_status: "completed" },
        "user_order",
      );
    } else if (currentAction.value === "delete") {
      await uni.$api.deleteOrder({ order_id: item.id, user_type: "user" });
      toast("订单已删除");
      updateLocalList({
        order_id: item.id,
        _delete: true,
        orderType: "user_order",
      });
    } else if (currentAction.value === "cancel_after_sale") {
      await uni.$api.cancelAfterSale({ after_sale_id: item.id });
      toast("售后已取消");
      updateLocalList({
        id: item.id,
        status: "cancelled",
        orderType: "after_sale",
      });
    } else if (currentAction.value === "delete_after_sale") {
      await uni.$api.deleteAfterSale({ after_sale_id: item.id });
      toast("售后已删除");
      updateLocalList({ id: item.id, _delete: true, orderType: "after_sale" });
    }
    showModal.value = false;
    // paging.value[current.value].reload(); // 不需要reload了
  } catch (e) {
    console.error(e);
  }
};
</script>

<style lang="scss" scoped>
.team-participant-list {
  padding-top: 8rpx;
}

.team-participant-row {
  padding: 24rpx 0;
}

.team-participant-row--border {
  border-top: 1rpx solid #e8f2ff;
}

.border-top {
  border-top: 1rpx solid #f0f0f0;
}

.order-sub-card :deep(.u-collapse-item__content__text) {
  padding-top: 0 !important;
}
</style>
