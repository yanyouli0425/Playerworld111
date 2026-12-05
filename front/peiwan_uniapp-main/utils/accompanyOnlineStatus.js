/** 陪玩在线状态：online 在线 / busy 接单中 / offline 离线 */

const STATUS_META = {
  online: { label: "在线", dotClass: "bg-lv", textClass: "color-lv" },
  busy: { label: "接单中", dotClass: "bg-orange", textClass: "color-orange" },
  offline: { label: "离线", dotClass: "bg-999", textClass: "color-999" },
};

/** 归一化为 online | busy | offline（字段 online_state） */
export function normalizeOnlineStatus(state) {
  if (state === true) return "online";
  if (state === false || state == null || state === "") return "offline";
  const s = String(state).toLowerCase();
  if (s === "online" || s === "busy" || s === "offline") return s;
  return "offline";
}

export function getOnlineStatusMeta(status) {
  return STATUS_META[normalizeOnlineStatus(status)] || STATUS_META.offline;
}

export function getOnlineStatusLabel(status) {
  return getOnlineStatusMeta(status).label;
}

export function getOnlineStatusDotClass(status) {
  return getOnlineStatusMeta(status).dotClass;
}

export function getOnlineStatusTextClass(status) {
  return getOnlineStatusMeta(status).textClass;
}

/** 详情顶栏（半透明底）：在线/离线白字，接单中橙色 */
export function getOnlineStatusGlassTextClass(status) {
  const key = normalizeOnlineStatus(status);
  if (key === "busy") return "color-orange";
  return "color-fff";
}
