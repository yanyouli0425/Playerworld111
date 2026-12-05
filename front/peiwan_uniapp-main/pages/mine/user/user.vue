<template>
<view class="h-full bg-page flex-col">
  <custom-navbar title="个人信息"></custom-navbar>

  <scroll-view scroll-y class="flex-1 h-0">
    <view class="pb-60">
      <!-- 头像与ID区域 -->
      <view class="flex-col items-center pt-40">
        <view class="relative">
          <view class="flex items-center justify-center bg-blue round-full" style="width: 168rpx; height: 168rpx">
            <custom-avatar v-model:src="form.avatar" v-model:loading="isAvatarUploading" :disabled="false"
              :size="160"></custom-avatar>
          </view>
          <image :src="`${uni.$imageURL}/app-static/mine/photo.png`" mode="widthFix" class="absolute bottom-0 size-80"
            style="right: -40rpx" @click="onChangeAvatar" />
        </view>

        <view class="flex items-center mt-20" @click="copyId">
          <text class="text-28 color-333 mr-10">ID: {{ userinfo.invite_code || "--" }}</text>
          <image :src="`${uni.$imageURL}/app-static/common/copy_2.png`" mode="widthFix" class="size-40" />
        </view>
      </view>

      <!-- 表单区域 -->
      <view class="mx-30 bg-fff round-30 px-30" style="margin-top: -140rpx; padding-top: 150rpx">
        <!-- 姓名 -->
        <view class="flex items-center justify-between py-30 border-bottom">
          <text class="text-30 color-333 font-bold">姓名</text>
          <input v-model="form.nickname" class="flex-1 text-right text-30 color-333" placeholder="请输入昵称"
            placeholder-class="color-999" :maxlength="12" />
        </view>
        <!-- 性别 -->
        <view class="flex items-center justify-between py-30 border-bottom" @click="showGenderPicker = true">
          <text class="text-30 color-333 font-bold">性别</text>
          <view class="flex items-center">
            <text class="text-30 color-333 mr-10">{{ genderText }}</text>
            <up-icon name="arrow-right" color="#999" size="28rpx"></up-icon>
          </view>
        </view>
        <!-- 背景图 -->
        <view class="flex items-center justify-between py-30 border-bottom" @click="onChangeBg('user')">
          <text class="text-30 color-333 font-bold">个人主页背景图</text>
          <view class="flex items-center">
            <image :src="form.background_full_image" mode="aspectFill" class="bg-f5 round-8 mr-10"
              style="width: 120rpx; height: 68rpx"></image>
            <up-icon name="arrow-right" color="#999" size="28rpx"></up-icon>
          </view>
        </view>
        <!-- 背景图 -->
        <view class="flex items-center justify-between py-30 border-bottom" @click="onChangeBg('accompany')"
          v-if="userinfo.is_accompany == 1">
          <text class="text-30 color-333 font-bold">陪玩主页背景图</text>
          <view class="flex items-center">
            <image :src="form.accompany_home_background_full_image" mode="aspectFill" class="bg-f5 round-8 mr-10"
              style="width: 120rpx; height: 68rpx"></image>
            <up-icon name="arrow-right" color="#999" size="28rpx"></up-icon>
          </view>
        </view>
        <!-- 录制语音 -->
        <!-- <view class="py-30 border-bottom box-sizing-border" v-if="!getState">
          <text class="text-30 color-333 font-bold block mb-20">语音介绍</text>
          <custom-voice-record v-model="form.voice_intro"
            v-model:duration="form.voice_intro_duration"></custom-voice-record>
        </view> -->
        <!-- 签名 -->
        <!-- <view class="py-30">
            <text class="text-30 color-333 font-bold block mb-20">简介</text>
            <textarea v-model="form.motto" class="w-full text-28 color-333" placeholder="请输入签名" placeholder-class="color-999" auto-height :maxlength="50" style="min-height: 100rpx"></textarea>
          </view> -->
      </view>

      <!-- 保存按钮 -->
      <view class="px-60 mt-80">
        <custom-button text="保存" :loading="loading" shape="circle" height="88rpx" @click="onSubmit"></custom-button>
      </view>
    </view>
  </scroll-view>

  <!-- 性别选择器 -->
  <up-picker :show="showGenderPicker" :columns="genderColumns" keyName="label" @confirm="onGenderConfirm"
    @cancel="showGenderPicker = false"></up-picker>
  <custom-modal v-model:show="tipsShow" :content="tipsContent" @confirm="tipsConfirm"></custom-modal>
  <up-cropper ref="uCropper" @confirm="onCropConfirm"></up-cropper>
</view>
</template>

<script setup>
import { ref, computed, watch } from "vue";
import { useUserStore } from "@/store/user";
import { uploadFilePromise } from "@/utils/upload";
import { toast, copyText } from "@/utils/common";
import { ensurePermission } from "@/utils/permission";
import storage from "@/utils/storage";
import { filesKey } from "@/config";
const userStore = useUserStore();
const userinfo = computed(() => userStore.userinfo);
const loading = ref(false);
const uCropper = ref(null);
const isAvatarUploading = ref(false);
const isBgUploading = ref(false);
const bgTarget = ref("user");
const tipsContent = ref("");
const form = ref({
  nickname: "",
  avatar: "",
  background_image: "",
  accompany_home_background: "",
  voice_intro: "",
  voice_intro_duration: 0,
  gender: 0,
  motto: "",
});
const VOICE_CACHE_KEY_PREFIX = "user_profile_voice_intro_cache_";
const VOICE_CACHE_KEY_LEGACY = "user_profile_voice_intro_cache";
const voiceCache = ref({ user_id: "", voice_intro: "", voice_intro_duration: 0 });
const getVoiceCacheKey = (userId) => {
  const uid = userId ? String(userId) : "";
  if (!uid) return "";
  return `${VOICE_CACHE_KEY_PREFIX}${uid}`;
};
const safeGetVoiceCache = (userId) => {
  const uid = userId ? String(userId) : "";
  if (!uid) return { user_id: "", voice_intro: "", voice_intro_duration: 0 };

  const key = getVoiceCacheKey(uid);
  const cached = key ? storage.get(key, null) : null;
  if (cached) {
    return {
      user_id: String(cached.user_id || ""),
      voice_intro: String(cached.voice_intro || ""),
      voice_intro_duration: Number(cached.voice_intro_duration || 0) || 0,
    };
  }

  const legacy = storage.get(VOICE_CACHE_KEY_LEGACY, null);
  if (legacy && String(legacy.user_id || "") === uid) {
    storage.set(key, legacy, 0);
    storage.remove(VOICE_CACHE_KEY_LEGACY);
    return {
      user_id: String(legacy.user_id || ""),
      voice_intro: String(legacy.voice_intro || ""),
      voice_intro_duration: Number(legacy.voice_intro_duration || 0) || 0,
    };
  }

  return { user_id: "", voice_intro: "", voice_intro_duration: 0 };
};
const saveVoiceCache = (userId) => {
  const uid = userId ? String(userId) : "";
  const key = getVoiceCacheKey(uid);
  if (!uid || !key) return;

  const voice_intro = form.value.voice_intro || "";
  const voice_intro_duration = Number(form.value.voice_intro_duration || 0) || 0;
  if (!voice_intro) {
    storage.remove(key);
    voiceCache.value = { user_id: "", voice_intro: "", voice_intro_duration: 0 };
    return;
  }

  storage.set(
    key,
    {
      user_id: uid,
      voice_intro,
      voice_intro_duration,
    },
    0,
  );
  voiceCache.value = safeGetVoiceCache(uid);
};

const showGenderPicker = ref(false);
const genderColumns = ref([
  [
    {
      label: "保密",
      value: 0,
    },
    {
      label: "男",
      value: 1,
    },
    {
      label: "女",
      value: 2,
    },
  ],
]);
watch(
  () => userinfo.value,
  (newVal) => {
    form.value.nickname = newVal.nickname || "";
    form.value.avatar = newVal.avatar || "";
    form.value.background_image = newVal.background_image;
    form.value.background_full_image = newVal.background_image ? `${uni.$imageURL}${newVal.background_image}` : `${uni.$imageURL}/app-static/common/bg_user_home.png`;
    form.value.accompany_home_background = newVal.accompany_home_background || "";
    form.value.accompany_home_background_full_image = newVal.accompany_home_background ? `${uni.$imageURL}${newVal.accompany_home_background}` : `${uni.$imageURL}/app-static/common/bg_user_home.png`;
    form.value.gender = newVal.gender || 0;
    form.value.motto = newVal.motto || "";
    const uid = newVal?.id ? String(newVal.id) : "";
    if (uid) {
      voiceCache.value = safeGetVoiceCache(uid);
      form.value.voice_intro = voiceCache.value.voice_intro || "";
      form.value.voice_intro_duration = Number(voiceCache.value.voice_intro_duration || 0) || 0;
    } else {
      voiceCache.value = { user_id: "", voice_intro: "", voice_intro_duration: 0 };
      form.value.voice_intro = "";
      form.value.voice_intro_duration = 0;
    }
  },
  {
    deep: true,
    immediate: true,
  },
);
const genderText = computed(() => {
  const map = {
    0: "保密",
    1: "男",
    2: "女",
  };
  return map[form.value.gender] || "保密";
});

const copyId = () => {
  if (userinfo.value.invite_code) {
    copyText(userinfo.value.invite_code);
  }
};

const onChangeBg = async (target) => {
  const ok = await ensurePermission("CAMERA_ALBUM");
  if (!ok) return;
  bgTarget.value = target === "accompany" ? "accompany" : "user";
  uCropper.value.chooseImage(0, {
    canChangeSize: true,
    areaWidth: "750rpx",
    areaHeight: "500rpx",
    exportWidth: "750rpx",
    exportHeight: "500rpx",
  });
};

const onCropConfirm = async (rsp) => {
  if (!rsp.path) return;
  isBgUploading.value = true;
  try {
    const res = await uploadFilePromise(rsp.path);
    if (bgTarget.value === "accompany") {
      form.value.accompany_home_background_full_image = res[filesKey.fullurl];
      form.value.accompany_home_background = res[filesKey.url];
    } else {
      form.value.background_full_image = res[filesKey.fullurl];
      form.value.background_image = res[filesKey.url];
    }
  } finally {
    isBgUploading.value = false;
  }
};

const onGenderConfirm = (e) => {
  form.value.gender = e.value[0].value;
  showGenderPicker.value = false;
};
const tipsShow = ref(false);

const onSubmit = () => {
  if (isAvatarUploading.value) return toast("头像正在上传中，请稍后...");
  if (isBgUploading.value) return toast("背景图正在上传中，请稍后...");

  if (!form.value.nickname) return toast("请输入昵称");
  if (!form.value.avatar) return toast("请上传头像");

  const info = userinfo.value || {};
  const isNicknameChanged = form.value.nickname !== (info.nickname || "");
  const isAvatarChanged = form.value.avatar !== (info.avatar || "");
  const isBgChanged = form.value.background_image !== (info.background_image || "");
  const isAccompanyBgChanged = form.value.accompany_home_background !== (info.accompany_home_background || "");
  const isGenderChanged = form.value.gender !== (info.gender || 0);
  const isMottoChanged = form.value.motto !== (info.motto || "");
  const isVoiceChanged = (form.value.voice_intro || "") !== (voiceCache.value.voice_intro || "") || Number(form.value.voice_intro_duration || 0) !== Number(voiceCache.value.voice_intro_duration || 0);

  if (!isNicknameChanged && !isAvatarChanged && !isBgChanged && !isAccompanyBgChanged && !isGenderChanged && !isMottoChanged && !isVoiceChanged) {
    return toast("内容未发生更改，无需保存");
  }

  const uid = info?.id ? String(info.id) : "";
  const payload = { ...form.value };
  delete payload.voice_intro;
  delete payload.voice_intro_duration;

  if (!isNicknameChanged && !isAvatarChanged && !isBgChanged && !isAccompanyBgChanged && !isGenderChanged && !isMottoChanged && isVoiceChanged) {
    saveVoiceCache(uid);
    toast("保存成功");
    setTimeout(() => {
      uni.navigateBack();
    }, 1500);
    return;
  }

  loading.value = true;
  uni.$api
    .updateProfile(payload)
    .then(async (res) => {
      // 更新本地用户信息
      await userStore.getUser(true);
      if (isVoiceChanged) saveVoiceCache(uid);

      if (isBgChanged || isAccompanyBgChanged || isAvatarChanged) {
        let msg = "保存成功";
        const auditItems = [];
        if (isAvatarChanged) auditItems.push("头像");
        if (isBgChanged) auditItems.push("背景图");
        if (isAccompanyBgChanged) auditItems.push("陪玩背景图");
        msg += `，${auditItems.join("和")}已提交审核`;
        tipsContent.value = msg;
        tipsShow.value = true;
      } else {
        toast("保存成功");
        setTimeout(() => {
          uni.navigateBack();
        }, 1500);
      }
    })
    .finally(() => {
      loading.value = false;
    });
};
const tipsConfirm = () => {
  tipsShow.value = false;
  uni.navigateBack();
};
</script>

<style lang="scss" scoped>
.border-bottom {
  border-bottom: 1rpx solid #f5f5f5;
}

.border-white {
  border-color: #fff;
}
</style>
