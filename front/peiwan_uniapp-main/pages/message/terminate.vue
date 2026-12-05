<template>
  <view class="text-24 color-333">
    <view class="p-30 pt-10 round-20 bg-fff" style="width: 60vw">
      <!-- 这里可以根据实际 payload 结构渲染订单信息 -->
      <view class="flex items-center gap-20 border-b py-20">
        <text class="text-28 color-333">发起了提前结束</text>
      </view>
      <view class="flex items-center pt-20 gap-20">
        <image :src="`${uni.$imageURL}${payload.game_icon}`" mode="aspectFix" class="size-48 round-full" />
        <text class="text-28 color-333">{{ payload.game_name }}</text>
      </view>
      <view class="flex items-center pt-20">
        <text class="text-28 color-666" style="white-space: nowrap">订单编号：</text>
        <text class="text-28 color-333">{{ payload.order_no }}</text>
      </view>
      <view class="flex items-center pt-20">
        <text class="text-28 color-666">下单时长：</text>
        <text class="text-28 color-333">{{ payload.duration }}{{ payload.price_unit == "hour" ? "小时" : "局" }}</text>
      </view>
      <view class="flex pt-20">
        <text class="text-28 color-666" style="white-space: nowrap">提前原因：</text>
        <text class="text-28 color-333">{{ payload.reason }}</text>
      </view>
      <view class="flex items-center pt-20">
        <text class="text-28 color-666" style="white-space: nowrap">实付金额：</text>
        <text class="text-28 color-333">{{ payload.pay_amount }}</text>
      </view>
      <view class="flex items-center pt-20">
        <text class="text-28 color-666">申退金额：</text>
        <text class="text-28 color-333">{{ payload.refund_amount }}</text>
      </view>
      <view class="flex items-center px-30 pt-30 gap-20" v-if="!loading && currentUserId != message.senderId && !isExpired && !orderStatus">
        <custom-button text="同意结束" height="68" size="28" @click="handleAgree"></custom-button>
        <custom-button text="拒绝结束" height="68" size="28" color="#f7f8fa" fontColor="#333" @click="handleReject"></custom-button>
      </view>
      <view class="text-24 color-999 text-center pt-30" v-if="!loading && orderStatus">
        {{ orderStatusText }}
      </view>
    </view>
  </view>
</template>

<script setup>
import { computed, onMounted, ref, watch } from "vue";

const props = defineProps({
  message: {
    type: Object,
    required: true,
  },
  currentUserId: {
    type: [Number, String],
    default: "",
  },
});

const emit = defineEmits(["respond"]);

const payload = computed(() => props.message.payload || {});
const loading = ref(true);
const isExpired = ref(false);
const orderStatus = ref("");
const orderStatusText = computed(() => {
  if (orderStatus.value === "agreed") return "已同意提前结束";
  if (orderStatus.value === "rejected") return "已拒绝提前结束";
  return "";
});

const checkStatus = async () => {
  // 调用接口获取最新订单状态
  if (payload.value.id) {
    loading.value = true;
    try {
      const userType = props.currentUserId == props.message.senderId ? payload.value.applicant_type : payload.value.applicant_type === "user" ? "accompany" : "user";
      const res = await uni.$api.getOrderDetail({ order_id: payload.value.id, user_type: userType });
      const order = res.data.order;

      // 检查提前结束状态
      if (order.early_end) {
        if (order.early_end.status === "agreed") {
          orderStatus.value = "agreed";
          return;
        } else if (order.early_end.status === "rejected") {
          orderStatus.value = "rejected";
          return;
        }
      }

      // 如果订单状态不是 playing 或者 提前结束状态不是 pending，则认为已失效
      if (order.order_status !== "playing" || (order.early_end && order.early_end.status !== "pending")) {
        isExpired.value = true;
      }
      // 补充 early_end_id 到 payload，以便父组件使用
      if (order.early_end && order.early_end.id) {
        payload.value.early_end_id = order.early_end.id;
      }
    } catch (e) {
      console.error(e);
    } finally {
      loading.value = false;
    }
  }
};

onMounted(() => {
  checkStatus();
});

watch(
  () => props.message,
  () => {
    checkStatus();
  },
  { deep: true },
);

const handleAgree = () => {
  emit("respond", { action: "agree", message: props.message });
};

const handleReject = () => {
  emit("respond", { action: "reject", message: props.message });
};
</script>

<style lang="scss" scoped>
.border-b {
  border-bottom: 1rpx solid #eee;
}
</style>
