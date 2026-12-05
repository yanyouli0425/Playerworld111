<template>
  <view class="h-full bg-fff flex-col">
    <custom-navbar title="申请入驻" />
    <view class="flex-1 p-30">
      <view class="text-32 font-bold color-333 mb-30">申请备注</view>
      <view class="bg-page round-20 mb-60">
        <up-textarea v-model="form.apply_remark" placeholder="请输入申请备注/自我介绍" count border="none" height="300" maxlength="200" :custom-style="customInputStyle"></up-textarea>
      </view>
      <custom-button text="提交申请" @click="handleSubmit" :loading="submitting"></custom-button>
    </view>
  </view>
</template>

<script setup>
import { ref } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";

const merchantId = ref("");
const form = ref({
  apply_remark: "",
});
const submitting = ref(false);

onLoad((options) => {
  if (options.id) {
    merchantId.value = options.id;
  }
});

const handleSubmit = () => {
  if (!form.value.apply_remark) {
    toast("请输入申请备注");
    return;
  }

  submitting.value = true;
  uni.$api
    .applyAccompanyClub({
      merchant_id: merchantId.value,
      apply_remark: form.value.apply_remark,
    })
    .then(() => {
      // Jump to result page
      uni.redirectTo({
        url: "/pages/mine/certification/result",
        params: {
          details: JSON.stringify({
            status: 0,
            mainTitle: "已提交申请",
            type: "back",
            subText: "返回上一页",
            subTitle: "请耐心等待审核",
          }),
        },
      });
    })
    .finally(() => {
      submitting.value = false;
    });
};
</script>

<style lang="scss" scoped></style>
