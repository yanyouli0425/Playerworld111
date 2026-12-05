<template>
  <view class="h-full bg-page flex-col">
    <!-- 顶部自定义导航栏 -->

    <view class="flex-1 h-0">
      <z-paging ref="paging" v-model="list" @query="queryList" :auto="true">
        <template #top>
          <custom-navbar title="帖子动态"></custom-navbar>
          <view class="bg-fff px-30 py-40 mb-20">
            <text class="text-40 font-bold color-333 block mb-10">#{{ tagName }}</text>
            <text class="text-24 color-999">{{ total }}条动态</text>
          </view>
        </template>

        <view class="">
          <up-waterfall v-model="list" ref="waterfall">
            <template v-slot="{ item }">
              <template v-if="item.type == 'post'">
                <view class="bg-fff round-16 overflow-hidden shadow flex-col mb-20" @click="navToDetail(item)">
                  <image :src="`${uni.$imageURL}${item.images[0]}`" mode="aspectFill" class="w-full bg-fff block" style="height: 340rpx"></image>
                  <view class="p-20">
                    <view class="text-24 color-1c mb-20 up-line-2">{{ item.title }}</view>
                    <view class="flex justify-between items-center">
                      <view class="flex items-center flex-1 overflow-hidden mr-20">
                        <custom-avatar :src="item.user_avatar" size="40"></custom-avatar>
                        <text class="text-24 color-333 up-line-1 ml-10">{{ item.user_nickname }}</text>
                      </view>
                      <view class="flex items-center flex-none" @click.stop="toggleItemLike(item)">
                        <image v-if="item.is_liked" :src="`${uni.$imageURL}/app-static/common/like_y.png`" class="size-32 mr-10"></image>
                        <image v-else :src="`${uni.$imageURL}/app-static/common/like.png`" class="size-32 mr-10"></image>
                        <text class="text-24 color-999">{{ item.like_count }}</text>
                      </view>
                    </view>
                  </view>
                </view>
              </template>
              <template v-else-if="item.type == 'ad'">
                <view class="bg-fff round-16 flex-col overflow-hidden shadow relative mb-20">
                  <view class="text-24 color-fff absolute top-0 right-0 z-10 px-20 py-4" style="background-color: rgba(0, 0, 0, 0.3); border-bottom-left-radius: 20rpx">广告</view>
                  <image :src="`${uni.$imageURL}${item.images[0]}`" mode="aspectFill" class="w-full" style="height: 340rpx"></image>
                  <view class="p-20">
                    <text class="text-24 color-1c up-line-2">{{ item.title }}</text>
                  </view>
                </view>
              </template>
            </template>
          </up-waterfall>
        </view>
      </z-paging>
    </view>
    <custom-post-protocol-modal ref="postProtocolRef" />
  </view>
</template>

<script setup>
import { ref } from "vue";
import { onLoad } from "@dcloudio/uni-app";

const paging = ref(null);
const list = ref([]);
const tagId = ref("");
const tagName = ref("");
const total = ref(0);
const postProtocolRef = ref(null);

onLoad((options) => {
  if (options.id) {
    tagId.value = options.id;
  }
  if (options.name) {
    tagName.value = decodeURIComponent(options.name);
  }

  // 手动触发加载
  if (paging.value) {
    paging.value.reload();
  }
});

const queryList = (pageNo, pageSize) => {
  if (!tagId.value) {
    paging.value.complete([]);
    return;
  }

  uni.$api
    .getPostList({
      tag_id: tagId.value,
      page: pageNo,
      limit: pageSize,
    })
    .then((res) => {
      if (res.data && res.data.total !== undefined) {
        total.value = res.data.total;
      }

      const rawList = Array.isArray(res.data) ? res.data : res.data.list || [];

      paging.value.complete(rawList);
    })
    .catch(() => {
      paging.value.complete(false);
    });
};

const navToDetail = (item) => {
  postProtocolRef.value?.open({
    url: "/pages/home/post-detail",
    params: { id: item.id },
  });
};
</script>

<style lang="scss" scoped></style>
