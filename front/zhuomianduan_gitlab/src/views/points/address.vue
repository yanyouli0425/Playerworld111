<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 min-h-0 overflow-hidden">
      <div class="flex shrink-0 items-center justify-between gap-4">
        <el-input v-model="keyword" class="!w-[360px] max-w-full el-input-height-48 el-input-radius-14" size="large"
          placeholder="请输入要搜索的内容" clearable>
          <template #prefix>
            <el-icon class="text-[#969799]">
              <Search />
            </el-icon>
          </template>
        </el-input>
        <custom-diamond-recharge class="shrink-0" />
      </div>

      <div
        class="min-h-0 flex-1 overflow-hidden rounded-[20px] bg-white border border-solid border-[#ECF4FF] flex flex-col">
        <div class="shrink-0 flex flex-wrap items-start justify-between gap-4 border-b border-[#F0F4FA] px-7 py-6">
          <div class="min-w-0">
            <div class="text-[20px] font-semibold text-[#333] leading-tight">地址管理</div>
            <div class="mt-2 text-[14px] text-[#969799]">管理收货地址</div>
          </div>
          <el-button class="!h-10 !min-w-[120px] !rounded-[10px] !border-0 !px-5 !text-white !text-[14px]"
            :style="{ backgroundColor: '#59A3FF' }" @click="goAdd">
            + 添加地址
          </el-button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto px-7 py-6">
          <div v-if="filteredList.length"
            class="grid grid-cols-2 gap-4 2xl:grid-cols-2 3xl:grid-cols-3 4xl:grid-cols-4 5xl:grid-cols-5">
            <div v-for="item in filteredList" :key="String(item.id)"
              class="rounded-[16px] border border-solid border-[#ECF4FF] bg-[#FAFCFF] p-5 shadow-[0_6px_18px_rgba(16,24,40,0.04)]">
              <div class="text-[16px] font-semibold text-[#333]">{{ item.receiver_name }}</div>
              <div class="mt-2 text-[14px] text-[#333]">{{ item.receiver_mobile }}</div>
              <div class="mt-3 text-[14px] leading-6 text-[#666]">
                {{ regionLine(item) }}
              </div>
              <div class="mt-1 text-[14px] leading-6 text-[#666]">
                {{ item.address }}
              </div>

              <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-[#F0F4FA] pt-4">
                <button type="button"
                  class="flex cursor-pointer select-none items-center gap-2 border-0 bg-transparent p-0 text-[14px] text-[#333]"
                  @click="onSetDefault(item)">
                  <span class="flex size-[18px] shrink-0 items-center justify-center rounded-full border-2 transition"
                    :class="Number(item.is_default) === 1 ? 'border-[#59A3FF] bg-[#59A3FF]' : 'border-[#D8D8D8] bg-white'
                      ">
                    <svg v-if="Number(item.is_default) === 1" class="size-3 text-white" viewBox="0 0 12 10" fill="none"
                      xmlns="http://www.w3.org/2000/svg">
                      <path d="M1 5l3.5 3.5L11 1" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                        stroke-linejoin="round" />
                    </svg>
                  </span>
                  <span>默认地址</span>
                </button>

                <div class="flex items-center gap-5">
                  <button type="button"
                    class="flex cursor-pointer select-none items-center gap-1.5 border-0 bg-transparent p-0 text-[14px] text-[#333]"
                    @click="goEdit(item)">
                    <img class="size-[18px]" :src="iconEdit" alt="" />
                    编辑
                  </button>
                  <button type="button"
                    class="flex cursor-pointer select-none items-center gap-1.5 border-0 bg-transparent p-0 text-[14px] text-[#333]"
                    @click="onDelete(item)">
                    <img class="size-[18px]" :src="iconDelete" alt="" />
                    删除
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div v-else-if="!loading" class="flex flex-col items-center justify-center py-24 text-[14px] text-[#969799]">
            {{ list.length ? '未找到匹配的地址' : '暂无收货地址' }}
          </div>
          <div v-else class="py-12 text-center text-[14px] text-[#969799]">加载中...</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'PointsAddress' })

import { computed, onActivated, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessageBox } from 'element-plus'
import { ElMessage } from 'element-plus'
import iconEdit from '@/assets/common/icon_edit.png'
import iconDelete from '@/assets/common/icon_delete.png'
import { delete_address, get_user_address_list, set_default_address, type UserAddressItem } from '@/api/address'
import { checkLogin } from '@/utils/common'

const router = useRouter()
const keyword = ref('')
const loading = ref(false)
const list = ref<UserAddressItem[]>([])

const filteredList = computed(() => {
  const q = keyword.value.trim().toLowerCase()
  if (!q) return list.value
  return list.value.filter(item => {
    const blob = [item.receiver_name, item.receiver_mobile, item.city_text, item.address, regionLine(item)]
      .filter(Boolean)
      .join(' ')
      .toLowerCase()
    return blob.includes(q)
  })
})

function regionLine(item: UserAddressItem) {
  const t = item.city_text
  if (!t) return ''
  return String(t).replace(/,/g, '')
}

async function fetchList() {
  loading.value = true
  try {
    const data = await get_user_address_list()
    list.value = Array.isArray(data?.list) ? data.list : []
  } catch {
    list.value = []
  } finally {
    loading.value = false
  }
}

function goAdd() {
  if (!checkLogin()) return
  router.push({ path: '/points/address/edit' })
}

function goEdit(item: UserAddressItem) {
  if (!checkLogin()) return
  router.push({ path: '/points/address/edit', query: { id: String(item.id) } })
}

async function onSetDefault(item: UserAddressItem) {
  if (!checkLogin()) return
  if (Number(item.is_default) === 1) return
  try {
    await set_default_address({ id: item.id })
    ElMessage.success('设置成功')
    await fetchList()
  } catch {
    /* toast via interceptor */
  }
}

async function onDelete(item: UserAddressItem) {
  if (!checkLogin()) return
  try {
    await ElMessageBox.confirm('确定要删除该地址吗？', '提示', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning'
    })
    await delete_address({ id: item.id })
    ElMessage.success('删除成功')
    await fetchList()
  } catch (e: any) {
    if (e !== 'cancel') {
      /* error handled */
    }
  }
}

onActivated(() => {
  if (!checkLogin()) return
  fetchList()
})
</script>
