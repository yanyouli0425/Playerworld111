<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import {
  fetchVipBadgeList,
  getVipBadgeMeta,
  matchVipLevelById,
  matchVipTierById
} from '@/utils/vipLevelBadge'

const props = withDefaults(
  defineProps<{
    /** getUserVip 为 vip_id；getProfile/会话为 vip.consume_level.id */
    vipId?: string | number | null
    /** 等级名称，由父级传入 */
    levelName?: string
    /** 图标回退 id（与 vipId 相同场景可省略） */
    levelId?: string | number | null
  }>(),
  {
    vipId: '',
    levelName: '',
    levelId: ''
  }
)

const levelIndex = ref(-1)

const displayLevelName = computed(() => String(props.levelName || '').trim())
const visible = computed(() => levelIndex.value >= 0 && !!displayLevelName.value)
const badgeMeta = computed(() => getVipBadgeMeta(levelIndex.value))
const pillStyle = computed(() => ({
  backgroundImage: badgeMeta.value.gradient
}))

async function resolveIcon() {
  const vipId = props.vipId
  const levelId = props.levelId

  if ((vipId == null || vipId === '') && (levelId == null || levelId === '')) {
    levelIndex.value = -1
    return
  }

  const list = await fetchVipBadgeList()
  let iconIndex = -1

  if (vipId != null && vipId !== '') {
    const tier = matchVipTierById(list, vipId)
    if (tier) iconIndex = tier.index
  }

  if (iconIndex < 0 && levelId != null && levelId !== '') {
    const matched = matchVipLevelById(list, levelId)
    if (matched) iconIndex = matched.index
  }

  if (iconIndex < 0 && vipId != null && vipId !== '') {
    const matched = matchVipLevelById(list, vipId)
    if (matched) iconIndex = matched.index
  }

  levelIndex.value = iconIndex
}

watch(
  () => [props.vipId, props.levelId],
  () => {
    void resolveIcon()
  },
  { immediate: true }
)
</script>

<template>
  <div v-if="visible" class="vip-level-badge flex items-center shrink-0">
    <img :src="badgeMeta.icon" alt="" class="vip-level-badge__icon object-contain" />
    <div class="vip-level-badge__pill flex items-center" :style="pillStyle">
      <span class="vip-level-badge__text">{{ displayLevelName }}</span>
    </div>
  </div>
</template>

<style scoped lang="scss">
.vip-level-badge__icon {
  width: 26px;
  height: 26px;
  flex-shrink: 0;
  position: relative;
  z-index: 2;
  margin-right: -13px;
}

.vip-level-badge__pill {
  height: 18px;
  min-width: 36px;
  padding: 0 8px 0 13px;
  border-radius: 0 60px 60px 0;
  box-sizing: border-box;
}

.vip-level-badge__text {
  font-size: 11px;
  line-height: 18px;
  color: #ffffff;
  font-weight: 700;
  white-space: nowrap;
}
</style>
