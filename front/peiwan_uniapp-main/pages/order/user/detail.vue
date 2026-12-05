<template>
<view class="h-full bg-page flex-col">
  <custom-navbar title="订单详情" bg-color="#59A3FF" color="#fff"></custom-navbar>
  <scroll-view scroll-y class="flex-1 h-0">
    <view class="bg-blue pt-40 px-30 pb-100 flex items-center gap-20" style="border-radius: 0 0 40rpx 40rpx">
      <image :src="getStatusIcon(order?.order_status)" mode="widthFix" class="size-100" />
      <view>
        <text class="text-32 font-bold color-fff">{{
          getStatusText(order?.order_status)
        }}</text>
        <text v-if="order.has_processing_after_sale" class="color-red font-bold">-售后中</text>
      </view>
    </view>
    <view v-if="order" class="p-30" style="margin-top: -110rpx">
      <!-- 陪玩/玩法信息 -->
      <view class="bg-fff round-20 p-30 mb-30">
        <template v-if="order.order_type === 'accompany'">
          <view class="text-28 color-333 font-bold mb-20" v-if="orderParticipants.length > 1">陪玩信息（{{
            orderParticipants.length }}人）</view>
          <view class="text-28 color-333" v-if="order.appointment_time">预约时间：{{
            time_format(order.appointment_time, "yyyy-mm-dd hh:MM:ss")
          }}</view>
          <view class="flex gap-20 px-20 py-30 bg-page round-20 mt-20" v-for="(ele, pIndex) in orderParticipants"
            :key="ele.id || ele.accompany_user_id || pIndex" :class="{ 'mt-20': pIndex > 0 }">
            <custom-avatar :src="ele.accompany_avatar" size="100"></custom-avatar>
            <view class="flex-1 w-0 flex-col justify-between">
              <view class="flex items-center justify-between gap-20">
                <text class="text-30 color-333 font-bold flex-1 up-line-1">{{
                  ele.accompany_nickname || "未绑定"
                }}</text>
                <text class="text-28 color-333 font-bold">{{ ele.unit_price }}*{{ ele.duration
                }}{{ ele.price_unit == "hour" ? "小时" : "局" }}</text>
              </view>
              <view class="flex items-center justify-between gap-20 mt-16">
                <text class="text-28 color-999">{{ orderGameName }}</text>
                <text class="text-28 font-bold color-red">
                  {{ ele.total_amount }} 钻石
                </text>
              </view>
            </view>
          </view>
          <view class="flex justify-between gap-20 py-20 border-t mt-20">
            <text class="text-28 color-333">服务时长</text>
            <text class="text-28 color-333">{{ serviceDurationText }}</text>
          </view>
          <view class="flex justify-between gap-20 py-20 border-t" v-if="order.gender_requirement">
            <text class="text-28 color-333">性别要求</text>
            <text class="text-28 color-333">{{
              formatGenderRequirement(order.gender_requirement)
            }}</text>
          </view>
        </template>
        <template v-else-if="order.order_type === 'game_zone'">
          <view class="flex justify-between gap-20 py-20">
            <text class="text-28 color-333">玩法名称</text>
            <text class="text-28 color-333 font-bold">{{
              zoneTitle || "未绑定"
            }}</text>
          </view>
          <view class="flex gap-20 py-20 border-t">
            <image v-if="gameZoneIcon" :src="`${uni.$imageURL}${gameZoneIcon}`"
              class="size-100 round-20 flex-none bg-page" mode="aspectFill"></image>
            <view class="flex-1 w-0 flex-col justify-between min-h-100">
              <view class="flex justify-between gap-20">
                <text class="text-28 color-333 flex-1 up-line-1">{{
                  orderGameName || "玩法专区"
                }}</text>
                <text class="text-28 color-333 font-bold">{{
                  gameZonePriceSpec
                }}</text>
              </view>
              <view class="flex justify-between gap-20 mt-16">
                <text class="text-28 color-999">{{
                  orderGameName || zoneTitle
                }}</text>
                <text class="text-28 font-bold color-red">
                  {{ gameZoneOrderAmount }} 钻石
                </text>
              </view>
            </view>
          </view>
          <view class="text-28 color-333 mt-10" v-if="order.appointment_time">预约时间：{{
            time_format(order.appointment_time, "yyyy-mm-dd hh:MM:ss")
          }}</view>
          <template v-if="orderParticipants.length">
            <view class="text-28 color-333 font-bold mb-20 mt-20">陪玩信息（{{ orderParticipants.length }}人）</view>
            <view class="flex gap-20 px-20 py-24 bg-page round-20 items-center"
              v-for="(ele, pIndex) in orderParticipants" :key="ele.id || ele.accompany_user_id || pIndex"
              :class="{ 'mt-20': pIndex > 0 }">
              <custom-avatar :src="ele.accompany_avatar" size="80"></custom-avatar>
              <text class="text-28 color-333 font-bold flex-1 up-line-1">{{
                ele.accompany_nickname || "未绑定"
              }}</text>
            </view>
          </template>
          <view class="flex justify-between gap-20 py-20 border-t mt-20">
            <text class="text-28 color-333">服务时长</text>
            <text class="text-28 color-333">{{ serviceDurationText }}</text>
          </view>
          <view class="flex justify-between gap-20 py-20 border-t">
            <text class="text-28 color-333">俱乐部名称</text>
            <text class="text-28 color-333">{{
              order?.merchant?.club_name || "未绑定"
            }}</text>
          </view>
          <view class="flex justify-between gap-20 py-20 border-t" v-if="order.gender_requirement">
            <text class="text-28 color-333">性别要求</text>
            <text class="text-28 color-333">{{
              formatGenderRequirement(order.gender_requirement)
            }}</text>
          </view>
        </template>
      </view>

      <!-- Order Info -->
      <view class="bg-fff round-20 p-30 mb-20">
        <view class="flex justify-between gap-20 py-20">
          <text class="text-28 color-333">订单编号</text>
          <view class="flex items-center gap-10">
            <text class="text-28 color-333">{{ order.order_no }}</text>
            <text class="text-24 color-blue" @click="copyText(order.order_no)">复制</text>
          </view>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t">
          <text class="text-28 color-333">应支付金额</text>
          <text class="text-28 color-333">
            {{ order.pay_amount }} 钻石
          </text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t" v-if="Number(order.coupon_amount)">
          <text class="text-28 color-333">优惠券</text>
          <text class="text-28 color-red">
            {{ order.coupon_amount }} 钻石
          </text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t">
          <text class="text-28 color-333">实支付金额</text>
          <text class="text-28 color-red">
            {{ order.total_amount }} 钻石
          </text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t"
          v-if="order.early_end && order.early_end?.status !== 'refunded'">
          <text class="text-28 color-333">提前结束申退金额</text>
          <text class="text-28 color-red">
            {{ order.early_end?.refund_amount }} 钻石
          </text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t" v-if="
          order.early_end &&
          order.early_end?.status === 'rejected' &&
          order.early_end?.reject_reason
        ">
          <text class="text-28 color-333">提前结束拒绝原因</text>
          <text class="text-28 color-red">{{
            order.early_end?.reject_reason
          }}</text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t">
          <text class="text-28 color-333">下单时间</text>
          <text class="text-28 color-333">{{
            time_format(order.create_time, "yyyy-mm-dd hh:MM:ss")
          }}</text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t" v-if="order.pay_time">
          <text class="text-28 color-333">付款时间</text>
          <text class="text-28 color-333">{{
            time_format(order.pay_time, "yyyy-mm-dd hh:MM:ss")
          }}</text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t" v-if="order.accept_time">
          <text class="text-28 color-333">接单时间</text>
          <text class="text-28 color-333">{{
            time_format(order.accept_time, "yyyy-mm-dd hh:MM:ss")
          }}</text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t" v-if="order.start_time">
          <text class="text-28 color-333">服务开始时间</text>
          <text class="text-28 color-333">{{
            time_format(order.start_time, "yyyy-mm-dd hh:MM:ss")
          }}</text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t" v-if="order.end_time">
          <text class="text-28 color-333">服务结束时间</text>
          <text class="text-28 color-333">{{
            time_format(order.end_time, "yyyy-mm-dd hh:MM:ss")
          }}</text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t" v-if="order.customer_requirement">
          <text class="text-28 color-333">备注信息</text>
          <text class="text-28 color-333">{{
            order.customer_requirement
          }}</text>
        </view>
      </view>
      <view class="bg-fff round-20 p-30 mb-20" v-if="
        ['completed', 'waiting_confirmation'].includes(order.order_status)
      ">
        <view class="flex items-center">
          <text class="text-32 color-333 font-bold">完单截图</text>
        </view>
        <view class="pt-30">
          <up-album :urls="order.images" multipleSize="200rpx"></up-album>
        </view>
      </view>
    </view>
  </scroll-view>

  <!-- Bottom Actions -->
  <view class="bg-fff">
    <view v-if="order" class="px-30 py-24 flex justify-end items-center gap-20 flex-wrap">
      <template v-if="order.order_status === 'pending'">
        <view>
          <custom-button text="取消订单" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
            @click="handleAction('cancel')"></custom-button>
        </view>
      </template>

      <template v-if="order.order_status === 'accepted'">
        <view v-if="!order.has_processing_after_sale">
          <custom-button text="售后投诉" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
            @click="handleAction('complaint')"></custom-button>
        </view>
        <view v-if="canShowUserOrderGroupChat(order)">
          <custom-button text="订单群聊" size="26" height="60rpx" @click="handleAction('chat_group')"></custom-button>
        </view>
        <view v-if="canShowUserMerchantChat(order)">
          <custom-button text="联系店铺" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
            @click="handleAction('chat_merchant')"></custom-button>
        </view>
        <view v-else-if="
          order.order_type === 'accompany' &&
          !canShowUserOrderGroupChat(order)
        ">
          <custom-button :text="getUserOrderChatButtonText(order)" size="26" height="60rpx"
            @click="handleAction('chat')"></custom-button>
        </view>
      </template>

      <template v-if="
        order.order_status === 'playing' ||
        order.order_status === 'waiting_confirmation'
      ">
        <view v-if="!order.has_processing_after_sale">
          <custom-button text="售后投诉" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
            @click="handleAction('complaint')"></custom-button>
        </view>
        <view v-if="order.order_status === 'waiting_confirmation'">
          <custom-button text="确认完成" size="26" height="60rpx" @click="handleAction('confirm_complete')"></custom-button>
        </view>
        <template v-else-if="order.order_type !== 'game_zone'">
          <template v-if="
            order.early_end &&
            order.early_end.status === 'pending' &&
            order.early_end.applicant_type === 'accompany'
          ">
            <view>
              <custom-button text="同意结束" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                @click="handleAction('agree_end')"></custom-button>
            </view>
            <view>
              <custom-button text="拒绝结束" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                @click="handleAction('reject_end')"></custom-button>
            </view>
          </template>
          <template v-else>
            <view v-if="!order.early_end || order.early_end.status !== 'pending'">
              <custom-button text="提前结束" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                @click="handleAction('early_end')"></custom-button>
            </view>
            <view v-else>
              <custom-button text="等待确认" size="26" width="160rpx" height="60rpx" color="#f7f8fa" fontColor="#999"
                :disabled="true"></custom-button>
            </view>
          </template>
        </template>
        <view v-if="canShowUserOrderGroupChat(order)">
          <custom-button text="订单群聊" size="26" height="60rpx" @click="handleAction('chat_group')"></custom-button>
        </view>
        <view v-if="canShowUserMerchantChat(order)">
          <custom-button text="联系店铺" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
            @click="handleAction('chat_merchant')"></custom-button>
        </view>
        <view v-else-if="
          order.order_type === 'accompany' &&
          !canShowUserOrderGroupChat(order)
        ">
          <custom-button :text="getUserOrderChatButtonText(order)" size="26" height="60rpx"
            @click="handleAction('chat')"></custom-button>
        </view>
      </template>

      <template v-if="order.order_status === 'completed'">
        <view v-if="!order.has_processing_after_sale">
          <custom-button text="售后投诉" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
            @click="handleAction('complaint')"></custom-button>
        </view>
        <view v-if="canShowUserOrderReorder(order)">
          <custom-button text="再来一单" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
            @click="handleAction('reorder')"></custom-button>
        </view>
        <view v-if="order.is_reviewed != 1">
          <custom-button text="评价" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
            @click="handleAction('review')"></custom-button>
        </view>
        <view>
          <custom-button text="删除订单" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
            @click="handleAction('delete')"></custom-button>
        </view>
      </template>

      <template v-if="order.order_status === 'cancelled'">
        <view>
          <custom-button text="删除订单" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
            @click="handleAction('delete')"></custom-button>
        </view>
      </template>
    </view>
    <up-safe-bottom></up-safe-bottom>
  </view>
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
import { toast, copyText } from "@/utils/common";
import { time_format } from "@/utils/mixins.js";
import { useOrderStore } from "@/store/order";
import {
  getAccompanyParticipants,
  getOrderGameName,
  getZoneTitle,
  getGameZoneIcon,
  getGameZoneOrderAmount,
  formatGameZonePriceSpec,
  formatServiceDuration,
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

const orderParticipants = computed(() => getAccompanyParticipants(order.value));
const orderGameName = computed(() => getOrderGameName(order.value));
const zoneTitle = computed(() => getZoneTitle(order.value));
const gameZoneIcon = computed(() => getGameZoneIcon(order.value));
const gameZoneOrderAmount = computed(() => getGameZoneOrderAmount(order.value));
const gameZonePriceSpec = computed(() => formatGameZonePriceSpec(order.value));
const serviceDurationText = computed(() => formatServiceDuration(order.value));

const formatGenderRequirement = (gender) => {
  const map = { none: "不限", male: "男", female: "女" };
  return map[gender] || gender;
};
const orderStore = useOrderStore();
const orderId = ref(null);
const order = ref(null);
const showModal = ref(false);
const modalTitle = ref("提示");
const modalContent = ref("");
const currentAction = ref("");
const formData = reactive({
  reject_reason: "",
});

onLoad((options) => {
  if (options.order_id) {
    orderId.value = options.order_id;
    getDetail();
  }
});

onShow(() => {
  if (
    orderStore.updatedOrder &&
    orderStore.updatedOrder.orderType === "user_order" &&
    orderStore.updatedOrder.order_id == orderId.value
  ) {
    const updated = orderStore.updatedOrder;
    if (order.value) {
      // 提取early_end单独处理，防止被浅拷贝覆盖
      const { early_end, ...rest } = updated;
      // 合并除early_end外的其他属性
      order.value = { ...order.value, ...rest };

      // 深度合并early_end
      if (early_end) {
        order.value.early_end = {
          ...(order.value.early_end || {}),
          ...early_end,
        };
      }
    } else {
      getDetail();
    }
  }
});

const getDetail = async () => {
  try {
    const res = await uni.$api.getOrderDetail({
      order_id: orderId.value,
      user_type: "user",
    });
    order.value = res.data.order;
    order.value.images =
      order.value.screenshots.map((item) => `${uni.$imageURL}${item}`) || [];
  } catch (e) {
    console.error(e);
  }
};

const getStatusIcon = (status) => {
  const map = {
    pending: `${uni.$imageURL}/app-static/order/pending.png`,
    accepted: `${uni.$imageURL}/app-static/order/accepted.png`,
    playing: `${uni.$imageURL}/app-static/order/playing.png`,
    waiting_confirmation: `${uni.$imageURL}/app-static/order/daiqueren.png`,
    completed: `${uni.$imageURL}/app-static/order/completed.png`,
    cancelled: `${uni.$imageURL}/app-static/order/cancelled.png`,
  };
  return map[status];
};

const getStatusText = (status) => {
  const map = {
    pending: "待接单",
    accepted: "待服务",
    playing: "服务中",
    waiting_confirmation: "已完成",
    completed: "已完成",
    cancelled: "已取消",
  };
  return map[status] || status;
};

const handleAction = (action) => {
  const item = order.value;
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
        params: { order_id: orderId.value, item: order.value },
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
          params.accompany_id = item.accompanyUser?.id || item.accompany_id;
          params.price_info = `${item.unit_price}*${item.duration}${item.price_unit == "hour" ? "小时" : "局"}`;
        } else {
          params.avatar = item.game?.icon;
          params.name = item.gameZone?.title;
          params.price_info = `${item.unit_price}*${item.duration}${item.price_unit == "hour" ? "小时" : "局"}`;
        }

        uni.navigateTo({
          url: `/pages/order/user/review`,
          params: params,
        });
      }
      break;
    default:
      toast("功能开发中");
      break;
  }
};

const onModalConfirm = async () => {
  try {
    if (currentAction.value === "cancel") {
      await uni.$api.cancelOrder({
        order_id: orderId.value,
        user_type: "user",
      });
      toast("订单已取消");
      order.value.order_status = "cancelled";
      orderStore.setUpdatedOrder(
        { order_id: orderId.value, order_status: "cancelled" },
        "user_order",
      );
      setTimeout(() => {
        uni.navigateBack();
      }, 1500);
    } else if (currentAction.value === "agree_end") {
      await uni.$api.agreeEarlyEnd({ early_end_id: order.value.early_end.id });
      toast("已同意");
      order.value.order_status = "completed";
      if (order.value.early_end) {
        order.value.early_end.status = "agreed";
      }
      orderStore.setUpdatedOrder(
        {
          order_id: orderId.value,
          order_status: "completed",
          early_end: { ...order.value.early_end, status: "agreed" },
        },
        "user_order",
      );
    } else if (currentAction.value === "reject_end") {
      if (!formData.reject_reason) {
        toast("请输入拒绝原因");
        return;
      }
      await uni.$api.rejectEarlyEnd({
        early_end_id: order.value.early_end.id,
        reject_reason: formData.reject_reason,
      });
      toast("已拒绝");
      if (order.value.early_end) {
        order.value.early_end.status = "rejected";
      }
      orderStore.setUpdatedOrder(
        {
          order_id: orderId.value,
          early_end: { ...order.value.early_end, status: "rejected" },
        },
        "user_order",
      );
    } else if (currentAction.value === "confirm_complete") {
      await uni.$api.confirmComplete({ order_id: orderId.value });
      toast("已确认完成");
      order.value.order_status = "completed";
      orderStore.setUpdatedOrder(
        { order_id: orderId.value, order_status: "completed" },
        "user_order",
      );
    } else if (currentAction.value === "delete") {
      await uni.$api.deleteOrder({
        order_id: orderId.value,
        user_type: "user",
      });
      toast("订单已删除");
      orderStore.setUpdatedOrder(
        { order_id: orderId.value, _delete: true },
        "user_order",
      );
      setTimeout(() => {
        uni.navigateBack();
      }, 1500);
      return;
    }
    showModal.value = false;
    // getDetail(); // 不再需要重新请求详情，已经本地更新
  } catch (e) {
    console.error(e);
  }
};
</script>

<style lang="scss" scoped>
.page-container {
  min-height: 100vh;
}

.line {
  height: 1rpx;
  background-color: #f5f5f5;
  width: 100%;
}

.fixed-bottom {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  z-index: 100;
}

.shadow-top {
  box-shadow: 0 -2rpx 10rpx rgba(0, 0, 0, 0.05);
}
</style>
