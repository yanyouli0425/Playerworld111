<template>
  <view class="flex-col h-full bg-fff">
    <custom-navbar :title="gameName || '技能认证'" bg-color="#ffffff"></custom-navbar>

    <scroll-view scroll-y class="flex-1 h-0">
      <!-- 动态表单 -->
      <view class="bg-fff p-30">
        <up-form :model="formData" ref="formRef" :rules="rules" labelPosition="top" :labelStyle="{ fontSize: '32rpx' }" errorType="toast">
          <!-- 下拉选择 -->
          <up-form-item label="陪玩类型" prop="type_id" borderBottom labelWidth="160rpx">
            <view class="flex items-center justify-between w-full px-30 bg-page round-12" style="height: 86rpx" @click="showTypePicker = true">
              <text class="text-28" :style="{ color: typeName ? '#333333' : '#c0c4cc' }">
                {{ typeName || "请选择陪玩类型" }}
              </text>
              <up-icon name="arrow-right" size="32rpx" color="#999"></up-icon>
            </view>
          </up-form-item>
          <up-form-item label="陪玩等级" prop="level_id" borderBottom labelWidth="160rpx">
            <view class="flex items-center justify-between w-full px-30 bg-page round-12" style="height: 86rpx" @click="openLevelPicker">
              <text class="text-28" :style="{ color: levelName ? '#333333' : '#c0c4cc' }">
                {{ levelName || "请选择陪玩等级" }}
              </text>
              <up-icon name="arrow-right" size="32rpx" color="#999"></up-icon>
            </view>
          </up-form-item>
          <block v-for="(item, index) in formConfig" :key="index">
            <!-- 文本输入 -->
            <up-form-item v-if="item.type === 'text'" :label="item.name" :prop="item.name" borderBottom labelWidth="80">
              <up-input v-model="formData[item.name]" :placeholder="'请输入' + item.name" border="none" :customStyle="customInputStyle"></up-input>
            </up-form-item>
            <up-form-item v-if="item.type === 'textarea'" :label="item.name" :prop="item.name" borderBottom labelWidth="80">
              <up-textarea v-model="formData[item.name]" :placeholder="'请输入' + item.name" border="none" maxlength="200" height="200rpx" autoHeight :customStyle="customInputStyle"></up-textarea>
            </up-form-item>
            <!-- 下拉选择 -->
            <up-form-item v-if="item.type === 'select'" :label="item.name" :prop="item.name" borderBottom labelWidth="80" @click="showPicker(item, index)">
              <view class="flex items-center justify-between w-full px-30 bg-page round-12" style="height: 86rpx">
                <text class="text-28" :style="{ color: formData[item.name] ? '#333333' : '#c0c4cc' }">
                  {{ formData[item.name] || "请选择" + item.name }}
                </text>
                <up-icon name="arrow-right" size="32rpx" color="#999"></up-icon>
              </view>
            </up-form-item>
            <!-- 图片上传 -->
            <up-form-item v-if="item.type === 'image'" :label="item.name" :prop="item.name" borderBottom labelWidth="80">
              <custom-upload ref="customUploadRef" v-model="formData[item.name]" :limit="3" :size="160"></custom-upload>
            </up-form-item>
          </block>
        </up-form>
      </view>

      <!-- 提交按钮 -->
      <view class="p-30 mt-40">
        <custom-button text="提交认证" @click="submit" :loading="loading"></custom-button>
      </view>
      <up-safe-bottom />
    </scroll-view>

    <!-- 选择器弹窗 -->
    <up-picker :show="pickerShow" :columns="[currentOptions]" @confirm="onPickerConfirm" @cancel="pickerShow = false"></up-picker>
    <up-picker :show="showTypePicker" :columns="[typeList]" keyName="name" @confirm="onTypeConfirm" @cancel="showTypePicker = false"></up-picker>
    <up-picker :show="showLevelPicker" :columns="[levelList]" keyName="name" @confirm="onLevelConfirm" @cancel="showLevelPicker = false"></up-picker>
  </view>
</template>

<script setup>
import { ref, reactive, nextTick } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";

const gameId = ref("");
const authId = ref("");
const gameName = ref("");
const formConfig = ref([]);
const formData = reactive({ type_id: "", level_id: "" });
const rules = ref({});
const formRef = ref(null);
const loading = ref(false);

// Picker control
const pickerShow = ref(false);
const currentOptions = ref([]);
const currentPickerField = ref("");

const typeList = ref([]);
const showTypePicker = ref(false);
const typeName = ref("");
const levelList = ref([]);
const showLevelPicker = ref(false);
const levelName = ref("");
const accompanyTypes = ref([]);

const baseRules = {
  type_id: [{ type: "number", required: true, message: "请选择陪玩类型", trigger: ["change", "blur"] }],
  level_id: [{ type: "number", required: true, message: "请选择陪玩等级", trigger: ["change", "blur"] }],
};
const dynamicRules = ref({});
const syncRules = () => {
  rules.value = { ...baseRules, ...dynamicRules.value };
  nextTick(() => {
    formRef.value?.setRules?.(rules.value);
  });
};

const customInputStyle = {
  backgroundColor: "#f7f8fa",
  padding: "20rpx 24rpx",
};

const resetDynamicForm = () => {
  const keepKeys = new Set(["type_id", "level_id"]);
  Object.keys(formData).forEach((key) => {
    if (!keepKeys.has(key)) {
      delete formData[key];
    }
  });

  formData.level_id = "";
  levelName.value = "";
  levelList.value = [];
  formConfig.value = [];
  dynamicRules.value = {};
  syncRules();
};

const applyFormConfig = (config) => {
  formConfig.value = config || [];
  const nextDynamicRules = {};
  formConfig.value.forEach((item) => {
    if (formData[item.name] === undefined) {
      formData[item.name] = item.type === "image" ? [] : "";
    }
    if (item.required == 1) {
      nextDynamicRules[item.name] = [
        {
          required: true,
          type: item.type === "image" ? "array" : "string",
          message: `请${item.type === "select" || item.type === "image" ? "选择" : "输入"}${item.name}`,
          trigger: ["blur", "change"],
        },
      ];
    }
  });
  dynamicRules.value = nextDynamicRules;
  syncRules();
};

const setFormConfigByTypeId = (typeId, { reset = false } = {}) => {
  if (reset) {
    resetDynamicForm();
  }
  const type = accompanyTypes.value.find((t) => String(t.type_id ?? t.id) === String(typeId));
  applyFormConfig(type?.form_config || []);
  levelList.value = (type?.levels || []).map((l) => ({
    id: l.level_id ?? l.id,
    name: l.level_label ?? l.level_name ?? l.name,
  }));
};

const loadGameDetail = async () => {
  try {
    const res = await uni.$api.getGameDetail({ id: gameId.value });
    if (res.code === 1) {
      const info = res.data.info;
      gameName.value = info.name;
      dynamicRules.value = {};
      syncRules();

      accompanyTypes.value = info.accompany_types || [];
      typeList.value = accompanyTypes.value.map((t) => ({ id: t.type_id, name: t.type_label }));
      levelList.value = [];

      if (formData.type_id === undefined) formData.type_id = "";
      if (formData.level_id === undefined) formData.level_id = "";

      applyFormConfig([]);

      // 如果有id参数（表示编辑/重新认证），则获取详情回显
      if (authId.value) {
        await loadAuthDetail();
      }
    }
  } catch (e) {
    console.error(e);
  }
};

const loadAuthDetail = async () => {
  try {
    const res = await uni.$api.getGameAuthDetail({ id: authId.value });
    if (res.code === 1 && res.data && res.data.info) {
      const info = res.data.info;
      if (info.type_id) {
        formData.type_id = info.type_id;
        const typeItem = typeList.value.find((t) => t.id == info.type_id);
        if (typeItem) typeName.value = typeItem.name;
        setFormConfigByTypeId(info.type_id, { reset: true });
      }

      if (info.level_id) {
        formData.level_id = info.level_id;
        const levelItem = levelList.value.find((l) => l.id == info.level_id);
        if (levelItem) levelName.value = levelItem.name;
      }

      // 回显动态表单数据
      // 假设 info.form_data 是一个对象，key 对应 formConfig 中的 name
      if (info.form_data) {
        for (const key in info.form_data) {
          formData[key] = info.form_data[key];
        }
      }
    }
  } catch (e) {
    console.error(e);
  }
};

const showPicker = (item, index) => {
  currentOptions.value = item.options || [];
  currentPickerField.value = item.name;
  pickerShow.value = true;
};

const onPickerConfirm = (e) => {
  formData[currentPickerField.value] = e.value[0];
  pickerShow.value = false;
};

const onTypeConfirm = (e) => {
  const item = e.value[0];
  if (!item || !item.id) return;
  if (String(formData.type_id) === String(item.id)) {
    showTypePicker.value = false;
    return;
  }
  formData.type_id = item.id;
  typeName.value = item.name;
  showTypePicker.value = false;
  setFormConfigByTypeId(item.id, { reset: true });
};

const openLevelPicker = () => {
  if (!formData.type_id) {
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
  formData.level_id = item.id;
  levelName.value = item.name;
  showLevelPicker.value = false;
};

const customUploadRef = ref([]);
const submit = async () => {
  let isUploadValid = true;
  if (customUploadRef.value && customUploadRef.value.length) {
    for (const upload of customUploadRef.value) {
      if (upload.validate() === false) {
        isUploadValid = false;
      }
    }
  }
  if (!isUploadValid) return;
  if (!formRef.value?.validate) {
    toast("表单未初始化");
    return;
  }
  try {
    await formRef.value.validate();
  } catch (e) {
    return;
  }

  loading.value = true;
  try {
    const dynamicData = {};
    formConfig.value.forEach((item) => {
      dynamicData[item.name] = formData[item.name];
    });

    const params = {
      game_id: gameId.value,
      type_id: formData.type_id,
      level_id: formData.level_id,
      form_data: dynamicData,
    };

    const res = await uni.$api.applyGameAuth(params);
    if (res.code === 1) {
      uni.redirectTo({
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
      toast(res.msg || "提交失败");
    }
  } catch (e) {
    console.error(e);
  } finally {
    loading.value = false;
  }
};

onLoad((options) => {
  if (options.game_id) {
    gameId.value = options.game_id;
    if (options.game_name) {
      gameName.value = decodeURIComponent(options.game_name);
    }
  }
  if (options.id) {
    authId.value = options.id;
  }
  if (gameId.value) {
    loadGameDetail();
  }
});
</script>
