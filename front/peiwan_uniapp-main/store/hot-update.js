import { defineStore } from "pinia";
import { ref, computed } from "vue";
import { toast } from "@/utils/common";
import storage from "@/utils/storage";
import { useVersionStore } from "@/store/version";

// ========================
// 热更新( WGT ) Store
// - 接口：/api/hotUpdate/latest (uni.$api.getHotUpdateLatest)
// - 服务端返回：{ version, is_force, update_desc, wgt_url }
//
// 当前采用的版本策略（你希望每次发 WGT 都修改 manifest.json 的 versionName）：
// - 本地版本：使用 plus.runtime.getProperty(plus.runtime.appid) 获取 version/versionCode
// - 线上版本：使用接口返回的 version（如 1.0.13.001）
// - 判断是否更新：对比线上 version 与本地 version（优先用可递增的 versionCode 逻辑）
//
// 注意：
// - WGT 安装校验会校验 version/versionCode（不同平台细节不同），不满足要求会报 -1205 等错误
// ========================

const STORAGE_IGNORE_VERSION_KEY = "hot_update_ignore_version";
const STORAGE_LAST_CHECK_AT_KEY = "hot_update_last_check_at";
const STORAGE_VERSION_STATE_KEY = "hot_update_version_state";
const POPUP_COOLDOWN_MS = 12 * 60 * 60 * 1000;

const normalizeVersion = (v) => String(v || "").trim().replace(/^v/i, "");

// 版本对比：支持 1.0.13.001 这种格式（按 . 拆分逐位比较）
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

const versionToCode = (v) => {
  const va = normalizeVersion(v);
  if (!va) return 0;
  const parts = va.split(".").map((n) => parseInt(n, 10) || 0);
  const major = parts[0] ?? 0;
  const minor = parts[1] ?? 0;
  const patch = parts[2] ?? 0;
  const hot = parts[3] ?? 0;
  return major * 1000000000 + minor * 1000000 + patch * 1000 + hot;
};

export const useHotUpdateStore = defineStore("hotUpdate", () => {
  const versionStore = useVersionStore();

  // 服务端最新热更新信息
  const latest = ref({
    version: "",
    is_force: 0,
    update_desc: "",
    wgt_url: "",
  });

  // 当前安装包版本(基座版本号)，优先使用 plus.runtime.version（APP 环境）
  const currentVersion = ref("");
  const showModal = ref(false);
  const checking = ref(false);
  const installing = ref(false);
  const lastCheckAt = ref(Number(storage.get(STORAGE_LAST_CHECK_AT_KEY, 0) || 0));

  const enabled = computed(() => typeof plus !== "undefined");
  const getState = computed(() => versionStore.getState);
  const canPopup = computed(() => {
    return enabled.value && getState.value;
  });

  const getVersionStateMap = () => {
    const raw = storage.get(STORAGE_VERSION_STATE_KEY, {});
    if (raw && typeof raw === "object") return raw;
    return {};
  };

  const setVersionStateMap = (map) => {
    storage.set(STORAGE_VERSION_STATE_KEY, map || {}, 0);
  };

  const getVersionState = (version) => {
    const v = String(version || "").trim();
    if (!v) return { rejectCount: 0, snoozeUntil: 0 };
    const map = getVersionStateMap();
    const st = map?.[v] || {};
    return {
      rejectCount: Number(st.rejectCount) || 0,
      snoozeUntil: Number(st.snoozeUntil) || 0,
    };
  };

  const setVersionState = (version, nextState) => {
    const v = String(version || "").trim();
    if (!v) return;
    const map = getVersionStateMap();
    map[v] = {
      rejectCount: Number(nextState?.rejectCount) || 0,
      snoozeUntil: Number(nextState?.snoozeUntil) || 0,
    };
    setVersionStateMap(map);
  };

  const clearVersionState = (version) => {
    const v = String(version || "").trim();
    if (!v) return;
    const map = getVersionStateMap();
    if (map?.[v]) {
      delete map[v];
      setVersionStateMap(map);
    }
  };

  const recordReject = () => {
    if (!canPopup.value) return;
    const v = String(latest.value?.version || "").trim();
    if (!v) return;
    const now = Date.now();
    const st = getVersionState(v);
    const nextCount = Math.min(2, (Number(st.rejectCount) || 0) + 1);
    setVersionState(v, {
      rejectCount: nextCount,
      snoozeUntil: nextCount === 1 ? now + POPUP_COOLDOWN_MS : 0,
    });
  };

  // 是否强制更新（服务端控制）
  const isForce = computed(() => Number(latest.value?.is_force) === 1);

  // 是否存在更新：
  const hasUpdate = computed(() => {
    if (!enabled.value) return false;
    const server = String(latest.value?.version || "");
    const local = String(currentVersion.value || "");
    if (!server || !local) return false;

    const localCode = versionToCode(local);
    const serverCode = versionToCode(server);
    if (localCode > 0 && serverCode > 0) return serverCode > localCode;

    return compareVersion(server, local) > 0;
  });

  // 是否忽略过这个版本（避免频繁弹窗）
  const shouldShowModal = computed(() => {
    if (!canPopup.value) return false;
    if (!hasUpdate.value) return false;
    const v = String(latest.value?.version || "");
    if (!v) return false;
    if (isForce.value) return true;

    const st = getVersionState(v);
    if (Number(st.rejectCount) >= 2) return false;
    const until = Number(st.snoozeUntil) || 0;
    if (until > 0 && Date.now() < until) return false;
    return true;
  });

  // 给组件绑定的展示状态：强制更新时不允许关闭
  const modalVisible = computed({
    get: () => showModal.value,
    set: (val) => {
      if (!val && isForce.value) return;
      if (!val && showModal.value && !isForce.value) {
        recordReject();
      }
      showModal.value = !!val;
    },
  });

  const clearIgnoredVersion = () => {
    storage.remove(STORAGE_IGNORE_VERSION_KEY);
  };

  // 缓存服务端最新信息
  const setLatest = (data) => {
    latest.value = {
      version: String(data?.version || ""),
      is_force: Number(data?.is_force) || 0,
      update_desc: String(data?.update_desc || ""),
      wgt_url: String(data?.wgt_url || ""),
    };
  };

  // 拉取服务端最新热更新信息
  const fetchLatest = async () => {
    const res = await uni.$api.getHotUpdateLatest();
    if (res?.code !== 1) throw new Error(res?.msg || "获取热更新失败");
    setLatest(res?.data || {});
    return latest.value;
  };

  // 同步当前安装包版本（基座版本）
  const syncCurrentVersion = async () => {
    if (typeof plus !== "undefined" && plus && plus.runtime && typeof plus.runtime.getProperty === "function") {
      await new Promise((resolve) => {
        plus.runtime.getProperty(plus.runtime.appid, (wgtInfo) => {
          currentVersion.value = String(wgtInfo?.version || plus.runtime.version || "");
          resolve();
        });
      });
      return currentVersion.value;
    }

    const sysInfo = uni.getSystemInfoSync();
    currentVersion.value = String(sysInfo?.appVersion || "");
    return currentVersion.value;
  };

  // 检查是否有更新并决定是否弹窗
  // - force: 是否忽略节流，立即检查
  // - throttleMs: 节流窗口，避免 onShow 高频触发请求
  const checkLatestAndOpen = async (options = {}) => {
    const { force = false, throttleMs = 12 * 60 * 60 * 1000, openModal = true } = options || {};
    if (checking.value) return;

    if (!enabled.value) {
      showModal.value = false;
      return;
    }

    if (!getState.value) {
      showModal.value = false;
      return;
    }

    await syncCurrentVersion();

    const effectiveForce = force || !String(latest.value?.version || "").trim();

    const now = Date.now();
    const last = Number(storage.get(STORAGE_LAST_CHECK_AT_KEY, lastCheckAt.value) || 0);
    lastCheckAt.value = last;
    if (!effectiveForce && now - last < throttleMs) {
      if (openModal) showModal.value = shouldShowModal.value;
      return;
    }
    lastCheckAt.value = now;
    storage.set(STORAGE_LAST_CHECK_AT_KEY, now, 0);

    checking.value = true;
    try {
      await fetchLatest();
      if (openModal) showModal.value = shouldShowModal.value;
    } catch (e) {
    } finally {
      checking.value = false;
    }
  };

  const cancelUpdate = () => {
    if (isForce.value) return;
    recordReject();
    showModal.value = false;
  };

  // 下载并安装 WGT（APP 环境）
  const downloadAndInstall = async () => {
    if (!enabled.value) {
      toast("请在APP内使用热更新");
      return;
    }
    const url = String(latest.value?.wgt_url || "").trim();
    if (!url) {
      toast("更新地址为空");
      return;
    }

    const canInstall = typeof plus !== "undefined" && plus && plus.runtime && typeof plus.runtime.install === "function";
    if (!canInstall) {
      toast("请在APP内使用热更新");
      return;
    }

    installing.value = true;
    clearIgnoredVersion();
    clearVersionState(String(latest.value?.version || ""));

    try {
      // if (!canInstallForCurrentBase.value) {
      //   toast("请先更新到最新安装包版本");
      //   return;
      // }
      const { tempFilePath, statusCode } = await new Promise((resolve, reject) => {
        uni.downloadFile({
          url,
          success: (r) => resolve(r),
          fail: reject,
        });
      });
      if (Number(statusCode) !== 200 || !tempFilePath) {
        toast("下载更新失败");
        return;
      }

      await new Promise((resolve, reject) => {
        plus.runtime.install(
          tempFilePath,
          { force: false },
          () => resolve(),
          (err) => reject(err)
        );
      });
      plus.runtime.restart();
    } catch (e) {
      const msg = String(e?.message || e?.msg || "");
      if (msg.includes("version") && msg.includes("不匹配")) {
        toast("WGT版本不匹配，请先确认本机安装包版本与本次WGT的manifest版本一致");
      } else {
        toast("安装更新失败");
      }
    } finally {
      installing.value = false;
    }
  };

  return {
    latest,
    currentVersion,
    checking,
    installing,
    enabled,
    canPopup,
    isForce,
    hasUpdate,
    shouldShowModal,
    modalVisible,
    checkLatestAndOpen,
    cancelUpdate,
    downloadAndInstall,
  };
});
