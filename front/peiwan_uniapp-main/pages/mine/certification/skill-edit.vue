<template>
<view class="bg-fff h-full flex-col">
  <custom-navbar title="技能编辑"></custom-navbar>
  <scroll-view scroll-y class="flex-1 h-0">
    <view class="bg-fff round-20 p-30">
      <up-form :model="formData" ref="formRef" :rules="rules" labelPosition="top" labelWidth="auto" errorType="toast">
        <up-form-item label="接单价格" prop="price" borderBottom>
          <view class="w-full">
            <view class="flex items-center w-full bg-page round-20 px-30 box-sizing-border" style="height: 88rpx">
              <up-input v-model="formData.price" type="number" :placeholder="pricePlaceholder" border="none"
                :customStyle="{ background: 'transparent' }" :readonly="isReadOnly"></up-input>
              <text class="ml-10 text-28 color-333">{{ priceUnitText }}</text>
            </view>
            <view class="text-24 color-999 mt-20" v-if="gameConfig.level_max_price">
              目前等级允许单价范围:
              {{ gameConfig.level_min_price }}
              <template>钻石</template>
              -
              {{ gameConfig.level_max_price }}
              <template>钻石</template>
            </view>
          </view>
        </up-form-item>
        <up-form-item label="段位标签" prop="rank_tag" borderBottom>
          <up-input v-model="formData.rank_tag" placeholder="请输入段位标签" border="none" :customStyle="customInputStyle"
            :readonly="isReadOnly"></up-input>
        </up-form-item>
        <up-form-item label="名片介绍" prop="intro" borderBottom>
          <up-textarea v-model="formData.intro" placeholder="请介绍一下你对该游戏的理解吧~" count maxlength="200" height="200rpx"
            autoHeight border="none" :disabled="isReadOnly" :customStyle="customInputStyle"></up-textarea>
        </up-form-item>
        <up-form-item label="请上传游戏主页图片" prop="home_photos" borderBottom>
          <custom-upload v-model="formData.home_photos" ref="homePhotosRef" :limit="9" name="file" :size="160"
            :disabled="isReadOnly"></custom-upload>
        </up-form-item>
        <up-form-item label="语音介绍" prop="voice_intro" borderBottom>
          <custom-voice-record v-model="formData.voice_intro" v-model:duration="formData.voice_intro_duration"
            :readonly="isReadOnly"></custom-voice-record>
        </up-form-item>
        <!-- <up-form-item label="请上传陪玩背景图" prop="home_image" borderBottom>
            <custom-upload v-model="formData.home_image" ref="homeImageRef" :limit="1" name="file" :size="160" :disabled="isReadOnly"></custom-upload>
          </up-form-item> -->
      </up-form>
    </view>
  </scroll-view>
  <view class="bg-fff" style="border-radius: 40rpx 40rpx 0 0; box-shadow: 0rpx 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)"
    v-if="!isReadOnly">
    <view class="px-76 py-20 flex gap-20">
      <custom-button :text="btnText" class="flex-1" @click="handleBtnClick"></custom-button>
    </view>
    <up-safe-bottom />
  </view>
</view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onLoad, onReady } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";
const cardId = ref(null);
const gameId = ref(null);

const gameConfig = ref({
  level_min_price: 0,
  level_max_price: 0,
  price_unit: "hour", // hour or round
});

const formRef = ref(null);
const homeImageRef = ref(null);
const homePhotosRef = ref(null);

const formData = ref({
  game_id: 0,
  price: "",
  intro: "",
  rank_tag: "",
  home_image: [],
  voice_intro: "",
  voice_intro_duration: 0,
  home_photos: [],
  audit_status: null,
});

const isReadOnly = ref(false);

const rules = {
  price: [{ required: true, message: "请输入接单价格", trigger: ["blur", "change"] }],
  intro: { required: true, message: "请输入名片介绍", trigger: ["blur", "change"] },
  rank_tag: { required: true, message: "请输入段位标签", trigger: ["blur", "change"] },
  home_image: {
    type: "string",
    required: true,
    message: "请上传游戏主页图片",
    trigger: ["change"],
    validator: (rule, value, callback) => {
      return value && value.length > 0;
    },
  },
  voice_intro: {
    required: true,
    message: "请录制语音介绍",
    trigger: ["change"],
  },
  home_photos: {
    type: "array",
    required: true,
    message: "请上传主页照片",
    trigger: ["change"],
    validator: (rule, value, callback) => {
      return value && value.length > 0;
    },
  },
};

const priceUnitText = computed(() => {
  return gameConfig.value.price_unit === "round" ? "/ 局" : "/ 小时";
});

const pricePlaceholder = computed(() => {
  if (gameConfig.value.level_min_price && gameConfig.value.level_max_price) {
    return `请输入${gameConfig.value.level_min_price}-${gameConfig.value.level_max_price}区间单价`;
  }
  return "请输入接单价格";
});

onLoad((options) => {
  if (options.id) {
    cardId.value = options.id;
    gameId.value = options.game_id;
    getDetail();
  }
});

onReady(() => {
  if (formRef.value) {
    formRef.value.setRules(rules);
  }
});

const getGameConfig = async () => {
  if (!gameId.value) return;
  const res = await uni.$api.getGameDetail({ id: gameId.value });
  gameConfig.value.price_unit = res.data.info?.price_unit;
};

const getDetail = async () => {
  const res = await uni.$api.getGameCardDetail({ id: cardId.value });
  if (res.code === 1) {
    const data = res.data.info;
    if (!data) return;
    formData.value.game_id = data.game_id;
    gameId.value = data.game_id; // 保存 gameId 以便获取配置
    getGameConfig(); // 获取到 gameId 后再获取配置
    gameConfig.value.level_min_price = res.data.info?.level_min_price;
    gameConfig.value.level_max_price = res.data.info?.level_max_price;
    formData.value.price = data.price.toString();
    formData.value.intro = data.intro;
    formData.value.rank_tag = data.rank_tag;
    formData.value.home_image = data.home_image;
    formData.value.voice_intro = data.voice_intro;
    formData.value.voice_intro_duration = data.voice_intro_duration;
    formData.value.home_photos = data.home_photos || [];
    formData.value.audit_status = data.audit_status; // Store audit status
  }
};

const btnText = computed(() => {
  const p = Number(formData.value.price);
  const min = gameConfig.value.level_min_price;
  const max = gameConfig.value.level_max_price;
  if (!p) return "保存修改";
  if (p < min || p > max) {
    return "升级考核";
  }
  return "保存修改";
});

const handleBtnClick = () => {
  if (btnText.value === "升级考核") {
    save(true);
  } else {
    save(false);
  }
};

const save = (isUpgrade = false) => {
  // Validate uploads status (check if uploading or failed)
  // const status1 = homeImageRef.value.validate();
  const status2 = homePhotosRef.value.validate();
  if (!status2) return;

  // Manual validation as a fallback
  if (!formData.value.voice_intro) {
    toast("请录制语音介绍");
    return;
  }
  if (!formData.value.home_photos || formData.value.home_photos.length === 0) {
    toast("请上传主页照片");
    return;
  }

  formRef.value.validate().then(async () => {
    // Prepare data

    const res = await uni.$api.editGameCard(formData.value);
    if (res.code === 1) {
      if (isUpgrade) {
        isReadOnly.value = true;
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
        toast("保存成功");
        setTimeout(() => uni.navigateBack(), 1500);
      }
    }
  });
};
</script>

<style lang="scss" scoped>
.color-blue {
  color: #3c9cff;
}
</style>
