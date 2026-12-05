<template>
  <view class="h-full bg-fff">
    <z-paging ref="paging" v-model="dataList" @query="queryList" :default-page-size="10">
      <template #top>
        <custom-navbar title="全部评价" />
        <view class="bg-fff px-30 py-20" v-if="reviewTags && reviewTags.length">
          <up-scroll-list :indicator="false">
            <view class="flex gap-20">
              <view class="px-30 py-10 round-full text-24 flex-none border" :class="[!tagId ? 'bg-blue color-fff border-blue' : 'bg-fff color-333 border-ccc']" @click="onTagClick({})">全部</view>
              <view
                class="px-30 py-10 round-full text-24 flex-none border"
                :class="[tagId == item.id ? 'bg-blue color-fff border-blue' : 'bg-fff color-333 border-ccc']"
                v-for="(item, index) in reviewTags"
                :key="index"
                @click="onTagClick(item)">
                {{ item.name }} {{ item.count }}
              </view>
            </view>
          </up-scroll-list>
        </view>
      </template>

      <view class="p-30">
        <view v-for="(item, index) in dataList" :key="index" class="border-bottom pb-30 mb-30">
          <view class="flex gap-20">
            <view @click.stop="navToUserHome(item.user_id, item.user_nickname)">
              <custom-avatar :src="item.user_avatar" size="80"></custom-avatar>
            </view>
            <view class="flex-1 w-0 flex-col">
              <view class="flex justify-between items-center mb-10" @click.stop="navToUserHome(item.user_id, item.user_nickname)">
                <view class="text-32 font-bold color-333">{{ item.user_nickname }}</view>
                <view class="text-28 color-999">{{ item.create_time }}</view>
              </view>
              <view class="text-28 color-666 mb-20" v-if="item.tags_text">
                {{ item.tags_text }}
              </view>
              <view class="text-28 color-333">{{ item.content }}</view>
            </view>
          </view>
        </view>
      </view>
    </z-paging>
  </view>
</template>

<script setup>
import { ref } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";

const paging = ref(null);
const dataList = ref([]);
const accompanyUserId = ref("");
const tagId = ref("");
const type = ref("accompany"); // accompany | zone

onLoad((options) => {
  if (options.id) {
    accompanyUserId.value = options.id;
  }
  if (options.tag_id) {
    tagId.value = options.tag_id;
  }
  if (options.type) {
    type.value = decodeURIComponent(options.type);
  }
});
const reviewTags = ref([]);
const onTagClick = (item) => {
  const id = item.id || "";
  if (tagId.value == id) return;
  tagId.value = id;
  paging.value.reload();
};
const queryList = async (pageNo, pageSize) => {
  if (!accompanyUserId.value) {
    paging.value.complete([]);
    return;
  }
  const params = {
    page: pageNo,
    limit: pageSize,
    tag_id: tagId.value,
  };

  if (type.value === "zone") {
    params.zone_id = accompanyUserId.value;
  } else {
    params.accompany_user_id = accompanyUserId.value;
  }

  try {
    const api = type.value === "zone" ? uni.$api.getGameZoneReviews : uni.$api.getReviewList;
    const res = await api(params);
    if (res.code === 1) {
      // 处理头像路径
      const list = (res.data.list || []).map((item) => ({ ...item, tags_text: (item.tags || []).map((t) => t.name).join(" | ") }));
      paging.value.complete(list);
      // 更新标签
      if (res.data.tags && (pageNo === 1 || !reviewTags.value.length)) {
        reviewTags.value = res.data.tags;
      }
    } else {
      paging.value.complete(false);
    }
  } catch (e) {
    paging.value.complete(false);
  }
};
const navToUserHome = (userId, name) => {
  if (name && name.indexOf("匿名用户") !== -1) {
    toast("匿名用户无法查看个人主页");
    return;
  }
  uni.navigateTo({
    url: `/pages/mine/user/user-home`,
    params: {
      id: userId,
    },
  });
};
</script>

<style scoped lang="scss"></style>
