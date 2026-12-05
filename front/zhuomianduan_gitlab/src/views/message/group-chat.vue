<template>
  <div class="h-full w-full rounded-[22px] border border-solid border-[#ECF4FF] bg-[#59A3FF]/20 p-6 overflow-hidden">
    <div class="flex h-full min-h-0 flex-col gap-4 overflow-hidden rounded-[20px] bg-[#F4F9FF]">
      <div class="flex shrink-0 items-center gap-3">
        <div
          class="h-9 px-4 rounded-[10px] bg-white text-[#59A3FF] text-[14px] flex items-center justify-center cursor-pointer select-none border border-[#ECF4FF] hover:bg-[#EFF6FF]"
          role="button"
          tabindex="0"
          @click="goBack">
          返回消息
        </div>
        <div class="text-[16px] font-semibold text-[#333] truncate">{{ pageTitle }}</div>
      </div>
      <div class="min-h-0 flex-1 overflow-hidden rounded-[16px] border border-[#ECF4FF] bg-white">
        <GroupChatPanel v-if="groupId" :key="groupId" :group-id="groupId" :title="pageTitle" :avatar="groupAvatar" />
        <div v-else class="flex h-full items-center justify-center text-[14px] text-[#969799]">群聊不存在</div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'MessageGroupChat' })

import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import GroupChatPanel from '@/views/message/components/GroupChatPanel.vue'

const route = useRoute()
const router = useRouter()

const groupId = computed(() => String(route.params.groupId || ''))
const pageTitle = computed(() => String(route.query.title || '订单群聊'))
const groupAvatar = computed(() => String(route.query.avatar || ''))

function goBack() {
  router.push({ path: '/message' }).catch(() => {})
}
</script>
