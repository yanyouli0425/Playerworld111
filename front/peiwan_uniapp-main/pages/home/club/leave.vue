<template>
  <view class="h-full bg-fff flex-col">
    <custom-navbar title="申请退出" />
    <view class="flex-1 p-30">
      <view class="text-32 font-bold color-333 mb-30">退出原因</view>
      <view class="bg-page round-20 mb-60">
        <u-textarea v-model="form.leave_reason" placeholder="请输入退出原因" count border="none" height="300" maxlength="200" :custom-style="customInputStyle"></u-textarea>
      </view>

      <custom-button text="提交申请" @click="handleSubmit" :loading="submitting"></custom-button>
    </view>
  </view>
</template>

<script setup>
import { ref } from "vue";
import { toast } from "@/utils/common";

const form = ref({
  leave_reason: "",
});
const submitting = ref(false);

const handleSubmit = () => {
  if (!form.value.leave_reason) {
    toast("请输入退出原因");
    return;
  }

  submitting.value = true;
  uni.$api
    .leaveAccompanyClub({
      leave_reason: form.value.leave_reason,
    })
    .then(() => {
      uni.navigateBack();
    })
    .finally(() => {
      submitting.value = false;
    });
};
</script>

<style lang="scss" scoped></style>
