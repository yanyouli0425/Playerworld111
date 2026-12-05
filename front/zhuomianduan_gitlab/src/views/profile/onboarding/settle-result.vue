<template>
  <div class="h-full w-full rounded-[22px] border border-solid border-[#ECF4FF] bg-[#59A3FF]/20 p-6 overflow-hidden">
    <div class="flex h-full min-h-0 flex-col gap-4 overflow-hidden">
      <div class="flex shrink-0 items-center justify-between gap-4">
        <custom-breadcrumb :items="breadcrumbItems" />
        <custom-diamond-recharge class="shrink-0" />
      </div>

      <div
        class="flex min-h-0 flex-1 items-center justify-center rounded-[20px] border border-solid border-[#ECF4FF] bg-[#F4F9FF] px-8 py-12">
        <div class="flex w-full max-w-[520px] flex-col items-center text-center">
          <img v-if="showIcon" :src="iconSrc" alt="" class="mb-6 h-28 w-28 object-contain" />

          <div class="text-[22px] font-semibold text-[#333]">{{ title }}</div>
          <div v-if="subtitle && audit !== 'reject'" class="mt-3 text-[14px] leading-relaxed text-[#666]">
            {{ subtitle }}
          </div>

          <div
            v-if="audit === 'reject' && rejectReason"
            class="mt-4 w-full rounded-[12px] bg-[#FFF2F0] px-5 py-4 text-left">
            <div class="text-[14px] font-medium text-[#FF4D4F]">拒绝原因</div>
            <div class="mt-2 text-[13px] leading-relaxed text-[#FF4D4F]">{{ rejectReason }}</div>
          </div>

          <div class="mt-10 flex flex-wrap justify-center gap-4">
            <el-button
              v-if="audit === 'reject'"
              class="!h-11 !min-w-[140px] !rounded-[10px] !border-0 !bg-[#59A3FF] !text-white"
              type="primary"
              @click="goRecert">
              重新认证
            </el-button>
            <el-button
              v-if="audit === 'pass'"
              class="!h-11 !min-w-[160px] !rounded-[10px] !border-0 !text-white"
              :style="{ backgroundImage: 'linear-gradient(135deg, #59A3FF 0%, #92C3FF 100%)' }"
              @click="goSkillEdit">
              立即进入技能编辑
            </el-button>
            <el-button class="!h-11 !min-w-[140px] !rounded-[10px]" plain type="primary" @click="goBackEntry">
              返回申请入驻
            </el-button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'ProfileSettleResult' })

import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import failedImg from '@/assets/common/failed.png'
import successImg from '@/assets/common/success.png'

const route = useRoute()
const router = useRouter()

const variant = computed(() => String(route.query.variant || 'player'))
const audit = computed(() => String(route.query.audit || 'pending'))
const remark = computed(() => String(route.query.remark || ''))

const rejectReason = computed(() => remark.value)

const breadcrumbItems = [
  { label: '申请入驻', path: '/profile/settle' },
  { label: '审核结果', path: '' }
]

const title = computed(() => {
  if (audit.value === 'pass') return '恭喜您，已成功入驻本平台'
  if (audit.value === 'reject') return '认证失败'
  return '您的入驻申请已提交'
})

const subtitle = computed(() => {
  if (audit.value === 'reject') {
    return remark.value || '请检查您填写的资料，当前暂未通过审核。您可修改后重新提交。'
  }
  if (audit.value === 'pass') return '您可继续使用平台相关功能。'
  return '我们将在尽快完成审核，请耐心等待。'
})

const showIcon = computed(() => audit.value === 'pass' || audit.value === 'reject')

const iconSrc = computed(() => (audit.value === 'reject' ? failedImg : successImg))

const goBackEntry = () => {
  router.replace('/profile/settle')
}

const goRecert = () => {
  if (variant.value === 'club') router.push('/profile/settle/club')
  else router.push('/profile/settle/player')
}

const goSkillEdit = () => {
  router.push('/profile/skill')
}
</script>
