<template>
  <view class="h-full bg-fff flex-col">
    <z-paging ref="paging" v-model="commentList" @query="queryList" :auto="true" :default-page-size="20" :refresher-enabled="false">
      <template #top>
        <custom-navbar title="全部评论" />
      </template>

      <view class="px-30 py-20 bg-fff border-b">
        <text class="text-28 font-bold color-333">评论（{{ commentCount }}）</text>
      </view>

      <view class="px-30 bg-fff">
        <view v-for="(comment, index) in commentList" :key="comment.id || index" class="flex-col gap-30 py-30" :class="{ 'border-t': index > 0 }">
          <view class="flex gap-20">
            <view @tap.stop="navToUserHome(comment.user_id)">
              <custom-avatar :src="comment.user_avatar" size="76"></custom-avatar>
            </view>
            <view class="flex-1 w-0">
              <view class="flex items-center gap-20 mb-10">
                <text class="text-32 font-bold color-333 up-line-1" @click.stop="navToUserHome(comment.user_id)">{{ comment.user_nickname }}</text>
                <text class="text-28 color-999" style="white-space: nowrap">{{ time_format(comment.create_time, "yyyy-mm-dd hh:MM") }}</text>
              </view>
              <text class="text-28 color-666" style="line-height: 34rpx">{{ comment.content }}</text>
              <view class="flex items-center gap-20 mt-10">
                <text class="text-24 color-999" @tap.stop="showReplyInput(comment)">回复</text>
              </view>
            </view>
          </view>

          <view v-if="comment.replies && comment.replies.length > 0" class="ml-80 flex-col">
            <view v-for="(reply, replyIndex) in comment.replies" :key="reply.id || replyIndex" class="flex gap-20 py-30">
              <view @tap.stop="navToUserHome(reply.user_id)">
                <custom-avatar :src="reply.user_avatar" size="76"></custom-avatar>
              </view>
              <view class="flex-1 w-0">
                <view class="flex items-center gap-10 mb-10">
                  <text class="text-32 font-bold color-333 up-line-1" @click.stop="navToUserHome(reply.user_id)">{{ reply.user_nickname }}</text>
                  <text class="text-28 color-999" style="white-space: nowrap">{{ time_format(reply.create_time, "yyyy-mm-dd hh:MM") }}</text>
                </view>
                <text class="text-28 color-666">
                  <text v-if="reply.replyTo" class="color-999 mr-10">回复 {{ reply.replyTo }}:</text>
                  {{ reply.content }}
                </text>
              </view>
            </view>
          </view>
        </view>
      </view>
      <template #bottom>
        <view class="bg-fff" style="border-radius: 40rpx 40rpx 0 0; box-shadow: 0 -2rpx 20rpx 0rpx rgba(0, 0, 0, 0.05)">
          <view class="px-30 py-20 flex items-center gap-20">
            <view class="flex-1">
              <up-input
                v-model="commentInput"
                :placeholder="currentReplyComment ? `回复 ${currentReplyComment.user_nickname}:` : '说点什么吧'"
                :custom-style="{ ...customInputStyle, borderRadius: '20rpx' }"
                border="none"
                @confirm="submitComment"
                :focus="inputFocus"
                @blur="inputFocus = false"></up-input>
            </view>
            <custom-button text="发送" width="140rpx" height="72rpx" size="28" @click="submitComment"></custom-button>
          </view>
        </view>
      </template>
    </z-paging>
  </view>
</template>

<script setup>
import { ref } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";
import { time_format } from "@/utils/mixins.js";

const paging = ref(null);
const postId = ref("");

const commentList = ref([]);
const commentCount = ref(0);

const commentInput = ref("");
const currentReplyComment = ref(null);
const inputFocus = ref(false);

const customInputStyle = {
  backgroundColor: "#f7f8fa",
  padding: "20rpx 24rpx",
};

onLoad((options) => {
  if (options.id) {
    postId.value = options.id;
    uni.setStorageSync("temp_post_id", postId.value);
    paging.value?.reload();
    return;
  }
  const tempId = uni.getStorageSync("temp_post_id");
  if (tempId) {
    postId.value = tempId;
    paging.value?.reload();
    return;
  }
});

const queryList = (pageNo, pageSize) => {
  uni.$api
    .getCommentList({
      post_id: postId.value,
      page: pageNo,
      limit: pageSize,
    })
    .then((res) => {
      if (res?.code !== undefined && res?.code !== 1) {
        paging.value.complete([]);
        return;
      }

      if (res?.data && res.data.total !== undefined) {
        commentCount.value = res.data.total;
      }
      const list = Array.isArray(res?.data) ? res.data : res?.data?.list || [];
      paging.value.complete(list);
    })
    .catch(() => {
      paging.value.complete(false);
    });
};

const showReplyInput = (comment) => {
  currentReplyComment.value = comment;
  commentInput.value = "";
  inputFocus.value = true;
};

const submitComment = () => {
  if (!commentInput.value.trim()) {
    toast("请输入评论内容");
    return;
  }
  if (!postId.value) {
    toast("帖子不存在");
    return;
  }

  const pid = currentReplyComment.value ? currentReplyComment.value.id : 0;
  const content = commentInput.value;
  uni.$api
    .postComment({
      post_id: postId.value,
      content: content,
      pid: pid,
    })
    .then((res) => {
      toast(res.msg || "评论成功");
      commentInput.value = "";
      currentReplyComment.value = null;
      paging.value?.reload();
    });
};

const navToUserHome = (userId) => {
  if (!userId) return;
  uni.navigateTo({
    url: `/pages/mine/user/user-home`,
    params: {
      id: userId,
    },
  });
};

const goBack = () => {
  const pages = getCurrentPages();
  if (pages.length > 1) {
    uni.navigateBack();
    return;
  }
  uni.switchTab({ url: "/pages/home/index" });
};
</script>

<style scoped>
.border-t {
  border-top: 1rpx solid #f2f2f2;
}
.border-b {
  border-bottom: 1rpx solid #f2f2f2;
}
</style>
