<template>
  <view class="h-full bg-page flex-col">
    <custom-navbar title="提前结束" />
    <view class="flex-1 p-30">
      <view class="bg-fff round-20 p-30 mb-30">
        <view class="text-32 font-bold color-333 mb-30">请选择提前结束原因</view>
        <up-radio-group v-model="currentReason" placement="column" iconPlacement="left" inactiveColor="#666" activeColor="#59a3ff">
          <up-radio :customStyle="{ marginBottom: '30rpx' }" v-for="(item, index) in reasonList" labelSize="28rpx" :key="index" :label="item" :name="item"></up-radio>
        </up-radio-group>
      </view>

      <view class="bg-fff round-20 p-30 mb-30">
        <view class="text-32 font-bold color-333 mb-30">申退金额</view>
        <view class="bg-page round-10 px-20 py-20">
          <input type="digit" v-model="refundAmount" placeholder="请输入" class="text-28 color-333 w-full" placeholder-style="color: #999" />
        </view>
      </view>

      <view class="text-24 color-666 text-center mb-40">注意：申请提前结束时请于陪玩商议后提交！</view>

      <custom-button text="提交" @click="submit" :loading="loading"></custom-button>
    </view>
  </view>
</template>

<script setup>
import { ref } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";
import { useOrderStore } from "@/store/order";
import { buildOrderImMessageTo } from "@/utils/orderChat.js";

const orderStore = useOrderStore();
const orderId = ref(null);
const orderItem = ref(null);
const currentReason = ref("");
const refundAmount = ref("");
const loading = ref(false);

const reasonList = ["临时有事", "网络/设备故障（断网、硬件损坏、软件崩溃）", "身体不适", "陪玩师技术水平与描述不符", "陪玩师挂机/划水/不配合游戏节奏", "账号被封禁/闲置登录", "其他原因"];

onLoad((options) => {
  if (options.order_id) {
    orderId.value = options.order_id;
  }
  if (options.item) {
    try {
      orderItem.value = JSON.parse(decodeURIComponent(options.item));
    } catch (e) {
      try {
        orderItem.value = JSON.parse(decodeURIComponent(decodeURIComponent(options.item)));
      } catch (e2) {
        console.error("Parse item error:", e2);
      }
    }
  }
});

const sendMessage = (message) => {
  uni.$goEasy.im.sendMessage({
    message: message,
    onSuccess: function () {
      //发送成功
      console.log("Message sent successfully.", message);
    },
    onFailed: function (error) {
      //发送失败
      console.log("Failed to send message，code:" + error.code + ",error" + error.content);
    },
  });
};

const submit = () => {
  if (!currentReason.value) {
    return toast("请选择提前结束原因");
  }
  if (!refundAmount.value) {
    return toast("请输入申退金额");
  }

  loading.value = true;
  uni.$api
    .applyEarlyEnd({
      order_id: orderId.value,
      applicant_type: "user",
      reason: currentReason.value,
      refund_amount: refundAmount.value,
    })
    .then((res) => {
      toast("申请已提交");

      // 发送订单消息
      if (orderItem.value) {
        const order = {
          id: orderItem.value?.id,
          applicant_type: "user",
          order_no: orderItem.value?.order_no,
          game_icon: orderItem.value?.game?.icon,
          game_name: orderItem.value?.game?.name,
          unit_price: orderItem.value?.unit_price,
          duration: orderItem.value?.duration,
          price_unit: orderItem.value?.price_unit,
          pay_amount: orderItem.value?.pay_amount,
          reason: currentReason.value,
          refund_amount: refundAmount.value,
          status: orderItem.value?.order_status,
        };
        uni.$goEasy.im.createCustomMessage({
          type: "terminate",
          payload: order,
          to: buildOrderImMessageTo(orderItem.value, "user"),
          notification: {
            title: "用户申请提前结束订单",
            body: "[订单消息]",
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
            console.log("发送订单消息成功", message);
            sendMessage(message);
          },
          onFailed: (error) => {
            console.log("发送订单消息失败", error);
          },
        });
      }

      // 更新Store
      orderStore.setUpdatedOrder(
        {
          order_id: orderId.value,
          early_end: {
            status: "pending",
            applicant_type: "user",
            refund_amount: refundAmount.value,
            reason: currentReason.value,
          },
        },
        "user_order",
      );
      setTimeout(() => {
        uni.navigateBack();
      }, 1500);
    })
    .finally(() => {
      loading.value = false;
    });
};
</script>

<style lang="scss" scoped></style>
