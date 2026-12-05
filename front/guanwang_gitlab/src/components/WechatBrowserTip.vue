<template>
  <Teleport to="body">
    <div
      v-if="modelValue"
      class="wechat-tip-root fixed inset-0 z-[100] flex flex-col items-center justify-end bg-black/65 px-6 pb-10 pt-20 sm:justify-center sm:pb-8"
      role="dialog"
      aria-modal="true"
      :aria-labelledby="titleId"
      @click.self="close"
    >
      <div class="pointer-events-none absolute right-3 top-12 flex flex-col items-end gap-0 sm:right-6 sm:top-16">
        <div class="rounded-lg bg-white/95 px-2.5 py-1 text-[11px] font-semibold text-slate-800 shadow-lg ring-1 ring-black/5">···</div>
        <div class="wechat-tip-finger mt-1 text-4xl leading-none drop-shadow-md" aria-hidden="true">👆</div>
        <svg class="wechat-tip-arrow -mt-1 h-14 w-14 text-white opacity-95 drop-shadow-lg" viewBox="0 0 64 64" fill="none" aria-hidden="true">
          <path d="M8 52 C 28 38, 40 22, 52 8" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
          <path d="M44 6 L54 6 L54 16" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
      </div>

      <div class="pointer-events-auto w-full max-w-sm rounded-2xl bg-white p-5 text-center shadow-2xl ring-1 ring-black/10 sm:max-w-md sm:p-6">
        <p :id="titleId" class="text-base font-bold text-slate-900 sm:text-lg">{{ title }}</p>
        <p class="mt-3 text-left text-sm leading-relaxed text-slate-600">
          <slot>
            当前为微信内置浏览器，无法完成支付。请点击右上角
            <span class="font-semibold text-slate-900">「···」</span>
            ，选择
            <span class="font-semibold text-sky-600">「在浏览器打开」</span>
            或
            <span class="font-semibold text-sky-600">「用默认浏览器打开」</span>
            ，再返回本页进行充值。
          </slot>
        </p>
        <button type="button" class="mt-5 w-full rounded-full bg-sky-500 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-600 active:scale-[0.99] sm:py-3" @click="close">
          我知道了
        </button>
      </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
const props = withDefaults(
  defineProps<{
    modelValue: boolean;
    title?: string;
  }>(),
  {
    title: "请在系统浏览器中打开",
  },
);

const emit = defineEmits<{ "update:modelValue": [value: boolean] }>();

const titleId = "wechat-browser-tip-title";

const close = () => emit("update:modelValue", false);
</script>

<style scoped>
.wechat-tip-root {
  overscroll-behavior: contain;
}

@keyframes wechatTipNudge {
  0%,
  100% {
    transform: translate(0, 0) rotate(-28deg);
  }
  50% {
    transform: translate(10px, -14px) rotate(-18deg);
  }
}

.wechat-tip-finger {
  animation: wechatTipNudge 1.15s ease-in-out infinite;
}

.wechat-tip-arrow {
  animation: wechatTipNudge 1.15s ease-in-out infinite;
  animation-delay: 0.08s;
}

@media (prefers-reduced-motion: reduce) {
  .wechat-tip-finger,
  .wechat-tip-arrow {
    animation: none;
  }
}
</style>
