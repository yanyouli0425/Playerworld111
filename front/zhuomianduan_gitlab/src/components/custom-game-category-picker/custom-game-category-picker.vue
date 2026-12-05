<template>
  <el-dialog
    :model-value="modelValue"
    :title="title"
    :width="width"
    align-center
    append-to-body
    class="pw-game-category-picker-dialog"
    destroy-on-close
    @update:model-value="emit('update:modelValue', $event)">
    <div v-if="!categories.length" class="py-16 text-center text-[14px] text-[#969799]">暂无游戏分类数据</div>
    <el-tabs v-else v-model="activeTabName" tab-position="left" class="pw-game-category-picker-tabs">
      <el-tab-pane
        v-for="(cat, idx) in categories"
        :key="String(cat.id ?? idx)"
        :label="cat.name"
        :name="tabKey(idx)"
        lazy>
        <div class="pw-game-category-picker-pane">
          <div class="grid grid-cols-3 gap-4 sm:grid-cols-4">
            <button
              v-for="g in cat.children || []"
              :key="String(g.id)"
              type="button"
              class="relative flex flex-col items-center gap-2 rounded-[12px] border p-3 text-center transition"
              :class="
                isSelected(g)
                  ? 'border-[#59A3FF] bg-[#F0F8FF]'
                  : 'border-[#ECF4FF] bg-[#FAFCFF] hover:border-[#59A3FF]/55'
              "
              @click="onPick(g)">
              <div class="relative h-14 w-14 shrink-0 overflow-hidden rounded-[10px] bg-[#f0f0f0]">
                <img v-if="g.icon" :src="normalizeImg(g.icon)" alt="" class="h-full w-full object-cover" />
                <span v-else class="flex h-full w-full items-center justify-center text-[12px] text-[#969799]">游</span>
                <div
                  v-if="isSelected(g)"
                  class="absolute right-0 top-0 flex h-5 w-5 items-center justify-center rounded-bl-[8px] bg-[#59A3FF]">
                  <el-icon color="#fff" :size="12"><Check /></el-icon>
                </div>
              </div>
              <span class="line-clamp-2 w-full text-[13px] leading-tight text-[#333]">{{ g.name }}</span>
            </button>
          </div>
          <div v-if="!(cat.children || []).length" class="py-16 text-center text-[14px] text-[#969799]">
            该分类下暂无游戏
          </div>
        </div>
      </el-tab-pane>
    </el-tabs>
  </el-dialog>
</template>

<script setup lang="ts">
import { Check } from '@element-plus/icons-vue'
import { ref, watch } from 'vue'
import type { GamePickerCategoryTab, GamePickerRow } from '@/utils/gameCategory'
import { normalizeImg } from '@/utils/normalizeImg'

const props = withDefaults(
  defineProps<{
    modelValue: boolean
    categories: GamePickerCategoryTab[]
    /** 当前选中游戏 id，用于高亮与打开时定位 Tab */
    selectedGameId?: string | number | ''
    title?: string
    width?: string
  }>(),
  {
    selectedGameId: '',
    title: '选择游戏',
    width: '800px'
  }
)

const emit = defineEmits<{
  'update:modelValue': [v: boolean]
  select: [game: GamePickerRow]
}>()

const activeTabName = ref('0')

const tabKey = (idx: number) => String(idx)

const syncTabForSelection = () => {
  const list = props.categories || []
  if (!list.length) {
    activeTabName.value = '0'
    return
  }
  const sid = props.selectedGameId
  if (sid === '' || sid == null) {
    activeTabName.value = '0'
    return
  }
  const idx = list.findIndex(cat => (cat.children || []).some(g => String(g.id) === String(sid)))
  activeTabName.value = String(idx >= 0 ? idx : 0)
}

watch(
  () => props.modelValue,
  open => {
    if (open) syncTabForSelection()
  }
)

watch(
  () => [props.categories, props.selectedGameId] as const,
  () => {
    if (props.modelValue) syncTabForSelection()
  },
  { deep: true }
)

const isSelected = (g: GamePickerRow) => String(g.id) === String(props.selectedGameId ?? '')

const onPick = (g: GamePickerRow) => {
  emit('select', g)
  emit('update:modelValue', false)
}
</script>

<style scoped lang="scss">
.pw-game-category-picker-tabs {
  height: 600px;

  :deep(.el-tabs__content) {
    padding: 0;
    flex: 1;
    min-width: 0;
  }
  :deep(.el-tab-pane) {
    height: 100%;
  }
  :deep(.el-tabs__header.is-left) {
    margin-right: 0;
  }

  :deep(.el-tabs__nav-wrap.is-left::after) {
    display: none;
  }

  :deep(.el-tabs--left.el-tabs--border-card > .el-tabs__header.is-left) {
    border-right: 1px solid var(--el-border-color-light);
    background: #f7f8fa;
  }

  :deep(.el-tabs--left.el-tabs--border-card > .el-tabs__header.is-left .el-tabs__item) {
    justify-content: center;
    text-align: center;
    padding: 12px 8px;
    border: none;
    height: auto;
    line-height: 1.35;
    font-size: 14px;
    color: #333;
    background: transparent;
  }

  :deep(.el-tabs--left.el-tabs--border-card > .el-tabs__header.is-left .el-tabs__item.is-active) {
    background: #59a3ff;
    color: #fff;
    font-weight: 600;
  }

  :deep(.el-tabs--left.el-tabs--border-card > .el-tabs__header.is-left .el-tabs__item:hover:not(.is-active)) {
    background: rgba(255, 255, 255, 0.85);
    color: #333;
  }

  :deep(.el-tabs__nav-scroll) {
    max-height: min(68vh, 500px);
    overflow-y: auto;
  }
}

.pw-game-category-picker-pane {
  height: 100%;
  overflow-y: auto;
  padding: 20px;
  background: #fff;
}
</style>

<style lang="scss">
/* append-to-body：非 scoped，收紧弹窗内边距 */
.pw-game-category-picker-dialog.el-dialog .el-dialog__body {
  padding: 12px 16px 18px;
}
</style>
