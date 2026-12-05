<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('accompany.accompany.mobile') + ',' + t('accompany.accompany.email') })"
        >
            <div class="table-header-buttons">
                <el-button
                    v-blur
                    @click="onAuditPass"
                    type="success"
                    class="table-header-operate"
                    :disabled="baTable.table.loading || !(baTable.table.selection && baTable.table.selection.length > 0)"
                >
                    <Icon color="#ffffff" size="14" name="el-icon-CircleCheck" />
                    <span class="table-header-operate-text">{{ t('accompany.accompany.Batch audit pass') }}</span>
                </el-button>
                <el-button
                    v-blur
                    @click="onAuditReject"
                    type="danger"
                    class="table-header-operate"
                    :disabled="baTable.table.loading || !(baTable.table.selection && baTable.table.selection.length > 0)"
                >
                    <Icon color="#ffffff" size="14" name="el-icon-CircleClose" />
                    <span class="table-header-operate-text">{{ t('accompany.accompany.Batch audit reject') }}</span>
                </el-button>
            </div>
        </TableHeader>

        <!-- 表格 -->
        <Table ref="tableRef">
            <template #hotAccompany>
                <el-table-column :label="t('accompany.accompany.is_hot')" align="center" width="110">
                    <template #default="scope">
                        <el-switch
                            :model-value="scope.row.is_hot == 1"
                            :disabled="scope.row.audit_status !== 'pass' || scope.row.status !== 'enable'"
                            @change="(val: boolean | string | number) => onToggleHot(scope.row, !!val)"
                        />
                    </template>
                </el-table-column>
            </template>
        </Table>

        <!-- 表单 -->
        <PopupForm />

        <!-- 管理保证金对话框 -->
        <ElDialog v-model="depositDialog.visible" :title="t('accompany.accompany.Manage deposit')" width="500px">
            <ElForm :model="depositDialog.form" label-width="120px">
                <ElFormItem :label="t('accompany.accompany.Current deposit')">
                    <span>{{ depositDialog.form.current_deposit }} 元</span>
                </ElFormItem>
                <ElFormItem :label="t('accompany.accompany.Required amount')">
                    <span>{{ depositDialog.form.required_amount }} 元</span>
                </ElFormItem>
                <ElFormItem :label="t('accompany.accompany.Deposit status')">
                    <el-tag :type="depositDialog.form.deposit_status === 'paid' ? 'success' : depositDialog.form.deposit_status === 'insufficient' ? 'warning' : 'danger'">
                        {{ depositDialog.form.deposit_status === 'paid' ? t('accompany.accompany.Paid') : depositDialog.form.deposit_status === 'insufficient' ? t('accompany.accompany.Insufficient') : t('accompany.accompany.Unpaid') }}
                    </el-tag>
                </ElFormItem>
                <ElFormItem :label="t('accompany.accompany.Change amount')" required>
                    <ElInput
                        v-model.number="depositDialog.form.amount"
                        type="number"
                        :placeholder="t('accompany.accompany.Positive for increase, negative for decrease')"
                    />
                    <div class="el-form-item__help">{{ t('accompany.accompany.Positive for increase, negative for decrease') }}</div>
                </ElFormItem>
                <ElFormItem :label="t('accompany.accompany.Memo')" required>
                    <ElInput
                        v-model="depositDialog.form.memo"
                        type="textarea"
                        :rows="3"
                        :placeholder="t('accompany.accompany.Please enter memo')"
                    />
                </ElFormItem>
            </ElForm>
            <template #footer>
                <el-button @click="depositDialog.visible = false">{{ t('Cancel') }}</el-button>
                <el-button type="primary" @click="onSubmitManageDeposit" :loading="depositDialog.loading">{{ t('Confirm') }}</el-button>
            </template>
        </ElDialog>
    </div>
</template>

<script setup lang="ts">
import { onMounted, provide, useTemplateRef, reactive } from 'vue'
import baTableClass from '/@/utils/baTable'
import PopupForm from './popupForm.vue'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import Icon from '/@/components/icon/index.vue'
import { useI18n } from 'vue-i18n'
import { baTableApi } from '/@/api/common'
import { url, auditPassUrl, auditRejectUrl, getDepositInfo, manageDeposit, setHot } from '/@/api/backend/accompany/accompany'
import { ElMessageBox, ElInput, ElDialog, ElForm, ElFormItem, ElMessage } from 'element-plus'

defineOptions({
    name: 'accompany/index',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = [
    {
        render: 'tipButton',
        name: 'auditPass',
        title: t('accompany.accompany.Audit pass'),
        text: t('accompany.accompany.Audit pass'),
        type: 'success',
        icon: 'el-icon-CircleCheck',
        class: 'ba-table-operate-audit-pass',
        disabledTip: false,
        display: (row: anyObj) => row.audit_status === 'pending',
        click: (row: anyObj) => {
            onAuditPassSingle(row.id)
        },
    },
    {
        render: 'tipButton',
        name: 'auditReject',
        title: t('accompany.accompany.Audit reject'),
        text: t('accompany.accompany.Audit reject'),
        type: 'danger',
        icon: 'el-icon-CircleClose',
        class: 'ba-table-operate-audit-reject',
        disabledTip: false,
        display: (row: anyObj) => row.audit_status === 'pending',
        click: (row: anyObj) => {
            onAuditRejectSingle(row.id)
        },
    },
    {
        render: 'tipButton',
        name: 'edit',
        title: t('Edit'),
        text: t('Edit'),
        type: 'primary',
        icon: 'el-icon-Edit',
        class: 'ba-table-operate-edit',
    },
    {
        render: 'tipButton',
        name: 'delete',
        title: t('Delete'),
        text: t('Delete'),
        type: 'danger',
        icon: 'el-icon-Delete',
        class: 'ba-table-operate-delete',
    },
    {
        render: 'tipButton',
        name: 'manageDeposit',
        title: t('accompany.accompany.Manage deposit'),
        text: t('accompany.accompany.Manage deposit'),
        type: 'warning',
        icon: 'el-icon-Wallet',
        class: 'ba-table-operate-manage-deposit',
        disabledTip: false,
        display: (row: anyObj) => row.audit_status === 'pass',
        click: (row: anyObj) => {
            onManageDeposit(row.id)
        },
    },
]

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('accompany.accompany.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('accompany.accompany.Id'), width: 70 },
            { label: t('accompany.accompany.user_id'), prop: 'user.nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.accompany.Fuzzy query') },
            { label: t('accompany.accompany.type_id'), prop: 'type.name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.accompany.Fuzzy query') },
            { label: t('accompany.accompany.game_id'), prop: 'game.name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.accompany.Fuzzy query') },
            { label: t('accompany.accompany.default_level_id'), prop: 'defaultLevel.level_name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.accompany.Fuzzy query') },
            { label: t('accompany.accompany.mobile'), prop: 'mobile', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.accompany.Fuzzy query') },
            { label: t('accompany.accompany.email'), prop: 'email', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.accompany.Fuzzy query') },
            { label: t('accompany.accompany.rating'), prop: 'rating', align: 'center', operator: '=', operatorPlaceholder: t('accompany.accompany.rating'), width: 100 },
            { label: t('accompany.accompany.order_count'), prop: 'order_count', align: 'center', operator: '=', operatorPlaceholder: t('accompany.accompany.order_count'), width: 100 },
            {
                label: t('accompany.accompany.online_status'),
                prop: 'online_status',
                align: 'center',
                render: 'tag',
                custom: { online: 'success', offline: 'info' },
                replaceValue: {
                    online: t('accompany.accompany.Online'),
                    offline: t('accompany.accompany.Offline'),
                },
                width: 100,
            },
            {
                label: t('accompany.accompany.audit_status'),
                prop: 'audit_status',
                align: 'center',
                render: 'tag',
                custom: { pending: 'warning', pass: 'success', reject: 'danger' },
                replaceValue: {
                    pending: t('accompany.accompany.Audit Pending'),
                    pass: t('accompany.accompany.Audit Pass'),
                    reject: t('accompany.accompany.Audit Reject'),
                },
            },
            {
                label: t('accompany.accompany.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('Disable'), enable: t('Enable') },
            },
            { label: t('accompany.accompany.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('accompany.accompany.is_hot'), prop: 'is_hot', render: 'slot', slotName: 'hotAccompany', align: 'center', operator: false, width: 110 },
            {
                label: t('accompany.accompany.Operate'),
                align: 'center',
                width: '280',
                render: 'buttons',
                buttons: optButtons,
                operator: false,
                fixed: 'right',
            },
        ],
        dblClickNotEditColumn: [undefined],
    },
    {
        defaultItems: {
            status: 'enable',
            audit_status: 'pending',
            rating: 5.0,
            order_count: 0,
            online_status: 'offline',
        },
    }
)

provide('baTable', baTable)

// 热门陪玩开关
const onToggleHot = (row: anyObj, val: boolean) => {
    setHot(row.id, val ? 1 : 0)
        .then(() => {
            row.is_hot = val ? 1 : 0
        })
        .catch(() => {})
}

const onAuditPass = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    const ids = baTable.table.selection.map((item: anyObj) => item.id)
    ElMessageBox.confirm(t('accompany.accompany.Are you sure to audit pass the selected items?'), t('accompany.accompany.Audit pass'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        type: 'warning',
    })
        .then(() => {
            baTable.api.postData('auditPass', { ids: ids.join(',') }).then(() => {
                baTable.onTableHeaderAction('refresh', {})
                baTable.table.selection = []
            })
        })
        .catch(() => {})
}

const onAuditReject = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    const ids = baTable.table.selection.map((item: anyObj) => item.id)
    ElMessageBox.prompt(t('accompany.accompany.Please enter rejection reason'), t('accompany.accompany.Audit reject'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        inputType: 'textarea',
        inputPlaceholder: t('accompany.accompany.Please enter rejection reason'),
    })
        .then(({ value }) => {
            baTable.api.postData('auditReject', { ids: ids.join(','), remark: value || '' }).then(() => {
                baTable.onTableHeaderAction('refresh', {})
                baTable.table.selection = []
            })
        })
        .catch(() => {})
}

const onAuditPassSingle = (id: number) => {
    ElMessageBox.confirm(t('accompany.accompany.Are you sure to audit pass this item?'), t('accompany.accompany.Audit pass'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        type: 'warning',
    })
        .then(() => {
            baTable.api.postData('auditPass', { ids: id.toString() }).then(() => {
                baTable.onTableHeaderAction('refresh', {})
            })
        })
        .catch(() => {})
}

const onAuditRejectSingle = (id: number) => {
    ElMessageBox.prompt(t('accompany.accompany.Please enter rejection reason'), t('accompany.accompany.Audit reject'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        inputType: 'textarea',
        inputPlaceholder: t('accompany.accompany.Please enter rejection reason'),
    })
        .then(({ value }) => {
            baTable.api.postData('auditReject', { ids: id.toString(), remark: value || '' }).then(() => {
                baTable.onTableHeaderAction('refresh', {})
            })
        })
        .catch(() => {})
}

// 管理保证金对话框
const depositDialog = reactive({
    visible: false,
    loading: false,
    id: 0,
    form: {
        current_deposit: 0,
        required_amount: 0,
        deposit_status: 'unpaid',
        amount: 0,
        memo: '',
    },
})

const onManageDeposit = (id: number) => {
    depositDialog.id = id
    depositDialog.form.amount = 0
    depositDialog.form.memo = ''
    depositDialog.loading = true
    depositDialog.visible = true

    // 先尝试从列表数据中获取
    const row = baTable.table.data.find((item: anyObj) => item.id === id)
    if (row && row.deposit !== undefined) {
        depositDialog.form.current_deposit = parseFloat(row.deposit || 0)
        depositDialog.form.deposit_status = row.deposit_status || 'unpaid'
    }

    // 调用接口获取完整信息（包括最大金额）
    getDepositInfo(id).then((res: anyObj) => {
        if (res.code === 1) {
            depositDialog.form.current_deposit = res.data.current_deposit || 0
            depositDialog.form.required_amount = res.data.required_amount || 0
            depositDialog.form.deposit_status = res.data.deposit_status || 'unpaid'
        }
        depositDialog.loading = false
    }).catch(() => {
        depositDialog.loading = false
    })
}

const onSubmitManageDeposit = () => {
    if (!depositDialog.form.amount || depositDialog.form.amount === 0) {
        ElMessage.warning(t('accompany.accompany.Please enter change amount'))
        return
    }
    if (!depositDialog.form.memo) {
        ElMessage.warning(t('accompany.accompany.Please enter memo'))
        return
    }

    depositDialog.loading = true
    manageDeposit({
        id: depositDialog.id,
        amount: depositDialog.form.amount,
        memo: depositDialog.form.memo,
    }).then(() => {
        depositDialog.visible = false
        baTable.onTableHeaderAction('refresh', {})
        depositDialog.loading = false
    }).catch(() => {
        depositDialog.loading = false
    })
}

onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()
})
</script>

<style scoped lang="scss">
.table-header-buttons {
    margin-left: 10px;
    display: inline-flex;
    gap: 10px;
}

.table-header-operate {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.ba-table-operate-button {
    margin: 3px;
    padding: 5px 10px;
    font-size: 12px;
}
</style>
