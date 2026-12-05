<template>
  <el-dialog
    :model-value="modelValue"
    width="480px"
    align-center
    destroy-on-close
    :show-close="!submitting"
    :close-on-click-modal="!submitting"
    class="pw-trade-pwd-dialog"
    @update:model-value="onVisible"
    @opened="onOpened">
    <template #header>
      <div class="flex w-full items-start justify-between gap-2 pr-6">
        <div v-if="showVerifiedBanner" class="flex items-center gap-2 min-w-0">
          <img src="@/assets/common/checked_active.png" alt="" class="size-4 shrink-0" />
          <span class="text-[16px] text-[#333]">身份验证成功</span>
        </div>
        <span v-else class="text-[18px] font-semibold text-[#333]">{{ dialogTitle }}</span>
      </div>
    </template>

    <div v-if="showVerifiedBanner" class="mb-1">
      <h2 class="text-[22px] font-bold text-[#333]">{{ stepHeadline }}</h2>
    </div>
    <p v-else class="text-[14px] text-[#969799] mb-2">{{ stepSubtitle }}</p>

    <div v-if="showAccountLine" class="mt-4 flex items-baseline gap-2">
      <span class="text-[16px] text-[#969799]">账号：</span>
      <span class="text-[22px] text-[#333] font-medium">{{ maskedMobile }}</span>
    </div>

    <p class="mt-6 text-[15px] text-[#333]">{{ stepInputLabel }}</p>

    <div class="mt-4 flex justify-center gap-3">
      <el-input
        v-for="(_, i) in 6"
        :key="`${step}-${i}`"
        :ref="el => setCellRef(el, i)"
        v-model="digits[i]"
        type="password"
        class="!w-14 pw-trade-pwd-cell"
        maxlength="1"
        :disabled="submitting"
        autocomplete="off"
        input-style="text-align: center; font-size: 18px; -webkit-text-security: disc;"
        @input="val => onDigitInput(i, val)"
        @keydown="(e: Event) => onDigitKeydown(i, e as KeyboardEvent)"
        @paste="onDigitPaste" />
    </div>

    <p class="mt-4 text-center text-[12px] text-[#969799]">请输入 6 位数字交易密码</p>
  </el-dialog>
</template>

<script setup lang="ts">
defineOptions({ name: 'TradePasswordSetDialog' })

import type { InputInstance } from 'element-plus'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { change_trade_password, set_trade_password, verify_trade_password } from '@/api/income'
import { useUserStore } from '@/stores/user'

const props = defineProps<{
  modelValue: boolean
}>()

const emit = defineEmits<{
  (e: 'update:modelValue', v: boolean): void
  (e: 'success'): void
}>()

const userStore = useUserStore()
const submitting = ref(false)
const step = ref(0)
const digits = ref<string[]>(Array.from({ length: 6 }, () => ''))
const cellRefs = ref<(InputInstance | null)[]>([])
const oldPassword = ref('')
const newPassword = ref('')
const busyStep = ref(false)

const isModifyMode = computed(() => Number(userStore.userinfo?.has_trade_password) === 1)

const maskedMobile = computed(() => {
  const m = String(userStore.userinfo?.mobile || '')
  if (!m || m.length < 11) return m || '—'
  return m.replace(/(\d{3})\d{4}(\d{4})/, '$1****$2')
})

const dialogTitle = computed(() => (isModifyMode.value ? '修改交易密码' : '设置交易密码'))

const showVerifiedBanner = computed(() => {
  if (!isModifyMode.value) return step.value >= 1
  return step.value >= 1
})

const showAccountLine = computed(() => {
  if (isModifyMode.value) return step.value >= 1
  return step.value >= 0
})

const stepHeadline = computed(() => {
  if (isModifyMode.value && step.value === 0) return '请输入旧交易密码'
  if (step.value === (isModifyMode.value ? 1 : 0)) return '请设置新交易密码'
  return '请再次输入确认'
})

const stepSubtitle = computed(() => stepHeadline.value)

const stepInputLabel = computed(() => {
  if (isModifyMode.value && step.value === 0) return '旧交易密码'
  if (step.value === (isModifyMode.value ? 1 : 0)) return '新密码'
  return '确认密码'
})

function resetFlow() {
  step.value = 0
  oldPassword.value = ''
  newPassword.value = ''
  busyStep.value = false
  digits.value = Array.from({ length: 6 }, () => '')
  cellRefs.value = []
}

function onVisible(v: boolean) {
  emit('update:modelValue', v)
  if (!v) resetFlow()
}

function focusFirstCell() {
  nextTick(() => {
    cellRefs.value[0]?.focus?.()
  })
}

function onOpened() {
  resetFlow()
  focusFirstCell()
}

const setCellRef = (el: unknown, i: number) => {
  if (el) cellRefs.value[i] = el as InputInstance
}

function clearDigits() {
  digits.value = Array.from({ length: 6 }, () => '')
  focusFirstCell()
}

const onDigitInput = (index: number, val: string) => {
  const v = String(val ?? '')
    .replace(/\D/g, '')
    .slice(-1)
  digits.value[index] = v
  if (v && index < 5) nextTick(() => cellRefs.value[index + 1]?.focus?.())
}

const onDigitKeydown = (index: number, e: KeyboardEvent) => {
  if (e.key === 'Backspace' && !digits.value[index] && index > 0) {
    cellRefs.value[index - 1]?.focus?.()
  }
}

const onDigitPaste = (e: ClipboardEvent) => {
  const text = e.clipboardData?.getData('text')?.replace(/\D/g, '').slice(0, 6) || ''
  if (!text) return
  e.preventDefault()
  text.split('').forEach((c, i) => {
    digits.value[i] = c
  })
}

async function onSixDigitsComplete(pwd: string) {
  if (busyStep.value || submitting.value) return
  busyStep.value = true

  try {
    if (isModifyMode.value) {
      if (step.value === 0) {
        submitting.value = true
        await verify_trade_password({ password: pwd })
        oldPassword.value = pwd
        step.value = 1
        clearDigits()
        return
      }
      if (step.value === 1) {
        if (pwd === oldPassword.value) {
          ElMessage.warning('新密码不能与旧密码相同')
          clearDigits()
          return
        }
        newPassword.value = pwd
        step.value = 2
        clearDigits()
        return
      }
      if (pwd !== newPassword.value) {
        ElMessage.warning('两次输入的密码不一致')
        clearDigits()
        return
      }
      submitting.value = true
      await change_trade_password({
        old_password: oldPassword.value,
        new_password: newPassword.value,
        confirm_password: pwd
      })
    } else {
      if (step.value === 0) {
        newPassword.value = pwd
        step.value = 1
        clearDigits()
        return
      }
      if (pwd !== newPassword.value) {
        ElMessage.warning('两次输入的密码不一致')
        clearDigits()
        return
      }
      submitting.value = true
      await set_trade_password({
        password: newPassword.value,
        confirm_password: pwd
      })
    }

    ElMessage.success('设置成功')
    await userStore.refreshSession(true)
    emit('success')
    emit('update:modelValue', false)
  } catch {
    clearDigits()
  } finally {
    submitting.value = false
    busyStep.value = false
  }
}

watch(
  () => digits.value.join(''),
  val => {
    if (val.length === 6) void onSixDigitsComplete(val)
  }
)

watch(
  () => props.modelValue,
  open => {
    if (open) resetFlow()
  }
)
</script>

<style scoped>
:deep(.pw-trade-pwd-cell .el-input__wrapper) {
  border-radius: 10px !important;
  background-color: #f4f9ff;
}
:deep(.pw-trade-pwd-dialog .el-dialog__header) {
  padding-bottom: 8px;
}
</style>
