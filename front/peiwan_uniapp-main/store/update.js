import { defineStore } from "pinia";
import { ref, computed } from "vue";
import { toast } from "@/utils/common";
import { versionName } from "@/config";
import userApi from "@/api/user";
import storage from "@/utils/storage";

const STORAGE_LAST_CHECK_AT_KEY = "store_update_last_check_at";

const normalizeVersion = (v) => String(v || "").trim().replace(/^v/i, "");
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

const getAndroidPackageName = () => {
  if (typeof plus === "undefined") return "";
  try {
    if (!plus.android || !plus.android.runtimeMainActivity) return "";
    const main = plus.android.runtimeMainActivity();
    if (!main || !main.getPackageName) return "";
    return String(main.getPackageName());
  } catch (e) {
    return "";
  }
};

const tryOpenUrls = (urls) => {
  if (!urls || !urls.length) return false;
  if (typeof plus === "undefined") {
    toast("请在APP内使用版本更新");
    return false;
  }
  const openAt = (index) => {
    if (index >= urls.length) {
      toast("无法打开应用市场");
      return;
    }
    plus.runtime.openURL(
      urls[index],
      (err) => {
        if (err) openAt(index + 1);
      },
      ""
    );
  };
  openAt(0);
  return true;
};

export const useUpdateStore = defineStore("update", () => {
  const update = ref({
    current_version: "",
    has_update: false,
    latest_version: "",
    platform: "",
    update_desc: "",
  });

  const localVersion = ref("");
  const showModal = ref(false);
  const checking = ref(false);
  const lastCheckAt = ref(Number(storage.get(STORAGE_LAST_CHECK_AT_KEY, 0) || 0));

  const setUpdate = (info) => (update.value = info || {});

  const syncLocalVersion = async () => {
    if (typeof plus !== "undefined" && plus && plus.runtime && typeof plus.runtime.getProperty === "function") {
      await new Promise((resolve) => {
        plus.runtime.getProperty(plus.runtime.appid, (wgtInfo) => {
          localVersion.value = String(wgtInfo?.version || plus.runtime.version || "");
          resolve();
        });
      });
      return localVersion.value;
    }
    const sysInfo = uni.getSystemInfoSync();
    localVersion.value = String(sysInfo.appVersion || "");
    return localVersion.value;
  };

  const hasUpdate = computed(() => {
    const server = String(update.value?.latest_version || "");
    const local = String(localVersion.value || "");
    if (!server || !local) return false;
    return compareVersion(server, local) > 0;
  });

  const isForce = computed(() => hasUpdate.value);

  const modalVisible = computed({
    get: () => showModal.value,
    set: (val) => {
      if (!val && isForce.value) return;
      showModal.value = !!val;
    },
  });

  const getState = computed(() => hasUpdate.value);

  const getUpdate = async (options = {}) => {
    const { force = false, throttleMs = 12 * 60 * 60 * 1000 } = options || {};
    if (checking.value && !force) return update.value;

    const now = Date.now();
    const last = Number(storage.get(STORAGE_LAST_CHECK_AT_KEY, lastCheckAt.value) || 0);
    lastCheckAt.value = last;
    if (!force && now - last < throttleMs) return update.value;
    lastCheckAt.value = now;
    storage.set(STORAGE_LAST_CHECK_AT_KEY, now, 0);

    checking.value = true;
    try {
      await syncLocalVersion();
      const { data } = await userApi.checkUpdate({
        platform: versionName,
        current_version: String(localVersion.value || "1.0.0"),
      });
      setUpdate(data);
      update.value.has_update = hasUpdate.value;
      return update.value;
    } catch (err) {
      throw err;
    } finally {
      checking.value = false;
    }
  };

  const openAppMarket = () => {
    const sys = uni.getSystemInfoSync();
    const channel = String(versionName || "").toLowerCase();
    const platform = String(sys.platform || "").toLowerCase();
    const appName = String(sys.appName || "Player World");

    if (platform === "ios") {
      const term = encodeURIComponent(appName);
      return tryOpenUrls([
        `itms-apps://itunes.apple.com/search?term=${term}&entity=software`,
        `https://apps.apple.com/cn/search?term=${term}`,
      ]);
    }

    const pkg = getAndroidPackageName();
    if (!pkg) {
      toast("无法获取应用包名");
      return false;
    }

    const urls = [];
    if (channel === "huawei" || channel === "rongyao" || channel === "honor") {
      urls.push(`appmarket://details?id=${pkg}`);
    } else if (channel === "xiaomi") {
      urls.push(`mimarket://details?id=${pkg}`);
    } else if (channel === "oppo") {
      urls.push(`oppomarket://details?packagename=${pkg}`);
    } else if (channel === "vivo") {
      urls.push(`vivomarket://details?id=${pkg}`);
    } else if (channel === "sanxing") {
      urls.push(`samsungapps://ProductDetail/${pkg}`);
    }
    urls.push(`market://details?id=${pkg}`);
    return tryOpenUrls(urls);
  };

  const openStoreUpdateModal = async () => {
    await getUpdate({ force: true });
    showModal.value = hasUpdate.value;
  };

  const cancelUpdate = () => {
    if (isForce.value) return;
    showModal.value = false;
  };

  const confirmUpdate = () => {
    openAppMarket();
  };

  return {
    update,
    localVersion,
    checking,
    hasUpdate,
    isForce,
    getState,
    modalVisible,
    syncLocalVersion,
    getUpdate,
    openAppMarket,
    openStoreUpdateModal,
    cancelUpdate,
    confirmUpdate,
  };
});
