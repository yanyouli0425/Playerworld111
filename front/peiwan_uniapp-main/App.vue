<script setup>
import { computed, watch, ref } from "vue";
import { onLaunch, onShow, onHide } from "@dcloudio/uni-app";
import { useLoginStore } from "@/store/login";
import { useUserStore } from "@/store/user";
import { useChatStore } from "@/store/chat";
import { useVersionStore } from "@/store/version";
import { useHotUpdateStore } from "@/store/hot-update";
import { useUpdateStore } from "@/store/update";
import {
  ensureGroupChatReadyFromImContent,
  bindGoEasyGroupMessageAutoSubscribe,
  bindGoEasyGroupCreatedAutoJoin,
  clearSubscribedGroupCache,
} from "@/utils/goeasyGroup.js";
const loginStore = useLoginStore();
const userStore = useUserStore();
const chatStore = useChatStore();
const versionStore = useVersionStore();
const hotUpdateStore = useHotUpdateStore();
const updateStore = useUpdateStore();
const isLogin = computed(() => loginStore.isLogin);
const userinfo = computed(() => userStore.userinfo);
const connectedImUserId = ref("");
const isConnecting = ref(false);
const notificationBound = ref(false);
onLaunch(async () => {
  try {
    uni.hideTabBar();
    uni.$off("__APP_UPDATE_PREFETCH__");
    uni.$on("__APP_UPDATE_PREFETCH__", async (payload) => {
      try {
        await prefetchUpdateInfo({ force: true });
      } finally {
        if (payload && typeof payload.done === "function") payload.done();
      }
    });
    await prefetchUpdateInfo();
    if (isLogin.value) {
      userStore.getAllUser(true);
    }
  } catch (err) {
    console.log(err);
  }
});

const normalizeVersion = (v) =>
  String(v || "")
    .trim()
    .replace(/^v/i, "");

const compareVersion = (a, b) => {
  const va = normalizeVersion(a);
  const vb = normalizeVersion(b);
  if (!va && !vb) return 0;
  if (!va) return -1;
  if (!vb) return 1;

  const pa = va.split(".").map((n) => parseInt(n, 10) || 0);
  const pb = vb.split(".").map((n) => parseInt(n, 10) || 0);
  const len = Math.max(pa.length, pb.length);
  for (let i = 0; i < len; i++) {
    const na = pa[i] ?? 0;
    const nb = pb[i] ?? 0;
    if (na > nb) return 1;
    if (na < nb) return -1;
  }
  return 0;
};

const isIosPlatform = () => {
  const platform = String(uni.getSystemInfoSync()?.platform || "").toLowerCase();
  return platform === "ios";
};

const decideAndOpenUpdateModal = () => {
  const hotEligible = !!hotUpdateStore.shouldShowModal;
  const storeEligible = !!updateStore.hasUpdate;

  if (!hotEligible && !storeEligible) {
    hotUpdateStore.modalVisible = false;
    updateStore.modalVisible = false;
    return;
  }

  if (hotEligible && !storeEligible) {
    updateStore.modalVisible = false;
    hotUpdateStore.modalVisible = true;
    return;
  }

  if (!hotEligible && storeEligible) {
    hotUpdateStore.modalVisible = false;
    updateStore.modalVisible = true;
    return;
  }

  const hotV = String(hotUpdateStore.latest?.version || "");
  const storeV = String(updateStore.update?.latest_version || "");
  if (compareVersion(hotV, storeV) > 0) {
    updateStore.modalVisible = false;
    hotUpdateStore.modalVisible = true;
    return;
  }
  hotUpdateStore.modalVisible = false;
  updateStore.modalVisible = true;
};
const getState = computed(() => versionStore.getState);
const prefetchUpdateInfo = async (options = {}) => {
  const { force = false } = options || {};
  await versionStore.getVersion({ force });
  if (!getState.value) {
    hotUpdateStore.modalVisible = false;
    updateStore.modalVisible = false;
    return;
  }
  const tasks = [updateStore.getUpdate({ force })];
  tasks.push(hotUpdateStore.checkLatestAndOpen({ force, openModal: false }));
  await Promise.all(tasks);
  decideAndOpenUpdateModal();
};

const parseDeepLink = (options) => {
  try {
    const query = options?.query || {};
    const route = query.route || "";
    const params = { ...query };
    delete params.route;
    if (route) return { route, params };

    if (typeof plus !== "undefined") {
      const args = String(plus.runtime?.arguments || "");
      if (!args) return null;
      const qIndex = args.indexOf("?");
      const queryStr = qIndex !== -1 ? args.slice(qIndex + 1) : args;
      const map = {};
      queryStr.split("&").forEach((pair) => {
        const [k, v] = pair.split("=");
        if (!k) return;
        map[decodeURIComponent(k)] = decodeURIComponent(v || "");
      });
      const r = map.route || "";
      if (!r) return null;
      delete map.route;
      return { route: r, params: map };
    }
  } catch (e) { }
  return null;
};

const openRouteFromLink = (payload) => {
  if (!payload?.route) return;
  uni.navigateTo({
    url: payload.route,
    params: payload.params || {},
  });
};

const setUnreadAmount = (content) => {
  const unreadTotal = content?.unreadTotal ?? 0;
  chatStore.setTotalUnreadCount(unreadTotal);
};

/** 会话列表变更：更新未读 + 自动订阅群聊 */
const onConversationsUpdated = (content) => {
  setUnreadAmount(content);
  void ensureGroupChatReadyFromImContent(content, userStore.userinfo, null);
};

const loadConversations = () => {
  uni.$goEasy.im.latestConversations({
    onSuccess: (result) => {
      console.log("uni.$goEasy", result);
      const content = result.content;
      onConversationsUpdated(content);
    },
    onFailed: (error) => {
      console.log("获取最新会话列表失败, error:", error);
    },
  });
};

const markMessageAsRead = (item) => {
  uni.$goEasy.im.markMessageAsRead({
    id: item.senderId,
    type: uni.$IM_SCENE.PRIVATE,
    onSuccess: () => {
      console.log("标记私聊已读成功");
    },
    onFailed: (error) => {
      console.log("标记私聊已读失败", error);
    },
  });
};

const bindNotificationClickOnce = () => {
  if (notificationBound.value) return;
  if (!uni.$goEasy?.onClickNotification) return;
  notificationBound.value = true;
  uni.$goEasy.onClickNotification((message) => {
    console.log("Clicked notification message - ", message);
    if (message.type === "withhold" || message.type === "accept") {
      uni.navigateTo({
        url: `/pages/message/orderNotification`,
        params: {
          to: message.senderId,
        },
      });
    } else if (message.type === "activity") {
      markMessageAsRead(message);
      uni.navigateTo({
        url: "/pages/message/platformActivity",
        params: {},
      });
    } else if (message.type === "message") {
      markMessageAsRead(message);
      uni.navigateTo({
        url: "/pages/message/messageNotification",
        params: {},
      });
    } else if (message.type === "interaction") {
      markMessageAsRead(message);
      uni.navigateTo({
        url: "/pages/message/interaction",
        params: {},
      });
    } else {
      const to = message.senderId.indexOf("-admin") !== -1 ? "platform" : message.senderId;
      uni.navigateTo({
        url: `/pages/message/privateChat`,
        params: {
          to: to,
          type: message.toType,
        },
      });
    }
  });
};

const bindConversationListener = () => {
  if (!uni.$goEasy?.im) return;
  try {
    uni.$goEasy.im.off(uni.$IM_EVENT.CONVERSATIONS_UPDATED, onConversationsUpdated);
  } catch (e) { }
  uni.$goEasy.im.on(uni.$IM_EVENT.CONVERSATIONS_UPDATED, onConversationsUpdated);
  bindGoEasyGroupMessageAutoSubscribe();
  bindGoEasyGroupCreatedAutoJoin(() => userStore.userinfo, null);
};

const disconnectGoEasy = () => {
  return new Promise((resolve) => {
    try {
      if (!uni.$goEasy?.getConnectionStatus) return resolve(false);
      const status = uni.$goEasy.getConnectionStatus();
      if (status === "disconnected") {
        connectedImUserId.value = "";
        clearSubscribedGroupCache();
        resolve(true);
        return;
      }
      uni.$goEasy.disconnect({
        onSuccess: function () {
          connectedImUserId.value = "";
          clearSubscribedGroupCache();
          resolve(true);
        },
        onFailed: function () {
          connectedImUserId.value = "";
          clearSubscribedGroupCache();
          resolve(false);
        },
      });
    } catch (e) {
      connectedImUserId.value = "";
      resolve(false);
    }
  });
};

const connectGoEasy = (user) => {
  return new Promise((resolve) => {
    if (!user?.id) return resolve(false);
    if (isConnecting.value) return resolve(false);
    if (!uni.$goEasy?.connect) return resolve(false);
    isConnecting.value = true;

    uni.$goEasy.connect({
      id: user.id,
      data: {
        name: user.nickname,
        avatar: user.avatar,
      },
      onSuccess: () => {
        connectedImUserId.value = String(user.id);
        isConnecting.value = false;
        bindConversationListener();
        loadConversations();
        resolve(true);
      },
      onFailed: () => {
        isConnecting.value = false;
        resolve(false);
      },
    });
  });
};

const ensureGoEasyConnected = async (user) => {
  try {
    if (!uni.$goEasy) return;
    bindNotificationClickOnce();
    const targetId = user?.id ? String(user.id) : "";
    if (!targetId) {
      await disconnectGoEasy();
      return;
    }

    if (!uni.$goEasy?.getConnectionStatus) return;
    const status = uni.$goEasy.getConnectionStatus();
    if (status === "connected" && connectedImUserId.value === targetId) {
      bindConversationListener();
      loadConversations();
      return;
    }

    await disconnectGoEasy();
    await connectGoEasy(user);
  } catch (e) { }
};

onShow(async (options) => {
  uni.hideTabBar();
  await prefetchUpdateInfo();
  // #ifdef APP-PLUS
  const payload = parseDeepLink(options);
  if (payload) {
    openRouteFromLink(payload);
  }
  // #endif
});

onHide(() => {
  console.log("App Hide");
});
watch(
  () => isLogin.value,
  async (val) => {
    if (!val) await ensureGoEasyConnected(null);
  },
  { immediate: true },
);

watch(
  () => ({
    id: userinfo.value?.id,
    nickname: userinfo.value?.nickname,
    avatar: userinfo.value?.avatar,
  }),
  async (val) => {
    if (!isLogin.value) return;
    if (!val?.id) return;
    await ensureGoEasyConnected(val);
  },
  { immediate: true, deep: true },
);
</script>

<style lang="scss">
@import "@/uni_modules/uview-plus/index.scss";
@import "@/styles/atomic.scss";

// 每个页面已经设置了高度，只需要最外层的view设置高度百分百，即可生效
// #ifndef APP-NVUE
page {
  height: 100vh;
  background-color: #f7f8fa;
  box-sizing: border-box;
}

// #endif
/* #ifdef H5 */

page {
  height: 100%;
  box-sizing: border-box;
}

/* #endif */

// 页面内设置.container高度100% 或 class="height-100"，即可做到页面内容百分百高度
// #ifndef APP-NVUE
pre,
.pre {
  line-height: 1.5;
  white-space: pre-wrap;
}

// #endif
</style>
