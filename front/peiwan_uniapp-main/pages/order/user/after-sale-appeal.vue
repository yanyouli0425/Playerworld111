<template>
  <view class="h-full bg-page flex-col">
    <custom-navbar title="售后上诉" bg-color="#ffffff"></custom-navbar>

    <view class="p-30 flex-1 h-0">
      <view class="bg-fff round-20 p-30">
        <view class="text-32 font-bold color-333 mb-20">上诉说明</view>
        <up-textarea
          v-model="processRemark"
          placeholder="请填写上诉说明"
          maxlength="200"
          count
          height="240rpx"
          autoHeight
          border="none"
          :customStyle="textareaStyle"></up-textarea>
      </view>

      <view class="mt-40">
        <custom-button text="提交上诉" :loading="loading" @click="submit"></custom-button>
      </view>
    </view>
    <up-safe-bottom />
  </view>
</template>

<script setup>
import { ref } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";
import { useOrderStore } from "@/store/order";

const orderStore = useOrderStore();
const afterSaleId = ref("");
const processRemark = ref("");
const loading = ref(false);

const textareaStyle = {
  backgroundColor: "#F7F8FA",
  borderRadius: "16rpx",
  padding: "24rpx",
};

onLoad((options) => {
  if (options?.after_sale_id) {
    afterSaleId.value = decodeURIComponent(options.after_sale_id);
  }
  if (options?.process_remark) {
    processRemark.value = decodeURIComponent(options.process_remark);
  }
});

const submit = async () => {
  if (!afterSaleId.value) {
    toast("参数错误");
    return;
  }
  if (!processRemark.value) {
    toast("请填写上诉说明");
    return;
  }
  if (loading.value) return;
  loading.value = true;
  try {
    await uni.$api.appealAfterSale({
      after_sale_id: afterSaleId.value,
      process_remark: processRemark.value,
    });
    toast("上诉提交成功");
    orderStore.setUpdatedOrder(
      {
        id: afterSaleId.value,
        process_remark: processRemark.value,
      },
      "after_sale",
    );
    setTimeout(() => {
      uni.navigateBack();
    }, 800);
  } catch (e) {
    loading.value = false;
  } finally {
    loading.value = false;
  }
};
</script>

<style lang="scss" scoped></style>

