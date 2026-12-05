<template>
    <el-dialog
        class="ba-operate-dialog"
        :close-on-click-modal="false"
        :destroy-on-close="true"
        :model-value="baTable.form.operate === 'auditReject'"
        @close="baTable.toggleForm('')"
        width="50%"
    >
        <template #header>
            <div class="title" v-drag="['.ba-operate-dialog', '.el-dialog__header']" v-zoom="'.ba-operate-dialog'">
                {{ t('user.withdraw.Audit reject') }}
            </div>
        </template>
        <el-scrollbar v-loading="baTable.form.loading" class="ba-table-form-scrollbar">
            <div
                class="ba-operate-form"
                :style="config.layout.shrink ? '' : 'width: calc(100% - ' + baTable.form.labelWidth! / 2 + 'px)'"
            >
                <el-form
                    ref="formRef"
                    :model="baTable.form.items"
                    :label-position="config.layout.shrink ? 'top' : 'right'"
                    :label-width="baTable.form.labelWidth + 'px'"
                    :rules="rules"
                    v-if="!baTable.form.loading"
                >
                    <el-form-item prop="audit_remark" :label="t('user.withdraw.audit_remark')">
                        <el-input
                            v-model="baTable.form.items!.audit_remark"
                            type="textarea"
                            :rows="4"
                            :placeholder="t('user.withdraw.Please input field', { field: t('user.withdraw.audit_remark') })"
                        ></el-input>
                    </el-form-item>
                </el-form>
            </div>
        </el-scrollbar>
        <template #footer>
            <div>
                <el-button @click="baTable.toggleForm('')">{{ t('Cancel') }}</el-button>
                <el-button v-blur :loading="baTable.form.submitLoading" @click="onSubmit" type="primary">
                    {{ t('Confirm') }}
                </el-button>
            </div>
        </template>
    </el-dialog>
</template>

<script setup lang="ts">
import { inject, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import type baTableClass from '/@/utils/baTable'
import type { FormItemRule } from 'element-plus'
import { buildValidatorData } from '/@/utils/validate'
import { useConfig } from '/@/stores/config'

defineOptions({
    name: 'user/withdraw/auditDialog',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    audit_remark: [buildValidatorData({ name: 'required', title: t('user.withdraw.audit_remark') })],
})

const onSubmit = () => {
    formRef.value?.validate((valid: boolean) => {
        if (valid) {
            const ids = baTable.form.items!.ids || [baTable.form.items!.id]
            const idsStr = Array.isArray(ids) ? ids.join(',') : ids.toString()
            baTable.api.postData('auditReject', { ids: idsStr, audit_remark: baTable.form.items!.audit_remark }).then(() => {
                baTable.onTableHeaderAction('refresh', {})
                baTable.table.selection = []
                baTable.toggleForm('')
            })
        }
    })
}
</script>

<style scoped lang="scss"></style>
