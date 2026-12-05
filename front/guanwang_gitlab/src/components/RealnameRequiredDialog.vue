<template>
  <Teleport to="body">
    <div v-if="modelValue" class="fixed inset-0 z-[90] flex items-center justify-center bg-black/50 px-4 sm:px-6" role="dialog" aria-modal="true" @click.self="close">
      <div class="w-full max-w-sm rounded-2xl bg-white p-6 text-center shadow-2xl sm:max-w-md sm:p-8">
        <div class="mx-auto mb-4 flex size-14 items-center justify-center rounded-full bg-amber-50 text-2xl">!</div>
        <h3 class="text-lg font-bold text-slate-900">您还未实名认证</h3>
        <p class="mt-3 text-sm leading-relaxed text-slate-600">
          为保障账户与资金安全，请先在
          <span class="font-semibold text-sky-600">Player World App</span>
          完成实名认证，认证通过后再返回本页进行充值。
        </p>
        <p class="mt-2 text-xs text-slate-400">手机端与电脑端充值中心均需在 App 内完成实名</p>
        <button type="button" class="mt-6 h-11 w-full rounded-full bg-gradient-to-b from-[#59a3ff] to-[#3c9cff] text-sm font-semibold text-white transition hover:opacity-95" @click="close">
          我知道了
        </button>
      </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
defineProps<{ modelValue: boolean }>();
const emit = defineEmits<{ "update:modelValue": [value: boolean] }>();
const close = () => emit("update:modelValue", false);
</script>
