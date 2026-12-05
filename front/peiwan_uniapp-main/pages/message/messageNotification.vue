<template>
  <view class="h-full overflow-hidden" @contextmenu.prevent="">
    <custom-group-avatar ref="groupAvatarComposerRef" canvas-only :members="[]" />
    <z-paging
      ref="paging"
      v-model="history.messages"
      use-chat-record-mode
      safe-area-inset-bottom
      :default-page-size="20"
      bottom-bg-color="#f8f8f8"
      @query="queryList"
      :auto="false"
      :auto-clean-list-when-reload="false"
      :auto-show-back-to-top="false"
    >
      <template #top>
        <custom-navbar :title="friend?.nickname"></custom-navbar>
      </template>
      <!--消息记录-->
      <view class="pb-50">
        <view v-for="(message, index) in history.messages" :key="message.id" :id="`msg-${message.messageId}`">
          <view class="w-full pt-20" style="transform: scaleY(-1)">
            <!--时间显示-->
            <view class="text-24 color-999 text-center pb-20">
              {{ renderMessageDate(message, index) }}
            </view>

            <!-- 消息内容 -->
            <view class="flex p-20">
              <!-- 始终显示在左侧，因为全是对方发的消息 -->
              <view class="flex-1 w-0 flex overflow-hidden flex-row">
                <image :src="friend.avatar" class="size-60" mode="widthFix" />
                <view class="px-20">
                  <view class="flex items-end gap-20">
                    <view class="flex items-center bg-fff round-20" v-if="message?.type == 'order_notify' && message?.payload?.scene == 'accompany_order_player_accepted'">
                      <view class="p-30 pt-10 round-20 bg-fff" style="width: 70vw">
                        <view class="flex items-center gap-20 border-b py-20">
                          <image :src="`${message?.payload?.game_image}`" mode="aspectFix" class="size-48 round-full" />
                          <text class="text-28 color-333">{{ message?.payload?.game_name }}</text>
                        </view>
                        <view class="flex items-center pt-20">
                          <text class="text-28 color-666">订单编号：</text>
                          <text class="text-28 color-blue" @click="copyOrderNo(message?.payload?.order_no)">{{ message?.payload?.order_no }}</text>
                        </view>
                        <view class="flex items-center pt-20" v-if="message?.payload?.zone_title">
                          <text class="text-28 color-666">玩法名称：</text>
                          <text class="text-28 color-333">{{ message?.payload?.zone_title }}</text>
                        </view>
                        <view class="flex items-center pt-20">
                          <text class="text-28 color-666">俱乐部名称：</text>
                          <text class="text-28 color-333">{{ message?.payload?.club_name }}</text>
                        </view>
                        <view class="flex items-center pt-20">
                          <text class="text-28 color-666">支付金额：</text>
                          <text class="text-28 color-333">{{ message?.payload?.pay_amount }}</text>
                        </view>
                        <view class="flex items-center pt-20">
                          <text class="text-28 color-666">操作时间：</text>
                          <text class="text-28 color-333">{{ formatChatTime(message?.payload?.notify_time) }}</text>
                        </view>
                        <view class="flex items-center pt-20">
                          <text class="text-28 color-666"></text>
                          <text class="text-28 color-333">{{ message?.payload?.text }}</text>
                        </view>
                      </view>
                    </view>
                    <view class="flex items-center bg-fff round-20" v-else-if="message?.type == 'order_notify' && message?.payload?.scene == 'coupon_arrived'">
                      <view class="p-30 pt-10 round-20 bg-fff" style="width: 70vw">
                        <view class="flex items-center gap-20 border-b py-20">
                          <text class="text-28 color-333">{{ message?.payload?.text }}</text>
                        </view>
                        <view class="flex items-center pt-20">
                          <text class="text-28 color-666">优惠券数量：</text>
                          <text class="text-28 color-blue">{{ message?.payload?.coupon_count }}张</text>
                        </view>
                        <view class="flex items-center pt-20">
                          <text class="text-28 color-666">到账时间：</text>
                          <text class="text-28 color-333">{{ formatChatTime(message?.payload?.notify_time) }}</text>
                        </view>
                      </view>
                    </view>
                    <!-- 多人陪玩群聊系统通知 message_notify -->
                    <view class="flex items-center bg-fff round-20" v-else-if="isAccompanyGroupNotify(message)">
                      <view class="p-30 pt-10 round-20 bg-fff" style="width: 70vw">
                        <view class="flex items-center gap-20 border-b py-20">
                          <custom-group-avatar v-if="message?.payload?.member_avatars?.length" :members="message.payload.member_avatars" :size="96" />
                          <text class="text-28 font-bold color-333 flex-1">{{ getGroupNotifyTitle(message) }}</text>
                        </view>
                        <view class="flex items-center pt-20">
                          <text class="text-28 color-333">{{ message?.payload?.text }}</text>
                        </view>
                        <view class="flex items-center pt-20" v-if="message?.payload?.order_no">
                          <text class="text-28 color-666">订单编号：</text>
                          <text class="text-28 color-blue" @click.stop="copyOrderNo(message?.payload?.order_no)">
                            {{ message?.payload?.order_no }}
                          </text>
                        </view>
                        <view class="flex items-center pt-20" v-if="message?.payload?.notify_time">
                          <text class="text-28 color-666">通知时间：</text>
                          <text class="text-28 color-333">{{ formatNotifyTime(message?.payload?.notify_time) }}</text>
                        </view>
                        <view class="flex items-center px-30 pt-30" v-if="message?.payload?.scene === 'accompany_group_created'">
                          <custom-button text="进入群聊" height="68" size="28" @click="toGroupChat(message)"></custom-button>
                        </view>
                        <view class="flex-row items-center justify-end mt-20" v-else-if="message?.payload?.scene === 'accompany_group_accepted'" @click="toOrderDetail(message?.payload?.order_id)">
                          <text class="text-28 color-666 mr-10">查看订单</text>
                          <up-icon name="arrow-right" size="24rpx" color="#666"></up-icon>
                        </view>
                      </view>
                    </view>
                    <view
                      class="flex items-center bg-fff round-20"
                      v-else-if="message?.type == 'club_notify' || message?.type == 'accompany_notify' || message?.type == 'deposit_notify' || message?.type == 'after_sale_notify'"
                    >
                      <view class="p-30 pt-10 round-20 bg-fff" style="width: 70vw">
                        <view class="flex items-center pt-20">
                          <text class="text-28 color-333">{{ message?.payload?.text }}</text>
                        </view>
                        <view class="flex-row items-center justify-end mt-20" v-if="message?.payload?.scene == 'club_member_joined'" @click="toMerchant(message?.payload?.merchant_id)">
                          <text class="text-28 color-666 mr-10">查看店铺</text>
                          <up-icon name="arrow-right" size="24rpx" color="#666"></up-icon>
                        </view>
                        <view class="flex-row items-center justify-end mt-20" v-else-if="message?.payload?.scene == 'club_apply_reject'" @click="toMerchantApply()">
                          <text class="text-28 color-666 mr-10">重新提交</text>
                          <up-icon name="arrow-right" size="24rpx" color="#666"></up-icon>
                        </view>
                        <view
                          class="flex-row items-center justify-end mt-20"
                          v-else-if="message?.payload?.scene == 'after_sale_new_to_counterparty'"
                          @click="toOrderDetail(message?.payload?.order_id)"
                        >
                          <text class="text-28 color-666 mr-10">查看订单</text>
                          <up-icon name="arrow-right" size="24rpx" color="#666"></up-icon>
                        </view>
                      </view>
                    </view>
                  </view>
                </view>
              </view>
            </view>
          </view>
        </view>
      </view>
    </z-paging>
  </view>
</template>

<script setup>
import { ref, nextTick, computed } from "vue";
import { onLoad, onUnload } from "@dcloudio/uni-app";
import { formatChatTime, copyText } from "@/utils/common";
import { useUserStore } from "@/store/user";
import { joinOrderGroupOnCreated, processGroupCreatedNotifyMessages } from "@/utils/goeasyGroup.js";
import { buildGroupAvatarCommaString, buildGroupChatTitle } from "@/utils/groupAvatarComposite.js";

const userStore = useUserStore();
const isAccompany = computed(() => Number(userStore.userinfo?.is_accompany) === 1);

/** 多人陪玩群聊相关 message_notify（与 order_notify / club_notify 区分） */
const ACCOMPANY_GROUP_NOTIFY_SCENES = ["accompany_group_created", "accompany_group_accepted", "accompany_group_system"];

const isAccompanyGroupNotify = (message) => {
  if (message?.type !== "message_notify") return false;
  const scene = message?.payload?.scene;
  return ACCOMPANY_GROUP_NOTIFY_SCENES.includes(scene);
};

const getGroupNotifyTitle = (message) => {
  const map = {
    accompany_group_created: "群聊已创建",
    accompany_group_accepted: "陪玩已接单",
    accompany_group_system: "群聊通知",
  };
  return map[message?.payload?.scene] || "订单通知";
};

const formatNotifyTime = (ts) => {
  const n = Number(ts);
  if (!n) return "";
  return formatChatTime(n < 1e12 ? n * 1000 : n);
};

const paging = ref(null);
const groupAvatarComposerRef = ref(null);
const friend = ref({});

const composeAvatarUpload = (members) => {
  return groupAvatarComposerRef.value?.composeMembersAndUpload(members) || Promise.resolve("");
};

const handleGroupCreatedFromMessages = async (messages) => {
  await processGroupCreatedNotifyMessages(messages, userStore.userinfo, composeAvatarUpload);
};
const history = ref({
  messages: [],
});

// Modal state
const copyOrderNo = (orderNo) => {
  copyText(orderNo);
};
onLoad(() => {
  // 根据 userId 设置头像和名称
  friend.value = {
    user_id: "message",
    nickname: "消息通知",
    avatar: `/static/images/message.png`,
  };

  nextTick(() => {
    paging.value.reload();
    initialGoEasyListeners();
  });
});

const toMerchant = (merchantId) => {
  uni.navigateTo({
    url: `/pages/home/club/detail?id=${merchantId}`,
  });
};
const toMerchantApply = () => {
  uni.navigateTo({
    url: `/pages/mine/club/apply`,
  });
};
const toOrderDetail = (orderId) => {
  if (!orderId) return;
  const path = isAccompany.value ? "/pages/order/accompany/detail" : "/pages/order/user/detail";
  uni.navigateTo({
    url: path,
    params: { order_id: String(orderId) },
  });
};

const toGroupChat = async (message) => {
  const groupId = message?.payload?.group_id;
  if (!groupId) return;
  await joinOrderGroupOnCreated(message.payload, userStore.userinfo, composeAvatarUpload);
  const title = buildGroupChatTitle(message?.payload);
  const groupAvatars = buildGroupAvatarCommaString(message?.payload?.member_avatars);
  uni.navigateTo({
    url: "/pages/message/groupChat",
    params: {
      to: String(groupId),
      title,
      groupAvatars,
    },
  });
};
onUnload(() => {
  //退出聊天页面之前，清空监听器
  if (uni.$IM_EVENT) {
    uni.$goEasy.im.off(uni.$IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onMessageReceived);
  }
});

// z-paging 数据查询
const queryList = (pageNo, pageSize) => {
  let lastTimestamp = null;
  if (pageNo > 1 && history.value.messages.length > 0) {
    // z-paging 聊天模式下，数组是倒序的 (最新 -> 最旧)
    // 获取更早的历史记录，需要取最旧的一条消息的时间戳 (数组最后一条)
    lastTimestamp = history.value.messages[history.value.messages.length - 1].timestamp;
  }
  uni.$goEasy.im.history({
    id: friend.value.user_id,
    type: uni.$IM_SCENE.PRIVATE,
    lastTimestamp: lastTimestamp,
    limit: pageSize,
    onSuccess: async (result) => {
      console.log("获取历史消息成功:", result);
      const list = result.content || [];
      paging.value.complete(list.reverse());
      await handleGroupCreatedFromMessages(list);
      if (pageNo === 1) {
        markPrivateMessageAsRead();
      }
    },
    onFailed: (error) => {
      console.log("获取历史消息失败:", error);
      paging.value.complete(false);
    },
  });
};

const renderMessageDate = (message, index) => {
  const ts = message.timestamp || (message.create_time ? Number(message.create_time) * 1000 : 0);
  return formatChatTime(ts);
};

const formatGender = (gender) => {
  const map = {
    none: "不限",
    male: "男",
    female: "女",
  };
  return map[gender] || gender;
};

const initialGoEasyListeners = () => {
  if (!uni.$IM_EVENT) {
    console.error("uni.$IM_EVENT is not defined");
    return;
  }
  // 监听私聊消息
  uni.$goEasy.im.on(uni.$IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onMessageReceived);
};

const onMessageReceived = async (message) => {
  if (message?.type === "message_notify" && message?.payload?.scene === "accompany_group_created") {
    await joinOrderGroupOnCreated(message.payload, userStore.userinfo, composeAvatarUpload);
  }
  paging.value.reload();
  markPrivateMessageAsRead();
};

const markPrivateMessageAsRead = () => {
  uni.$goEasy.im.markMessageAsRead({
    id: friend.value.user_id,
    type: uni.$IM_SCENE.PRIVATE,
    onSuccess: () => {
      console.log("标记私聊已读成功");
    },
    onFailed: (error) => {
      console.log("标记私聊已读失败", error);
    },
  });
};
</script>

<style lang="scss" scoped></style>
