import permission from "@/wa-permission/permission";
import { toast } from "@/utils/common";
import storage from "@/utils/storage";

const getAndroidApiLevel = () => {
  if (typeof plus === "undefined") return 0;
  try {
    const BuildVersion = plus.android.importClass("android.os.Build$VERSION");
    return Number(BuildVersion.SDK_INT) || 0;
  } catch (e) {
    return 0;
  }
};

const getPermissionMeta = (key) => {
  const metas = {
    CAMERA_ALBUM: {
      title: "相机/相册权限说明",
      content: "便于您上传图片、更换头像、发布图片及保存图片到相册。",
      android: () => {
        const api = getAndroidApiLevel();
        const perms = ["android.permission.CAMERA"];
        if (api >= 33) {
          perms.push("android.permission.READ_MEDIA_IMAGES");
        } else {
          perms.push("android.permission.READ_EXTERNAL_STORAGE");
          perms.push("android.permission.WRITE_EXTERNAL_STORAGE");
        }
        return perms;
      },
    },
    RECORD: {
      title: "麦克风权限说明",
      content: "便于您使用语音录制功能进行认证及沟通。",
      android: () => ["android.permission.RECORD_AUDIO"],
    },
  };
  return metas[key] || null;
};

const showPermissionModal = (meta) => {
  return new Promise((resolve) => {
    uni.showModal({
      title: meta.title,
      content: meta.content,
      confirmText: "去授权",
      cancelText: "取消",
      success: (res) => resolve(!!res.confirm),
      fail: () => resolve(false),
    });
  });
};

const requestAndroidPermissions = async (permissions) => {
  if (!permissions || !permissions.length) return 1;
  if (!permission?.requestAndroidPermission) return 0;
  return permission.requestAndroidPermission(permissions.join(","));
};

const hasAndroidPermissions = (permissions) => {
  if (typeof plus === "undefined") return false;
  if (!permissions || !permissions.length) return true;
  try {
    return permissions.every((p) => plus.navigator.checkPermission(p) === "authorized");
  } catch (e) {
    return false;
  }
};

const openAppSettings = () => {
  if (permission?.gotoAppPermissionSetting) {
    permission.gotoAppPermissionSetting();
    return;
  }
};

const getIosRecordPermissionStatus = () => {
  try {
    if (typeof plus === "undefined") return null;
    const AVAudioSession = plus.ios.import("AVAudioSession");
    const session = AVAudioSession.sharedInstance();
    const status = session.recordPermission();
    plus.ios.deleteObject(AVAudioSession);
    const num = Number(status);
    if (!Number.isFinite(num)) return null;
    if (num === 1684369017) return "denied";
    if (num === 1970168948) return "undetermined";
    return "granted";
  } catch (e) {
    return null;
  }
};

const NOTIFICATION_PERMISSION_DENIED_KEY = "notification_permission_denied";

const getPlatform = () => {
  try {
    return String(uni.getSystemInfoSync()?.platform || "").toLowerCase();
  } catch (e) {
    return "";
  }
};

const checkIosNotificationEnabled = () => {
  try {
    if (!permission?.judgeIosPermission) return false;
    return !!permission.judgeIosPermission("push");
  } catch (e) {
    return false;
  }
};

const checkAndroidNotificationEnabled = () => {
  try {
    if (typeof plus === "undefined") return true;
    const api = getAndroidApiLevel();
    if (api >= 33) {
      return plus.navigator.checkPermission("android.permission.POST_NOTIFICATIONS") === "authorized";
    }
    const main = plus.android.runtimeMainActivity();
    const NotificationManagerCompat = plus.android.importClass("androidx.core.app.NotificationManagerCompat");
    const manager = NotificationManagerCompat.from(main);
    const enabled = manager.areNotificationsEnabled();
    return !!enabled;
  } catch (e) {
    return true;
  }
};

const checkNotificationEnabled = () => {
  const platform = getPlatform();
  if (platform === "ios") return checkIosNotificationEnabled();
  if (platform === "android") return checkAndroidNotificationEnabled();
  return true;
};

export const getNotificationPermissionStatus = () => {
  const platform = getPlatform();
  const enabled = checkNotificationEnabled();
  const deniedCached = !!storage.get(NOTIFICATION_PERMISSION_DENIED_KEY, 0);
  return { platform, enabled, deniedCached };
};

const requestIosNotificationPermission = () => {
  return new Promise((resolve) => {
    try {
      const UNUserNotificationCenter = plus.ios.import("UNUserNotificationCenter");
      const center = UNUserNotificationCenter.currentNotificationCenter();
      const options = 7;
      center.requestAuthorizationWithOptions_completionHandler(options, (granted) => {
        resolve(!!granted);
      });
    } catch (e) {
      resolve(null);
    }
  });
};

const requestAndroidNotificationPermission = () => {
  return new Promise((resolve) => {
    try {
      const api = getAndroidApiLevel();
      if (api < 33) {
        resolve(null);
        return;
      }
      const perms = ["android.permission.POST_NOTIFICATIONS"];
      plus.android.requestPermissions(
        perms,
        (resultObj) => {
          if (resultObj && resultObj.granted && resultObj.granted.length) {
            resolve(true);
            return;
          }
          resolve(false);
        },
        () => resolve(null),
      );
    } catch (e) {
      resolve(null);
    }
  });
};

export const requestNotificationPermission = async ({ force = false } = {}) => {
  const platform = getPlatform();
  if (platform !== "ios" && platform !== "android") {
    return { enabled: true, skipped: true };
  }

  const deniedCached = !!storage.get(NOTIFICATION_PERMISSION_DENIED_KEY, 0);
  const enabled = checkNotificationEnabled();
  if (enabled) {
    storage.set(NOTIFICATION_PERMISSION_DENIED_KEY, 0, 0);
    return { enabled: true, skipped: true };
  }
  // 历史策略：用户拒绝后不再主动反复拉起；force=true 时可手动再次触发尝试
  if (!force && deniedCached) return { enabled: false, skipped: true, deniedCached: true };

  const requested =
    platform === "ios" ? await requestIosNotificationPermission() : platform === "android" ? await requestAndroidNotificationPermission() : null;
  const enabledAfter = checkNotificationEnabled();

  if (enabledAfter) {
    storage.set(NOTIFICATION_PERMISSION_DENIED_KEY, 0, 0);
  } else if (requested === false) {
    storage.set(NOTIFICATION_PERMISSION_DENIED_KEY, 1, 0);
  }

  return {
    enabled: enabledAfter,
    requested: requested !== null,
    denied: requested === false && !enabledAfter,
    deniedCached,
  };
};

export const openNotificationPermissionSettings = () => {
  openAppSettings();
};

export const ensureNotificationPermissionOnce = async () => {
  return requestNotificationPermission({ force: false });
};

export const ensurePermission = async (key) => {
  const meta = getPermissionMeta(key);
  if (!meta) return true;

  // #ifndef APP-PLUS
  return true;
  // #endif

  const sys = uni.getSystemInfoSync();
  const platform = String(sys.platform || "").toLowerCase();
  if (platform === "ios") {
    if (key === "RECORD") {
      const status = getIosRecordPermissionStatus();
      if (status === "denied") {
        const ok = await showPermissionModal(meta);
        if (ok) openAppSettings();
        return false;
      }
    }
    return true;
  }

  const perms = meta.android();
  if (hasAndroidPermissions(perms)) return true;

  const ok = await showPermissionModal(meta);
  if (!ok) return false;

  const res = await requestAndroidPermissions(perms);
  if (res === 1) return true;

  if (res === -1) {
    uni.showModal({
      title: "权限被拒绝",
      content: "请前往系统设置开启权限后重试。",
      confirmText: "去设置",
      cancelText: "取消",
      success: (r) => {
        if (r.confirm) openAppSettings();
      },
    });
    return false;
  }

  toast("请开启权限后重试");
  return false;
};

