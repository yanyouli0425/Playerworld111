<template>
  <view class="flex items-center w-full bg-page round-12 px-30  box-sizing-border" style="height: 86rpx">
    <!-- 录音状态 -->
    <view v-if="!modelValue" class="flex-1 flex items-center justify-center" @click="toggleRecord">
      <template v-if="!readonly">
        <up-icon :name="isRecording ? 'mic-off' : 'mic'" :color="isRecording ? 'red' : '#3c9cff'"
          size="40rpx"></up-icon>
        <text class="ml-10 text-28" :class="isRecording ? 'color-red' : 'color-blue'">{{ isRecording ? "点击停止录音" : "点击录入"
        }}</text>
      </template>
      <template v-else>
        <text class="text-28 color-999">暂无语音</text>
      </template>
    </view>

    <!-- 播放状态 -->
    <view v-else class="flex-1 flex items-center justify-between">
      <view class="flex items-center" @click="playVoice">
        <up-icon :name="isPlaying ? 'pause-circle' : 'play-circle'" size="40rpx" color="#3c9cff"></up-icon>
        <text class="ml-10 text-28 color-333">已录制 {{ duration || 0 }}s</text>
      </view>
      <view class="flex items-center gap-20" v-if="!readonly">
        <text class="text-28 color-red" @click.stop="deleteVoice">删除</text>
      </view>
    </view>
  </view>
</template>

<script setup>
import { ref, onMounted, onUnmounted, watch } from "vue";
import { props as componentProps } from "./props.js";
import { toast } from "@/utils/common";
import { uploadFilePromise } from "@/utils/upload";
import { filesKey } from "@/config";
import { ensurePermission } from "@/utils/permission";

const props = defineProps(componentProps);
const emit = defineEmits(["update:modelValue", "update:duration", "change"]);

const recorderManager = uni.getRecorderManager();
const innerAudioContext = uni.createInnerAudioContext();

const isRecording = ref(false);
const isPlaying = ref(false);
const recordStartTime = ref(0);

// 监听组件卸载，停止播放和录音
onUnmounted(() => {
  if (isRecording.value) {
    recorderManager.stop();
  }
  if (isPlaying.value) {
    innerAudioContext.stop();
  }
  // 移除事件监听，防止内存泄漏（虽然uni-app单例对象通常是全局的，但良好习惯）
  // 注意：recorderManager 是全局单例，onStop 多次绑定可能会覆盖，但在组件中通常没问题
});

// 初始化录音监听
const setupRecorder = () => {
  recorderManager.onStop(async (res) => {
    // 如果不是当前组件触发的录音（防止多个组件干扰），加个判断？
    // 由于recorderManager是全局的，这里简化处理，假设同一时间只有一个录音操作
    if (!isRecording.value) return;

    isRecording.value = false;
    const { tempFilePath, duration } = res;

    let finalDuration = 0;
    if (duration) {
      finalDuration = Math.ceil(duration / 1000);
    } else {
      // 兼容APP和iOS不返回duration的情况，手动计算
      const dur = Math.ceil((Date.now() - recordStartTime.value) / 1000);
      finalDuration = dur > props.maxDuration ? props.maxDuration : dur;
    }

    toast("录音完成，正在上传...", true);
    try {
      const uploadRes = await uploadFilePromise(tempFilePath);
      const url = uploadRes[filesKey.url] || uploadRes.url || uploadRes;

      emit("update:modelValue", url);
      emit("update:duration", finalDuration);
      emit("change", { url, duration: finalDuration });

      toast("上传成功");
    } catch (e) {
      console.error(e);
      toast("上传失败");
    }
  });

  recorderManager.onError((res) => {
    console.error(res);
    isRecording.value = false;
    toast("录音失败，请检查录音权限");
  });

  innerAudioContext.onEnded(() => {
    isPlaying.value = false;
  });

  innerAudioContext.onError((res) => {
    console.error(res);
    isPlaying.value = false;
    toast("播放失败");
  });
};

onMounted(() => {
  setupRecorder();
});

const toggleRecord = () => {
  if (props.readonly) return;

  if (isRecording.value) {
    recorderManager.stop();
    // onStop 回调中处理状态变更
  } else {
    const start = () => {
      isRecording.value = true;
      recordStartTime.value = Date.now();
      recorderManager.start({
        format: "mp3",
        duration: props.maxDuration * 1000,
      });
    };

    // #ifdef MP
    uni.authorize({
      scope: "scope.record",
      success() {
        start();
      },
      fail() {
        toast("请开启录音权限");
      },
    });
    // #endif

    // #ifndef MP
    // #ifdef APP-PLUS
    ensurePermission("RECORD").then((ok) => {
      if (ok) start();
    });
    // #endif
    // #ifndef APP-PLUS
    start();
    // #endif
    // #endif
  }
};

const playVoice = () => {
  if (isPlaying.value) {
    innerAudioContext.stop();
    isPlaying.value = false;
  } else {
    if (!props.modelValue) return;
    let url = props.modelValue;
    if (!url.startsWith("http")) {
      url = uni.$imageURL + url;
    }
    innerAudioContext.src = url;
    innerAudioContext.play();
    isPlaying.value = true;
  }
};

const deleteVoice = () => {
  if (props.readonly) return;

  if (isPlaying.value) {
    innerAudioContext.stop();
    isPlaying.value = false;
  }

  emit("update:modelValue", "");
  emit("update:duration", 0);
  emit("change", { url: "", duration: 0 });
};
</script>

<style lang="scss" scoped>
.color-blue {
  color: #3c9cff;
}

.color-red {
  color: #ff0000;
}
</style>
