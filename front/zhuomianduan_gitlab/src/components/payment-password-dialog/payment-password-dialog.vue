<template>
  <el-dialog
    :model-value="modelValue"
    :title="title"
    width="420px"
    align-center
    destroy-on-close
    :show-close="!loading"
    :close-on-click-modal="!loading"
    class="pw-payment-pwd-dialog"
    @update:model-value="onVisible"
    @opened="focusFirstPwdCell">
    <p v-if="amount != null && amount !== ''" class="text-center text-[14px] text-[#333] leading-relaxed">
      支付金额
      <span class="text-[20px] font-semibold text-[#EA0018] mx-1">{{ amount }}</span>
      钻石
    </p>
    <p
      class="text-center text-[14px] text-[#333] leading-relaxed"
      :class="amount != null && amount !== '' ? 'mt-2' : ''">
      {{ tips }}
    </p>

    <div class="mt-8 flex justify-center gap-3">
      <el-input
        v-for="(_, i) in length"
        :key="i"
        :ref="el => setPwdRef(el, i)"
        v-model="digits[i]"
        type="password"
        class="!w-14 pw-payment-pwd-cell"
        maxlength="1"
        :disabled="loading || verifying"
        autocomplete="off"
        input-style="text-align: center; font-size: 18px; -webkit-text-security: disc;"
        @input="val => onInput(i, val)"
        @keydown="(e: Event) => onKeydown(i, e as KeyboardEvent)"
        @paste="onPaste" />
    </div>
  </el-dialog>
</template>

<script setup lang="ts">
defineOptions({ name: 'PaymentPasswordDialog' })

import type { InputInstance } from 'element-plus'
import { nextTick, ref, watch } from 'vue'
import { verify_trade_password } from '@/api/income'

const props = withDefaults(
  defineProps<{
    modelValue: boolean
    /** 弹窗标题 */
    title?: string
    /** 提示文案 */
    tips?: string
    /** 展示金额（钻石支付场景） */
    amount?: string | number
    /** 支付密码位数，默认 6 */
    length?: number
    loading?: boolean
    /** 输满后先调接口校验，成功再 emit confirm（与 App custom-password-modal 一致） */
    verifyOnConfirm?: boolean
  }>(),
  {
    title: '钻石支付',
    tips: '请输入 6 位交易密码',
    length: 6,
    loading: false,
    verifyOnConfirm: false
  }
)

const emit = defineEmits<{
  (e: 'update:modelValue', v: boolean): void
  (e: 'confirm', password: string): void
}>()

const digits = ref<string[]>(Array.from({ length: props.length }, () => ''))
const pwdRefs = ref<(InputInstance | null)[]>([])
const confirming = ref(false)
const verifying = ref(false)

function resetDigits() {
  digits.value = Array.from({ length: props.length }, () => '')
  confirming.value = false
}

function onVisible(v: boolean) {
  emit('update:modelValue', v)
}

function focusFirstPwdCell() {
  const tryFocus = () => {
    const inst = pwdRefs.value[0]
    if (!inst) return false
    inst.focus()
    const inner = inst.input as HTMLInputElement | undefined
    inner?.focus?.({ preventScroll: true })
    return true
  }
  nextTick(() => {
    if (!tryFocus()) setTimeout(tryFocus, 50)
  })
}

watch(
  () => props.modelValue,
  open => {
    if (open) {
      resetDigits()
      pwdRefs.value = []
      focusFirstPwdCell()
    }
  }
)

async function submitPassword(pwd: string) {
  if (props.verifyOnConfirm) {
    verifying.value = true
    try {
      await verify_trade_password({ password: pwd })
      emit('confirm', pwd)
      emit('update:modelValue', false)
    } catch {
      resetDigits()
      focusFirstPwdCell()
    } finally {
      verifying.value = false
      confirming.value = false
    }
    return
  }
  emit('confirm', pwd)
}

watch(
  () => digits.value.join(''),
  pwd => {
    if (pwd.length === props.length && !confirming.value && !props.loading && !verifying.value) {
      confirming.value = true
      void submitPassword(pwd)
    }
  }
)

watch(
  () => props.loading,
  (loading, wasLoading) => {
    if (wasLoading && !loading && props.modelValue) {
      confirming.value = false
      resetDigits()
      focusFirstPwdCell()
    }
  }
)

const setPwdRef = (el: unknown, i: number) => {
  if (el) pwdRefs.value[i] = el as InputInstance
}

const onInput = (index: number, val: string) => {
  const v = String(val ?? '')
    .replace(/\D/g, '')
    .slice(-1)
  digits.value[index] = v
  if (v && index < props.length - 1) {
    nextTick(() => pwdRefs.value[index + 1]?.focus?.())
  }
}

const onKeydown = (index: number, e: KeyboardEvent) => {
  if (e.key === 'Backspace' && !digits.value[index] && index > 0) {
    pwdRefs.value[index - 1]?.focus?.()
  }
}

const onPaste = (e: ClipboardEvent) => {
  const text = e.clipboardData?.getData('text')?.replace(/\D/g, '').slice(0, props.length) || ''
  if (!text) return
  e.preventDefault()
  text.split('').forEach((c, i) => {
    if (i < props.length) digits.value[i] = c
  })
  const last = Math.min(text.length, props.length) - 1
  if (last >= 0) nextTick(() => pwdRefs.value[last]?.focus?.())
}
</script>

<style scoped>
:deep(.pw-payment-pwd-cell .el-input__wrapper) {
  border-radius: 10px !important;
  background-color: #f4f9ff;
}
</style>
