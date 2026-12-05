<template>
<view class="h-full bg-page flex-col">
  <custom-navbar title="订单详情" bg-color="#59A3FF" color="#fff"></custom-navbar>
  <scroll-view scroll-y class="flex-1 h-0" :scroll-into-view="scrollIntoViewId">
    <view class="bg-blue pt-40 px-30 pb-100 flex items-center gap-20" style="border-radius: 0 0 40rpx 40rpx">
      <image :src="getStatusIcon(order?.order_status)" mode="widthFix" class="size-100" />
      <text class="text-32 font-bold color-fff">{{ getStatusText(order?.order_status) }}</text>
    </view>
    <view v-if="order" class="p-30" style="margin-top: -110rpx">
      <!-- Accompany Info -->
      <view class="bg-fff round-20 p-30 mb-30">
        <view class="flex justify-between gap-20 py-20">
          <text class="text-28 color-333">老板昵称</text>
          <text class="text-28 color-333">{{ order.accompanyUser?.nickname || "未绑定" }}</text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t">
          <text class="text-28 color-333">{{ order.game?.name }}</text>
          <text class="text-28 color-333">
            {{ order.unit_price }} 钻石
          </text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t">
          <text class="text-28 color-333">性别要求</text>
          <text class="text-28 color-333">{{ order.accompanyUser?.gender === 0 ? "保密" : order.accompanyUser?.gender ===
            1 ? "男" : "女" }}</text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t">
          <text class="text-28 color-333">服务时长</text>
          <text class="text-28 color-333">{{ Number(order.duration) }}{{ order.price_unit == "hour" ? "小时" : "局"
          }}</text>
        </view>
        <view class="flex justify-between gap-20 py-20" v-if="order.appointment_time">
          <text class="text-28 color-333">预约时间</text>
          <text class="text-28 color-333">{{ time_format(order.appointment_time, "yyyy-mm-dd hh:MM:ss") }}</text>
        </view>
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
          <text class="text-28 color-333">预计到手金额</text>
          <text class="text-28 color-red">
            {{ order.pay_amount }} 钻石
          </text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t"
          v-if="order.early_end && order.early_end?.status !== 'refunded'">
          <text class="text-28 color-333">提前结束申退金额</text>
          <text class="text-28 color-red">
            {{ order.early_end?.refund_amount }} 钻石
          </text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t"
          v-if="order.early_end && order.early_end?.status === 'rejected' && order.early_end?.reject_reason">
          <text class="text-28 color-333">提前结束拒绝原因</text>
          <text class="text-28 color-red">{{ order.early_end?.reject_reason }}</text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t">
          <text class="text-28 color-333">下单时间</text>
          <text class="text-28 color-333">{{ time_format(order.create_time, "yyyy-mm-dd hh:MM:ss") }}</text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t" v-if="order.accept_time">
          <text class="text-28 color-333">接单时间</text>
          <text class="text-28 color-333">{{ time_format(order.accept_time, "yyyy-mm-dd hh:MM:ss") }}</text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t" v-if="order.start_time">
          <text class="text-28 color-333">服务开始时间</text>
          <text class="text-28 color-333">{{ time_format(order.start_time, "yyyy-mm-dd hh:MM:ss") }}</text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t" v-if="order.end_time">
          <text class="text-28 color-333">服务结束时间</text>
          <text class="text-28 color-333">{{ time_format(order.end_time, "yyyy-mm-dd hh:MM:ss") }}</text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t" v-if="order.customer_requirement">
          <text class="text-28 color-333">备注信息</text>
          <text class="text-28 color-333">{{ order.customer_requirement }}</text>
        </view>
      </view>
      <view class="bg-fff round-20 p-30 mb-20"
        v-if="['completed', 'waiting_confirmation'].includes(order.order_status)">
        <view class="flex items-center">
          <text class="text-32 color-333 font-bold">完单截图</text>
        </view>
        <view class="pt-30">
          <up-album :urls="order.images" multipleSize="200rpx"></up-album>
        </view>
      </view>
    </view>
    <up-safe-bottom></up-safe-bottom>
  </scroll-view>
</view>
</template>

<script setup>
import { ref, nextTick } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { copyText } from "@/utils/common";
import { time_format } from "@/utils/mixins.js";
const orderId = ref(null);
const order = ref(null);
const scrollIntoViewId = ref("");
const shouldScrollToBottom = ref(false);

onLoad((options) => {
  if (options.order_id) {
    orderId.value = options.order_id;
    getDetail();
  }
  if (options.auto_scroll) {
    shouldScrollToBottom.value = true;
  }
});

const getDetail = async () => {
  try {
    const res = await uni.$api.getOrderDetail({
      order_id: orderId.value,
      user_type: "accompany",
    });
    order.value = res.data.order;
    order.value.images = order.value.screenshots.map((item) => `${uni.$imageURL}${item}`) || [];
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
</style>
