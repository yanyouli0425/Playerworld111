<template>
  <view class="h-full flex-col bg-page">
    <custom-navbar :title="navTitle" />
    <view class="flex-1 h-0">
      <scroll-view scroll-y class="h-full">
        <view class="p-30">
          <view v-if="loading" class="bg-fff round-20 py-80 flex items-center justify-center" style="box-shadow: 0 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)">
            <up-loading-icon mode="circle" text="加载中" />
          </view>

          <up-empty v-else-if="!qaList.length" mode="data" text="暂无常见问题" />

          <view v-else class="bg-fff round-20 overflow-hidden" style="box-shadow: 0 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)">
            <up-collapse v-model="qaActiveName" accordion :border="false">
              <up-collapse-item v-for="(item, index) in qaList" :key="String(item.id ?? index)" :name="String(item.id ?? index)" :title="`问题${index + 1}：${item.question}`">
                <view class="text-26 color-666 qa-answer">回答：{{ item.answer }}</view>
              </up-collapse-item>
            </up-collapse>
          </view>
        </view>
        <view class="h-30"></view>
      </scroll-view>
    </view>

    <view class="w-full bg-fff border-t">
      <view class="px-30 py-20">
        <custom-button text="联系客服" @click="toChat"></custom-button>
      </view>
      <up-safe-bottom></up-safe-bottom>
    </view>
  </view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { normalizeQaCardList } from "@/utils/clubQa.js";

const merchantId = ref("");
const clubName = ref("");
const qaList = ref([]);
const loading = ref(false);
const qaActiveName = ref("");

const navTitle = computed(() => {
  const name = clubName.value?.trim();
  return name ? `${name} · 常见问题` : "常见问题";
});

onLoad((options) => {
  merchantId.value = options.merchant_id || options.id || "";
  clubName.value = options.club_name || "";
  if (merchantId.value) {
    fetchQaList();
  }
});

const fetchQaList = async () => {
  loading.value = true;
  try {
    const res = await uni.$api.getClubQaCardList({ merchant_id: merchantId.value });
    if (res?.code === 1) {
      qaList.value = normalizeQaCardList(res.data);
      qaActiveName.value = qaList.value.length ? String(qaList.value[0].id ?? 0) : "";
    } else {
      qaList.value = [];
      qaActiveName.value = "";
    }
  } catch {
    qaList.value = [];
    qaActiveName.value = "";
  } finally {
    loading.value = false;
  }
};

const toChat = () => {
  if (!merchantId.value) return;
  uni.navigateTo({
    url: `/pages/message/privateChat`,
    params: {
      to: merchantId.value,
      type: "cs",
    },
  });
};
</script>

<style lang="scss" scoped>
.qa-answer {
  line-height: 44rpx;
  white-space: pre-wrap;
  word-break: break-all;
}
</style>
