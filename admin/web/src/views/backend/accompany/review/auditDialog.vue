<template>
    <!-- 审核对话框 -->
    <el-dialog
        class="ba-operate-dialog"
        :close-on-click-modal="false"
        :destroy-on-close="true"
        :model-value="baTable.form.operate === 'auditReject'"
        @close="baTable.toggleForm"
    >
        <template #header>
            <div class="title" v-drag="['.ba-operate-dialog', '.el-dialog__header']" v-zoom="'.ba-operate-dialog'">
                {{ t('accompany.review.Audit reject') }}
            </div>
        </template>
        <el-scrollbar v-loading="baTable.form.loading" class="ba-table-form-scrollbar">
            <div
                class="ba-operate-form"
                :class="'ba-' + baTable.form.operate + '-form'"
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
                    <el-form-item prop="audit_remark" :label="t('accompany.review.audit_remark')">
                        <el-input
                            v-model="baTable.form.items!.audit_remark"
                            type="textarea"
                            :rows="4"
                            :placeholder="t('accompany.review.Please input field', { field: t('accompany.review.audit_remark') })"
                            maxlength="255"
                            show-word-limit
                        ></el-input>
                    </el-form-item>
                </el-form>
            </div>
        </el-scrollbar>
        <template #footer>
            <div>
                <el-button @click="baTable.toggleForm('')">{{ t('Cancel') }}</el-button>
                <el-button v-blur :loading="baTable.form.submitLoading" @click="onSubmit" type="danger">
                    {{ t('accompany.review.Confirm reject') }}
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
import { auditRejectUrl } from '/@/api/backend/accompany/review'

defineOptions({
    name: 'accompany/review/auditDialog',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    audit_remark: [
        buildValidatorData({ name: 'required', title: t('accompany.review.audit_remark') }),
        { max: 255, message: t('accompany.review.audit_remark') + '长度不能超过255个字符', trigger: 'blur' },
    ],
})

const onSubmit = () => {
    formRef.value?.validate((valid: boolean) => {
        if (valid) {
            let ids: number[] = []
            if (baTable.form.items!.ids) {
                ids = Array.isArray(baTable.form.items!.ids) ? baTable.form.items!.ids : [baTable.form.items!.ids]
            } else if (baTable.form.items!.id) {
                ids = [baTable.form.items!.id]
            }
            if (ids.length === 0) {
                return
            }
            baTable.api
                .postData('auditReject', {
                    ids: ids.join(','),
                    audit_remark: baTable.form.items!.audit_remark || '',
                })
                .then(() => {
                    baTable.onTableHeaderAction('refresh', {})
                    baTable.table.selection = []
                    baTable.toggleForm('')
                })
        }
    })
}
</script>

<style scoped lang="scss"></style>
