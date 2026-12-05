/**
 * GoEasy 群聊：subscribeGroup / unsubscribeGroup、入群欢迎语
 */
import { buildGroupAvatarCommaString, buildGroupChatTitle } from "@/utils/groupAvatarComposite.js";

const subscribedGroupIds = new Set();
const JOINED_STORAGE_PREFIX = "goeasy_group_joined_";

function getIm() {
  return uni.$goEasy?.im;
}

export function collectGroupIdsFromConversations(conversations) {
  const ids = [];
  (conversations || []).forEach((c) => {
    if (c?.type === "group" || c?.groupId) {
      const gid = String(c.groupId || c.id || "").trim();
      if (gid) ids.push(gid);
    }
  });
  return [...new Set(ids)];
}

/** 从 CONVERSATIONS_UPDATED / latestConversations 的 content 提取群 id */
export function collectGroupIdsFromConversationContent(content) {
  if (!content) return [];
  const ids = collectGroupIdsFromConversations(content.conversations);
  if (content.conversation) {
    ids.push(...collectGroupIdsFromConversations([content.conversation]));
  }
  if (content.groupId) {
    ids.push(String(content.groupId).trim());
  }
  return [...new Set(ids.filter(Boolean))];
}

/** 仅订阅尚未 subscribe 的群（避免重复调用） */
export async function ensureSubscribeGroupsFromConversations(content) {
  const ids = collectGroupIdsFromConversationContent(content);
  const pending = ids.filter((id) => !subscribedGroupIds.has(id));
  if (!pending.length) return true;
  return subscribeGoEasyGroups(pending);
}

function isGroupCreatedNotifyMessage(message) {
  return (
    message?.type === "message_notify" &&
    message?.payload?.scene === "accompany_group_created" &&
    Boolean(String(message?.payload?.group_id || "").trim())
  );
}

/** 从会话 lastMessage 提取群聊已创建并自动订阅（用户未打开消息通知页也能订阅） */
export async function processGroupCreatedFromConversationContent(content, user, composeAvatarUpload) {
  if (!content) return;
  const conversations = [...(content.conversations || [])];
  if (content.conversation) conversations.push(content.conversation);

  const seen = new Set();
  for (const c of conversations) {
    const lm = c?.lastMessage;
    if (!isGroupCreatedNotifyMessage(lm)) continue;
    const gid = String(lm.payload.group_id).trim();
    if (seen.has(gid)) continue;
    seen.add(gid);
    await joinOrderGroupOnCreated(lm.payload, user, composeAvatarUpload);
  }
}

export async function processGroupCreatedFromPrivateMessage(message, user, composeAvatarUpload) {
  if (!isGroupCreatedNotifyMessage(message)) return;
  await joinOrderGroupOnCreated(message.payload, user, composeAvatarUpload);
}

/** 会话更新：订阅已有群 + 处理 message 通知里的新建群 */
export async function ensureGroupChatReadyFromImContent(content, user, composeAvatarUpload) {
  await ensureSubscribeGroupsFromConversations(content);
  await processGroupCreatedFromConversationContent(content, user, composeAvatarUpload);
}

let groupCreatedPrivateHandler = null;

/** 全局监听私聊「群聊已创建」，收到即 subscribe（补全用户侧，不依赖打开消息通知页） */
export function bindGoEasyGroupCreatedAutoJoin(getUser, composeAvatarUpload) {
  const im = getIm();
  const imEvent = uni.$IM_EVENT;
  if (!im?.on || !imEvent?.PRIVATE_MESSAGE_RECEIVED) return;

  if (groupCreatedPrivateHandler) {
    try {
      im.off(imEvent.PRIVATE_MESSAGE_RECEIVED, groupCreatedPrivateHandler);
    } catch (e) {}
  }

  groupCreatedPrivateHandler = (message) => {
    if (!isGroupCreatedNotifyMessage(message)) return;
    const user = typeof getUser === "function" ? getUser() : getUser;
    void joinOrderGroupOnCreated(message.payload, user, composeAvatarUpload);
  };

  im.on(imEvent.PRIVATE_MESSAGE_RECEIVED, groupCreatedPrivateHandler);
}

export function unbindGoEasyGroupCreatedAutoJoin() {
  const im = getIm();
  const imEvent = uni.$IM_EVENT;
  if (!im?.off || !groupCreatedPrivateHandler || !imEvent?.PRIVATE_MESSAGE_RECEIVED) return;
  try {
    im.off(imEvent.PRIVATE_MESSAGE_RECEIVED, groupCreatedPrivateHandler);
  } catch (e) {}
  groupCreatedPrivateHandler = null;
}

let groupMessageAutoSubscribeHandler = null;

/** 收到群消息时补订阅，避免未订阅导致收不到后续消息 */
export function bindGoEasyGroupMessageAutoSubscribe() {
  const im = getIm();
  const imEvent = uni.$IM_EVENT;
  if (!im?.on || !imEvent?.GROUP_MESSAGE_RECEIVED) return;

  if (groupMessageAutoSubscribeHandler) {
    try {
      im.off(imEvent.GROUP_MESSAGE_RECEIVED, groupMessageAutoSubscribeHandler);
    } catch (e) {}
  }

  groupMessageAutoSubscribeHandler = (message) => {
    const groupId = String(message?.groupId || message?.to?.id || "").trim();
    if (!groupId || subscribedGroupIds.has(groupId)) return;
    void subscribeGoEasyGroups([groupId]);
  };

  im.on(imEvent.GROUP_MESSAGE_RECEIVED, groupMessageAutoSubscribeHandler);
}

export function unbindGoEasyGroupMessageAutoSubscribe() {
  const im = getIm();
  const imEvent = uni.$IM_EVENT;
  if (!im?.off || !groupMessageAutoSubscribeHandler || !imEvent?.GROUP_MESSAGE_RECEIVED) return;
  try {
    im.off(imEvent.GROUP_MESSAGE_RECEIVED, groupMessageAutoSubscribeHandler);
  } catch (e) {}
  groupMessageAutoSubscribeHandler = null;
}

export function subscribeGoEasyGroups(groupIds) {
  const ids = [...new Set((groupIds || []).map((id) => String(id).trim()).filter(Boolean))];
  if (!ids.length) return Promise.resolve(true);

  const im = getIm();
  if (!im?.subscribeGroup) {
    console.warn("[GoEasy] im.subscribeGroup 不可用");
    return Promise.resolve(false);
  }

  return new Promise((resolve) => {
    im.subscribeGroup({
      groupIds: ids,
      onSuccess() {
        ids.forEach((id) => subscribedGroupIds.add(id));
        console.log("[GoEasy] subscribeGroup 成功", ids);
        resolve(true);
      },
      onFailed(error) {
        console.log("[GoEasy] subscribeGroup 失败", error);
        resolve(false);
      },
    });
  });
}

export function unsubscribeGoEasyGroup(groupId) {
  const id = String(groupId || "").trim();
  if (!id) return Promise.resolve(true);

  const im = getIm();
  if (!im?.unsubscribeGroup) return Promise.resolve(false);

  return new Promise((resolve) => {
    im.unsubscribeGroup({
      groupId: id,
      onSuccess() {
        subscribedGroupIds.delete(id);
        resolve(true);
      },
      onFailed() {
        resolve(false);
      },
    });
  });
}

export function getSubscribedGroupIds() {
  return [...subscribedGroupIds];
}

/** IM 断线后清空本地订阅缓存，重连后需重新 subscribeGroup */
export function clearSubscribedGroupCache() {
  subscribedGroupIds.clear();
}

function hasJoinedGroup(groupId) {
  return Boolean(uni.getStorageSync(JOINED_STORAGE_PREFIX + groupId));
}

function markJoinedGroup(groupId) {
  try {
    uni.setStorageSync(JOINED_STORAGE_PREFIX + groupId, Date.now());
  } catch (e) {
    console.warn("[GoEasy] markJoinedGroup storage fail", e);
  }
}

/**
 * 构建群会话 data（avatar 为逗号分隔的多头像路径，便于会话列表拼图展示）
 * @param {object} payload message_notify payload
 * @param {string} [compositeAvatarUrl] 合成上传后的单图路径（无成员列表时兜底）
 */
export function buildGroupConversationData(payload, compositeAvatarUrl) {
  const title = buildGroupChatTitle(payload);
  const members = payload?.member_avatars || [];
  let avatar = buildGroupAvatarCommaString(members);
  if (!avatar && compositeAvatarUrl) {
    avatar = String(compositeAvatarUrl).trim();
  }
  if (!avatar && members[0]?.avatar) {
    avatar = String(members[0].avatar).trim();
  }
  return {
    name: title,
    avatar,
  };
}

function sendGroupTextMessage({ groupId, text, data, notification }) {
  const im = getIm();
  if (!im?.createTextMessage) return Promise.resolve(false);

  return new Promise((resolve) => {
    im.createTextMessage({
      text,
      to: {
        id: String(groupId),
        type: uni.$IM_SCENE.GROUP,
        data,
      },
      notification,
      onSuccess: (message) => {
        im.sendMessage({
          message,
          onSuccess: () => resolve(true),
          onFailed: () => resolve(false),
        });
      },
      onFailed: () => resolve(false),
    });
  });
}

/**
 * 群聊已创建：订阅 + 发送「我已加入群聊」（每群仅一次）
 * @param {object} payload accompany_group_created 的 payload
 * @param {object} user 当前用户 userinfo
 * @param {(members: Array) => Promise<string>} composeAvatarUpload 合成头像并上传，返回相对路径
 */
export async function joinOrderGroupOnCreated(payload, user, composeAvatarUpload) {
  const groupId = String(payload?.group_id || "").trim();
  if (!groupId) return false;

  await subscribeGoEasyGroups([groupId]);

  if (hasJoinedGroup(groupId)) {
    return true;
  }

  let compositeUrl = "";
  if (typeof composeAvatarUpload === "function" && Array.isArray(payload?.member_avatars) && payload.member_avatars.length) {
    try {
      compositeUrl = await composeAvatarUpload(payload.member_avatars);
    } catch (e) {
      console.warn("[GoEasy] compose group avatar fail", e);
    }
  }

  const conversationData = buildGroupConversationData(payload, compositeUrl);
  const nickname = user?.nickname || "用户";
  const joinText = `${nickname} 已加入群聊`;

  const ok = await sendGroupTextMessage({
    groupId,
    text: joinText,
    data: conversationData,
    notification: {
      title: nickname + "加入了群聊",
      body: joinText,
      sound: "message",
      badge: "+1",
      vendorOptions: {
        huawei: { category: "IM" },
        oppo: { category: "IM" },
        xiaomi: { channel_id: "150488" },
        vivo: { classification: 1, category: "IM" },
        honor: { importance: "NORMAL" },
      },
    },
  });

  if (ok) {
    markJoinedGroup(groupId);
  }
  return ok;
}

/** 从历史/实时消息里处理「群聊已创建」 */
export async function processGroupCreatedNotifyMessages(messages, user, composeAvatarUpload) {
  if (!Array.isArray(messages) || !messages.length) return;
  const seen = new Set();
  for (const msg of messages) {
    if (msg?.type !== "message_notify") continue;
    if (msg?.payload?.scene !== "accompany_group_created") continue;
    const gid = String(msg?.payload?.group_id || "");
    if (!gid || seen.has(gid)) continue;
    seen.add(gid);
    await joinOrderGroupOnCreated(msg.payload, user, composeAvatarUpload);
  }
}
