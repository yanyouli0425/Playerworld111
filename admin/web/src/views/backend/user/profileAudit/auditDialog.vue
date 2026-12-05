<template>
    <!-- 审核拒绝对话框 -->
    <el-dialog
        class="ba-operate-dialog"
        :close-on-click-modal="false"
        :destroy-on-close="true"
        :model-value="baTable.form.operate === 'auditReject'"
        @close="baTable.toggleForm"
    >
        <template #header>
            <div class="title" v-drag="['.ba-operate-dialog', '.el-dialog__header']" v-zoom="'.ba-operate-dialog'">
                {{ t('user.profileAudit.Audit reject') }}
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
                    <el-form-item prop="remark" :label="t('user.profileAudit.audit_remark')">
                        <el-input
                            v-model="baTable.form.items!.remark"
                            type="textarea"
                            :rows="5"
                            :placeholder="t('user.profileAudit.Please input field', { field: t('user.profileAudit.audit_remark') })"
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
    name: 'user/profileAudit/auditDialog',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    remark: [buildValidatorData({ name: 'required', title: t('user.profileAudit.audit_remark') })],
})

const onSubmit = () => {
    formRef.value?.validate((valid: boolean) => {
        if (valid) {
            const ids = baTable.form.items?.id ? [baTable.form.items.id] : []
            if (ids.length === 0) {
                return
            }
            baTable.api
                .postData('auditReject', {
                    ids: ids.join(','),
                    remark: baTable.form.items!.remark,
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
