<template>
  <view class="bg-page h-full flex-col">
    <custom-navbar title="陪玩入驻"></custom-navbar>
    <scroll-view scroll-y class="flex-1 h-0">
      <view class="p-30">
        <view class="bg-fff round-20 p-30">
          <up-form :model="form" ref="formRef" :rules="rules" labelPosition="left" labelWidth="160rpx" errorType="none">
            <up-form-item label="游戏技能" prop="game_id" borderBottom @click="goGameCategory">
              <view class="flex items-center justify-between w-full px-30 bg-page round-12" style="height: 86rpx">
                <view class="flex items-center">
                  <image v-if="gameIcon" :src="`${uni.$imageURL}${gameIcon}`" class="mr-10 round-4" style="width: 40rpx; height: 40rpx" mode="aspectFill"></image>
                  <text class="text-28" :style="{ color: gameName ? '#333333' : '#c0c4cc' }">{{ gameName || "请选择游戏技能" }}</text>
                </view>
                <up-icon name="arrow-right" size="32rpx" color="#999"></up-icon>
              </view>
            </up-form-item>
            <up-form-item label="陪玩类型" prop="type_id" borderBottom @click="openTypePicker">
              <view class="flex items-center justify-between w-full px-30 bg-page round-12" style="height: 86rpx">
                <text class="text-28" :style="{ color: typeName ? '#333333' : '#c0c4cc' }">{{ typeName || "请选择陪玩类型" }}</text>
                <up-icon name="arrow-right" size="32rpx" color="#999"></up-icon>
              </view>
            </up-form-item>
            <up-form-item label="陪玩等级" prop="level_id" borderBottom @click="openLevelPicker">
              <view class="flex items-center justify-between w-full px-30 bg-page round-12" style="height: 86rpx">
                <text class="text-28" :style="{ color: levelName ? '#333333' : '#c0c4cc' }">{{ levelName || "请选择陪玩等级" }}</text>
                <up-icon name="arrow-right" size="32rpx" color="#999"></up-icon>
              </view>
            </up-form-item>
            <up-form-item label="手机号" prop="mobile" borderBottom>
              <up-input v-model="form.mobile" placeholder="请输入手机号" :readonly="!isEdit" :customStyle="customInputStyle" border="none" type="number"></up-input>
            </up-form-item>
            <up-form-item label="邮箱" prop="email" borderBottom>
              <up-input v-model="form.email" placeholder="请输入邮箱" :readonly="!isEdit" :customStyle="customInputStyle" border="none"></up-input>
            </up-form-item>
            <up-form-item label="生日" prop="birthday" borderBottom @click="showBirthdayPicker = isEdit ? true : false">
              <view class="flex items-center justify-between w-full px-30 bg-page round-12" style="height: 86rpx">
                <text class="text-28" :style="{ color: form.birthday ? '#333333' : '#c0c4cc' }">{{ form.birthday || "请选择出生日期" }}</text>
                <up-icon name="arrow-right" size="32rpx" color="#999"></up-icon>
              </view>
            </up-form-item>
            <up-form-item label="语音认证" prop="voice_auth" borderBottom>
              <custom-voice-record v-model="form.voice_auth" v-model:duration="form.voice_auth_duration" :readonly="!isEdit"></custom-voice-record>
            </up-form-item>
            <up-form-item label="真人照片" prop="real_photo_array" labelPosition="top" borderBottom>
              <custom-upload v-model="form.real_photo_array" ref="customUploadRef" :limit="1" name="file" :disabled="!isEdit"></custom-upload>
            </up-form-item>
          </up-form>
        </view>

        <view class="mt-60" v-if="isEdit">
          <custom-button text="提交审核" @click="submit" :loading="loading"></custom-button>
        </view>
      </view>
      <up-safe-bottom />
    </scroll-view>
    <view class="">
      <up-picker :show="showTypePicker" :columns="[typeList]" keyName="name" @confirm="onTypeConfirm" @cancel="showTypePicker = false"></up-picker>
      <up-picker :show="showLevelPicker" :columns="[levelList]" keyName="name" @confirm="onLevelConfirm" @cancel="showLevelPicker = false"></up-picker>
      <up-datetime-picker :show="showBirthdayPicker" mode="date" :minDate="minDate" v-model="birthdayTimestamp" @confirm="onBirthdayConfirm" @cancel="showBirthdayPicker = false"></up-datetime-picker>
    </view>
    <custom-modal v-model:show="showAgeModal" title="温馨提示" :content="ageModalText" :showCancelButton="false" confirmText="我知道了" :asyncClose="false" @confirm="showAgeModal = false" />
  </view>
</template>

<script setup>
import { ref } from "vue";
import { toast } from "@/utils/common";
import { onLoad } from "@dcloudio/uni-app";
const minDate = Number(new Date("1970-01-01"));
const formRef = ref(null);
const customUploadRef = ref(null);
const form = ref({
  game_id: "",
  type_id: "",
  level_id: "",
  mobile: "",
  email: "",
  birthday: "",
  voice_auth: "",
  voice_auth_duration: 0,
  real_photo: "",
  real_photo_array: [],
});

const rules = {
  game_id: {
    type: "number",
    required: true,
    message: "请选择游戏名称",
    trigger: ["change", "blur"],
  },
  type_id: {
    type: "number",
    required: true,
    message: "请选择陪玩类型",
    trigger: ["change", "blur"],
  },
  level_id: {
    type: "number",
    required: true,
    message: "请选择陪玩等级",
    trigger: ["change", "blur"],
  },
  mobile: [
    {
      required: true,
      message: "请输入手机号",
      trigger: ["blur"],
    },
    {
      pattern: /^1[3-9]\d{9}$/,
      message: "手机号格式不正确",
      trigger: ["blur"],
    },
  ],
  email: [
    {
      required: true,
      message: "请输入邮箱",
      trigger: ["blur"],
    },
    {
      type: "email",
      message: "邮箱格式不正确",
      trigger: ["blur"],
    },
  ],
  birthday: {
    required: true,
    message: "请选择生日",
    trigger: ["change", "blur"],
  },
  voice_auth: {
    required: true,
    message: "请录入语音认证",
    trigger: ["change", "blur"],
  },
  real_photo_array: {
    required: true,
    type: "array",
    message: "请上传真人照片",
    trigger: ["change", "blur"],
  },
};

const gameName = ref("");
const gameIcon = ref("");
const typeName = ref("");
const levelName = ref("");
const loading = ref(false);

const showTypePicker = ref(false);
const showLevelPicker = ref(false);
const showBirthdayPicker = ref(false);
const birthdayTimestamp = ref(Number(new Date()));
const showAgeModal = ref(false);
const ageModalText = ref("");
const isAdult = ref(true);

const getAge = (birthday) => {
  if (!birthday) return 0;
  const birth = new Date(birthday);
  const today = new Date();
  let age = today.getFullYear() - birth.getFullYear();
  const monthDiff = today.getMonth() - birth.getMonth();
  if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) age--;
  return age;
};

const checkAdult = (birthday) => getAge(birthday) >= 18;

const typeList = ref([]);
const levelList = ref([]);
const accompanyTypes = ref([]);

onLoad((options) => {
  initPage(options);
});

const isEdit = ref(true);
const auditStatus = ref(0);

const safeDecode = (val) => {
  if (val === undefined || val === null) return "";
  const str = String(val);
  try {
    return decodeURIComponent(str);
  } catch (e) {
    return str;
  }
};

const safeParseJson = (val) => {
  if (!val) return null;
  if (typeof val === "object") return val;
  const str = safeDecode(val);
  try {
    return JSON.parse(str);
  } catch (e) {
    return null;
  }
};

const normalizeId = (val) => {
  if (val === undefined || val === null || val === "") return "";
  const n = Number(val);
  return Number.isFinite(n) ? n : "";
};

const fetchApplyDetailIfNeeded = async () => {
  try {
    const res = await uni.$api.getApplyDetail();
    const info = res?.data?.info || null;
    return info;
  } catch (e) {
    return null;
  }
};

const initPage = async (options) => {
  try {
    const details = safeParseJson(options?.details);
    const baseInfo = details?.params ? details.params : details || options || {};
    const hasAnyKey = baseInfo && (baseInfo.game_id || baseInfo.type_id || baseInfo.level_id || baseInfo.mobile || baseInfo.email || baseInfo.birthday || baseInfo.voice_auth || baseInfo.real_photo);

    const finalInfo = hasAnyKey ? baseInfo : (await fetchApplyDetailIfNeeded()) || baseInfo;
    await loadData(finalInfo);
  } catch (e) {
    console.error(e);
  }
};

const loadData = async (info) => {
  try {
    const real_photo = safeDecode(info?.real_photo || "");
    form.value = {
      game_id: normalizeId(info?.game_id),
      type_id: normalizeId(info?.type_id),
      level_id: normalizeId(info?.level_id),
      mobile: safeDecode(info?.mobile || ""),
      email: safeDecode(info?.email || ""),
      birthday: safeDecode(info?.birthday || ""),
      voice_auth: safeDecode(info?.voice_auth || ""),
      voice_auth_duration: Number(info?.voice_auth_duration || 0) || 0,
      real_photo: real_photo,
      real_photo_array: real_photo ? real_photo.split(",") : [],
    };
    auditStatus.value = info?.audit_status ?? 0;
    // Extra UI fields
    gameName.value = info?.game_name ? safeDecode(info.game_name) : "";
    gameIcon.value = info?.game_icon ? safeDecode(info.game_icon) : "";
    typeName.value = info?.type_name ? safeDecode(info.type_name) : "";
    levelName.value = info?.level_name ? safeDecode(info.level_name) : "";

    if (form.value.birthday) {
      const ts = Number(new Date(form.value.birthday));
      if (Number.isFinite(ts) && ts > 0) birthdayTimestamp.value = ts;
      isAdult.value = checkAdult(form.value.birthday);
    }

    if (form.value.game_id) {
      await loadGameDetail(form.value.game_id);

      if (!typeName.value && form.value.type_id && typeList.value.length) {
        const t = typeList.value.find((i) => i.id == form.value.type_id);
        if (t) typeName.value = t.name;
      }

      if (form.value.type_id) {
        const type = accompanyTypes.value.find((t) => String(t.type_id ?? t.id) === String(form.value.type_id));
        levelList.value = (type?.levels || []).map((l) => ({
          id: l.level_id ?? l.id,
          name: l.level_label ?? l.level_name ?? l.name,
        }));
      }

      if (!levelName.value && form.value.level_id && levelList.value.length) {
        const l = levelList.value.find((x) => String(x.id) === String(form.value.level_id));
        if (l) levelName.value = l.name;
      }
    }

    // Logic: pending=待审核, pass=审核通过, reject=审核拒绝
    if (auditStatus.value == "pending") {
      isEdit.value = false;
    } else if (auditStatus.value == "pass") {
      isEdit.value = false;
    } else if (auditStatus.value == "reject") {
      isEdit.value = true;
    } else {
      isEdit.value = true;
    }
  } catch (e) {
    console.error(e);
  }
};

const loadGameDetail = async (id) => {
  try {
    const res = await uni.$api.getGameDetail({ id });
    if (res.code !== 1) return;
    const info = res.data.info || {};
    accompanyTypes.value = info.accompany_types || [];
    typeList.value = accompanyTypes.value.map((t) => ({ id: t.type_id, name: t.type_label }));
  } catch (e) {}
};

const goGameCategory = () => {
  if (!isEdit.value) return;
  uni.navigateTo({
    url: "/pages/team/game-category",
    params: {
      isChoose: 1,
      activeId: form.value.game_id || "",
    },
    events: {
      selectGame: (game) => {
        gameName.value = game.name;
        gameIcon.value = game.icon;
        form.value.game_id = game.id;
        form.value.type_id = "";
        typeName.value = "";
        form.value.level_id = "";
        levelName.value = "";
        levelList.value = [];
        loadGameDetail(game.id);
      },
    },
  });
};

const openTypePicker = () => {
  if (!isEdit.value) return;
  if (!form.value.game_id) {
    toast("请先选择游戏技能");
    return;
  }
  if (!typeList.value || !typeList.value.length) {
    toast("该游戏暂无陪玩类型可选");
    return;
  }
  showTypePicker.value = true;
};

const onTypeConfirm = (e) => {
  const item = e.value[0];
  if (!item || !item.id) return;
  form.value.type_id = item.id;
  typeName.value = item.name;
  showTypePicker.value = false;
  form.value.level_id = "";
  levelName.value = "";
  const type = accompanyTypes.value.find((t) => String(t.type_id ?? t.id) === String(item.id));
  levelList.value = (type?.levels || []).map((l) => ({
    id: l.level_id ?? l.id,
    name: l.level_label ?? l.level_name ?? l.name,
  }));
};

const openLevelPicker = () => {
  if (!isEdit.value) return;
  if (!form.value.game_id) {
    toast("请先选择游戏技能");
    return;
  }
  if (!form.value.type_id) {
    toast("请先选择陪玩类型");
    return;
  }
  if (!levelList.value || !levelList.value.length) {
    toast("该陪玩类型暂无等级可选");
    return;
  }
  showLevelPicker.value = true;
};

const onLevelConfirm = (e) => {
  const item = e.value[0];
  if (!item || !item.id) return;
  form.value.level_id = item.id;
  levelName.value = item.name;
  showLevelPicker.value = false;
};

const onBirthdayConfirm = (e) => {
  const date = new Date(e.value);
  const year = date.getFullYear();
  const month = (date.getMonth() + 1).toString().padStart(2, "0");
  const day = date.getDate().toString().padStart(2, "0");
  const birthday = `${year}-${month}-${day}`;
  form.value.birthday = birthday;
  showBirthdayPicker.value = false;

  isAdult.value = checkAdult(birthday);
  if (!isAdult.value) {
    ageModalText.value = "根据国家相关法律法规，入驻陪玩需年满18周岁。请确认您填写的是真实出生日期，如有疑问请联系客服。";
    showAgeModal.value = true;
  }
};

const submit = () => {
  if (!isAdult.value) {
    ageModalText.value = "抱歉，您尚未年满18周岁，暂时无法申请入驻陪玩。请确认所填生日是否正确，如有疑问请联系客服。";
    showAgeModal.value = true;
    return;
  }
  const uploadStatus = customUploadRef.value?.validate?.();
  if (uploadStatus === false) return;
  if (!formRef.value?.validate) return;
  formRef.value
    .validate()
    .then(async () => {
      loading.value = true;
      try {
        let res;
        // If rejected status (reject), call reapply, otherwise apply
        form.value.real_photo = form.value.real_photo_array.toString();
        if (auditStatus.value == "reject") {
          res = await uni.$api.reapply(form.value);
        } else {
          res = await uni.$api.applyAccompany(form.value);
        }

        if (res.code === 1) {
          isEdit.value = false;
          uni.navigateTo({
            url: "/pages/mine/certification/result",
            params: {
              details: {
                status: 0,
                mainTitle: "已提交认证",
                type: "back",
                subText: "返回上一页",
              },
            },
          });
        } else {
          toast(res.msg);
        }
      } catch (e) {
        // err
      } finally {
        loading.value = false;
      }
    })
    .catch((errors) => {
      toast(errors[0].message);
    });
};

const goBack = () => {
  uni.navigateBack();
};
</script>

<style lang="scss" scoped>
.color-blue {
  color: #3c9cff;
}
</style>
