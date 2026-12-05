import { computed, onMounted, onUnmounted, ref } from "vue";

/** 校验中国大陆手机号 */
export const isMobileValid = (val: string) =>
  /^1[23456789]\d{9}$/.test(String(val || "").trim());

export const useMediaMobile = () => {
  const isMobile = ref(typeof window !== "undefined" && window.innerWidth < 640);
  const sync = () => {
    isMobile.value = window.innerWidth < 640;
  };
  onMounted(() => {
    sync();
    window.addEventListener("resize", sync);
  });
  onUnmounted(() => {
    window.removeEventListener("resize", sync);
  });
  return { isMobile, sync };
};

/** 轮播图高度：手机端缩小避免溢出 */
export const useCarouselHeight = (mobilePx = 200, desktopPx = 420) => {
  const { isMobile } = useMediaMobile();
  const carouselHeight = computed(() => (isMobile.value ? `${mobilePx}px` : `${desktopPx}px`));
  return { carouselHeight, isMobile };
};
