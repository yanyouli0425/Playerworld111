<template>
  <div class="relative shrink-0 overflow-hidden rounded-full bg-[#EFF6FF]"
    :style="{ width: `${size}px`, height: `${size}px` }">
    <div v-if="!displayMembers.length"
      class="flex h-full w-full items-center justify-center text-[10px] text-[#969799]">
      群
    </div>
    <div v-else-if="displayMembers.length === 1" class="h-full w-full">
      <img class="h-full w-full object-cover" :src="memberSrc(displayMembers[0])" alt="" />
    </div>
    <div v-else class="grid h-full w-full grid-cols-2 grid-rows-2 gap-px bg-[#ECF4FF]">
      <img v-for="(m, idx) in displayMembers" :key="idx" class="h-full w-full object-cover bg-white" :src="memberSrc(m)"
        alt="" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import {
  getDisplayMembers,
  normalizeMemberAvatarUrl,
  type GroupMemberAvatar
} from '@/utils/groupAvatarComposite'
import { normalizeImg } from '@/utils/normalizeImg'
import avatarFallback from '@/assets/common/avatar.png'

const props = withDefaults(
  defineProps<{
    members?: GroupMemberAvatar[]
    size?: number
  }>(),
  { size: 44 }
)

const displayMembers = computed(() => getDisplayMembers(props.members))

function memberSrc(m: GroupMemberAvatar) {
  return normalizeImg(normalizeMemberAvatarUrl(m?.avatar), avatarFallback)
}
</script>
