<template>
  <view class="h-full bg-fff flex-col">
    <!-- 自定义导航栏 -->
    <up-status-bar></up-status-bar>
    <view class="flex items-center justify-between px-20 bg-fff" style="height: 88rpx">
      <view class="flex items-center gap-20">
        <up-icon name="arrow-left" color="#333" size="34rpx" @click="goBack"></up-icon>
        <view class="flex items-center gap-10" @click="navToUserHome(postInfo?.user?.user_id)">
          <custom-avatar :src="postInfo?.user?.avatar" size="72"></custom-avatar>
          <text class="text-24 color-333">{{ postInfo?.user?.nickname }}</text>
        </view>
      </view>
      <view class="flex items-center gap-20">
        <custom-button v-if="!isMe" :text="isFollowed ? '已关注' : '关注'" :color="isFollowed
            ? '#f7f8fa'
            : 'linear-gradient( 0deg, #92C3FF 0%,#59A3FF 100%)'
          " :fontColor="isFollowed ? '#333' : '#fff'" size="22rpx" width="160rpx" height="60rpx"
          @click="toggleFollow"></custom-button>
        <custom-button v-else text="删除动态" color="#f7f8fa" fontColor="#333" size="22rpx" width="160rpx" height="60rpx"
          @click="handleDelete"></custom-button>
        <image :src="`${uni.$imageURL}/app-static/common/share.png`" mode="widthFix" class="size-40"
          @click="handleShare" />
      </view>
    </view>
    <custom-login-modal />
    <view v-if="isNotFound" class="flex-1 flex-col items-center justify-center p-30" style="margin-top: 300rpx">
      <up-empty mode="data" :text="notFoundText">
        <view class="mt-30">
          <custom-button text="返回" width="240rpx" height="76rpx" @click="goBack"></custom-button>
        </view>
      </up-empty>
    </view>
    <template v-else>
      <view class="flex-1 h-0 relative bg-page">
        <z-paging ref="paging" v-model="commentList" @query="queryList" :fixed="false" class="flex-1 z-4" :auto="false"
          :refresher-enabled="false" @scroll="onPagingScroll">
          <view class="post-swiper-wrap z-2" :style="{ height: swiperHeight }">
            <video v-if="isVideoPost(postInfo)" :src="postVideoUrl" :poster="postVideoCoverUrl" controls
              object-fit="contain" class="w-full h-full bg-black" :style="{ height: swiperHeight }"></video>
            <up-swiper v-else :list="postInfo.images" keyName="url" imgMode="aspectFit" :height="swiperHeight" radius="0"
              indicator indicatorMode="dot" @click="previewImage"></up-swiper>
          </view>
          <view class="w-full">
            <view class="px-30 py-40 relative z-4 bg-fff round-30" style="margin-top: -40rpx">
              <text class="text-28 font-bold color-333 block mb-20">{{
                postInfo.title
              }}</text>
              <text class="text-24 color-666 block mb-30" style="line-height: 40rpx">{{ postInfo.content }}</text>
              <view class="flex flex-wrap gap-20 mb-30" v-if="postInfo?.tags?.length > 0">
                <view v-for="(tag, index) in postInfo.tags" :key="index" class="bg-page px-20 py-10 round-full"
                  @click="goTagPosts(tag)">
                  <text class="text-24 color-333">#{{ tag.name }}</text>
                </view>
              </view>
              <view class="flex items-center justify-between">
                <text class="text-24 color-999">{{ postInfo.time || "" }}</text>
                <view class="flex items-center gap-30">
                  <view class="flex items-center gap-4" @click="handleBlock">
                    <up-icon name="thumb-down-fill" size="30rpx" color="#666"></up-icon>
                    <text class="text-24 color-666">屏蔽</text>
                  </view>
                  <view class="flex items-center gap-4" @click="handleReport">
                    <up-icon name="warning-fill" size="30rpx" color="#ea0018"></up-icon>
                    <text class="text-24 color-red">举报</text>
                  </view>
                </view>
              </view>
            </view>

            <view class="px-30 mt-30 bg-fff pb-50" style="border-radius: 30rpx 30rpx 0 0">
              <view class="flex items-center justify-between py-30 border-b" @click="viewAllComments">
                <text class="text-28 font-bold color-333">评论（{{ commentCount }}）</text>
                <up-icon name="arrow-right" color="#999" size="28rpx"></up-icon>
              </view>

              <view class="flex-col">
                <view v-for="(comment, index) in commentList" :key="comment.id || index" class="flex-col gap-30 py-30"
                  :class="{ 'border-t': index > 0 }">
                  <view class="flex gap-20">
                    <view @click="navToUserHome(comment.user_id)">
                      <custom-avatar :src="comment.user_avatar" size="76"></custom-avatar>
                    </view>
                    <view class="flex-1 w-0">
                      <view class="flex items-center gap-20 mb-10">
                        <text class="text-32 font-bold color-333 up-line-1"
                          @click.stop="navToUserHome(comment.user_id)">{{ comment.user_nickname }}</text>
                        <text class="text-28 color-999" style="white-space: nowrap">{{
                          time_format(comment.create_time, "yyyy-mm-dd hh:MM")
                        }}</text>
                      </view>
                      <text class="text-28 color-666" style="line-height: 34rpx">{{ comment.content }}</text>
                      <view class="flex items-center gap-20 mt-10">
                        <text class="text-24 color-999" @click="showReplyInput(comment)">回复</text>
                      </view>
                    </view>
                  </view>

                  <view v-if="comment.replies && comment.replies.length > 0" class="ml-80 flex-col gap-20">
                    <view v-for="(reply, replyIndex) in comment.replies" :key="reply.id || replyIndex"
                      class="flex gap-20 py-30">
                      <view @click.stop="navToUserHome(reply.user_id)">
                        <custom-avatar :src="reply.user_avatar" size="76"></custom-avatar>
                      </view>
                      <view class="flex-1 w-0">
                        <view class="flex items-center gap-10 mb-10">
                          <text class="text-32 font-bold color-333 up-line-1"
                            @click.stop="navToUserHome(reply.user_id)">{{ reply.user_nickname }}</text>
                          <text class="text-28 color-999" style="white-space: nowrap">{{
                            time_format(reply.create_time, "yyyy-mm-dd hh:MM")
                          }}</text>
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
            </view>
          </view>
        </z-paging>
      </view>

      <view class="bg-fff" style="
          border-radius: 40rpx 40rpx 0 0;
          box-shadow: 0 -2rpx 20rpx 0rpx rgba(0, 0, 0, 0.05);
        ">
        <view class="px-30 py-20 flex items-center gap-20">
          <view class="flex-1">
            <up-input v-model="commentInput" :placeholder="currentReplyComment
                ? `回复 ${currentReplyComment.user_nickname}:`
                : '说点什么吧'
              " :custom-style="{ ...customInputStyle, borderRadius: '20rpx' }" border="none" @confirm="submitComment"
              :focus="inputFocus" @blur="inputFocus = false"></up-input>
          </view>
          <view class="flex items-center gap-20">
            <view class="flex items-center gap-10" @click="toggleLike">
              <image :src="`${uni.$imageURL}/app-static/common/like_y.png`" v-if="isLiked" class="size-64"
                mode="widthFix">
              </image>
              <image :src="`${uni.$imageURL}/app-static/common/like.png`" v-else class="size-64" mode="widthFix">
              </image>
              <text class="text-28 color-666">{{ likeCount }}</text>
            </view>
            <view class="flex items-center gap-10" @click="toggleCollect">
              <image :src="`${uni.$imageURL}/app-static/common/collect_y.png`" v-if="isCollected" class="size-64"
                mode="widthFix"></image>
              <image :src="`${uni.$imageURL}/app-static/common/collect.png`" v-else class="size-64" mode="widthFix">
              </image>
              <text class="text-28 color-666">{{ collectCount }}</text>
            </view>
          </view>
        </view>
        <up-safe-bottom />
      </view>
      <custom-modal v-model:show="showCancelLikeModal" content="确认取消点赞吗？" @confirm="confirmCancelLike"></custom-modal>
      <custom-modal v-model:show="showCancelCollectModal" content="确认取消收藏吗？"
        @confirm="confirmCancelCollect"></custom-modal>
      <custom-modal v-model:show="showCancelFollowModal" content="确定不再关注TA了吗？"
        @confirm="confirmCancelFollow"></custom-modal>
      <custom-modal v-model:show="showDeleteModal" content="确认删除该动态吗？" @confirm="confirmDelete"></custom-modal>
      <custom-modal v-model:show="showBlockModal" content="确认不感兴趣吗？" @confirm="confirmBlock"></custom-modal>
      <view>
        <up-popup v-model:show="shareShow" mode="bottom" round="30rpx">
          <view class="p-50 flex-row items-center">
            <view class="flex-col items-center flex-1" @click="shareClick('WXSceneSession')">
              <image :src="`${uni.$imageURL}/app-static/common/wechat.png`" class="size-88" mode="widthFix" />
              <text class="text-28 color-333 pt-20">分享给朋友</text>
            </view>
            <view class="flex-col items-center flex-1" @click="shareClick('WXSceneTimeline')">
              <image :src="`${uni.$imageURL}/app-static/common/wechat.png`" class="size-88" mode="widthFix" />
              <text class="text-28 color-333 pt-20">分享到朋友圈</text>
            </view>
          </view>
        </up-popup>
      </view>
    </template>
  </view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onLoad, onShow } from "@dcloudio/uni-app";
import { toast, isVideoPost } from "@/utils/common";
import { time_format } from "@/utils/mixins.js";
import { useUserStore } from "@/store/user";
import { usePostStore } from "@/store/post";
import { shareLandingUrl } from "@/config";

const userStore = useUserStore();
const postStore = usePostStore();
// 帖子信息
const postInfo = ref({ images: [] });
const isNotFound = ref(false);
const notFoundText = ref("帖子不存在或已删除");

const isMe = computed(() => {
  return postInfo.value.user_id === userStore.userinfo.id;
});

const showDeleteModal = ref(false);

// 是否关注
const isFollowed = ref(false);
const showCancelFollowModal = ref(false);

// 是否点赞
const isLiked = ref(false);
const likeCount = ref(0);

// 是否收藏
const isCollected = ref(false);
const collectCount = ref(0);

const showCancelLikeModal = ref(false);
const showCancelCollectModal = ref(false);
const showBlockModal = ref(false);
const shareShow = ref(false);

const paging = ref(null);
const commentList = ref([]);
const commentCount = ref(0);

const pagingScrollTop = ref(0);
const windowHeightPx = ref(0);
const swiperHeight = computed(() => {
  const wh = Number(windowHeightPx.value) || 0;
  if (!wh) return "70vh";

  const maxPx = wh * 0.7;
  const minPx = wh * 0.3;
  const shrinkRange = Math.max(200, wh * 0.35);

  const s = Math.min(
    Math.max(Number(pagingScrollTop.value) || 0, 0),
    shrinkRange,
  );
  const t = shrinkRange ? s / shrinkRange : 0;
  const h = maxPx - t * (maxPx - minPx);
  return `${Math.round(h)}px`;
});

const postVideoUrl = computed(() => {
  const video = postInfo.value?.video || "";
  if (!video) return "";
  return /^https?:\/\//.test(video) ? video : `${uni.$imageURL}${video}`;
});

const postVideoCoverUrl = computed(() => {
  const cover = postInfo.value?.video_cover || postInfo.value?.images?.[0]?.url || "";
  if (!cover) return "";
  if (/^https?:\/\//.test(cover)) return cover;
  if (cover.startsWith(uni.$imageURL)) return cover;
  return `${uni.$imageURL}${cover}`;
});

const onPagingScroll = (e) => {
  const scrollTop = e?.detail?.scrollTop;
  pagingScrollTop.value =
    typeof scrollTop === "number" ? scrollTop : Number(scrollTop) || 0;
};

const previewImage = (index) => {
  const urls = (postInfo.value?.images || [])
    .map((it) => it?.url)
    .filter(Boolean);

  if (!urls.length) return;
  const i = Math.min(Math.max(Number(index) || 0, 0), urls.length - 1);
  uni.previewImage({
    current: urls[i],
    urls,
  });
};

// 评论输入
const commentInput = ref("");
// 当前回复的评论
const currentReplyComment = ref(null);

const inputFocus = ref(false);

const queryList = (pageNo, pageSize) => {
  if (isNotFound.value) {
    paging.value.complete([]);
    return;
  }
  if (!postInfo.value.id && !uni.getStorageSync("temp_post_id")) {
    // 如果没有ID，先不加载，或者传递空
    paging.value.complete([]);
    return;
  }

  const id = postInfo.value.id || uni.getStorageSync("temp_post_id");

  uni.$api
    .getCommentList({
      post_id: id,
      page: pageNo,
      limit: pageSize,
    })
    .then((res) => {
      // 更新评论总数
      if (res.data && res.data.total !== undefined) {
        commentCount.value = res.data.total;
        // 更新 Store 中的评论数
        if (id) {
          postStore.updatePostStatus(id, { comment_count: commentCount.value });
        }
      }

      // 假设接口返回 { list: [], total: 0 } 或直接 []
      // 根据常规 API 结构，res.data 可能是数组或对象
      const list = Array.isArray(res.data) ? res.data : res.data.list || [];

      // 处理评论数据格式，适配 UI
      paging.value.complete(list);
    })
    .catch(() => {
      paging.value.complete(false);
    });
};

const loadPostDetail = async (id) => {
  // 保存 ID 方便 queryList 使用 (如果 loadPostDetail 异步较慢)
  uni.setStorageSync("temp_post_id", id);
  try {
    const res = await uni.$api.getPostDetail({ id });
    const data = res?.data || {};
    if (res?.code !== undefined && res?.code !== 1) {
      isNotFound.value = true;
      notFoundText.value = res?.msg || "帖子不存在或已删除";
      postInfo.value = { images: [] };
      return;
    }
    if (!data || !data.id) {
      isNotFound.value = true;
      notFoundText.value = "帖子不存在或已删除";
      postInfo.value = { images: [] };
      return;
    }
    const images = (data.images || []).map((item) => ({
      url: uni.$imageURL + item,
    }));
    if (data.media_type === "video" && data.video_cover && !images.length) {
      images.push({
        url: uni.$imageURL + data.video_cover,
      });
    }
    postInfo.value = {
      ...data,
      images: images,
      time: time_format(data.create_time * 1000, "yyyy-mm-dd hh:MM"),
    };

    isNotFound.value = false;
    likeCount.value = data.like_count || 0;
    collectCount.value = data.collect_count || 0;
    commentCount.value = data.comment_count || 0;
    isLiked.value = !!data.is_liked;
    isCollected.value = !!data.is_collected;
    isFollowed.value = !!data.user?.is_followed;

    postStore.updatePostStatus(id, {
      like_count: likeCount.value,
      collect_count: collectCount.value,
      comment_count: commentCount.value,
      is_liked: isLiked.value,
      is_collected: isCollected.value,
    });

    paging.value?.reload();
  } catch (e) {
    isNotFound.value = true;
    notFoundText.value = "帖子不存在或已删除";
    postInfo.value = { images: [] };
  }
};

// 返回
const goBack = () => {
  const pages = getCurrentPages();
  if (pages.length > 1) {
    uni.navigateBack();
    return;
  }
  uni.switchTab({ url: "/pages/home/index" });
};
// 切换关注
const toggleFollow = () => {
  if (!postInfo.value.user?.user_id) return;
  if (isFollowed.value) {
    showCancelFollowModal.value = true;
    return;
  }
  uni.$api
    .followUser({ followed_user_id: postInfo.value.user.user_id })
    .then((res) => {
      isFollowed.value = true;
      toast("关注成功");
    });
};

const confirmCancelFollow = () => {
  if (!postInfo.value.user?.user_id) {
    showCancelFollowModal.value = false;
    return;
  }
  uni.$api
    .followUser({ followed_user_id: postInfo.value.user.user_id })
    .then((res) => {
      isFollowed.value = false;
      toast("取消关注成功");
    })
    .finally(() => {
      showCancelFollowModal.value = false;
    });
};

// 分享
const handleShare = () => {
  shareShow.value = true;
};

const shareClick = (scene) => {
  const title = postInfo.value.title || "帖子详情";
  const summary = String(postInfo.value.content || "").slice(0, 60);
  const cover = isVideoPost(postInfo.value)
    ? postVideoCoverUrl.value
    : postInfo.value.images?.[0]?.url || "";
  const id = postInfo.value.id || uni.getStorageSync("temp_post_id") || "";
  const href = `${shareLandingUrl}?route=${encodeURIComponent("/pages/home/post-detail")}&id=${encodeURIComponent(id)}`;
  /*#ifdef APP-PLUS*/
  uni.share({
    provider: "weixin",
    scene,
    type: 0,
    title,
    summary,
    imageUrl: cover,
    href,
    success: () => {
      shareShow.value = false;
    },
    fail: () => {
      shareShow.value = false;
    },
  });
  /*#endif*/
};

const handleDelete = () => {
  showDeleteModal.value = true;
};

const confirmDelete = async () => {
  if (!postInfo.value.id) return;
  uni.$api.deleteMyPost({ post_id: postInfo.value.id }).then((res) => {
    if (res.code === 1) {
      toast("删除成功");
      showDeleteModal.value = false;
      // 更新 Store
      postStore.markPostAsDeleted(postInfo.value.id);
      uni.navigateBack();
    }
  });
};

const toggleLike = async () => {
  if (!postInfo.value.id) return;
  if (isLiked.value) {
    showCancelLikeModal.value = true;
    return;
  }
  uni.$api.postLike({ post_id: postInfo.value.id }).then((res) => {
    isLiked.value = true;
    likeCount.value += 1;
    // 更新 Store
    postStore.updatePostStatus(postInfo.value.id, {
      is_liked: isLiked.value,
      like_count: likeCount.value,
    });
  });
};

const confirmCancelLike = () => {
  if (!postInfo.value.id) {
    showCancelLikeModal.value = false;
    return;
  }
  uni.$api
    .postLike({ post_id: postInfo.value.id })
    .then((res) => {
      // res.code === 1 通常表示操作成功
      if (res.code === 1) {
        isLiked.value = false;
        if (likeCount.value > 0) {
          likeCount.value -= 1;
        }
        // 更新 Store
        postStore.updatePostStatus(postInfo.value.id, {
          is_liked: isLiked.value,
          like_count: likeCount.value,
        });
      }
    })
    .finally(() => {
      showCancelLikeModal.value = false;
    });
};

const toggleCollect = async () => {
  if (!postInfo.value.id) return;
  if (isCollected.value) {
    showCancelCollectModal.value = true;
    return;
  }
  try {
    await uni.$api.postCollect({ post_id: postInfo.value.id });
    isCollected.value = true;
    collectCount.value += 1;
    // 更新 Store
    postStore.updatePostStatus(postInfo.value.id, {
      is_collected: isCollected.value,
      collect_count: collectCount.value,
    });
  } catch (e) { }
};

const confirmCancelCollect = async () => {
  if (!postInfo.value.id) {
    showCancelCollectModal.value = false;
    return;
  }
  try {
    await uni.$api.postCollect({ post_id: postInfo.value.id });
    isCollected.value = false;
    if (collectCount.value > 0) {
      collectCount.value -= 1;
    }
    // 更新 Store
    postStore.updatePostStatus(postInfo.value.id, {
      is_collected: isCollected.value,
      collect_count: collectCount.value,
    });
  } finally {
    showCancelCollectModal.value = false;
  }
};
// 不感兴趣
const handleBlock = () => {
  showBlockModal.value = true;
};

const confirmBlock = () => {
  const id = postInfo.value.id || uni.getStorageSync("temp_post_id");
  if (!id) {
    toast("帖子不存在");
    showBlockModal.value = false;
    return;
  }
  uni.$api
    .postBlock({ post_id: id })
    .then((res) => {
      if (res.code === 1) {
        toast("操作成功");
        // 标记帖子为不感兴趣，从列表中移除
        postStore.markPostAsBlocked(id);
        setTimeout(() => {
          uni.navigateBack();
        }, 1500);
      }
    })
    .finally(() => {
      showBlockModal.value = false;
    });
};

// 举报
const handleReport = () => {
  const id = postInfo.value.id || uni.getStorageSync("temp_post_id");
  if (!id) {
    toast("帖子不存在");
    return;
  }
  uni.navigateTo({
    url: "/pages/mine/report/index",
    params: { post_id: id },
  });
};
// 查看所有评论
const viewAllComments = () => {
  const id = postInfo.value.id || uni.getStorageSync("temp_post_id");
  if (!id) {
    toast("帖子不存在");
    return;
  }
  uni.navigateTo({
    url: "/pages/home/post-comments",
    params: { id },
  });
};

// 显示回复输入框
const showReplyInput = (comment) => {
  currentReplyComment.value = comment;
  commentInput.value = "";
  // 聚焦输入框
  inputFocus.value = true;
};

// 取消回复
const cancelReply = () => {
  currentReplyComment.value = null;
  commentInput.value = "";
};

// 提交评论/回复
const submitComment = () => {
  if (!commentInput.value.trim()) {
    toast("请输入评论内容");
    return;
  }

  const pid = currentReplyComment.value ? currentReplyComment.value.id : 0;
  const content = commentInput.value;
  // 优先使用 postInfo.value.id，如果没有则尝试从 storage 获取 (兼容详情加载慢的情况)
  const postId = postInfo.value.id || uni.getStorageSync("temp_post_id");

  if (!postId) {
    toast("帖子不存在");
    return;
  }

  uni.$api
    .postComment({
      post_id: postId,
      content: content,
      pid: pid,
    })
    .then((res) => {
      if (res.code === 1) {
        toast("评论已提交，需管理员审核");
        commentInput.value = "";
        currentReplyComment.value = null;
      }
    });
};
// 跳转到标签动态页
const goTagPosts = (tag) => {
  uni.navigateTo({
    url: "/pages/home/tag-posts",
    params: {
      id: tag.id,
      name: tag.name,
    },
  });
};
// 跳转到用户主页
const navToUserHome = (userId) => {
  uni.navigateTo({
    url: `/pages/mine/user/user-home`,
    params: {
      id: userId,
    },
  });
};
onLoad((options) => {
  const sys = uni.getSystemInfoSync();
  windowHeightPx.value = Number(sys?.windowHeight) || 0;
  if (options.id) {
    loadPostDetail(options.id);
  }
});

onShow(() => {
  const id = postInfo.value.id || uni.getStorageSync("temp_post_id");
  if (!id) return;

  // 检查是否已删除
  if (postStore.deletedPostIds.has(String(id))) {
    isNotFound.value = true;
    notFoundText.value = "帖子不存在或已删除";
    postInfo.value = {};
    return;
  }

  // 从 Store 同步最新状态 (优先展示本地状态，提升体验)
  if (postStore.postStatusMap.has(String(id))) {
    const status = postStore.postStatusMap.get(String(id));
    if (status.is_liked !== undefined) isLiked.value = status.is_liked;
    if (status.like_count !== undefined) likeCount.value = status.like_count;
    if (status.is_collected !== undefined)
      isCollected.value = status.is_collected;
    if (status.collect_count !== undefined)
      collectCount.value = status.collect_count;
    if (status.comment_count !== undefined)
      commentCount.value = status.comment_count;
  }
});
</script>

<style scoped>
.border-t {
  border-top: 1rpx solid #f2f2f2;
}

.post-swiper-wrap {
  width: 100%;
  overflow: hidden;
  transition: height 220ms ease;
}
</style>
