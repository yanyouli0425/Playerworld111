<template>
  <view class="h-full bg-page flex-col">
    <custom-navbar title="评价" bg-color="#ffffff"></custom-navbar>
    <view class="p-30 flex-1 h-0 overflow-y-auto">
      <!-- User Info Card -->
      <view class="bg-fff round-20 p-30 mb-20 flex gap-20 items-center">
        <custom-avatar :src="accompanyAvatar" size="100"></custom-avatar>
        <view class="flex-1">
          <view class="flex items-center justify-between">
            <text class="text-32 font-bold color-333">{{ accompanyName }}</text>
            <text class="text-28 color-333">{{ priceInfo }}</text>
          </view>
          <view class="flex items-center justify-between mt-10">
            <text class="text-24 color-999" v-if="gameName">{{ gameName }}</text>
            <text class="text-24 color-999" v-else></text>
            <text class="text-24 color-999">{{ payAmount }}</text>
          </view>
        </view>
      </view>

      <!-- Review Form Card -->
      <view class="bg-fff round-20 p-30">
        <!-- Tags -->
        <view class="mb-40">
          <text class="text-30 color-333 mb-20 block">选择标签(最多3个)</text>
          <view class="flex flex-wrap gap-20">
            <view
              v-for="(tag, index) in tagList"
              :key="index"
              class="px-40 py-16 round-full text-28"
              :class="isSelected(tag.id) ? 'bg-blue color-fff' : 'bg-page color-333'"
              @click="toggleTag(tag.id)"
            >
              {{ tag.name }}
            </view>
          </view>
        </view>

        <!-- Rating -->
        <view class="mb-40 flex items-center gap-20">
          <text class="text-30 color-333">陪玩评分：</text>
          <up-rate v-model="form.rating" :count="5" activeColor="#FF8D28" inactiveColor="#E5E5E5" size="40rpx"></up-rate>
        </view>

        <!-- Content -->
        <view class="mb-40">
          <text class="text-30 color-333 mb-20 block">评价描述</text>
          <up-textarea v-model="form.content" placeholder="请用文字评价一下Ta吧~" height="200" :maxlength="200" border="none" :customStyle="customInputStyle"></up-textarea>
        </view>

        <!-- Anonymous -->
        <view class="flex items-center gap-10" @click="toggleAnonymous">
          <image :src="form.is_anonymous ? `${uni.$imageURL}/app-static/common/check_active.png` : `${uni.$imageURL}/app-static/common/check.png`" class="size-40" mode="widthFix" />
          <text class="text-28 color-666">匿名评价</text>
        </view>
      </view>
    </view>

    <!-- Submit Button -->
    <view class="bg-fff">
      <view class="px-60 py-20">
        <custom-button text="提交" color="#59A3FF" fontColor="#fff" shape="circle" @click="submit"></custom-button>
      </view>
      <up-safe-bottom></up-safe-bottom>
    </view>
  </view>
</template>

<script setup>
import { ref, reactive } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";
import { useOrderStore } from "@/store/order";

const orderStore = useOrderStore();

const orderId = ref(null);
const orderType = ref("");
const accompanyAvatar = ref("");
const accompanyName = ref("");
const gameName = ref("");
const priceInfo = ref("");
const payAmount = ref("");

const tagList = ref([]);
const form = reactive({
  rating: 5,
  content: "",
  tag_ids: [],
  is_anonymous: 0,
});

onLoad((options) => {
  if (options.order_id) {
    orderId.value = decodeURIComponent(options.order_id);
    orderType.value = decodeURIComponent(options.order_type || "accompany");
    accompanyName.value = decodeURIComponent(options.name || "");
    accompanyAvatar.value = decodeURIComponent(options.avatar || "");
    gameName.value = decodeURIComponent(options.gameName || "");
    priceInfo.value = decodeURIComponent(options.price_info || "");
    payAmount.value = decodeURIComponent(options.pay_amount || "");

    getTags();
  }
});

const getTags = async () => {
  const reviewType = orderType.value === "accompany" ? "accompany" : "game_zone";
  const res = await uni.$api.getReviewTags({ review_type: reviewType });
  tagList.value = res.data.list;
};

const isSelected = (id) => {
  return form.tag_ids.includes(id);
};

const toggleTag = (id) => {
  const index = form.tag_ids.indexOf(id);
  if (index > -1) {
    form.tag_ids.splice(index, 1);
  } else {
    if (form.tag_ids.length >= 3) {
      toast("最多选择3个标签");
      return;
    }
    form.tag_ids.push(id);
  }
};

const toggleAnonymous = () => {
  form.is_anonymous = form.is_anonymous === 1 ? 0 : 1;
};

const submit = async () => {
  if (!form.rating) {
    toast("请评分");
    return;
  }
  // Convert images array to strings if necessary, but custom-upload usually returns array of strings or objects.
  // Assuming array of URL strings.

  await uni.$api.submitReview({
    order_id: orderId.value,
    rating: form.rating,
    content: form.content,
    tag_ids: form.tag_ids,
    is_anonymous: form.is_anonymous,
  });

  orderStore.setUpdatedOrder(
    {
      order_id: orderId.value,
      is_reviewed: 1,
    },
    orderType.value === "accompany" ? "user_order" : "user_order", // Review is always from user side for now?
  );

  toast("评价成功");
  setTimeout(() => {
    uni.navigateBack();
  }, 1500);
};
</script>

<style lang="scss" scoped></style>
