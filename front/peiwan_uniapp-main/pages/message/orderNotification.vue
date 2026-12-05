<template>
  <view class="h-full overflow-hidden" @contextmenu.prevent="">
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
        <view
          v-for="(message, index) in history.messages"
          :key="message.id"
          :id="`msg-${message.messageId}`"
        >
          <view class="w-full pt-20" style="transform: scaleY(-1)">
            <!--时间显示-->
            <view class="text-24 color-999 text-center pb-20">
              {{ renderMessageDate(message, index) }}
            </view>

            <!-- 消息内容 -->
            <view class="flex p-20">
              <!-- 始终显示在左侧，因为全是对方发的消息 -->
              <view class="flex-1 w-0 flex overflow-hidden flex-row">
                <!-- <custom-avatar :src="message.user_avatar" size="60"></custom-avatar> -->
                <image :src="friend.avatar" class="size-60" mode="widthFix" />
                <view class="px-20">
                  <view class="flex items-end gap-20">
                    <view
                      class="flex items-center bg-fff round-20"
                      :class="message.type === 'text' ? 'px-30 py-20 ' : ''"
                    >
                      <view
                        class="p-30 pt-10 round-20 bg-fff"
                        style="width: 60vw"
                      >
                        <!-- 这里可以根据实际 payload 结构渲染订单信息 -->
                        <view class="flex items-center gap-20 border-b py-20">
                          <image
                            :src="`${uni.$imageURL}${message.game_icon}`"
                            mode="aspectFix"
                            class="size-48 round-full"
                          />
                          <text class="text-28 color-333">{{
                            message.game_name
                          }}</text>
                        </view>
                        <view
                          class="flex items-center pt-20"
                          v-if="isMultiAccompanyOrder(message)"
                        >
                          <text class="text-28 color-666">订单类型：</text>
                          <text class="text-28 color-blue">组队单</text>
                        </view>
                        <view
                          class="flex items-center pt-20"
                          v-if="message.zone_title"
                        >
                          <text class="text-28 color-666">玩法名称：</text>
                          <text class="text-28 color-333">{{
                            message.zone_title
                          }}</text>
                        </view>
                        <view
                          class="flex items-center pt-20"
                          v-if="message.merchant_name"
                        >
                          <text class="text-28 color-666">俱乐部名称：</text>
                          <text class="text-28 color-333">{{
                            message.merchant_name
                          }}</text>
                        </view>
                        <view
                          class="flex items-center pt-20"
                          v-if="
                            friend.user_id === 'withhold' &&
                            message.kind !== 'game_zone'
                          "
                        >
                          <text class="text-28 color-666">陪玩类型：</text>
                          <text class="text-28 color-333">{{
                            message.type_name
                          }}</text>
                        </view>
                        <view
                          class="flex items-center pt-20"
                          v-if="
                            friend.user_id === 'withhold' && message.level_name
                          "
                        >
                          <text class="text-28 color-666">陪玩等级：</text>
                          <text class="text-28 color-333">{{
                            message.level_name
                          }}</text>
                        </view>
                        <view
                          class="flex items-center pt-20"
                          v-if="
                            friend.user_id === 'accept' &&
                            message.appointment_time_text
                          "
                        >
                          <text class="text-28 color-666">预约时间：</text>
                          <text class="text-28 color-333">{{
                            message.appointment_time_text
                          }}</text>
                        </view>
                        <view class="flex items-center pt-20">
                          <text class="text-28 color-666">服务时长：</text>
                          <text class="text-28 color-333"
                            >{{ message.duration
                            }}{{
                              message.price_unit == "hour" ? "小时" : "局"
                            }}</text
                          >
                        </view>
                        <view
                          class="flex items-center pt-20"
                          v-if="friend.user_id === 'withhold'"
                        >
                          <text class="text-28 color-666">性别要求：</text>
                          <text class="text-28 color-333">{{
                            formatGender(message.gender_requirement)
                          }}</text>
                        </view>
                        <view
                          class="flex items-center pt-20"
                          v-if="
                            message.requirement || message.customer_requirement
                          "
                        >
                          <text class="text-28 color-666">其他要求：</text>
                          <text class="text-28 color-333">{{
                            message.requirement || message.customer_requirement
                          }}</text>
                        </view>
                        <view
                          class="flex items-center pt-20"
                          v-if="friend.user_id === 'accept'"
                        >
                          <text class="text-28 color-666">组队金额：</text>
                          <text class="text-28 color-333">{{
                            message.unit_price
                          }}</text>
                        </view>
                        <view
                          class="flex items-center px-30 pt-30"
                          v-if="friend.user_id === 'accept'"
                        >
                          <custom-button
                            :disabled="isAcceptOrderButtonDisabled(message)"
                            height="68"
                            size="28"
                            @click="handleRespond(message)"
                          >
                            <view
                              class="flex items-center justify-center gap-10"
                            >
                              <text class="text-28 color-fff">{{
                                getOrderButtonText(message)
                              }}</text>
                              <up-count-down
                                v-if="showAcceptCountDown(message)"
                                :time="getRemainMs(message.expire_time)"
                                :format="getAcceptCountDownFormat(message)"
                                @change="
                                  onAcceptCountDownChange(message, $event)
                                "
                                @finish="onAcceptOrderExpire(message)"
                                :autoStart="true"
                                color="#ffffff"
                                separator-color="#ffffff"
                              />
                            </view>
                          </custom-button>
                        </view>
                        <view
                          class="flex items-center px-30 pt-30"
                          v-if="friend.user_id === 'withhold'"
                        >
                          <custom-button
                            :disabled="
                              message.is_responded ||
                              message.status !== 'active'
                            "
                            height="68"
                            size="28"
                            @click="handleRespond(message)"
                          >
                            <view
                              class="flex items-center justify-center gap-10"
                            >
                              <text class="text-28 color-fff">{{
                                getButtonText(message)
                              }}</text>
                              <up-count-down
                                v-if="
                                  !message.is_responded &&
                                  message.status === 'active' &&
                                  message.expire_time
                                "
                                :time="message.expire_time * 1000 - Date.now()"
                                format="mm:ss"
                                @finish="message.status = 'closed'"
                                :autoStart="true"
                                color="#ffffff"
                                separator-color="#ffffff"
                              />
                            </view>
                          </custom-button>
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

    <!-- Modal -->
    <custom-modal
      v-model:show="showModal"
      :title="modalTitle"
      :content="modalContent"
      @confirm="onModalConfirm"
    ></custom-modal>
  </view>
</template>

<script setup>
import { ref, nextTick, reactive } from "vue";
import { onLoad, onUnload } from "@dcloudio/uni-app";
import { formatChatTime, toast } from "@/utils/common";
import { useOrderStore } from "@/store/order";
import {
  buildAcceptNotifyImTo,
  isMultiAccompanyOrder,
} from "@/utils/orderChat.js";

const orderStore = useOrderStore();
const paging = ref(null);
const friend = ref({});
const history = ref({
  messages: [],
});

// Modal state
const showModal = ref(false);
const modalTitle = ref("");
const modalContent = ref("");
const currentMessage = ref(null);

const HOUR_MS = 60 * 60 * 1000;
const countDownFormatMap = reactive({});

const getRemainMs = (expireTime) => {
  const t = Number(expireTime);
  if (!t) return 0;
  return Math.max(0, t * 1000 - Date.now());
};

const getMessageKey = (message) => {
  const key = message?.id ?? message?.messageId ?? message?.order_id;
  return key !== undefined && key !== null ? String(key) : "";
};

const getAcceptCountDownFormat = (message) => {
  const key = getMessageKey(message);
  if (key && countDownFormatMap[key]) return countDownFormatMap[key];
  return getRemainMs(message?.expire_time) < HOUR_MS ? "mm:ss" : "HH:mm:ss";
};

const onAcceptCountDownChange = (message, timeData) => {
  const key = getMessageKey(message);
  if (!key || !timeData) return;
  countDownFormatMap[key] =
    timeData.days === 0 && timeData.hours === 0 ? "mm:ss" : "HH:mm:ss";
};

onLoad((options) => {
  const userId = decodeURIComponent(options.to);
  // 根据 userId 设置头像和名称
  if (userId === "accept") {
    friend.value = {
      user_id: "accept",
      nickname: "接单通知",
      avatar: `/static/images/accept.png`,
    };
  } else if (userId === "withhold") {
    friend.value = {
      user_id: "withhold",
      nickname: "扣单通知",
      avatar: `/static/images/withhold.png`,
    };
  } else {
    // Fallback if needed
    friend.value = {
      user_id: userId,
      nickname: "通知",
      avatar: `${uni.$imageURL}/app-static/message/message_text.png`,
    };
  }

  nextTick(() => {
    paging.value.reload();
    initialGoEasyListeners();
  });
});

onUnload(() => {
  //退出聊天页面之前，清空监听器
  if (uni.$IM_EVENT) {
    uni.$goEasy.im.off(
      uni.$IM_EVENT.PRIVATE_MESSAGE_RECEIVED,
      onMessageReceived,
    );
  }
});

// z-paging 数据查询
const queryList = (pageNo, pageSize) => {
  const request =
    friend.value.user_id === "withhold"
      ? "getWithholdOrderList"
      : "getAcceptableOrderList";
  uni.$api[request]({
    page: pageNo,
    limit: pageSize,
  })
    .then((res) => {
      // 处理过期时间
      paging.value.complete(res.data.list);
      if (pageNo === 1) {
        markPrivateMessageAsRead();
      }
    })
    .catch((err) => {
      paging.value.complete(false);
    });
};
const sendMessage = (message) => {
  uni.$goEasy.im.sendMessage({
    message: message,
    onSuccess: function () {
      //发送成功
      console.log("Message sent successfully.", message);
    },
    onFailed: function (error) {
      //发送失败
      console.log(
        "Failed to send message，code:" + error.code + ",error" + error.content,
      );
    },
  });
};
/** 当前陪玩在订单中的参与状态（优先于 order_status） */
const getMyParticipantStatus = (message) => {
  const ps = message?.my_participant_status;
  if (ps) return String(ps).toLowerCase();
  return "";
};

const isMyParticipantPending = (message) => {
  const ps = getMyParticipantStatus(message);
  if (ps) return ps === "pending";
  return message?.order_status === "pending";
};

const isMyParticipantAccepted = (message) => {
  const ps = getMyParticipantStatus(message);
  if (ps) return ps === "accepted";
  return message?.order_status === "accepted";
};

const handleRespond = (item) => {
  if (friend.value.user_id === "accept") {
    // 接单通知逻辑
    if (isMyParticipantPending(item)) {
      // 立即接单
      uni.$api
        .acceptOrder({
          order_id: item.order_id,
        })
        .then((res) => {
          if (res.code === 1) {
            toast("接单成功");

            const imTo = buildAcceptNotifyImTo(item);
            uni.$goEasy.im.createCustomMessage({
              type: "accept_orders",
              payload: {
                text: "我已接单，请问什么时候开始？",
                order_id: item.order_id,
                applicant_type: "accompany",
              },
              to: imTo,
              notification: {
                title: isMultiAccompanyOrder(item)
                  ? "陪玩已在群聊接单"
                  : "陪玩已接单",
                body: "陪玩已接单，请问什么时候开始？",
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
                console.log("接单通知消息发送成功", message);
                sendMessage(message);
              },
              onFailed: (error) => {
                console.log("接单通知消息发送失败", error);
              },
            });

            item.my_participant_status = "accepted";
            item.order_status = "accepted";
            orderStore.setUpdatedOrder(
              {
                order_id: item.order_id,
                order_status: "accepted",
                my_participant_status: "accepted",
              },
              "accompany_order",
            );
          }
        });
    } else if (
      isMyParticipantAccepted(item) &&
      item.order_status === "accepted"
    ) {
      // 开始服务 - 弹窗确认
      currentMessage.value = item;
      modalTitle.value = "温馨提示";
      modalContent.value = "确定要开始服务吗？开始后订单状态将变更为服务中";
      showModal.value = true;
    }
  } else {
    // 扣单逻辑
    uni.$api
      .respondWithholdOrder({
        withhold_id: item.id,
      })
      .then((res) => {
        if (res.code === 1) {
          toast("扣单成功");
          paging.value.reload();
        }
      })
      .catch((err) => {
        const index = history.value.messages.findIndex(
          (msg) => msg.id === item.id,
        );
        if (index !== -1) {
          history.value.messages[index].status = "closed";
        }
      });
  }
};

const onModalConfirm = async () => {
  if (!currentMessage.value) return;
  uni.showLoading({ title: "处理中" });
  try {
    const item = currentMessage.value;
    await uni.$api.startService({ order_id: item.order_id });
    toast("服务已开始");

    const imTo = buildAcceptNotifyImTo(item);
    uni.$goEasy.im.createTextMessage({
      text: "服务已开始",
      to: imTo,
      notification: {
        title: isMultiAccompanyOrder(item)
          ? "陪玩已在群聊开始服务"
          : "陪玩已开始服务",
        body: "服务已开始",
        sound: "message",
        badge: "+1",
        vendorOptions: {
          huawei: { category: "EXPRESS" },
          oppo: { category: "IM" },
          xiaomi: { channel_id: "150488" },
          vivo: { classification: 1, category: "ORDER" },
          honor: { importance: "NORMAL" },
        },
      },
      onSuccess: (message) => {
        sendMessage(message);
      },
      onFailed: (error) => {
        console.log("开始服务群聊/私聊通知发送失败", error);
      },
    });

    item.my_participant_status = "playing";
    item.order_status = "playing";
    orderStore.setUpdatedOrder(
      {
        order_id: item.order_id,
        order_status: "playing",
        my_participant_status: "playing",
      },
      "accompany_order",
    );
    showModal.value = false;
  } catch (e) {
    console.error(e);
  } finally {
    uni.hideLoading();
  }
};

const renderMessageDate = (message, index) => {
  return formatChatTime(message.create_time * 1000);
};

const formatGender = (gender) => {
  const map = {
    none: "不限",
    male: "男",
    female: "女",
  };
  return map[gender] || gender;
};

const getOrderButtonText = (message) => {
  const { order_status, pay_status } = message;
  const ps = getMyParticipantStatus(message);

  if (pay_status === "refunded") return "用户已提交退款";
  if (pay_status === "unpaid") return "未支付";

  if (ps) {
    if (ps === "pending") return "立即接单";
    if (ps === "accepted") {
      if (isMultiAccompanyOrder(message) && order_status === "pending") {
        return "已接单，等待其他陪玩";
      }
      return "开始服务";
    }
    if (ps === "playing") return "服务中";
    if (ps === "finished" || ps === "completed") return "已完成";
    if (ps === "declined" || ps === "refunded") return "已拒单/已退款";
    if (ps === "cancelled") return "订单已取消";
  }

  if (order_status === "cancelled" || pay_status === "cancelled")
    return "订单已取消";
  if (order_status === "pending") return "立即接单";
  if (order_status === "accepted") return "开始服务";
  if (order_status === "playing") return "服务中";
  if (order_status === "completed") return "已完成";

  return "查看详情";
};

/** 接单按钮是否禁用 */
const isAcceptOrderButtonDisabled = (message) => {
  const ps = getMyParticipantStatus(message);
  const { order_status, pay_status } = message;

  if (
    pay_status === "refunded" ||
    pay_status === "unpaid" ||
    pay_status === "cancelled"
  )
    return true;
  if (order_status === "cancelled") return true;

  if (ps) {
    if (ps === "pending") return false;
    if (ps === "accepted") {
      if (isMultiAccompanyOrder(message) && order_status === "pending")
        return true;
      return order_status !== "accepted";
    }
    return true;
  }

  return !["pending", "accepted"].includes(order_status);
};

/** 待接单倒计时（仅本人 pending） */
const showAcceptCountDown = (message) => {
  if (!message?.expire_time || getRemainMs(message.expire_time) <= 0)
    return false;
  const ps = getMyParticipantStatus(message);
  if (ps) return ps === "pending";
  return message.order_status === "pending";
};

const onAcceptOrderExpire = (message) => {
  message.my_participant_status = "cancelled";
  if (message.order_status === "pending") {
    message.order_status = "cancelled";
  }
};

const getButtonText = (message) => {
  if (message.is_responded) return "已扣单";
  if (message.status === "active") return "立即扣单";
  if (message.status === "ordered") return "已下单";
  return "已结束";
};

const initialGoEasyListeners = () => {
  if (!uni.$IM_EVENT) {
    console.error("uni.$IM_EVENT is not defined");
    return;
  }
  // 监听私聊消息
  uni.$goEasy.im.on(uni.$IM_EVENT.PRIVATE_MESSAGE_RECEIVED, onMessageReceived);
};

const onMessageReceived = (message) => {
  // 简单刷新列表，因为通知类消息通常由服务端触发推送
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
