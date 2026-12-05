<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 min-h-0 overflow-hidden">
      <div class="flex shrink-0 items-center justify-between gap-4">
        <custom-breadcrumb :items="breadcrumbItems" />
        <custom-diamond-recharge class="shrink-0" />
      </div>

      <div
        class="min-h-0 flex-1 overflow-y-auto rounded-[20px] bg-[#F4F9FF] border border-solid border-[#ECF4FF] px-8 py-8">
        <el-form
          ref="formRef"
          :model="form"
          :rules="rules"
          label-position="top"
          class="points-address-form max-w-[720px]"
          @submit.prevent>
          <el-form-item label="收货人" prop="receiver_name">
            <el-input v-model="form.receiver_name" maxlength="20" placeholder="请输入收货姓名" clearable />
          </el-form-item>

          <el-form-item label="联系电话" prop="receiver_mobile">
            <el-input v-model="form.receiver_mobile" maxlength="11" placeholder="请输入联系电话" clearable />
          </el-form-item>

          <div class="mb-[18px]">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
              <el-form-item label="省份/直辖市" prop="provinceId" class="!mb-0">
                <el-select
                  v-model="form.provinceId"
                  placeholder="请选择"
                  filterable
                  class="w-full"
                  :loading="provinceLoading"
                  @change="onProvinceChange">
                  <el-option
                    v-for="opt in provinceOptions"
                    :key="String(opt.value)"
                    :label="opt.label"
                    :value="normAreaKey(opt.value)" />
                </el-select>
              </el-form-item>
              <el-form-item label="城市" prop="cityId" class="!mb-0">
                <el-select
                  v-model="form.cityId"
                  placeholder="请选择"
                  filterable
                  class="w-full"
                  :disabled="!form.provinceId"
                  :loading="cityLoading"
                  @change="onCityChange">
                  <el-option
                    v-for="opt in cityOptions"
                    :key="String(opt.value)"
                    :label="opt.label"
                    :value="normAreaKey(opt.value)" />
                </el-select>
              </el-form-item>
              <el-form-item label="区/县" prop="districtId" class="!mb-0">
                <el-select
                  v-model="form.districtId"
                  placeholder="请选择"
                  filterable
                  class="w-full"
                  :disabled="!form.cityId"
                  :loading="districtLoading">
                  <el-option
                    v-for="opt in districtOptions"
                    :key="String(opt.value)"
                    :label="opt.label"
                    :value="normAreaKey(opt.value)" />
                </el-select>
              </el-form-item>
            </div>
          </div>

          <el-form-item label="详细地址" prop="address">
            <el-input
              v-model="form.address"
              type="textarea"
              :rows="4"
              placeholder="请输入"
              maxlength="120"
              show-word-limit />
          </el-form-item>

          <el-form-item label="" class="!mb-6">
            <el-checkbox v-model="isDefaultBool" class="!h-auto items-center">
              <span class="text-[14px] text-[#333]">设为默认地址</span>
            </el-checkbox>
          </el-form-item>

          <el-button
            class="!h-11 !min-w-[160px] !rounded-[10px] !border-0 !text-white"
            :loading="submitting"
            :style="{ backgroundColor: '#59A3FF' }"
            @click="onSubmit">
            保存地址
          </el-button>
        </el-form>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'PointsAddressEdit' })

import type { FormInstance, FormRules } from 'element-plus'
import { ElMessage } from 'element-plus'
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  add_address,
  edit_address,
  get_area,
  get_user_address_list,
  type AreaOption,
  type UserAddressItem
} from '@/api/address'
import { checkLogin, isMobileValid } from '@/utils/common'

const route = useRoute()
const router = useRouter()

const formRef = ref<FormInstance>()
const submitting = ref(false)
const provinceLoading = ref(false)
const cityLoading = ref(false)
const districtLoading = ref(false)

const provinceOptions = ref<AreaOption[]>([])
const cityOptions = ref<AreaOption[]>([])
const districtOptions = ref<AreaOption[]>([])

const editId = computed(() => {
  const raw = route.query.id
  return raw != null && String(raw) !== '' ? String(raw) : ''
})
const isEdit = computed(() => Boolean(editId.value))

/** 从提交订单新增地址：from=confirm&goodsId=xxx */
const fromConfirm = computed(() => String(route.query.from || '') === 'confirm')

const breadcrumbItems = computed(() => {
  const tail = isEdit.value ? '编辑地址' : '添加地址'
  const goodsId = String(route.query.goodsId || '').trim()
  if (fromConfirm.value) {
    return [
      { label: '积分商城', path: '/points/shop' },
      { label: '商城主页', path: '/points/shop' },
      { label: '商品详情', path: goodsId ? `/points/shop/${goodsId}` : '/points/shop' },
      { label: '提交订单', path: '/points/order/confirm' },
      { label: tail, path: '' }
    ]
  }
  return [
    { label: '积分商城', path: '/points/shop' },
    { label: '地址管理', path: '/points/address' },
    { label: tail, path: '' }
  ]
})

const form = reactive({
  receiver_name: '',
  receiver_mobile: '',
  provinceId: '' as string | number | '',
  cityId: '' as string | number | '',
  districtId: '' as string | number | '',
  address: ''
})

const isDefaultBool = ref(false)

const rules: FormRules = {
  receiver_name: [{ required: true, message: '请输入收货姓名', trigger: 'blur' }],
  receiver_mobile: [
    { required: true, message: '请输入联系电话', trigger: 'blur' },
    {
      validator: (_r, v, cb) => {
        if (!isMobileValid(String(v || ''))) cb(new Error('手机号格式不正确'))
        else cb()
      },
      trigger: 'blur'
    }
  ],
  provinceId: [{ required: true, message: '请选择省份', trigger: 'change' }],
  cityId: [{ required: true, message: '请选择城市', trigger: 'change' }],
  districtId: [{ required: true, message: '请选择区/县', trigger: 'change' }],
  address: [{ required: true, message: '请输入详细地址', trigger: 'blur' }]
}

function parseCityIds(raw: unknown): (string | number)[] {
  if (Array.isArray(raw)) return raw
  if (typeof raw === 'string') {
    try {
      const p = JSON.parse(raw)
      return Array.isArray(p) ? p : []
    } catch {
      return []
    }
  }
  return []
}

/** 与后台 city_text「省,市,区」对齐，用于缺选项时补全展示文案 */
function labelsFromCityText(text?: string): string[] {
  if (!text) return []
  return String(text)
    .split(',')
    .map(s => s.trim())
    .filter(Boolean)
}

/** 与 el-option 的 value 统一为 string，避免接口返回 number 时下拉框显示原始 id */
function normAreaKey(v: unknown): string {
  if (v === '' || v == null) return ''
  return String(v)
}

/** 接口返回的 options 里没有该 id 时插入一项，避免 el-select 只显示原始 id */
function augmentOptionList(opts: AreaOption[], idRaw: unknown, labelFallback: string) {
  const id = normAreaKey(idRaw)
  if (!id) return
  if (!opts.some(o => normAreaKey(o.value) === id)) {
    opts.push({ value: id, label: (labelFallback || id).trim() || id })
  }
}

/** 在 options 中解析应绑定的 value（兼容 number/string，并可按 city_text 标签兜底） */
function resolveAreaSelectValue(opts: AreaOption[], idRaw: unknown, labelHint?: string): string {
  const id = normAreaKey(idRaw)
  if (id) {
    if (opts.some(o => normAreaKey(o.value) === id)) return id
    const n = Number(id)
    if (!Number.isNaN(n)) {
      const hit = opts.find(o => {
        const ov = normAreaKey(o.value)
        return ov === id || Number(ov) === n
      })
      if (hit) return normAreaKey(hit.value)
    }
  }
  const hint = (labelHint || '').trim()
  if (hint) {
    const byLab = opts.find(o => o.label === hint || o.label.replace(/\s/g, '') === hint.replace(/\s/g, ''))
    if (byLab) return normAreaKey(byLab.value)
  }
  return id
}

function buildCityText(): string {
  const pid = normAreaKey(form.provinceId)
  const cid = normAreaKey(form.cityId)
  const did = normAreaKey(form.districtId)
  const pl = provinceOptions.value.find(o => normAreaKey(o.value) === pid)?.label || ''
  const cl = cityOptions.value.find(o => normAreaKey(o.value) === cid)?.label || ''
  const dl = districtOptions.value.find(o => normAreaKey(o.value) === did)?.label || ''
  return [pl, cl, dl].filter(Boolean).join(',')
}

function buildPayload(): Record<string, unknown> {
  const city = [form.provinceId, form.cityId, form.districtId]
    .filter(v => v !== '' && v != null)
    .map(v => {
      const n = Number(v)
      return Number.isFinite(n) && String(n) === String(v) ? n : v
    })
  return {
    receiver_name: form.receiver_name.trim(),
    receiver_mobile: form.receiver_mobile.trim(),
    city,
    city_text: buildCityText(),
    address: form.address.trim(),
    is_default: isDefaultBool.value ? 1 : 0,
    postal_code: ''
  }
}

async function loadProvinces() {
  provinceLoading.value = true
  try {
    const list = await get_area()
    provinceOptions.value = Array.isArray(list) ? list : []
  } finally {
    provinceLoading.value = false
  }
}

async function loadCities(province: string | number) {
  cityLoading.value = true
  try {
    const list = await get_area({ province })
    cityOptions.value = Array.isArray(list) ? list : []
  } finally {
    cityLoading.value = false
  }
}

async function loadDistricts(province: string | number, city: string | number) {
  districtLoading.value = true
  try {
    const list = await get_area({ province, city })
    districtOptions.value = Array.isArray(list) ? list : []
  } finally {
    districtLoading.value = false
  }
}

function resetRegion() {
  form.cityId = ''
  form.districtId = ''
  cityOptions.value = []
  districtOptions.value = []
}

async function onProvinceChange() {
  resetRegion()
  if (!form.provinceId) return
  await loadCities(form.provinceId)
}

async function onCityChange() {
  form.districtId = ''
  districtOptions.value = []
  if (!form.provinceId || !form.cityId) return
  await loadDistricts(form.provinceId, form.cityId)
}

async function hydrateFromRow(row: UserAddressItem) {
  form.receiver_name = String(row.receiver_name || '')
  form.receiver_mobile = String(row.receiver_mobile || '')
  form.address = String(row.address || '')
  isDefaultBool.value = Number(row.is_default) === 1

  const ids = parseCityIds(row.city)
  const labels = labelsFromCityText(row.city_text)

  if (!provinceOptions.value.length) await loadProvinces()

  if (ids.length >= 1 || labels[0]) {
    augmentOptionList(provinceOptions.value, ids[0], labels[0])
    form.provinceId = resolveAreaSelectValue(provinceOptions.value, ids[0], labels[0])
    if (!form.provinceId && labels[0]) {
      const onlyLabel = provinceOptions.value.find(o => o.label.includes(labels[0]) || labels[0].includes(o.label))
      if (onlyLabel) form.provinceId = normAreaKey(onlyLabel.value)
    }
  }

  if (!form.provinceId) return

  await loadCities(form.provinceId)
  if (ids.length >= 2 || labels[1]) {
    augmentOptionList(cityOptions.value, ids[1], labels[1])
    form.cityId = resolveAreaSelectValue(cityOptions.value, ids[1], labels[1])
    if (!form.cityId && labels[1]) {
      const hit = cityOptions.value.find(o => o.label.includes(labels[1]) || labels[1].includes(o.label))
      if (hit) form.cityId = normAreaKey(hit.value)
    }
  }

  if (!form.cityId) return

  await loadDistricts(form.provinceId, form.cityId)
  if (ids.length >= 3 || labels[2]) {
    augmentOptionList(districtOptions.value, ids[2], labels[2])
    form.districtId = resolveAreaSelectValue(districtOptions.value, ids[2], labels[2])
    if (!form.districtId && labels[2]) {
      const hit = districtOptions.value.find(o => o.label.includes(labels[2]) || labels[2].includes(o.label))
      if (hit) form.districtId = normAreaKey(hit.value)
    }
  }
}

async function loadEditRow() {
  if (!editId.value) return
  if (!provinceOptions.value.length) await loadProvinces()
  const data = await get_user_address_list()
  const row = (data?.list || []).find((x: UserAddressItem) => String(x.id) === editId.value)
  if (row) await hydrateFromRow(row)
  else ElMessage.warning('地址不存在或已删除')
}

watch(
  () => route.query.id,
  async () => {
    formRef.value?.clearValidate()
    if (!editId.value) {
      form.receiver_name = ''
      form.receiver_mobile = ''
      form.address = ''
      form.provinceId = ''
      resetRegion()
      isDefaultBool.value = false
      return
    }
    await loadEditRow()
  }
)

function getReturnPath(): string {
  const r = route.query.return
  const s = Array.isArray(r) ? r[0] : r
  if (s == null || String(s).trim() === '') return ''
  try {
    return decodeURIComponent(String(s)).trim()
  } catch {
    return String(s).trim()
  }
}

async function onSubmit() {
  if (!checkLogin()) return
  await formRef.value?.validate(async valid => {
    if (!valid) return
    submitting.value = true
    try {
      const payload = buildPayload()
      if (isEdit.value) {
        payload.id = editId.value
        await edit_address(payload)
      } else {
        await add_address(payload)
      }
      ElMessage.success('保存成功')
      const returnTo = getReturnPath()
      if (returnTo) {
        await router.replace(returnTo)
      } else if (fromConfirm.value) {
        if (typeof window !== 'undefined' && window.history.length > 1) router.back()
        else await router.push({ name: 'points-order-confirm' })
      } else {
        await router.replace('/points/address')
      }
    } finally {
      submitting.value = false
    }
  })
}

onMounted(async () => {
  if (!checkLogin()) return
  await loadProvinces()
  if (editId.value) await loadEditRow()
})
</script>

<style lang="scss" scoped>
.points-address-form :deep(.el-form-item__label) {
  color: #333;
  font-size: 18px;
  line-height: 22px;
  margin-bottom: 8px;
}
.points-address-form :deep(.el-form-item) {
  margin-bottom: 30px;
}
.points-address-form :deep(.el-input__wrapper),
.points-address-form :deep(.el-textarea__inner),
.points-address-form :deep(.el-select__wrapper) {
  border-radius: 14px !important;
  border: none !important;
  box-shadow: none !important;
}
.points-address-form :deep(.el-select__wrapper) {
  height: 54px !important;
}
</style>
