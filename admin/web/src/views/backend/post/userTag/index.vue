<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('post.userTag.name') })"
        >
            <div>
                <el-button
                    v-blur
                    @click="onBatchAudit"
                    type="warning"
                    class="table-header-operate"
                    :disabled="baTable.table.loading || !(baTable.table.selection && baTable.table.selection.length > 0)"
                >
                    <Icon color="#ffffff" size="14" name="el-icon-Check" />
                    <span class="table-header-operate-text">{{ t('post.userTag.Batch audit') }}</span>
                </el-button>
            </div>
        </TableHeader>

        <!-- 表格 -->
        <Table />

        <!-- 表单 -->
        <PopupForm />

        <!-- 审核对话框 -->
        <el-dialog
            v-model="auditDialogVisible"
            :title="t('post.userTag.Audit')"
            :close-on-click-modal="false"
            :destroy-on-close="true"
            width="40%"
        >
            <el-form ref="auditFormRef" :model="auditForm" :rules="auditRules" label-width="100px">
                <el-form-item prop="audit_status" :label="t('post.userTag.audit_status')">
                    <el-radio-group v-model="auditForm.audit_status">
                        <el-radio label="pass">{{ t('post.userTag.Pass') }}</el-radio>
                        <el-radio label="reject">{{ t('post.userTag.Reject') }}</el-radio>
                    </el-radio-group>
                </el-form-item>
            </el-form>
            <template #footer>
                <span class="dialog-footer">
                    <el-button @click="auditDialogVisible = false">{{ t('Cancel') }}</el-button>
                    <el-button type="primary" @click="doAudit">{{ t('Save') }}</el-button>
                </span>
            </template>
        </el-dialog>
    </div>
</template>

<script setup lang="ts">
import { provide, reactive, ref } from 'vue'
import baTableClass from '/@/utils/baTable'
import PopupForm from './popupForm.vue'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import { defaultOptButtons } from '/@/components/table'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { url, audit } from '/@/api/backend/post/userTag'
import { buildValidatorData } from '/@/utils/validate'
import { ElMessage, ElMessageBox } from 'element-plus'
import type { FormInstance, FormItemRule } from 'element-plus'

defineOptions({
    name: 'post/userTag',
})

const { t } = useI18n()

const auditDialogVisible = ref(false)
const auditFormRef = ref<FormInstance>()
const auditForm = reactive({
    audit_status: 'pass',
})
const auditRules: Partial<Record<string, FormItemRule[]>> = reactive({
    audit_status: [buildValidatorData({ name: 'required', title: t('post.userTag.audit_status') })],
})

const optButtons = defaultOptButtons(['edit', 'delete'])
optButtons.push({
    render: 'tipButton',
    name: 'audit',
    title: t('post.userTag.Audit'),
    text: '',
    type: 'primary',
    icon: 'el-icon-Check',
    class: 'table-row-audit',
    disabledTip: false,
    display: (row: any) => {
        return row.audit_status === 'pending'
    },
    click: (row: anyObj) => {
        auditForm.audit_status = 'pass'
        auditDialogVisible.value = true
        currentAuditIds = [row.id]
    },
})

let currentAuditIds: string[] = []

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('post.userTag.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('post.userTag.Id'), width: 70 },
            { label: t('post.userTag.User'), prop: 'user.nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('post.userTag.Fuzzy query'), width: 120 },
            { label: t('post.userTag.User avatar'), prop: 'user.avatar', align: 'center', render: 'image', operator: false, width: 80 },
            { label: t('post.userTag.name'), prop: 'name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('post.userTag.Fuzzy query') },
            {
                label: t('post.userTag.audit_status'),
                prop: 'audit_status',
                align: 'center',
                render: 'tag',
                custom: { pending: 'info', pass: 'success', reject: 'danger' },
                replaceValue: { pending: t('post.userTag.Pending'), pass: t('post.userTag.Pass'), reject: t('post.userTag.Reject') },
                operator: '=',
                operatorPlaceholder: t('post.userTag.audit_status'),
            },
            { label: t('post.userTag.Use count'), prop: 'use_count', align: 'center', operator: 'RANGE', operatorPlaceholder: t('post.userTag.Use count') },
            { label: t('post.userTag.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('post.userTag.Operate'),
                align: 'center',
                width: '150',
                render: 'buttons',
                buttons: optButtons,
                operator: false,
            },
        ],
        dblClickNotEditColumn: [undefined],
    },
    {
        defaultItems: {
            user_id: 0,
            audit_status: 'pending',
            use_count: 0,
        },
    }
)


const onBatchAudit = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        ElMessage.error(t('Please select the item to be operated'))
        return
    }
    currentAuditIds = baTable.getSelectionIds()
    auditForm.audit_status = 'pass'
    auditDialogVisible.value = true
}

const doAudit = async () => {
    if (!auditFormRef.value) return
    await auditFormRef.value.validate((valid) => {
        if (valid) {
            ElMessageBox.confirm(t('post.userTag.Are you sure to audit the selected items?'), t('Reminder'), {
                confirmButtonText: t('Confirm'),
                cancelButtonText: t('Cancel'),
                type: 'warning',
            })
                .then(() => {
                    audit(currentAuditIds, auditForm.audit_status).then(() => {
                        auditDialogVisible.value = false
                        baTable.onTableHeaderAction('refresh', {})
                        ElMessage.success(t('post.userTag.Audit success'))
                    })
                })
                .catch(() => {})
        } else {
            ElMessage.error(t('Please fill in the complete information'))
        }
    })
}

provide('baTable', baTable)

baTable.mount()
baTable.getData()
</script>

<style scoped lang="scss">
.table-header-operate {
    margin-left: 12px;
}
</style>
