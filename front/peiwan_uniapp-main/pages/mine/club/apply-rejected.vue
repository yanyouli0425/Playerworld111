<template>
  <view class="h-full bg-page flex-col">
    <custom-navbar title="驳回原因" bg-color="#ffffff"></custom-navbar>

    <view class="p-30 flex-1 h-0">
      <view class="bg-fff round-20 p-30">
        <view class="flex items-center gap-20 mb-30">
          <image v-if="logo" :src="logoUrl" class="size-80 round-20"></image>
          <view class="flex-1 w-0">
            <view class="text-32 font-bold color-333 up-line-1">{{ clubName || "俱乐部" }}</view>
            <view class="text-26 color-999 mt-10">申请已被驳回</view>
          </view>
        </view>

        <view class="bg-page round-20 p-24">
          <view class="text-28 color-333 mb-10">驳回原因</view>
          <view class="text-28 color-666" style="line-height: 44rpx">{{ auditRemark || "-" }}</view>
        </view>

        <view class="mt-40">
          <custom-button text="重新提交" @click="goReapply"></custom-button>
        </view>
      </view>
    </view>
    <up-safe-bottom />
  </view>
</template>

<script setup>
import { computed, ref } from "vue";
import { onLoad } from "@dcloudio/uni-app";

const merchantId = ref("");
const clubName = ref("");
const logo = ref("");
const auditRemark = ref("");

const logoUrl = computed(() => {
  if (!logo.value) return "";
  if (String(logo.value).startsWith("http")) return logo.value;
  return `${uni.$imageURL}${logo.value}`;
});

onLoad((options) => {
  if (options?.merchant_id) merchantId.value = decodeURIComponent(options.merchant_id);
  if (options?.club_name) clubName.value = decodeURIComponent(options.club_name);
  if (options?.logo) logo.value = decodeURIComponent(options.logo);
  if (options?.audit_remark) auditRemark.value = decodeURIComponent(options.audit_remark);
});

const goReapply = () => {
  uni.redirectTo({
    url: "/pages/mine/club/apply",
    params: {
      merchant_id: merchantId.value,
      force: "1",
    },
  });
};
</script>

<style lang="scss" scoped></style>
