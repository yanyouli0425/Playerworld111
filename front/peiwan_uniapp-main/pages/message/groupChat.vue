<template>
  <view class="h-full overflow-hidden" @contextmenu.prevent="">
    <z-paging ref="paging" v-model="history.messages" use-chat-record-mode safe-area-inset-bottom
      :default-page-size="20" @query="queryList" :auto="false" :auto-adjust-position-when-chat="false"
      :auto-clean-list-when-reload="false" :auto-show-back-to-top="false">
      <template #top>
        <custom-navbar :title="friend?.nickname"></custom-navbar>
      </template>
      <!--消息记录-->
      <view v-for="(message, index) in history.messages" :key="message.messageId" :id="`msg-${message.messageId}`">
        <view class="w-full" style="transform: scaleY(-1)">
          <!--时间显示，类似于微信，隔5分钟不发言，才显示时间-->
          <view class="text-24 color-999 text-center">
            {{ renderMessageDate(message, index) }}
          </view>
          <view class="flex items-center justify-center text-34" v-if="message.recalled">
            <view v-if="message.recaller.id == currentUser.id" class="flex">
              <view>你撤回了一条消息</view>
              <span v-if="message.type === 'text' && Date.now() - message.timestamp < 60 * 1000"
                @click="editRecalledMessage(message.payload.text)">重新编辑</span>
            </view>
            <view v-else>{{ message.recaller.data.name }}撤回了一条消息</view>
          </view>
          <view v-else-if="message.type === 'CS_TRANSFER'" class="flex justify-center my-20">
            <text class="text-24 color-999 bg-f8 px-20 py-6 round-full">正在为您快速转接其他客服</text>
          </view>
          <view v-else-if="message.type === 'CS_ACCEPT'" class="flex justify-center my-20">
            <text class="text-24 color-999 bg-f8 px-20 py-6 round-full">客服已接入会话</text>
          </view>
          <view v-else-if="message.type === 'CS_END'" class="flex justify-center my-20">
            <text class="text-24 color-999 bg-f8 px-20 py-6 round-full">客服已结束会话</text>
          </view>
          <view class="flex m-20" v-else>
            <view class="flex-1 w-0 flex overflow-hidden"
              :style="{ flexDirection: message.senderId == currentUser.id ? 'row-reverse' : 'row' }">
              <view @click="toUser(message.senderId == currentUser.id ? currentUser.id : message.senderId)">
                <custom-avatar
                  :src="message.senderId == currentUser.id ? currentUser.avatar : message.senderData?.avatar || message.data?.avatar || friend.avatar"
                  size="60"></custom-avatar>
              </view>
              <view class="px-20 flex-col" :class="message.senderId == currentUser.id ? 'items-end' : 'items-start'">
                <view v-if="message.senderId != currentUser.id" class="flex items-center gap-8 mb-8"
                  style="max-width: 70vw">
                  <custom-vip-level-badge v-if="senderVipBadgeVisible(message.senderId)"
                    v-bind="senderVipBadgeProps(message.senderId)" />
                  <text class="text-22 color-999 up-line-1 flex-1">{{ messageSenderNickname(message) }}</text>
                </view>
                <view class="flex items-end gap-20">
                  <up-loading-icon size="36rpx" v-if="message.status === 'sending'"></up-loading-icon>
                  <up-icon name="info-circle-fill" color="#ea0018" size="36rpx"
                    v-if="message.status === 'fail'"></up-icon>
                  <!-- <view v-if="message.senderId == currentUser.id && !isCs" :class="message.read ? 'text-24 color-999' : 'text-24 color-666'">
                    <view v-if="message.status === 'success'">{{ message.read ? "已读" : "未读" }}</view>
                  </view> -->
                  <view class="flex items-center bg-fff round-20" :class="message.type === 'text' ? 'px-30 py-20 ' : ''"
                    style="max-width: 70vw">
                    <view v-if="message.type === 'text'" class="text-28 color-333 im-chat-text">{{ message.payload.text
                    }}
                    </view>
                    <image v-if="message.type === 'image'" :data-url="message.payload.url" :src="message.payload.url"
                      class="round-12" style="max-height: 200rpx" mode="heightFix" @click="showImageFullScreen"></image>
                    <terminate v-if="message.type === 'terminate'" :message="message" :currentUserId="currentUser.id"
                      @respond="handleRespond"></terminate>
                    <view v-if="message.type === 'accept_orders' || message.type === 'order_notify'"
                      class="text-28 color-333 px-30 py-20">
                      <view class="text-28 color-333">{{ message.payload.text }}</view>
                      <view class="text-28 color-blue mt-10 text-right" @click="toOrderDetail(message)">查看详情</view>
                    </view>
                    <view v-if="message.type === 'terminate_result'" class="text-28 color-333 px-30 py-20">
                      <view v-if="message.payload.status === 'agreed'">已同意提前结束订单</view>
                      <view v-else-if="message.payload.status === 'completed'">
                        <view class="flex items-center gap-20 border-b py-20">
                          <text class="text-28 color-333">已结束订单</text>
                        </view>
                        <view class="flex items-center pt-20 pb-20">
                          <text class="text-28 color-666" style="white-space: nowrap">订单编号：</text>
                          <text class="text-28 color-333">{{ message.payload.order_no }}</text>
                        </view>
                        <view class="text-28 color-666">请前往订单详情页确认完成</view>
                      </view>
                      <view v-else>
                        <view>已拒绝提前结束订单</view>
                        <view class="text-24 color-999 mt-10">拒绝原因：{{ message.payload.reason }}</view>
                      </view>
                      <view class="text-28 color-blue mt-10 text-right" @click="toOrderDetail(message)">查看详情</view>
                    </view>
                  </view>
                </view>
              </view>
            </view>
          </view>
        </view>
      </view>

      <template #bottom>
        <view class="flex-col w-full" @touchmove.stop.prevent>
          <view class="flex items-end bg-page border-t gap-20 p-20">
            <view class="flex-1 w-0 bg-fff round-10">
              <!-- GoEasyIM最大支持3k的文本消息，如需发送长文本，需调整输入框maxlength值 -->
              <up-textarea v-model="text" height="auto" autoHeight placeholder="发送消息" confirmType="send"
                @confirm="sendTextMessage" :showConfirmBar="false" :showCount="false" border="none"
                :adjust-position="false" :customStyle="{
                  backgroundColor: 'transparent',
                  borderRadius: '10rpx',
                }"></up-textarea>
            </view>
            <image v-if="!text" @click="showOtherTypesMessagePanel"
              :src="`${uni.$imageURL}/app-static/message/more.png`" mode="widthFix" class="size-56" />
            <view v-else class="">
              <custom-button text="发送" size="28" width="140rpx" height="70rpx"
                @click="sendTextMessage()"></custom-button>
            </view>
          </view>
          <!--其他类型消息面板-->
          <view v-if="otherTypesMessagePanelVisible" class="grid grid-cols-4 gap-20 p-30 bg-f8f8f8 border-t"
            style="height: 300rpx">
            <view class="flex-col items-center justify-center gap-10" @click="sendImageMessage()">
              <view class="w-110 h-110 bg-fff round-20 flex items-center justify-center">
                <image class="size-60" :src="`${uni.$imageURL}/app-static/message/picture.png`"></image>
              </view>
              <view class="text-24 color-666">图片</view>
            </view>
          </view>
        </view>
      </template>
    </z-paging>
    <custom-modal v-model:show="showModal" :title="modalTitle" :content="modalContent" @confirm="onModalConfirm">
      <view v-if="currentAction === 'reject_end'" class="w-full flex-col gap-30 mt-20">
        <up-textarea v-model="formData.reject_reason" placeholder="请输入拒绝原因" count maxlength="200" height="200rpx"
          autoHeight border="none" :customStyle="customInputStyle"></up-textarea>
      </view>
    </custom-modal>
  </view>
</template>

<script setup>
import { ref, nextTick, reactive, computed, watch } from "vue";
import { onLoad, onShow, onHide, onUnload } from "@dcloudio/uni-app";
import { formatChatTime, toast } from "@/utils/common";
import { useUserStore } from "@/store/user";
import { useUserVipStore } from "@/store/userVip.js";
import { collectGroupSenderUserIds } from "@/utils/userVipCache.js";
import terminate from "./terminate.vue";
import { ensurePermission, ensureNotificationPermissionOnce } from "@/utils/permission";
import { subscribeGoEasyGroups } from "@/utils/goeasyGroup.js";
import { buildGroupAvatarCommaString, buildGroupChatTitle } from "@/utils/groupAvatarComposite.js";

const userStore = useUserStore();
const userVipStore = useUserVipStore();
console.log(userStore.userinfo);
const currentUser = computed(() => userStore.userinfo);

const paging = ref(null);

//聊天文本框
const text = ref("");
const friend = ref({});
let to = {}; // 作为createMessage的参数

const messageSenderNickname = (message) => {
  return message?.senderData?.name || message?.senderData?.nickname || message?.data?.name || message?.data?.nickname || "用户";
};

function senderVipBadgeProps(senderId) {
  const userId = String(senderId || "");
  void userVipStore.byUserId[userId];
  return userVipStore.getBadgeProps(userId);
}

function senderVipBadgeVisible(senderId) {
  const userId = String(senderId || "");
  if (!userId || userId === String(currentUser.value?.id || "")) return false;
  return userVipStore.isBadgeVisible(userId);
}

async function syncGroupMemberVips() {
  const ids = collectGroupSenderUserIds(history.value.messages, currentUser.value?.id);
  if (!ids.length) return;
  await userVipStore.syncGroupVips(ids);
}

watch(
  () => history.value.messages.length,
  () => {
    void syncGroupMemberVips();
  },
);

const applyGroupConversationData = (groupId, title, avatarStr) => {
  const avatar = String(avatarStr || "").trim();
  friend.value = {
    user_id: groupId,
    nickname: title,
    avatar,
  };
  to = {
    id: groupId,
    type: uni.$IM_SCENE.GROUP,
    data: {
      name: title,
      avatar,
    },
  };
};

//是否展示‘其他消息类型面板’
const otherTypesMessagePanelVisible = ref(false);
const history = ref({
  messages: [],
});

const showModal = ref(false);
const modalTitle = ref("");
const modalContent = ref("");
const currentAction = ref("");
const formData = reactive({
  reject_reason: "",
});
const currentOrder = ref(null);

onLoad(async (options) => {
  await ensureNotificationPermissionOnce();
  const groupId = String(options.to || "");
  let title = "订单群聊";
  if (options.title) {
    try {
      title = decodeURIComponent(options.title);
    } catch {
      title = String(options.title);
    }
  } else if (options.order_no) {
    title = buildGroupChatTitle({ order_no: options.order_no });
  }
  if (!groupId) {
    toast("群聊不存在");
    return;
  }
  let groupAvatars = "";
  if (options.groupAvatars) {
    try {
      groupAvatars = decodeURIComponent(options.groupAvatars);
    } catch {
      groupAvatars = String(options.groupAvatars);
    }
  }
  if (!groupAvatars && options.memberAvatars) {
    try {
      const members = JSON.parse(decodeURIComponent(options.memberAvatars));
      groupAvatars = buildGroupAvatarCommaString(members);
    } catch {
      /* ignore */
    }
  }
  applyGroupConversationData(groupId, title, groupAvatars);

  nextTick(() => {
    void setupGroupChat(true);
  });
});

/** @param {boolean} reload 是否拉取历史 */
const setupGroupChat = async (reload = false) => {
  const groupId = String(friend.value.user_id || "");
  if (!groupId) return;
  await subscribeGoEasyGroups([groupId]);
  initialGoEasyListeners();
  if (reload) paging.value?.reload();
};

onShow(() => {
  otherTypesMessagePanelVisible.value = false;
  if (friend.value.user_id) {
    void setupGroupChat(false);
    void syncGroupMemberVips();
  }
});

onHide(() => {
  removeGoEasyListeners();
});

onUnload(() => {
  removeGoEasyListeners();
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
    type: uni.$IM_SCENE.GROUP,
    lastTimestamp: lastTimestamp,
    limit: pageSize,
    onSuccess: (result) => {
      console.log("获取历史消息成功:", result);
      // z-paging 聊天记录模式下，complete 会自动处理数据的拼接（追加到头部）
      // 接口返回的是正序 (最旧 -> 最新)，为了适配 z-paging 的倒序显示，需要反转
      // result.content.forEach(item=>{
      //  uni.$goEasy.im.deleteMessage({
      //          messages:[item],  //必须为数组格式，要删除的消息
      //          onSuccess: function () { //消息删除成功
      //              console.log("Messages delete successfully.");
      //          },
      //          onFailed: function (error) { //消息删除失败
      //              console.log("Failed to delete message, code:" + error.code + " content:" + error.content);
      //          }
      //      });
      // })
      paging.value.complete(result.content.reverse());
      void syncGroupMemberVips();
      // 收到的消息设置为已读
      if (pageNo === 1) {
        markGroupMessageAsRead();
      }
    },
    onFailed: (error) => {
      console.log("获取历史消息失败:", error);
      paging.value.complete(false);
    },
  });
};

//像微信那样显示时间，如果有几分钟没发消息了，才显示时间
//todo:本不需要该方法，可以在标签里完成，但小程序有兼容性问题，被迫这样实现
const renderMessageDate = (message, index) => {
  // 倒序排列 (Newest -> Oldest)
  // 最后一条是时间最早的消息，必须显示时间
  if (index === history.value.messages.length - 1) {
    return formatChatTime(message.timestamp);
  } else {
    // 当前消息(index) 比 上一条消息(index+1, 更旧) 晚 5分钟以上
    if (message.timestamp - history.value.messages[index + 1].timestamp > 5 * 60 * 1000) {
      return formatChatTime(message.timestamp);
    }
  }
  return "";
};

const removeGoEasyListeners = () => {
  if (!uni.$IM_EVENT || !uni.$goEasy?.im) return;
  uni.$goEasy.im.off(uni.$IM_EVENT.GROUP_MESSAGE_RECEIVED, onMessageReceived);
  uni.$goEasy.im.off(uni.$IM_EVENT.MESSAGE_DELETED, onMessageDeleted);
};

const initialGoEasyListeners = () => {
  if (!uni.$IM_EVENT || !uni.$goEasy?.im) {
    console.error("GoEasy IM 未初始化");
    return;
  }
  removeGoEasyListeners();
  uni.$goEasy.im.on(uni.$IM_EVENT.GROUP_MESSAGE_RECEIVED, onMessageReceived);
  uni.$goEasy.im.on(uni.$IM_EVENT.MESSAGE_DELETED, onMessageDeleted);
};

const belongsToCurrentGroup = (message) => {
  const target = String(friend.value.user_id || "");
  if (!target) return false;
  // 群消息以 groupId 为准（GoEasy 文档）
  if (message.groupId != null && String(message.groupId) === target) return true;
  const ids = [message.receiverId, message?.to?.id, message?.to].filter((v) => v != null && v !== "").map((v) => String(v));
  return ids.includes(target);
};

const onMessageReceived = (message) => {
  if (!belongsToCurrentGroup(message)) return;
  if (!paging.value) return;
  paging.value.addChatRecordData(message);
  markGroupMessageAsRead();
};

const onMessageDeleted = (deletedMessages) => {
  deletedMessages.forEach((message) => {
    if (!belongsToCurrentGroup(message)) return;
    const index = history.value.messages.indexOf(message);
    if (index > -1) {
      history.value.messages.splice(index, 1);
    }
  });
};

const sendMessage = (message) => {
  // 使用 z-paging 添加聊天记录
  paging.value.addChatRecordData(message);
  uni.$goEasy.im.sendMessage({
    message: message,
    onSuccess: (res) => {
      // 发送成功，手动更新列表中消息的状态，确保视图更新
      const index = history.value.messages.findIndex((m) => m.messageId === message.messageId);
      if (index !== -1) {
        // 使用 splice 触发响应式更新
        const updatedMessage = { ...history.value.messages[index], status: "success" };
        history.value.messages.splice(index, 1, updatedMessage);
      }
    },
    onFailed: (error) => {
      if (error.code === 507) {
        console.log("发送语音/图片/视频/文件失败，没有配置OSS存储，详情参考：https://docs.goeasy.io/2.x/im/message/media/alioss");
      } else {
        console.log("发送失败:", error);
      }
      // 发送失败，手动更新列表中消息的状态
      const index = history.value.messages.findIndex((m) => m.messageId === message.messageId);
      if (index !== -1) {
        const updatedMessage = { ...history.value.messages[index], status: "fail" };
        history.value.messages.splice(index, 1, updatedMessage);
      }
    },
  });
};

const sendTextMessage = async () => {
  if (text.value.trim() !== "") {
    let filteredText = text.value;
    try {
      const res = await uni.$api.filterSensitiveWord({ text: text.value });
      if (res.code === 1) {
        filteredText = res.data.text;
      }
    } catch (e) {
      console.error("敏感词检测失败", e);
      // 检测失败时，发送原文本
    }

    let body = filteredText;
    if (filteredText.length >= 50) {
      body = filteredText.substring(0, 30) + "...";
    }
    uni.$goEasy.im.createTextMessage({
      text: filteredText,
      to: to,
      notification: {
        title: currentUser.value.nickname + "发来一段文字",
        body: body,
        sound: "message",
        badge: "+1",
        vendorOptions: {
          huawei: {
            category: "IM",
          },
          oppo: {
            category: "IM",
            // 'channel_id': ''
          },
          xiaomi: {
            channel_id: "150487",
          },
          vivo: {
            classification: 1,
            category: "IM",
          },
          honor: {
            importance: "NORMAL",
          },
        },
      },
      onSuccess: (message) => {
        sendMessage(message);
      },
      onFailed: (e) => {
        console.log("error :", e);
      },
    });
    text.value = "";
  }
};

const sendImageMessage = async () => {
  // #ifdef APP-PLUS
  const ok = await ensurePermission("CAMERA_ALBUM");
  if (!ok) return;
  // #endif
  uni.chooseImage({
    count: 9,
    success: (res) => {
      res.tempFiles.forEach((file) => {
        uni.$goEasy.im.createImageMessage({
          file: file,
          to: to,
          notification: {
            title: currentUser.value.nickname + "发来一张图片",
            body: "[图片消息]",
            sound: "message",
            badge: "+1",
            vendorOptions: {
              huawei: {
                category: "IM",
              },
              oppo: {
                category: "IM",
                // 'channel_id': ''
              },
              xiaomi: {
                channel_id: "150487",
              },
              vivo: {
                classification: 1,
                category: "IM",
              },
              honor: {
                importance: "NORMAL",
              },
            },
          },
          onSuccess: (message) => {
            otherTypesMessagePanelVisible.value = false;
            sendMessage(message);
          },
          onFailed: (error) => {
            console.log("error:", error);
            toast("发送图片失败");
          },
        });
      });
    },
  });
};

const editRecalledMessage = (content) => {
  text.value = content;
};

const showImageFullScreen = (e) => {
  let imagesUrl = [e.currentTarget.dataset.url];
  uni.previewImage({
    urls: imagesUrl,
    current: 0,
  });
};

const showOtherTypesMessagePanel = () => {
  otherTypesMessagePanelVisible.value = !otherTypesMessagePanelVisible.value;
  paging.value.scrollToBottom();
};
// 跳转用户详情
const toUser = (id) => {
  if (!id || String(id) === String(currentUser.value.id)) return;
  uni.navigateTo({
    url: "/pages/mine/user/user-home",
    params: { id },
  });
};
const markGroupMessageAsRead = () => {
  uni.$goEasy.im.markMessageAsRead({
    id: to.id,
    type: to.type,
    onSuccess: () => {
      console.log("标记群聊已读成功");
    },
    onFailed: (error) => {
      console.log("标记群聊已读失败", error);
    },
  });
};

const toOrderDetail = (order) => {
  // 根据用户角色跳转不同详情页
  // 但这里是在私聊页面，用户可能是普通用户也可能是陪玩
  // currentUser.is_accompany 判断
  if (order.type === "order_notify") {
    order = { ...order, payload: { ...order.payload, applicant_type: "accompany" } };
  }
  console.log(order.payload.applicant_type, currentUser.value.id, order.senderId);
  if (order.payload.applicant_type == "accompany") {
    if (currentUser.value.id == order.senderId) {
      uni.navigateTo({
        url: `/pages/order/accompany/detail`,
        params: { order_id: order.payload.order_id },
      });
    } else {
      uni.navigateTo({
        url: `/pages/order/user/detail`,
        params: { order_id: order.payload.order_id },
      });
    }
  } else if (order.payload.applicant_type == "user") {
    if (currentUser.value.id == order.senderId) {
      uni.navigateTo({
        url: `/pages/order/user/detail`,
        params: { order_id: order.payload.order_id },
      });
    } else {
      uni.navigateTo({
        url: `/pages/order/accompany/detail`,
        params: { order_id: order.payload.order_id },
      });
    }
  }
};

const handleRespond = ({ action, message }) => {
  // 处理同意或拒绝
  console.log("handleRespond", action, message);
  currentOrder.value = message.payload;

  if (action === "agree") {
    modalTitle.value = "同意结束";
    modalContent.value = "确定同意提前结束吗？";
    currentAction.value = "agree_end";
    showModal.value = true;
  } else if (action === "reject") {
    modalTitle.value = "拒绝结束";
    modalContent.value = "";
    currentAction.value = "reject_end";
    formData.reject_reason = "";
    showModal.value = true;
  }
};

const onModalConfirm = async () => {
  if (!currentOrder.value) return;

  uni.showLoading({ title: "处理中" });
  try {
    const earlyEndId = currentOrder.value.early_end_id;
    if (!earlyEndId) {
      toast("未找到提前结束申请信息");
      showModal.value = false;
      return;
    }

    if (currentAction.value === "agree_end") {
      await uni.$api.agreeEarlyEnd({ early_end_id: earlyEndId });
      toast("已同意结束");
      // 发送同意消息
      sendTerminateStatusMessage("agreed");
    } else if (currentAction.value === "reject_end") {
      if (!formData.reject_reason) {
        toast("请输入拒绝原因");
        return; // 阻止关闭弹窗
      }
      await uni.$api.rejectEarlyEnd({
        early_end_id: earlyEndId,
        reject_reason: formData.reject_reason,
      });
      toast("已拒绝结束");
      // 发送拒绝消息
      sendTerminateStatusMessage("rejected", formData.reject_reason);
    }
    showModal.value = false;

    // 更新本地消息列表中的订单状态
    if (currentOrder.value && currentOrder.value.id) {
      // 找到当前消息并更新
      const msgIndex = history.value.messages.findIndex((m) => m.type === "terminate" && m.payload.id === currentOrder.value.id);
      if (msgIndex !== -1) {
        // 创建一个新的 payload 对象，更新状态
        const updatedPayload = { ...history.value.messages[msgIndex].payload };
        // 这里需要更新 early_end 的状态，以便子组件 checkStatus 能识别（或者子组件直接从 prop 接收）
        // 但子组件现在主要依赖接口查询。
        // 为了让子组件在不重新请求接口的情况下更新，我们可以修改子组件的实现，让它监听 props 变化。
        // 或者，我们可以简单地触发子组件重新渲染。

        // 实际上，最简单的做法是：我们知道状态变了，我们直接修改 message 对象，
        // 如果子组件有 watch payload，或者重新渲染，它就会再次调用 checkStatus。
        // 但 checkStatus 还是会去请求接口。接口此时应该已经返回最新状态了。

        // 为了触发响应式更新：
        const updatedMessage = { ...history.value.messages[msgIndex] };
        // 这里加一个随机数或者时间戳来强制更新可能比较 hacky。
        // 但如果只是替换对象，子组件会重新 patch。
        updatedMessage._updateTime = Date.now();
        history.value.messages.splice(msgIndex, 1, updatedMessage);

        // 另外，我们可以考虑在 terminate 组件中 expose 一个 refresh 方法，
        // 通过 ref 获取组件实例调用。但在 v-for 列表中获取特定 ref 比较麻烦。
      }
    }
  } catch (e) {
    console.error(e);
  } finally {
    uni.hideLoading();
  }
};

const sendTerminateStatusMessage = (status, reason = "") => {
  if (!currentOrder.value) return;
  const newPayload = {
    order_id: currentOrder.value.id,
    order_no: currentOrder.value.order_no,
    status: status,
    reason: reason,
    applicant_type: currentOrder.value.applicant_type == "user" ? "accompany" : "user",
  };

  uni.$goEasy.im.createCustomMessage({
    type: "terminate_result",
    payload: newPayload,
    to: to, // 发给对方
    notification: {
      title: status === "agreed" ? "对方同意了提前结束" : "对方拒绝了提前结束",
      body: status === "agreed" ? "已同意提前结束订单" : `拒绝原因：${reason}`,
      sound: "message",
      badge: "+1",
      vendorOptions: {
        huawei: {
          category: "EXPRESS",
        },
        oppo: {
          category: "IM",
          // 'channel_id': ''
        },
        xiaomi: {
          channel_id: "150488",
        },
        vivo: {
          classification: 1,
          category: "ORDER",
        },
        honor: {
          importance: "NORMAL",
        },
      },
    },
    onSuccess: (message) => {
      sendMessage(message);
    },
    onFailed: (error) => {
      console.log("发送状态消息失败", error);
    },
  });
};
</script>

<style scoped>
.im-chat-text {
  white-space: pre-wrap;
  word-break: break-word;
}
</style>
