<template>
<view class="h-full bg-page flex-col">
  <custom-navbar title="订单详情" bg-color="#59A3FF" color="#fff"></custom-navbar>
  <scroll-view scroll-y class="flex-1 h-0" :scroll-into-view="scrollIntoViewId">
    <view class="bg-blue pt-40 px-30 pb-100 flex items-center gap-20" style="border-radius: 0 0 40rpx 40rpx">
      <image :src="getStatusIcon(order?.order_status)" mode="widthFix" class="size-100" />
      <text class="text-32 font-bold color-fff">{{
        getStatusText(order?.order_status)
      }}</text>
    </view>
    <view v-if="order" class="p-30" style="margin-top: -110rpx">
      <!-- 订单信息 -->
      <view class="bg-fff round-20 p-30 mb-30">
        <template v-if="order.order_type === 'game_zone'">
          <view class="flex justify-between gap-20 py-20">
            <text class="text-28 color-333">玩法名称</text>
            <text class="text-28 color-333">{{ zoneTitle || "未绑定" }}</text>
          </view>
          <view class="flex justify-between gap-20 py-20 border-t">
            <text class="text-28 color-333">老板昵称</text>
            <text class="text-28 color-333">{{
              order.user?.nickname || "未绑定"
            }}</text>
          </view>
          <view class="text-28 color-333 py-20 border-t" v-if="order.appointment_time">预约时间：{{
            time_format(order.appointment_time, "yyyy-mm-dd hh:MM:ss")
          }}</view>
          <template v-if="orderParticipants.length > 1">
            <view class="text-28 color-333 font-bold py-20 border-t">组队陪玩（{{ orderParticipants.length }}人）</view>
            <view class="flex gap-20 px-20 py-24 bg-page round-20 mb-20" v-for="(ele, pIndex) in orderParticipants"
              :key="ele.id || ele.accompany_user_id || pIndex">
              <custom-avatar :src="ele.accompany_avatar" size="80"></custom-avatar>
              <view class="flex-1 w-0 flex-col justify-center gap-8">
                <text class="text-28 color-333 font-bold up-line-1">{{
                  ele.accompany_nickname || "未绑定"
                }}</text>
                <text class="text-26 color-999">{{ ele.unit_price }}*{{ ele.duration
                }}{{ ele.price_unit == "hour" ? "小时" : "局" }}</text>
              </view>
            </view>
          </template>
          <view class="flex justify-between gap-20 py-20 border-t">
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
        <template v-else>
          <view class="flex justify-between gap-20 py-20">
            <text class="text-28 color-333">老板昵称</text>
            <text class="text-28 color-333">{{
              order.user?.nickname || "未绑定"
            }}</text>
          </view>
          <view class="flex justify-between gap-20 py-20 border-t">
            <text class="text-28 color-333">{{ order.game?.name }}</text>
            <text class="text-28 color-333">
              {{ order.unit_price }} 钻石
            </text>
          </view>
          <view class="flex justify-between gap-20 py-20 border-t">
            <text class="text-28 color-333">性别要求</text>
            <text class="text-28 color-333">{{
              order.user?.gender === 0
                ? "保密"
                : order.user?.gender === 1
                  ? "男"
                  : "女"
            }}</text>
          </view>
          <view class="flex justify-between gap-20 py-20 border-t">
            <text class="text-28 color-333">服务时长</text>
            <text class="text-28 color-333">{{ serviceDurationText }}</text>
          </view>
          <view class="flex justify-between gap-20 py-20 border-t" v-if="order.appointment_time">
            <text class="text-28 color-333">预约时间</text>
            <text class="text-28 color-333">{{
              time_format(order.appointment_time, "yyyy-mm-dd hh:MM:ss")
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
        <view class="flex justify-between gap-20 py-20 border-t" v-if="order.order_type !== 'game_zone'">
          <text class="text-28 color-333">预计到手金额</text>
          <text class="text-28 color-red">
            {{ order.unit_price }} 钻石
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
      <template v-if="order.order_type !== 'game_zone'">
        <view class="bg-fff round-20 p-30 mb-20" v-if="
          order.order_status === 'playing' ||
          (['completed', 'waiting_confirmation'].includes(
            order.order_status,
          ) &&
            order.images?.length)
        ">
          <view class="flex items-center">
            <text class="text-32 color-333 font-bold">完单截图</text>
            <text class="text-32 color-999" v-if="order.order_status === 'playing'">（最多上传1/4）</text>
          </view>
          <view class="pt-30" v-if="order.order_status == 'playing'">
            <custom-upload :limit="4" name="screenshots" ref="customUploadRef" @change="handleChange"></custom-upload>
          </view>
          <view class="pt-30" v-else>
            <up-album :urls="order.images" multipleSize="200rpx"></up-album>
          </view>
        </view>
      </template>
      <view id="page-bottom" class="h-1"></view>
    </view>
  </scroll-view>

  <!-- Bottom Actions -->
  <view class="bg-fff">
    <view v-if="order" class="px-30 py-24 flex justify-end items-center gap-20 flex-wrap">
      <template v-if="
        ['pending', 'accepted', 'playing', 'waiting_confirmation'].includes(
          order.order_status,
        )
      ">
        <view>
          <custom-button :text="getAccompanyOrderChatButtonText(order)" size="26" width="160rpx" height="60rpx"
            color="#f7f8fa" fontColor="#333" @click="handleAction('chat')"></custom-button>
        </view>
      </template>

      <template v-if="order.order_status === 'accepted'">
        <view>
          <custom-button text="开始服务" size="26" width="160rpx" height="60rpx"
            @click="handleAction('start')"></custom-button>
        </view>
      </template>

      <template v-if="order.order_status === 'pending'">
        <view>
          <custom-button text="立即接单" size="26" width="160rpx" height="60rpx"
            @click="handleAction('accept')"></custom-button>
        </view>
      </template>

      <template v-if="
        order.order_status === 'playing' && order.order_type !== 'game_zone'
      ">
        <!-- 对方申请了提前结束 -->
        <template v-if="
          order.early_end &&
          order.early_end.status === 'pending' &&
          order.early_end.applicant_type === 'user'
        ">
          <view>
            <custom-button text="拒绝结束" size="26" width="160rpx" height="60rpx" color="#f7f8fa" fontColor="#333"
              @click="handleAction('reject_end')"></custom-button>
          </view>
          <view>
            <custom-button text="同意结束" size="26" width="160rpx" height="60rpx"
              @click="handleAction('agree_end')"></custom-button>
          </view>
        </template>
        <!-- 正常流程 -->
        <template v-else>
          <view v-if="!order.early_end || order.early_end.status !== 'pending'">
            <custom-button text="提前结束" size="26" width="160rpx" height="60rpx" color="#f7f8fa" fontColor="#333"
              @click="handleAction('early_end')"></custom-button>
          </view>
          <view v-else>
            <custom-button text="等待确认" size="26" width="160rpx" height="60rpx" color="#f7f8fa" fontColor="#999"
              :disabled="true"></custom-button>
          </view>
          <view>
            <custom-button text="结束订单" size="26" width="160rpx" height="60rpx"
              @click="handleAction('end')"></custom-button>
          </view>
        </template>
      </template>

      <template v-if="
        ['completed', 'waiting_confirmation'].includes(order.order_status)
      ">
        <view>
          <custom-button text="联系客服" size="26" width="160rpx" height="60rpx" color="#f7f8fa" fontColor="#333"
            @click="handleAction('contact_service')"></custom-button>
        </view>
      </template>

      <template v-if="['completed', 'cancelled'].includes(order.order_status)">
        <view>
          <custom-button text="删除订单" size="26" width="160rpx" height="60rpx" color="#f7f8fa" fontColor="#333"
            @click="handleAction('delete')"></custom-button>
        </view>
      </template>
    </view>
    <up-safe-bottom></up-safe-bottom>
  </view>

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
import { ref, reactive, nextTick, computed } from "vue";
import { onLoad, onShow } from "@dcloudio/uni-app";
import { toast, copyText } from "@/utils/common";
import { time_format } from "@/utils/mixins.js";
import { useOrderStore } from "@/store/order";
import {
  getAccompanyOrderChatButtonText,
  navigateOrderChat,
  navigateOrderGroupChat,
  canShowUserOrderGroupChat,
  buildOrderImMessageTo,
} from "@/utils/orderChat.js";
import {
  getAccompanyParticipants,
  getZoneTitle,
  formatServiceDuration,
} from "@/utils/orderParticipants.js";
import { navigateOrderContactService } from "@/utils/orderContactService.js";
const orderParticipants = computed(() => getAccompanyParticipants(order.value));
const zoneTitle = computed(() => getZoneTitle(order.value));
const serviceDurationText = computed(() => formatServiceDuration(order.value));

const formatGenderRequirement = (gender) => {
  const map = { none: "不限", male: "男", female: "女" };
  return map[gender] || gender;
};
const orderStore = useOrderStore();
const orderId = ref(null);
const order = ref(null);
const showModal = ref(false);
const modalTitle = ref("");
const modalContent = ref("");
const currentAction = ref("");
const scrollIntoViewId = ref("");
const shouldScrollToBottom = ref(false);
const customUploadRef = ref(null);
const screenshots = ref([]);
const formData = reactive({
  reject_reason: "",
});

onLoad((options) => {
  if (options.order_id) {
    orderId.value = options.order_id;
    getDetail();
  }
  if (options.auto_scroll) {
    shouldScrollToBottom.value = true;
  }
});

onShow(() => {
  if (
    orderStore.updatedOrder &&
    orderStore.updatedOrder.orderType === "accompany_order" &&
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
    // 注意：详情页不清除updatedOrder，以便返回列表页时列表页能获取到更新
  }
});

const getDetail = async () => {
  try {
    const res = await uni.$api.getOrderDetail({
      order_id: orderId.value,
      user_type: "accompany",
    });
    order.value = res.data.order;
    order.value.images =
      order.value.screenshots.map((item) => `${uni.$imageURL}${item}`) || [];
    if (shouldScrollToBottom.value) {
      nextTick(() => {
        setTimeout(() => {
          scrollIntoViewId.value = "page-bottom";
          shouldScrollToBottom.value = false;
        }, 200);
      });
    }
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
    accepted: "待开始服务",
    playing: "服务中",
    waiting_confirmation: "待确认",
    completed: "已完成",
    cancelled: "已取消",
  };
  return map[status] || status;
};

const handleChange = (urls) => {
  screenshots.value = urls;
};

const handleAction = (action) => {
  currentAction.value = action;
  const item = order.value;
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
      if (customUploadRef.value && !customUploadRef.value.validate()) {
        return;
      }
      if (!screenshots.value || screenshots.value.length === 0) {
        toast("请先上传完单截图");
        return;
      }
      modalTitle.value = "温馨提示";
      modalContent.value = "确定要结束订单吗？";
      showModal.value = true;
      break;
    case "contact_service":
      navigateOrderContactService(order.value);
      break;
    case "delete":
      modalTitle.value = "提示";
      modalContent.value = "确定要删除该订单吗？";
      showModal.value = true;
      break;
    case "early_end":
      uni.navigateTo({
        url: "/pages/order/accompany/applyEarlyEnd",
        params: { order_id: item.id, item: order.value },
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
    default:
  }
};
const sendMessage = (message) => {
  uni.$goEasy.im.sendMessage({ message });
};

const onModalConfirm = async () => {
  if (!order.value) return;
  uni.showLoading({ title: "处理中" });
  try {
    if (currentAction.value === "start") {
      await uni.$api.startService({ order_id: order.value.id });
      toast("服务已开始");
      // 更新store，通知列表页
      orderStore.setUpdatedOrder(
        {
          order_id: order.value.id,
          order_status: "playing",
        },
        "accompany_order",
      );
      getDetail();
    } else if (currentAction.value === "accept") {
      await uni.$api.acceptOrder({ order_id: order.value.id });
      toast("接单成功");
      orderStore.setUpdatedOrder(
        {
          order_id: order.value.id,
          order_status: "accepted",
        },
        "accompany_order",
      );
      getDetail();
    } else if (currentAction.value === "end") {
      await uni.$api.finishService({
        order_id: order.value.id,
        screenshots: screenshots.value,
      });
      orderStore.setUpdatedOrder(
        {
          order_id: order.value.id,
          order_status: "completed",
        },
        "accompany_order",
      );
      toast("服务已结束");

      // 发送订单结束消息
      const item = order.value;
      uni.$goEasy.im.createCustomMessage({
        type: "terminate_result",
        payload: {
          order_id: item.id,
          order_no: item.order_no,
          status: "completed",
          reason: "",
          applicant_type: "accompany",
        },
        to: buildOrderImMessageTo(item, "accompany"),
        notification: {
          title: "陪玩已结束订单",
          body: "服务已结束，请确认",
          sound: "message",
          badge: "+1",
          vendorOptions: {
            huawei: {
              category: "EXPRESS",
            },
            oppo: {
              category: "IM",
              // 'channel_id': ''
            },
            xiaomi: {
              channel_id: "150488",
            },
            vivo: {
              classification: 1,
              category: "ORDER",
            },
            honor: {
              importance: "NORMAL",
            },
          },
        },
        onSuccess: (message) => {
          console.log("发送订单结束消息成功", message);
          sendMessage(message);
        },
        onFailed: (error) => {
          console.log("发送订单结束消息失败", error);
        },
      });

      getDetail();
    } else if (currentAction.value === "delete") {
      await uni.$api.deleteOrder({
        order_id: order.value.id,
        user_type: "accompany",
      });
      toast("删除成功");
      orderStore.setUpdatedOrder(
        { order_id: order.value.id, _delete: true },
        "accompany_order",
      );
      setTimeout(() => {
        uni.navigateBack();
      }, 1500);
      return; // Stop here to avoid refreshing details of deleted order
    } else if (currentAction.value === "agree_end") {
      await uni.$api.agreeEarlyEnd({ early_end_id: order.value.early_end.id });
      toast("已同意结束");
      order.value.order_status = "completed";
      if (order.value.early_end) {
        order.value.early_end.status = "agreed";
      }
      orderStore.setUpdatedOrder(
        {
          order_id: order.value.id,
          order_status: "completed",
          early_end: { ...order.value.early_end, status: "agreed" },
        },
        "accompany_order",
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
      toast("已拒绝结束");
      if (order.value.early_end) {
        order.value.early_end.status = "rejected";
      }
      orderStore.setUpdatedOrder(
        {
          order_id: order.value.id,
          early_end: { ...order.value.early_end, status: "rejected" },
        },
        "accompany_order",
      );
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
