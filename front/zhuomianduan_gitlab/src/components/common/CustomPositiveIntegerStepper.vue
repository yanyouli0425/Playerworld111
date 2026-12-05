<template>
  <div class="pw-positive-int-stepper flex items-center gap-2">
    <el-button :disabled="disabled || modelValue <= min" @click="onMinus">-</el-button>
    <el-input
      v-model="text"
      class="pw-positive-int-stepper__input el-input-height-36 el-input-radius-8"
      :disabled="disabled"
      inputmode="numeric"
      @blur="onBlur" />
    <el-button :disabled="disabled || modelValue >= max" @click="onPlus">+</el-button>
  </div>
</template>

<script setup lang="ts">
defineOptions({
  name: 'CustomPositiveIntegerStepper'
})

import { ref, watch } from 'vue'

const props = withDefaults(
  defineProps<{
    modelValue: number
    min?: number
    max?: number
    disabled?: boolean
  }>(),
  {
    min: 1,
    max: 999,
    disabled: false
  }
)

const emit = defineEmits<{
  'update:modelValue': [value: number]
}>()

const text = ref('')

function clamp(n: number) {
  if (!Number.isFinite(n)) return props.min
  return Math.min(props.max, Math.max(props.min, Math.floor(n)))
}

function syncFromModel(value: number) {
  const next = clamp(value)
  if (next !== value) emit('update:modelValue', next)
  text.value = String(next)
}

watch(
  () => props.modelValue,
  v => syncFromModel(v),
  { immediate: true }
)

watch(
  () => [props.min, props.max],
  () => syncFromModel(props.modelValue)
)

watch(text, raw => {
  const digits = raw.replace(/\D/g, '')
  if (digits !== raw) {
    text.value = digits
    return
  }
  if (!digits) return
  const n = parseInt(digits, 10)
  const next = clamp(n)
  if (String(next) !== digits) text.value = String(next)
  if (next !== props.modelValue) emit('update:modelValue', next)
})

function onMinus() {
  emit('update:modelValue', clamp(props.modelValue - 1))
}

function onPlus() {
  emit('update:modelValue', clamp(props.modelValue + 1))
}

function onBlur() {
  if (!text.value) {
    syncFromModel(props.min)
    return
  }
  syncFromModel(parseInt(text.value, 10))
}
</script>

<style scoped lang="scss">
.pw-positive-int-stepper {
  height: 36px !important;
  :deep(.el-button) {
    height: 36px !important;
    border-radius: 4px !important;
  }
}
.pw-positive-int-stepper__input {
  width: 56px;

  :deep(.el-input__wrapper) {
    border-radius: 4px !important;
    padding-left: 4px;
    padding-right: 4px;
    height: 36px !important;
  }

  :deep(.el-input__inner) {
    text-align: center;
  }
}
</style>
