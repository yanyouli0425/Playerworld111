<template>
  <div class="bg-white h-12 rounded-xl px-[22px] flex items-center min-w-0">
    <div class="custom-breadcrumb-wrapper flex items-center h-full w-full overflow-x-auto" ref="scrollWrapper">
      <el-breadcrumb class="pw-breadcrumb shrink-0" separator="/">
        <el-breadcrumb-item v-for="(item, index) in safeItems" :key="`${index}-${item.label}`">
          <span
            class="breadcrumb-text"
            :class="{ 'is-link': isClickable(item, index), 'is-last': index === safeItems.length - 1 }"
            @click="onClick(item, index)">
            {{ formatLabel(item.label) }}
          </span>
        </el-breadcrumb-item>
      </el-breadcrumb>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, nextTick, computed, watch } from 'vue'
import { useRouter } from 'vue-router'
import { normalizeBreadcrumbPath, sanitizeBreadcrumbItems, type PwBreadcrumbItem } from '@/utils/breadcrumb'

const props = defineProps<{
  items: PwBreadcrumbItem[]
}>()

const router = useRouter()
const scrollWrapper = ref<HTMLElement | null>(null)

const safeItems = computed(() => sanitizeBreadcrumbItems(props.items || []))

const formatLabel = (label: string) => {
  const match = label.match(/^(.*?)[（(](.*?)[）)]$/)
  if (match) {
    const prefix = match[1]
    const nickname = match[2]
    if (nickname.length > 3) {
      return `${prefix}（${nickname.substring(0, 3)}...）`
    }
  }
  return label
}

const isClickable = (item: PwBreadcrumbItem, index: number) => {
  if (index === safeItems.value.length - 1 && !item.action) {
    const p = normalizeBreadcrumbPath(item.path)
    if (!p) return false
  }
  return Boolean(item.action || normalizeBreadcrumbPath(item.path))
}

const onClick = (item: PwBreadcrumbItem, index: number) => {
  if (!isClickable(item, index)) return
  if (item.action) {
    try {
      item.action()
    } catch {
      /* ignore */
    }
    return
  }
  const p = normalizeBreadcrumbPath(item.path)
  if (p) {
    router.push(p).catch(() => {})
  }
}

const scrollToEnd = () => {
  nextTick(() => {
    if (scrollWrapper.value) {
      scrollWrapper.value.scrollLeft = scrollWrapper.value.scrollWidth
    }
  })
}

onMounted(() => scrollToEnd())

watch(
  () => safeItems.value,
  () => scrollToEnd(),
  { deep: true }
)
</script>

<style lang="scss" scoped>
.custom-breadcrumb-wrapper {
  max-width: 100%;
  width: max-content;
  overflow-x: auto;
  overflow-y: hidden;
  &::-webkit-scrollbar {
    display: none;
  }
  scrollbar-width: none;
}
::v-deep(.pw-breadcrumb) {
  font-size: 14px;
  display: flex;
  flex-wrap: nowrap;
  white-space: nowrap;
  .el-breadcrumb__item {
    display: inline-flex;
    align-items: center;
    flex-shrink: 0;
  }
  .el-breadcrumb__inner {
    color: inherit;
    font-weight: 400;
  }
  .breadcrumb-text {
    color: #969799;
    transition: color 0.2s;
    &.is-link {
      cursor: pointer;
      &:hover {
        color: #3e94ff;
      }
    }
    &.is-last {
      color: #3e94ff;
    }
  }
  .el-breadcrumb__separator {
    color: #969799;
    margin: 0 8px;
  }
}
</style>
