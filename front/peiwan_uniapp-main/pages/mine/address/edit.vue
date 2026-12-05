<template>
  <view class="bg-page h-full flex-col">
    <custom-navbar :title="isEdit ? '编辑地址' : '添加地址'" bgColor="#fff"></custom-navbar>

    <view class="p-30">
      <view class="bg-fff round-20 px-30 pt-10">
        <up-form :model="form" :rules="rules" ref="formRef" errorType="toast" labelWidth="150rpx">
          <!-- Name -->
          <up-form-item label="姓名" prop="receiver_name" :borderBottom="true">
            <up-input v-model="form.receiver_name" border="none" placeholder="名字"></up-input>
          </up-form-item>

          <!-- Mobile -->
          <up-form-item label="手机号" prop="receiver_mobile" :borderBottom="true">
            <up-input v-model="form.receiver_mobile" border="none" placeholder="手机号" type="number" maxlength="11"></up-input>
          </up-form-item>

          <!-- Area -->
          <up-form-item label="地区" prop="city_text" :borderBottom="true" @click="showAreaPicker = true">
            <view class="flex items-center justify-between w-full py-4">
              <text class="text-28" :style="{ color: form.city_text ? '#333333' : '#c0c4cc' }">{{ form.city_text || "省、市、区" }}</text>
              <up-icon name="arrow-right" size="32rpx" color="#999"></up-icon>
            </view>
          </up-form-item>

          <!-- Address -->
          <up-form-item label="详细地址" prop="address" :borderBottom="true">
            <up-input v-model="form.address" border="none" placeholder="详细地址"></up-input>
          </up-form-item>

          <!-- Zip Code -->
          <up-form-item label="邮政编码" prop="postal_code">
            <up-input v-model="form.postal_code" border="none" placeholder="邮政编码" type="number" maxlength="6"></up-input>
          </up-form-item>
        </up-form>
      </view>

      <!-- Default Switch -->
      <view class="bg-fff round-20 px-30 py-30 mt-30 flex items-center justify-between">
        <text class="text-30 color-333">设为默认地址</text>
        <up-switch v-model="isDefaultBool" activeColor="#3c9cff"></up-switch>
      </view>

      <!-- Save Button -->
      <view class="mt-80">
        <custom-button text="保存" color="#3c9cff" font-color="#fff" circle width="100%" height="88rpx" @click="handleSubmit"></custom-button>
      </view>
    </view>

    <!-- Area Picker -->
    <custom-region-picker v-model:show="showAreaPicker" :defaultRegion="form.city" @confirm="onAreaConfirm"></custom-region-picker>
  </view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";
import { is_phone } from "@/utils/mixins";

const isEdit = ref(false);
const form = ref({
  receiver_name: "",
  receiver_mobile: "",
  city: [], // [provinceId, cityId, districtId]
  city_text: "",
  address: "",
  is_default: 0,
  postal_code: "",
});
const showAreaPicker = ref(false);
const formRef = ref(null);

const rules = {
  receiver_name: {
    type: "string",
    required: true,
    message: "请填写姓名",
    trigger: ["blur", "change"],
  },
  receiver_mobile: [
    {
      type: "string",
      required: true,
      message: "请填写手机号",
      trigger: ["blur", "change"],
    },
    {
      validator: (rule, value, callback) => {
        return is_phone(value);
      },
      message: "手机号格式不正确",
      trigger: ["blur", "change"],
    },
  ],
  city_text: {
    type: "string",
    required: true,
    message: "请选择地区",
    trigger: ["change"],
  },
  address: {
    type: "string",
    required: true,
    message: "请填写详细地址",
    trigger: ["blur", "change"],
  },
};

const isDefaultBool = computed({
  get: () => form.value.is_default === 1,
  set: (val) => (form.value.is_default = val ? 1 : 0),
});

onLoad((options) => {
  if (options.item) {
    try {
      const item = JSON.parse(decodeURIComponent(options.item));
      form.value = { ...item };
      isEdit.value = true;
    } catch (e) {
      console.error(e);
    }
  }
});

const onAreaConfirm = (selectedItems) => {
  form.value.city = selectedItems.map((item) => item.value);
  form.value.city_text = selectedItems.map((item) => item.label).join(",");
  // Trigger validation manually if needed, or rely on v-model binding
  if (formRef.value) {
    formRef.value.validateField("city_text");
  }
};

const handleSubmit = () => {
  formRef.value
    .validate()
    .then(async () => {
      // API logic
      try {
        let res;
        const params = { ...form.value };

        if (isEdit.value) {
          res = await uni.$api.editAddress(params);
        } else {
          res = await uni.$api.addAddress(params);
        }

        if (res.code === 1) {
          toast("保存成功");
          setTimeout(() => {
            uni.navigateBack();
          }, 1500);
        } else {
          toast(res.msg || "保存失败");
        }
      } catch (e) {
        toast("网络异常");
      }
    })
    .catch((errors) => {
      // Validation failed
      // toast handled by errorType="toast"
    });
};
</script>

<style lang="scss" scoped>
.min-h-screen {
  min-height: 100vh;
}
</style>
