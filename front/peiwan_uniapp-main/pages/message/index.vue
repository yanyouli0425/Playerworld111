<template>
<view class="h-full flex-col bg-page">
  <up-status-bar></up-status-bar>
  <custom-login-modal />
  <view class="flex-row items-center px-30 justify-between" style="height: 88rpx">
    <!-- <image :src="`${uni.$imageURL}/app-static/message/message_text.png`" mode="widthFix" style="width: 76rpx; max-height: 60rpx" /> -->
    <text class="text-40 color-333" style="font-family: youshebiaoti; letter-spacing: 4rpx">消息</text>
  </view>
  <view class="flex-1 h-0">
    <scroll-view scroll-y class="h-full">
      <view class="flex-col " style="padding-bottom: 200rpx;">
        <view v-for="item in conversations" :key="item.id"
          class="flex-row items-center gap-20 px-30 py-20 border-b bg-fff" @click="toChat(item)">
          <view class="relative" style="flex: none">
            <template v-if="
              item.userId === 'accept' ||
              item.userId === 'withhold' ||
              (item.type === 'cs' && item.id === 'platform') ||
              item.userId === 'activity' ||
              item.userId === 'message' ||
              item.userId === 'interaction'
            ">
              <image :src="item.data?.avatar" mode="widthFix" class="size-96 rounded-full" />
            </template>
            <template v-else-if="isGroupConversation(item)">
              <custom-group-avatar :members="resolveGroupConversationMembers(item)" :size="96" />
            </template>
            <template v-else>
              <custom-avatar :src="item.data?.avatar" :size="96"></custom-avatar>
            </template>
          </view>
          <view class="flex-1 w-0 flex-col gap-0">
            <view class="w-full flex items-center gap-8">
              <custom-vip-level-badge v-if="shouldShowConversationVip(item)"
                v-bind="getConversationVipBadgeProps(item)" />
              <text class="text-28 font-bold up-line-1 flex-1 w-0">{{ item.data.name }}</text>
              <text class="text-24 color-666 flex-none">{{ formatTime(item?.lastMessage?.timestamp) }}</text>
            </view>
            <view class="flex justify-between items-center">
              <view class="text-24 color-666 up-line-1 mt-10 flex-1 w-0" v-if="item?.lastMessage?.type === 'text'">
                {{ item?.lastMessage?.payload?.text }}
              </view>
              <view class="mt-10 flex-1 w-0" v-else>
                <text class="text-24 color-666" v-if="item?.lastMessage?.type === 'image'">[图片]</text>
                <text class="text-24 color-666" v-else-if="item?.lastMessage?.type === 'terminate'">[提前结束订单]</text>
                <text class="text-24 color-666" v-else-if="item?.lastMessage?.type === 'terminate_result'">
                  {{ item.lastMessage.payload.status === "agreed" ? "[已同意提前结束]" : item.lastMessage.payload.status ===
                    "completed"
                    ? "[已结束订单]" : "[已拒绝提前结束]" }}
                </text>
                <text class="text-24 color-666" v-else-if="item?.lastMessage?.type === 'accept_orders'">
                  {{ item.lastMessage.payload.text }}
                </text>
                <text class="text-24 color-666" v-else-if="item?.lastMessage?.type === 'message_notify'">
                  {{ item.lastMessage.payload?.text || "[订单群聊通知]" }}
                </text>
                <text class="text-24 color-666" v-else-if="item?.lastMessage?.type === 'CS_ACCEPT'">客服已接入会话</text>
                <text class="text-24 color-666"
                  v-else-if="item?.lastMessage?.type === 'CS_TRANSFER'">正在为您快速转接其他客服</text>
                <text class="text-24 color-666" v-else-if="item?.lastMessage?.type === 'CS_END'">客服已结束会话</text>
              </view>
              <up-badge :value="item.unread" :offset="[0, 0]" max="99" v-if="item.unread"></up-badge>
            </view>
          </view>
        </view>
      </view>
    </scroll-view>
  </view>
  <custom-tabbar current="message"></custom-tabbar>
</view>
</template>

<script setup>
import { ref, computed, nextTick, watch } from "vue";
import { onShow, onHide } from "@dcloudio/uni-app";
import { useChatStore } from "@/store/chat";
import { useUserStore } from "@/store/user";
import { formatTimeListstamp } from "@/utils/common.js";
import { isGroupConversation, normalizeGroupChatTitle, resolveGroupConversationMembers } from "@/utils/groupAvatarComposite.js";
import { ensureSubscribeGroupsFromConversations } from "@/utils/goeasyGroup.js";
import { requestNotificationPermission } from "@/utils/permission";
import { pickVipBadgeProps } from "@/components/custom-vip-level-badge/vipLevelBadge.js";
import { useUserVipStore } from "@/store/userVip.js";
import { isPrivateImConversation } from "@/utils/userVipCache.js";

const chatStore = useChatStore();
const userStore = useUserStore();
const userVipStore = useUserVipStore();
const permanents = [
  {
    type: "private",
    data: { name: "接单通知", avatar: `/static/images/accept.png` },
    unread: 0,
    userId: "accept",
  },
  {
    type: "private",
    data: { name: "扣单通知", avatar: `/static/images/withhold.png` },
    unread: 0,
    userId: "withhold",
  },
  {
    type: "cs",
    data: { name: "平台客服", avatar: `/static/images/custom.png` },
    unread: 0,
    id: "platform",
  },
  {
    type: "private",
    data: { name: "消息通知", avatar: `/static/images/message.png` },
    unread: 0,
    userId: "message",
  },
  {
    type: "private",
    data: { name: "活动公告通知", avatar: `/static/images/activity.png` },
    unread: 0,
    userId: "activity",
  },
  {
    type: "private",
    data: { name: "互动通知", avatar: `/static/images/interaction.png` },
    unread: 0,
    userId: "interaction",
  },
];
const conversations = ref([]);
const currentUser = computed(() => userStore.userinfo.id);
uni.loadFontFace({
  family: "youshebiaoti",
  source: `url("${uni.$imageURL}/static/fonts/ttfs/YouSheBiaoTiHei-2.ttf")`,
  success() {
    console.log("success");
  },
  fail(err) {
    console.log("fail", err);
  },
});
watch(currentUser, (newVal, oldVal) => {
  if (newVal !== oldVal) {
    loadConversations(); //加载会话列表
  }
});
onShow(async () => {
  // 按需求：消息页在 iOS 和 Android 进入时都触发推送权限申请
  await requestNotificationPermission({ force: false });
  nextTick(() => {
    uni.$goEasy.im.on(uni.$IM_EVENT.CONVERSATIONS_UPDATED, renderConversations); //监听会话列表变化
    if (!currentUser.value) return;
    loadConversations(); //加载会话列表
  });
});
onHide(() => {
  uni.$goEasy.im.off(uni.$IM_EVENT.CONVERSATIONS_UPDATED, renderConversations); //取消监听会话列表变化
});
const loadConversations = () => {
  uni.$goEasy.im.latestConversations({
    onSuccess: (result) => {
      let content = result.content;
      renderConversations(content);
      void ensureSubscribeGroupsFromConversations(content);
      let unreadTotal = content.unreadTotal;
      chatStore.setTotalUnreadCount(unreadTotal);
    },
    onFailed: (error) => {
      console.log("获取最新会话列表失败, error:", error);
    },
  });
};
const renderConversations = (content) => {
  console.log("content:", content);
  const formattedConversations = content.conversations || [];
  const conversationMap = new Map();

  // 初始化固定会话
  permanents.forEach((p) => {
    // 若用户不是陪玩 (is_accompany == 0)，则不展示接单通知和扣单通知
    if (userStore.userinfo.is_accompany === 0) {
      if (p.userId === "accept" || p.userId === "withhold") {
        return;
      }
    }

    const key = p.userId || p.id;
    if (key) conversationMap.set(key, { ...p });
  });

  // 合并动态会话
  formattedConversations.forEach((c) => {
    const key = c.userId || c.groupId || c.id;
    if (!key) return;
    // 过滤掉 userId 为 withhold_response 的消息
    if (key === "withhold_response") return;

    if (conversationMap.has(key)) {
      const p = conversationMap.get(key);
      conversationMap.set(key, {
        ...p,
        ...c,
        type: p.type,
        data: { ...(c.data || {}), ...p.data },
      });
    } else {
      conversationMap.set(key, c);
    }
  });

  conversations.value = Array.from(conversationMap.values());
  console.log("conversations:", conversations.value);
  void ensureSubscribeGroupsFromConversations({ conversations: conversations.value });
  void userVipStore.syncMessageListVips(conversations.value);
};
const markMessageAsRead = (item) => {
  uni.$goEasy.im.markMessageAsRead({
    id: item.userId,
    type: uni.$IM_SCENE.PRIVATE,
    onSuccess: () => {
      console.log("标记私聊已读成功");
    },
    onFailed: (error) => {
      console.log("标记私聊已读失败", error);
    },
  });
};
const toChat = (item) => {
  if (item.userId === "withhold" || item.userId === "accept") {
    uni.navigateTo({
      url: "/pages/message/orderNotification",
      params: {
        to: item.userId,
      },
    });
  } else if (item.userId === "activity") {
    markMessageAsRead(item);
    uni.navigateTo({
      url: "/pages/message/platformActivity",
      params: {},
    });
  } else if (item.userId === "message" || item.userId === "order_notify") {
    markMessageAsRead(item);
    uni.navigateTo({
      url: "/pages/message/messageNotification",
      params: {},
    });
  } else if (item.userId === "interaction") {
    markMessageAsRead(item);
    uni.navigateTo({
      url: "/pages/message/interaction",
      params: {},
    });
  } else if (item.type === "group" || item.groupId) {
    const groupId = String(item.groupId || item.id || "");
    if (!groupId) return;
    uni.navigateTo({
      url: "/pages/message/groupChat",
      params: {
        to: groupId,
        title: normalizeGroupChatTitle(item.data?.name, item?.lastMessage?.payload?.order_no),
        groupAvatars: item.data?.avatar || item?.lastMessage?.to?.data?.avatar || "",
      },
    });
  } else {
    uni.navigateTo({
      url: "/pages/message/privateChat",
      params: {
        to: item.type === "cs" ? item.id : item.userId,
        type: item.type,
      },
    });
  }
};

const formatTime = (value) => formatTimeListstamp(value);


function getConversationVipBadgeProps(item) {
  const userId = String(item?.userId || "");
  const cached = userVipStore.getConversationData(userId);
  void userVipStore.byUserId[userId];
  return pickVipBadgeProps({ ...(item?.data || {}), ...cached }, "conversation");
}

function shouldShowConversationVip(item) {
  if (!isPrivateImConversation(item)) return false;
  const userId = String(item?.userId || "");
  const props = getConversationVipBadgeProps(item);
  if (props.levelName && (props.vipId || props.levelId)) return true;
  return userVipStore.isBadgeVisible(userId);
}
</script>
