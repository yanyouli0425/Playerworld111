<template>
  <view class="bg-black flex items-center px-24 audio-bar" :style="{ height: height, 'border-radius': '20rpx' }" @click.stop="onPlay">
    <view class="mr-6 pt-4">
      <up-icon :name="isPlaying ? 'pause-circle' : 'play-circle'" :size="size" color="#ffffff"></up-icon>
    </view>
    <!-- 动态语音条 -->
    <view class="flex items-center flex-1 mx-6 gap-6 overflow-hidden" style="height: 32rpx">
      <view
        v-for="(h, i) in waveHeights"
        :key="i"
        class="bg-fff round-full flex-none"
        :class="{ 'animate-wave': isPlaying }"
        :style="{
          width: '4rpx',
          height: isPlaying ? '20%' : h + '%',
          animationDelay: i * 0.1 + 's',
        }"></view>
    </view>

    <text class="color-fff text-20 ml-auto">{{ duration }}s</text>
  </view>
</template>

<script setup>
import { computed, ref, onMounted, onUnmounted } from "vue";
import { useAudioStore } from "@/store/audio";
import { props as componentProps } from "./props.js";

const props = defineProps(componentProps);

const audioStore = useAudioStore();
// Use loose equality to handle String/Number ID mismatches
const isPlaying = computed(() => audioStore.currentPlayingId == props.id);

const waveHeights = ref([]);

onMounted(() => {
  // Generate random wave heights if not provided (visual effect)
  // Generating 20 bars
  waveHeights.value = Array.from({ length: 20 }, () => Math.floor(Math.random() * 80) + 20);
});

onUnmounted(() => {
  if (isPlaying.value) {
    audioStore.stop();
  }
});

const onPlay = () => {
  audioStore.play(props.voice, props.id);
};
</script>

<style lang="scss" scoped>
@keyframes wave {
  0% {
    height: 20%;
  }
  50% {
    height: 90%;
  }
  100% {
    height: 20%;
  }
}

.animate-wave {
  animation: wave 0.8s infinite ease-in-out;
}
</style>
