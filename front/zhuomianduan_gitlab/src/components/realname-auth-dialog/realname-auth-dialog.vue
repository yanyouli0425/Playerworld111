<template>
  <el-dialog :model-value="store.visible" width="32.5rem" align-center destroy-on-close :show-close="false"
    :close-on-click-modal="!loading" class="pw-realname-dialog" @update:model-value="onVisible">
    <template #header>
      <div class="relative pr-8">
        <button type="button"
          class="absolute right-0 top-0 flex size-8 cursor-pointer items-center justify-center border-0 bg-transparent p-0 disabled:cursor-not-allowed disabled:opacity-50"
          aria-label="关闭" :disabled="loading" @click="onClose">
          <img :src="dialogCloseIcon" class="size-6 object-contain" alt="" />
        </button>
        <div class="text-[1.625rem] font-bold leading-tight">
          <span class="text-[#3c9cff]">平台审核</span>
          <span class="text-[#333]">，安全高效</span>
        </div>
        <div class="mt-4 inline-block rounded-[.625rem] px-4 py-2 text-[.9375rem] text-[#333]"
          style="background: linear-gradient(270deg, rgba(255, 255, 255, 0) 0%, #a7ceff 100%)">
          我们为您保驾护航
        </div>
      </div>
    </template>

    <div class="rounded-[1.25rem] bg-white p-4">
      <el-form ref="formRef" :model="form" :rules="rules" label-position="top" @submit.prevent>
        <el-form-item prop="cert_name">
          <template #label>
            <span class="text-[.9375rem] text-[#333]">姓名</span>
          </template>
          <el-input v-model="form.cert_name" placeholder="请输入真实姓名" maxlength="32" clearable />
        </el-form-item>
        <el-form-item prop="cert_no">
          <template #label>
            <span class="text-[.9375rem] text-[#333]">身份证</span>
          </template>
          <el-input v-model="form.cert_no" placeholder="请输入身份证号" maxlength="18" clearable />
        </el-form-item>
      </el-form>

      <el-button type="primary" class="!mt-2 !h-12 !w-full !rounded-full !border-0 !bg-[#3c9cff] !text-[1rem]"
        :loading="loading" @click="submitAuth">
        提交认证
      </el-button>

      <p class="mt-5 text-[.8125rem] leading-[1.375rem] text-[#999]">
        根据有关部门的规定，本平台用户需要使用有效身份信息进行实名注册。为享受健康网络生活，请用户尽快实名注册。我们承诺严格保护您的个人信息，不会对外泄露。
      </p>
    </div>
  </el-dialog>
</template>

<script setup lang="ts">
defineOptions({ name: 'RealnameAuthDialog' })

import type { FormInstance, FormRules } from 'element-plus'
import { ElMessage } from 'element-plus'
import { reactive, ref } from 'vue'
import { useRealnameDialogStore } from '@/stores/realnameDialog'
import { startRealnameAuth } from '@/utils/realnameFlow'
import dialogCloseIcon from '@/assets/common/dialog_close.png'

const store = useRealnameDialogStore()
const formRef = ref<FormInstance>()
const loading = ref(false)

const form = reactive({
  cert_name: '',
  cert_no: ''
})

const idCardPattern = /^[1-9]\d{5}(18|19|20)\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])\d{3}[\dXx]$/

const rules: FormRules = {
  cert_name: [{ required: true, message: '请输入真实姓名', trigger: 'blur' }],
  cert_no: [
    { required: true, message: '请输入身份证号', trigger: 'blur' },
    {
      validator: (_r, v, cb) => {
        const s = String(v || '').trim()
        if (!idCardPattern.test(s)) cb(new Error('身份证格式不正确'))
        else cb()
      },
      trigger: 'blur'
    }
  ]
}

const onVisible = (v: boolean) => {
  if (!v) store.finish(false)
}

const onClose = () => {
  if (loading.value) return
  store.finish(false)
}

const submitAuth = async () => {
  if (loading.value) return
  const valid = await formRef.value?.validate().catch(() => false)
  if (!valid) return
  loading.value = true
  try {
    const ok = await startRealnameAuth({
      cert_name: form.cert_name,
      cert_no: form.cert_no
    })
    console.log(ok, 'ok')
    if (!ok) loading.value = false
    /** 直连刷脸会整页跳转，hosted 成功时 finalize 内会 finish(true) */
  } catch (e: any) {
    console.log(e, 'error')
    ElMessage.error(e?.message || '发起认证失败')
    loading.value = false
  }
}
</script>

<style lang="scss">
.pw-realname-dialog.el-dialog {
  border-radius: 1.25rem;
  overflow: hidden;
  padding: 0;
}

.pw-realname-dialog .el-dialog__header {
  margin: 0;
  padding: 1.5rem 1.5rem .5rem;
  background: linear-gradient(180deg, #e8f4ff 0%, #fff 100%);
}

.pw-realname-dialog .el-dialog__body {
  padding: .5rem 1.5rem 1.5rem;
}
</style>
