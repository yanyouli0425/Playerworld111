<template>
<view class="h-full bg-page flex-col">
  <custom-navbar title="订单详情" bg-color="#59A3FF" color="#ffffff" :left-icon-color="'#ffffff'"></custom-navbar>

  <scroll-view scroll-y class="flex-1 h-0">
    <!-- Status Header -->
    <view class="bg-blue pt-40 px-30 pb-100 flex items-center gap-20" style="border-radius: 0 0 40rpx 40rpx">
      <image :src="getStatusIcon(detail.status)" mode="widthFix" class="size-100"></image>
      <!-- Use a generic icon or status icon based on status -->
      <text class="text-32 font-bold color-fff">{{ getStatusText(detail.status) }}</text>
    </view>

    <view v-if="detail" class="p-30" style="margin-top: -110rpx">
      <!-- Order Info Card -->
      <view class="bg-fff round-20 p-30 mb-20" v-if="detail.order_info">
        <template v-if="detail.order_type === 'accompany'">
          <view class="text-28 color-333 font-bold mb-20" v-if="saleParticipants.length > 1">陪玩信息（{{
            saleParticipants.length }}人）</view>
          <view class="flex gap-20 px-20 py-30 bg-page round-20" v-for="(ele, pIndex) in saleParticipants"
            :key="ele.id || ele.accompany_user_id || pIndex" :class="{ 'mt-20': pIndex > 0 }">
            <custom-avatar :src="ele.accompany_avatar" size="100"></custom-avatar>
            <view class="flex-1 w-0 flex-col justify-between">
              <view class="flex items-center justify-between gap-20">
                <text class="text-30 color-333 font-bold flex-1 up-line-1">{{ ele.accompany_nickname || "未知" }}</text>
                <text class="text-28 color-333 font-bold">{{ ele.unit_price }}*{{ ele.duration }}{{ ele.price_unit ==
                  "hour" ? "小时" : "局" }}</text>
              </view>
              <view class="flex items-center justify-between gap-20 mt-16">
                <text class="text-28 color-999">{{ saleGameName }}</text>
                <text class="text-28 font-bold color-red">
                  {{ ele.total_amount ?? ele.pay_amount }} 钻石
                </text>
              </view>
            </view>
          </view>
        </template>
        <template v-else>
          <view class="flex justify-between gap-20 py-20">
            <text class="text-28 color-333">
              {{ detail.order_info?.game_name }}
              {{ detail.order_info?.unit_price }} 钻石
              /{{ detail.order_info?.price_unit == "hour" ? "小时" : "局" }}*{{ detail.order_info?.duration }}
            </text>
            <text class="text-28 color-333">
              {{ detail.order_info?.total_amount }} 钻石
            </text>
          </view>
          <view class="flex justify-between gap-20 py-20 border-t">
            <text class="text-28 color-333">玩法名称</text>
            <text class="text-28 color-333">{{ detail.order_info?.zone_title || "未知" }}</text>
          </view>
        </template>
      </view>

      <!-- Order Details Card -->
      <view class="bg-fff round-20 p-30 mb-20 flex-col" v-if="detail.order_info">
        <view class="flex justify-between gap-20 py-20">
          <text class="text-28 color-333">订单编号</text>
          <view class="flex items-center gap-10">
            <text class="text-28 color-333">{{ detail.order_no }}</text>
            <text class="text-24 color-blue" @click="copyText(detail.order_no)">复制</text>
          </view>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t">
          <text class="text-28 color-333">应支付金额</text>
          <text class="text-28 color-333">
            {{ detail.order_info.total_amount }} 钻石
          </text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t" v-if="Number(detail.order_info.coupon_amount)">
          <text class="text-28 color-333">优惠券</text>
          <text class="text-28 color-333">
            {{ detail.order_info.coupon_amount }} 钻石
          </text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t">
          <text class="text-28 color-333">实支付金额</text>
          <text class="text-28 color-333">
            {{ detail.order_info.pay_amount }} 钻石
          </text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t">
          <text class="text-28 color-333">服务时长</text>
          <text class="text-28 color-333">{{ time_format(detail.order_info.create_time, "yyyy-mm-dd hh:MM:ss") }}</text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t" v-if="detail.order_info.pay_time">
          <text class="text-28 color-333">付款时间</text>
          <text class="text-28 color-333">{{ time_format(detail.order_info.pay_time, "yyyy-mm-dd hh:MM:ss") }}</text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t" v-if="detail.order_info.accept_time">
          <text class="text-28 color-333">接单时间</text>
          <text class="text-28 color-333">{{ time_format(detail.order_info.accept_time, "yyyy-mm-dd hh:MM:ss") }}</text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t" v-if="detail.order_info.finish_time">
          <text class="text-28 color-333">完成时间</text>
          <text class="text-28 color-333">{{ time_format(detail.order_info.finish_time, "yyyy-mm-dd hh:MM:ss") }}</text>
        </view>
      </view>

      <!-- Appeal Info Card -->
      <view class="bg-fff round-20 p-30 mb-20">
        <view class="mb-30">
          <text class="text-28 color-333 mb-20 block">申诉原因</text>
          <view class="bg-page px-30 py-16 round-full inline-block">
            <text class="text-28 color-333">{{ detail.reason }}</text>
          </view>
        </view>

        <view class="mb-30">
          <text class="text-28 color-333 mb-20 block">补充说明</text>
          <view class="bg-page p-20 round-20">
            <text class="text-28 color-333">{{ detail.description || "无补充说明" }}</text>
          </view>
        </view>

        <view v-if="detail.images && detail.images.length">
          <text class="text-28 color-333 mb-20 block">上传图片</text>
          <view class="flex flex-wrap gap-20">
            <up-album :urls="detail.images" keyName="url" multipleSize="200rpx"></up-album>
          </view>
        </view>
      </view>

      <!-- Processing Details Card -->
      <view class="bg-fff round-20 p-30 mb-20 flex-col">
        <text class="text-28 color-333 mb-20">处理详情</text>
        <view class="flex justify-between gap-20 py-20">
          <text class="text-28 color-333">订单实付</text>
          <text class="text-28 color-333">
            {{ detail.pay_amount }} 钻石
          </text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t">
          <text class="text-28 color-333">服务扣除</text>
          <text class="text-28 color-333">
            {{ detail.service_deduct_amount || 0 }} 钻石
          </text>
        </view>
        <view v-if="detail.process_remark" class="flex justify-between gap-20 py-20 border-t">
          <text class="text-28 color-333">处理情况备注</text>
          <text class="text-28 color-333">{{ detail.process_remark }}</text>
        </view>
        <view class="flex justify-between gap-20 py-20 border-t">
          <text class="text-28 color-333">退回金额</text>
          <text class="text-28 color-333">
            {{ detail.refund_amount || 0 }} 钻石
          </text>
        </view>
      </view>
    </view>
  </scroll-view>

  <!-- Bottom Action -->
  <view class="bg-fff">
    <view class="px-30 py-20 flex justify-end">
      <template v-if="detail.handler_type == 'club' && detail.status !== 'cancelled'">
        <view class="mr-20">
          <custom-button text="售后上诉" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
            @click.stop="goAppeal"></custom-button>
        </view>
      </template>
      <template v-if="detail.status == 'processing'">
        <view>
          <custom-button text="取消售后" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
            @click.stop="handleCancel"></custom-button>
        </view>
      </template>
      <template v-if="detail.status == 'processed' || detail.status == 'cancelled'">
        <view>
          <custom-button text="删除订单" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
            @click="handleDelete"></custom-button>
        </view>
      </template>
    </view>
    <up-safe-bottom></up-safe-bottom>
  </view>
  <custom-modal v-model:show="showModal" :title="modalTitle" :content="modalContent" @confirm="onModalConfirm"
    @cancel="showModal = false"></custom-modal>
</view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onLoad, onShow } from "@dcloudio/uni-app";
import { toast, copyText } from "@/utils/common";
import { time_format } from "@/utils/mixins.js";
import { useOrderStore } from "@/store/order";
import { getAccompanyParticipants, getOrderGameName } from "@/utils/orderParticipants.js";

const orderStore = useOrderStore();
const detail = ref({});

const saleParticipants = computed(() => getAccompanyParticipants(detail.value));
const saleGameName = computed(() => getOrderGameName(detail.value));
const params = ref({});

const showModal = ref(false);
const modalTitle = ref("提示");
const modalContent = ref("");
const currentAction = ref("");

onLoad((options) => {
  if (options) {
    params.value = options;
    getDetail();
  }
});

onShow(() => {
  if (orderStore.updatedOrder && orderStore.updatedOrder.orderType === "after_sale" && detail.value && orderStore.updatedOrder.id == detail.value.id) {
    const updated = orderStore.updatedOrder;
    Object.assign(detail.value, updated);
  }
});

const getDetail = async () => {
  try {
    const res = await uni.$api.getMyAfterSaleDetail({
      after_sale_id: decodeURIComponent(params.value.after_sale_id),
      user_type: "user",
    });
    detail.value = res.data.after_sale || {}; // Ensure object
    // If images are missing, default to empty array
    if (detail.value.images) {
      detail.value.images = detail.value.images.map((item) => {
        return { url: `${uni.$imageURL}${item.image_url}` };
      });
    } else {
      detail.value.images = [];
    }
  } catch (e) {
    console.error(e);
  }
};
const getStatusIcon = (status) => {
  const map = {
    processing: `${uni.$imageURL}/app-static/order/processing.png`,
    processed: `${uni.$imageURL}/app-static/order/completed.png`,
    cancelled: `${uni.$imageURL}/app-static/order/completed.png`,
  };
  return map[status];
};
const getStatusText = (status) => {
  const map = {
    processing: "处理中",
    processed: "已处理",
    cancelled: "已取消",
  };
  return map[status] || status;
};
const handleCancel = async () => {
  currentAction.value = "cancel";
  modalTitle.value = "取消售后";
  modalContent.value = "确定要取消售后吗？";
  showModal.value = true;
};

const goAppeal = () => {
  if (!detail.value?.id) return;
  uni.navigateTo({
    url: `/pages/order/user/after-sale-appeal`,
    params: {
      after_sale_id: detail.value.id,
      process_remark: detail.value.process_remark || "",
    },
  });
};

const handleDelete = async () => {
  currentAction.value = "delete";
  modalTitle.value = "删除订单";
  modalContent.value = "确定要删除该记录吗？";
  showModal.value = true;
};

const onModalConfirm = async () => {
  try {
    if (currentAction.value === "cancel") {
      await uni.$api.cancelAfterSale({ after_sale_id: detail.value.id });
      toast("售后已取消");
      detail.value.status = "cancelled";
      orderStore.setUpdatedOrder({ id: detail.value.id, status: "cancelled" }, "after_sale");
    } else if (currentAction.value === "delete") {
      await uni.$api.deleteAfterSale({ after_sale_id: detail.value.id });
      toast("售后已删除");
      orderStore.setUpdatedOrder({ id: detail.value.id, _delete: true }, "after_sale");
      setTimeout(() => {
        uni.navigateBack();
      }, 1000);
    }
    showModal.value = false;
  } catch (e) {
    console.error(e);
  }
};
</script>

<style lang="scss" scoped>
.bg-primary {
  background-color: #59a3ff;
}

.color-fff {
  color: #ffffff;
}
</style>
