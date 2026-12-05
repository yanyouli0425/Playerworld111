<template>
  <div class="h-full w-full rounded-[22px] border border-solid border-[#ECF4FF] bg-[#59A3FF]/20 p-6 overflow-hidden">
    <div class="min-h-0 h-full flex-col rounded-[20px] bg-[#F4F9FF] p-6">
      <div class="overflow-hidden rounded-[20px] bg-white shadow-sm flex-1">
        <img :src="heroImg" alt="" class="block w-full object-cover" />
      </div>

      <div class="rounded-[20px] pt-8">
        <div class="flex">
          <custom-protocol ref="protocolRef" v-model="agreed" mode="protocol-list" :protocol-links="settleProtocolLinks"
            link-class="text-[#59A3FF]" />
        </div>

        <div class="mt-8 flex gap-4">
          <el-button class="!h-12 !min-w-[200px] flex-1 !rounded-[12px] !border-[#59A3FF] !text-[#59A3FF]" plain
            @click="handleJoin('player')">
            陪玩入驻
          </el-button>
          <el-button class="!h-12 !min-w-[200px] flex-1 !rounded-[12px] !border-0 !bg-[#59A3FF] !text-white"
            type="primary" @click="handleJoin('club')">
            俱乐部入驻
          </el-button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'ProfileSettleEntry' })

import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { get_apply_detail, get_club_apply_detail } from '@/api/settle'
import { useUserStore } from '@/stores/user'
import { checkLogin } from '@/utils/common'
import { promptRealnameAuth } from '@/utils/realnameGate'
import heroImg from '@/assets/common/qi_1.jpg'

const router = useRouter()
const userStore = useUserStore()
const agreed = ref(false)
const protocolRef = ref<{ open?: () => Promise<boolean> } | null>(null)

const settleProtocolLinks = [
  { id: 4, label: '《审核规则》' },
  { id: 3, label: '《陪练师入驻协议》' },
  { id: 11, label: '《俱乐部入驻协议》' }
]

const ensureRealname = async () => {
  return promptRealnameAuth()
}

const handleJoin = async (type: 'player' | 'club') => {
  if (!checkLogin()) return
  if (!agreed.value) {
    const ok = await protocolRef.value?.open?.()
    if (!ok) return
  }
  if (!(await ensureRealname())) return

  if (type === 'player') {
    try {
      const data: any = await get_apply_detail()
      const info = data?.info
      const isApplied = Boolean(data?.is_applied)
      if (isApplied && info) {
        const st = String(info.audit_status || '')
        if (st === 'pending') {
          router.push({
            path: '/profile/settle/result',
            query: { variant: 'player', audit: 'pending' }
          })
          return
        }
        if (st === 'reject') {
          router.push({
            path: '/profile/settle/result',
            query: {
              variant: 'player',
              audit: 'reject',
              remark: String(info.audit_remark || info.reject_reason || '')
            }
          })
          return
        }
        if (st === 'pass') {
          router.push({
            path: '/profile/settle/result',
            query: { variant: 'player', audit: 'pass' }
          })
          return
        }
      }
    } catch {
      /* 未申请或接口异常则进表单 */
    }
    router.push('/profile/settle/player')
    return
  }

  try {
    const data: any = await get_club_apply_detail()
    const info = data?.info
    const st = info?.audit_status != null ? String(info.audit_status) : ''
    const isApplied = st === 'pending' || st === 'pass' || st === 'reject'
    if (isApplied) {
      if (st === 'pending') {
        router.push({ path: '/profile/settle/result', query: { variant: 'club', audit: 'pending' } })
        return
      }
      if (st === 'reject') {
        router.push({
          path: '/profile/settle/result',
          query: {
            variant: 'club',
            audit: 'reject',
            remark: String(info?.audit_remark || info?.reject_reason || '')
          }
        })
        return
      }
      if (st === 'pass') {
        router.push({ path: '/profile/settle/result', query: { variant: 'club', audit: 'pass' } })
        return
      }
    }
  } catch {
    /* 进表单 */
  }
  router.push('/profile/settle/club')
}

onMounted(() => {
  if (checkLogin()) userStore.getUser(true)
})
</script>
