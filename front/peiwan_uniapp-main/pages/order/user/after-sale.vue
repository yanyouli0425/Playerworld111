<template>
  <view class="h-full bg-page flex-col">
    <custom-navbar title="投诉售后" bg-color="#ffffff"></custom-navbar>
    <view class="flex-1 h-0 overflow-y-auto">
      <view class="p-30">
        <view class="bg-fff round-20 p-30">
          <!-- Order No -->
          <view class="mb-40">
            <text class="text-30 color-333 font-bold mb-20 block">订单号</text>
            <view class="bg-page p-24 round-10">
              <text class="text-28 color-333">{{ params.order_no }}</text>
            </view>
          </view>

          <!-- Reason -->
          <view class="mb-40">
            <text class="text-30 color-333 font-bold mb-20 block">申诉原因</text>
            <view class="flex flex-wrap gap-20">
              <view
                v-for="(item, index) in reasonList"
                :key="index"
                class="px-30 py-16 round-30 bg-page text-26 color-333"
                :class="{ 'bg-primary color-fff': form.reason === item.name }"
                @click="form.reason = item.name">
                {{ item.name }}
              </view>
            </view>
          </view>

          <!-- Description -->
          <view class="mb-40">
            <text class="text-30 color-333 font-bold mb-20 block">补充说明</text>
            <up-textarea
              v-model="form.description"
              placeholder="请补充说明（选填）"
              count
              maxlength="200"
              height="200rpx"
              border="none"
              :customStyle="{ backgroundColor: '#F7F8FA', padding: '20rpx', borderRadius: '16rpx' }"></up-textarea>
          </view>

          <!-- Images -->
          <view class="mb-20">
            <view class="mb-20 flex items-center gap-10">
              <text class="text-30 color-333 font-bold">上传图片</text>
              <text class="text-26 color-999">（选填最多上传3张）</text>
            </view>
            <custom-upload v-model="form.images" :limit="3" ref="customUploadRef" width="160rpx" height="160rpx"></custom-upload>
          </view>
        </view>
      </view>
    </view>

    <!-- Submit Button -->
    <view class="bg-page p-30 safe-area-bottom">
      <custom-button text="立即投诉" @click="submit" :loading="loading" shape="circle" height="88rpx" fontSize="32rpx"></custom-button>
    </view>
  </view>
</template>

<script setup>
import { ref, reactive } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";
import { useOrderStore } from "@/store/order";

const orderStore = useOrderStore();

const params = ref({
  order_id: "",
  order_no: "",
});

const form = ref({
  reason: "",
  description: "",
  images: [],
});
const customUploadRef = ref(null);
const loading = ref(false);

const reasonList = [{ name: "技术不符" }, { name: "态度恶劣" }, { name: "其他" }];

onLoad((options) => {
  if (options.params) {
    try {
      const data = JSON.parse(decodeURIComponent(options.params));
      params.value = { ...params.value, ...data };
    } catch (e) {
      console.error(e);
    }
  } else if (options.order_id) {
    // Fallback for direct params
    params.value.order_id = options.order_id;
    params.value.order_no = options.order_no;
  }
});

const submit = async () => {
  if (!form.value.reason) {
    toast("请选择申诉原因");
    return;
  }
  const uploadStatus = customUploadRef.value.validate();
  if (!uploadStatus) return;
  try {
    loading.value = true;
    await uni.$api.applyAfterSale({
      order_id: params.value.order_id,
      applicant_type: "user",
      reason: form.value.reason,
      description: form.value.description,
      images: form.value.images,
    });
    orderStore.setUpdatedOrder(
      {
        order_id: params.value.order_id,
        // You might want to update status here if known, e.g. order_status: 'after_sale_processing'
      },
      "user_order",
    );
    toast("投诉提交成功");
    setTimeout(() => {
      uni.navigateBack();
    }, 1500);
  } catch (e) {
    console.error(e);
  } finally {
    loading.value = false;
  }
};
</script>

<style lang="scss" scoped>
.bg-primary {
  background-color: #59a3ff !important;
}
.color-fff {
  color: #fff !important;
}
</style>
