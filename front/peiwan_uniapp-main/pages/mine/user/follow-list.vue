<template>
  <view class="bg-fff h-full">
    <z-paging ref="paging" v-model="dataList" @query="queryList" :fixed="true">
      <template #top>
        <custom-navbar>
          <template #title>
            <view>
              <up-tabs :list="tabs" :current="current" @change="onTabChange"
                :activeStyle="{ color: '#333', fontWeight: 'bold' }" :scrollable="false" lineColor="#3c9cff" />
            </view>
          </template>
        </custom-navbar>
      </template>

      <view class="item flex-row justify-between items-center p-30 border-b bg-fff" v-for="(item, index) in dataList"
        :key="item.user_id || item.id || index">
        <view class="left flex-row items-center flex-1 min-w-0" @click="toUserHome(item)">
          <custom-avatar :src="item.avatar" size="96" />
          <view class="ml-20 min-w-0">
            <view class="text-28 color-333 font-bold truncate">{{ item.nickname }}</view>
          </view>
        </view>
        <view class="right flex-none" @click.stop="onFollowAction(item)">
          <view class="text-24 color-fff round-full grid place-items-center"
            :class="isPrimaryFollowAction(item) ? 'bg-blue' : 'bg-blue opacity-80'"
            style="width: 140rpx; height: 60rpx">
            {{ followBtnText(item) }}
          </view>
        </view>
      </view>
    </z-paging>
  </view>
</template>

<script setup>
import { ref } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { getFollowBtnText, isPrimaryFollowAction, isMutualFollowing } from "@/utils/follow";

const paging = ref(null);
const dataList = ref([]);
const current = ref(0);
const userId = ref("");
const tabs = [{ name: "关注" }, { name: "粉丝" }];

const currentTab = () => (current.value === 0 ? "following" : "fans");
const followBtnText = (item) => getFollowBtnText(item, currentTab());

onLoad((options) => {
  if (options.id) userId.value = options.id;
  if (options.type) current.value = parseInt(options.type);
});

const onTabChange = (item) => {
  current.value = item.index;
  paging.value.reload();
};

const queryList = (pageNo, pageSize) => {
  const api = current.value === 0 ? uni.$api.getFollowingList : uni.$api.getFollowerList;
  api({
    page: pageNo,
    limit: pageSize,
    user_id: userId.value,
  })
    .then((res) => {
      const list = res.list || (res.data && res.data.list) || (Array.isArray(res) ? res : []);
      paging.value.complete(list);
    })
    .catch(() => {
      paging.value.complete(false);
    });
};

const removeItemFromList = (item) => {
  const targetId = item.user_id || item.id;
  const index = dataList.value.findIndex((row) => (row.user_id || row.id) === targetId);
  if (index !== -1) dataList.value.splice(index, 1);
};

const doFollow = (item) => {
  uni.$api.followUser({ followed_user_id: item.user_id || item.id }).then((res) => {
    if (res.code === 1) {
      item.is_mutual_following = true;
    }
  });
};

const doUnfollow = (item) => {
  uni.$api.followUser({ followed_user_id: item.user_id || item.id }).then((res) => {
    if (res.code !== 1) return;
    if (current.value === 0) {
      removeItemFromList(item);
      return;
    }
    item.is_mutual_following = false;
  });
};

const onFollowAction = (item) => {
  if (current.value === 0) {
    doUnfollow(item);
    return;
  }
  if (isMutualFollowing(item)) {
    doUnfollow(item);
    return;
  }
  doFollow(item);
};

const toUserHome = (item) => {
  uni.navigateTo({
    url: "/pages/mine/user/user-home",
    params: { id: item.user_id || item.id },
  });
};
</script>
