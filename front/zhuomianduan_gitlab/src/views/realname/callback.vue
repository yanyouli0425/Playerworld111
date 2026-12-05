<template>
  <div class="flex min-h-screen flex-col items-center justify-center bg-[#f4f9ff] px-6">
    <div class="w-full max-w-md rounded-[20px] bg-white p-8 text-center shadow-sm">
      <div v-if="phase === 'loading'" class="flex flex-col items-center gap-4">
        <span class="inline-block size-10 animate-spin rounded-full border-2 border-[#3c9cff]/30 border-t-[#3c9cff]" />
        <p class="text-base font-medium text-[#333]">正在确认认证结果…</p>
        <p class="text-sm text-[#999]">正在向服务器同步实名信息</p>
        <p v-if="debugCertifyId" class="text-xs text-[#bbb] break-all">流水号：{{ debugCertifyId }}</p>
      </div>
      <div v-else-if="phase === 'success'" class="flex flex-col items-center gap-3">
        <span class="text-5xl text-[#3c9cff]">✓</span>
        <p class="text-lg font-semibold text-[#333]">实名认证成功</p>
        <p class="text-sm text-[#999]">即将返回应用…</p>
      </div>
      <div v-else class="flex flex-col items-center gap-4">
        <p class="text-base font-medium text-[#333] leading-relaxed">{{ errorText }}</p>
        <p v-if="debugTip" class="text-xs text-[#999] leading-relaxed">{{ debugTip }}</p>
        <el-button type="primary" class="!rounded-full !bg-[#3c9cff] !border-[#3c9cff]" @click="goBack">
          返回应用
        </el-button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'RealnameCallback' })

import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useRealnameDialogStore } from '@/stores/realnameDialog'
import { finalizeRealnameAfterFace, submitRealnameQuery } from '@/utils/realnameFlow'
import {
  aliyunFaceCodeMessage,
  isRealnameSuccessCode,
  readRealnameReturnRoute,
  resolveRealnameFaceResult,
  stripRealnameResponseFromUrl
} from '@/utils/aliyunFaceVerify'

const router = useRouter()
const route = useRoute()

const phase = ref<'loading' | 'success' | 'fail'>('loading')
const errorText = ref('认证未完成')
const debugCertifyId = ref('')
const debugTip = ref('')

function goBack() {
  router.replace(readRealnameReturnRoute())
}

async function tryQueryOnly(certifyId: string): Promise<boolean> {
  try {
    await submitRealnameQuery(certifyId)
    return true
  } catch (e: any) {
    errorText.value = e?.message || '认证结果同步失败'
    return false
  }
}

onMounted(async () => {
  const face = resolveRealnameFaceResult(route.query as Record<string, unknown>)

  if (!face?.certifyId) {
    phase.value = 'fail'
    errorText.value = '未获取到认证结果'
    debugTip.value = window.desktop
      ? 'Electron 子窗口未拦截到阿里云回跳，请重新发起实名认证。'
      : '请确认 init 已传入 return_url，且阿里云回跳地址为：' +
      window.location.origin +
      '…/#/realname/callback。可重新发起实名认证。'
    return
  }

  debugCertifyId.value = face.certifyId

  if (!isRealnameSuccessCode(face.code)) {
    phase.value = 'fail'
    errorText.value = aliyunFaceCodeMessage(face.code, face.reason)
    stripRealnameResponseFromUrl()
    return
  }

  const ok = await finalizeRealnameAfterFace(face)
  stripRealnameResponseFromUrl()

  if (ok) {
    phase.value = 'success'
    useRealnameDialogStore().finish(true)
    window.setTimeout(goBack, 1200)
    return
  }

  /** 有流水号且刷脸成功码但 finalize 失败时，再试一次纯 query */
  if (face.certifyId && isRealnameSuccessCode(face.code)) {
    const retryOk = await tryQueryOnly(face.certifyId)
    if (retryOk) {
      phase.value = 'success'
      useRealnameDialogStore().finish(true)
      window.setTimeout(goBack, 1200)
      return
    }
  }

  phase.value = 'fail'
  debugTip.value = debugTip.value || '请检查网络或联系客服'
})
</script>
