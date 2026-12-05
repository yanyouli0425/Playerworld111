import { defineStore } from 'pinia';
import { ref } from 'vue';

export const useAudioStore = defineStore('audio', () => {
  const currentPlayingId = ref(null);
  const innerAudioContext = uni.createInnerAudioContext();

  innerAudioContext.onEnded(() => {
    console.log('Audio Ended');
    currentPlayingId.value = null;
  });

  innerAudioContext.onError((res) => {
    console.error("Audio Error:", res);
    currentPlayingId.value = null;
  });

  const play = (url, id) => {
    if (currentPlayingId.value === id) {
      stop();
      return;
    }

    if (!url) {
      uni.showToast({ title: "暂无语音", icon: "none" });
      return;
    }

    innerAudioContext.stop();
    // 兼容处理：有些地方传完整URL，有些传相对路径
    const fullUrl = url.startsWith("http") ? url : (uni.$imageURL ? uni.$imageURL + url : url);
    innerAudioContext.src = fullUrl;
    innerAudioContext.play();
    currentPlayingId.value = id;
  };

  const stop = () => {
    innerAudioContext.stop();
    currentPlayingId.value = null;
  };

  return {
    currentPlayingId,
    play,
    stop
  };
});
