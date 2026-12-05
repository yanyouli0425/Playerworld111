<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 overflow-hidden">
      <div class="flex items-center justify-between gap-4 shrink-0">
        <custom-breadcrumb :items="breadcrumbItems" />
      </div>

      <div class="flex-1 min-h-0">
        <div v-if="isNotFound"
          class="h-[520px] rounded-[20px] bg-white border border-[#ECF4FF] flex items-center justify-center">
          <div class="text-[14px] text-[#969799]">{{ notFoundText }}</div>
        </div>

        <template v-else>
          <div
            class="grid gap-4 h-full items-start grid-cols-[1fr_300px] xl:grid-cols-[1fr_360px] 2xl:grid-cols-[1fr_460px] 3xl:grid-cols-[1fr_560px] ">
            <div class="flex flex-col gap-4 min-w-0 w-full h-full overflow-auto pr-2" ref="scrollRef">
              <div class="rounded-[20px] bg-white border border-[#ECF4FF] p-6">
                <div class="text-[20px] font-bold text-[#333] mb-3">{{ detail.title }}</div>
                <div class="text-[14px] text-[#969799] mb-4" v-if="detail.start_time">
                  {{ detail.start_time }} - {{ detail.end_time }}
                </div>
                <div class="text-[14px] text-[#969799] mb-4" v-if="detail.description">{{ detail.description }}</div>

                <div class="rounded-[16px] overflow-hidden mb-6" v-if="detail.cover">
                  <img class="w-auto max-w-[100%] h-auto object-contain" :src="normalizeImg(detail.cover)" alt="" />
                </div>

                <div class="pw-html-content" v-html="detail.detail || ''"></div>
              </div>
            </div>

            <div class="flex flex-col gap-4 min-w-0 h-full">
              <div class="rounded-[20px] bg-white border border-[#ECF4FF] p-6 flex flex-col gap-5">
                <div class="text-[18px] font-bold text-[#333] text-center mb-2">立即报名</div>

                <div class="flex flex-col gap-2">
                  <div class="text-[14px] text-[#333]">姓名</div>
                  <el-input v-model="form.name" class="el-input-height-44 el-input-radius-8 bg-[#F7F8FA] rounded-[8px]"
                    placeholder="请输入姓名" :disabled="is_registered || is_ended" />
                </div>

                <div class="flex flex-col gap-2">
                  <div class="text-[14px] text-[#333]">联系方式</div>
                  <el-input v-model="form.mobile"
                    class="el-input-height-44 el-input-radius-8 bg-[#F7F8FA] rounded-[8px]" placeholder="请输入联系方式"
                    maxlength="11" :disabled="is_registered || is_ended" />
                </div>

                <div class="mt-4">
                  <el-button class="!h-11 !w-full !rounded-[8px] !border-0 !text-white !text-[16px]" :style="{
                    backgroundImage:
                      is_registered || is_ended ? 'none' : 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)',
                    backgroundColor: is_registered || is_ended ? '#D8D8D8' : 'transparent'
                  }" :disabled="is_registered || is_ended" :loading="submitting" @click="submitRegister">
                    {{ is_ended ? '已结束' : is_registered ? '已报名' : '立即报名' }}
                  </el-button>
                </div>
              </div>
            </div>
          </div>
        </template>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({
  name: 'AnnouncementActivityDetail'
})

import { computed, ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import coverFallback from '@/assets/home/lunbo.jpg'
import CustomBreadcrumb from '@/components/common/CustomBreadcrumb.vue'
import { get_activity_detail, register_activity } from '@/api/announcement'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import { useKeepAliveScroll } from '@/utils/useKeepAliveScroll'
import { checkLogin, isMobileValid } from '@/utils/common'
import '@/utils/date-utils'

const route = useRoute()

const activityId = String(route.params.id || '')
const isNotFound = ref(false)
const notFoundText = ref('活动不存在或已下架')
const detail = ref<any>({})

const scrollRef = ref<HTMLElement | null>(null)
useKeepAliveScroll(scrollRef, `announcement-activity-detail-${activityId}`)

const normalizeImg = (url?: string) => _normalizeImg(url, coverFallback)

const form = ref({
  name: '',
  mobile: ''
})
const submitting = ref(false)

const is_registered = computed(() => detail.value.is_registered)
const is_ended = computed(() => {
  if (!detail.value.end_time) return false
  let end = detail.value.end_time
  if (typeof end === 'string' && end.includes('-')) {
    end = new Date(end.replace(/-/g, '/')).getTime()
  } else if (String(end).length === 10) {
    end = end * 1000
  }
  return end < Date.now()
})

const breadcrumbItems = computed(() => [
  { label: '公告', path: '/announcement/activity' },
  { label: '活动公告', path: '/announcement/activity' },
  { label: '公告详情', path: '' }
])

const getDetail = async () => {
  if (!activityId) {
    isNotFound.value = true
    notFoundText.value = '参数错误'
    return
  }
  try {
    const res: any = await get_activity_detail({ id: activityId })
    const info = res?.data?.info || res?.info || res?.data || {}
    if (info && (info.id || info.title)) {
      detail.value = info
      isNotFound.value = false
    } else {
      isNotFound.value = true
      notFoundText.value = res?.msg || '活动不存在或已下架'
    }
  } catch (e) {
    isNotFound.value = true
  }
}

const submitRegister = async () => {
  if (!checkLogin()) return
  if (is_ended.value) {
    ElMessage.warning('活动已结束')
    return
  }
  if (is_registered.value) {
    ElMessage.warning('您已报名该活动')
    return
  }
  if (!form.value.name.trim()) {
    ElMessage.warning('请输入姓名')
    return
  }
  if (!isMobileValid(form.value.mobile)) {
    ElMessage.warning('请输入正确的手机号')
    return
  }

  try {
    await ElMessageBox.confirm('确认报名参加该活动吗？', '温馨提示', {
      confirmButtonText: '确认报名',
      cancelButtonText: '取消',
      type: 'warning'
    })
  } catch {
    return
  }

  submitting.value = true
  try {
    await register_activity({
      activity_id: activityId,
      name: form.value.name,
      mobile: form.value.mobile
    })
    ElMessage.success('报名成功')
    detail.value.is_registered = true
  } catch (e) {
  } finally {
    submitting.value = false
  }
}

onMounted(async () => {
  await getDetail()
})
</script>

<style scoped lang="scss">
:deep(.pw-html-content) {
  img {
    max-width: 100% !important;
    height: auto !important;
    border-radius: 12px;
  }
}

:deep(.el-input__wrapper) {
  background-color: transparent !important;
  box-shadow: none !important;
  border: 1px solid transparent;
}

:deep(.el-input__wrapper.is-focus) {
  border-color: #59a3ff;
}
</style>
