<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('merchant.club.Quick search placeholder')"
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
                    <span class="table-header-operate-text">{{ t('merchant.club.Batch audit pass') }}</span>
                </el-button>
            </div>
        </TableHeader>

        <!-- 表格 -->
        <Table ref="tableRef">
            <template #newStore>
                <el-table-column :label="t('merchant.club.is_new_store')" align="center" width="110">
                    <template #default="scope">
                        <el-switch
                            :model-value="scope.row.is_new_store == 1"
                            :disabled="scope.row.audit_status !== 'pass' || scope.row.status !== 'enable'"
                            @change="(val: boolean | string | number) => onToggleNewStore(scope.row, !!val)"
                        />
                    </template>
                </el-table-column>
            </template>
            <template #homeClub>
                <el-table-column :label="t('merchant.club.is_home_club')" align="center" width="110">
                    <template #default="scope">
                        <el-switch
                            :model-value="scope.row.is_home_club == 1"
                            :disabled="scope.row.audit_status !== 'pass' || scope.row.status !== 'enable'"
                            @change="(val: boolean | string | number) => onToggleHomeClub(scope.row, !!val)"
                        />
                    </template>
                </el-table-column>
            </template>
        </Table>

        <!-- 表单 -->
        <PopupForm />

        <!-- 审核对话框 -->
        <AuditDialog />

        <!-- 管理保证金对话框 -->
        <ElDialog v-model="depositDialog.visible" :title="t('merchant.club.Manage deposit')" width="500px">
            <ElForm :model="depositDialog.form" label-width="120px">
                <ElFormItem :label="t('merchant.club.Current deposit')">
                    <span>{{ depositDialog.form.current_deposit }} 元</span>
                </ElFormItem>
                <ElFormItem :label="t('merchant.club.Required amount')">
                    <span>{{ depositDialog.form.required_amount }} 元</span>
                </ElFormItem>
                <ElFormItem :label="t('merchant.club.Deposit status')">
                    <ElTag :type="depositDialog.form.deposit_status === 'paid' ? 'success' : depositDialog.form.deposit_status === 'insufficient' ? 'warning' : 'danger'">
                        {{ depositDialog.form.deposit_status === 'paid' ? t('merchant.club.Paid') : depositDialog.form.deposit_status === 'insufficient' ? t('merchant.club.Insufficient') : t('merchant.club.Unpaid') }}
                    </ElTag>
                </ElFormItem>
                <ElFormItem :label="t('merchant.club.Change amount')" required>
                    <ElInput
                        v-model.number="depositDialog.form.amount"
                        type="number"
                        :placeholder="t('merchant.club.Positive for increase, negative for decrease')"
                    />
                    <div class="el-form-item__help">{{ t('merchant.club.Positive for increase, negative for decrease') }}</div>
                </ElFormItem>
                <ElFormItem :label="t('merchant.club.Memo')" required>
                    <ElInput
                        v-model="depositDialog.form.memo"
                        type="textarea"
                        :rows="3"
                        :placeholder="t('merchant.club.Please enter memo')"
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
import AuditDialog from './auditDialog.vue'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import Icon from '/@/components/icon/index.vue'
import { defaultOptButtons } from '/@/components/table'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { url, getDepositInfo, manageDeposit, setNewStore, setHomeClub } from '/@/api/backend/merchant/club'
import { ElMessageBox, ElDialog, ElForm, ElFormItem, ElInput, ElMessage, ElTag } from 'element-plus'

defineOptions({
    name: 'merchant/club',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = defaultOptButtons(['edit', 'delete'])
optButtons.unshift(
    {
        render: 'tipButton',
        name: 'auditPass',
        title: t('merchant.club.Audit pass'),
        type: 'primary',
        icon: 'fa fa-check',
        class: 'table-row-audit-pass',
        display: (row: anyObj) => row.audit_status === 'pending',
        click: (row: anyObj) => {
            ElMessageBox.confirm(t('merchant.club.Confirm audit pass'), t('merchant.club.Audit pass'), {
                confirmButtonText: t('Confirm'),
                cancelButtonText: t('Cancel'),
                type: 'warning',
            })
                .then(() => {
                    baTable.api.postData('auditPass', { ids: String(row.id) }).then(() => {
                        baTable.onTableHeaderAction('refresh', {})
                        baTable.table.selection = []
                    })
                })
                .catch(() => {})
        },
    },
    {
        render: 'tipButton',
        name: 'auditReject',
        title: t('merchant.club.Audit reject'),
        type: 'danger',
        icon: 'fa fa-times',
        class: 'table-row-audit-reject',
        display: (row: anyObj) => row.audit_status === 'pending',
        click: (row: anyObj) => {
            baTable.toggleForm('auditReject', row)
        },
    },
    {
        render: 'tipButton',
        name: 'manageDeposit',
        title: t('merchant.club.Manage deposit'),
        text: t('merchant.club.Manage deposit'),
        type: 'warning',
        icon: 'el-icon-Wallet',
        class: 'ba-table-operate-manage-deposit',
        disabledTip: false,
        display: (row: anyObj) => row.audit_status === 'pass',
        click: (row: anyObj) => {
            onManageDeposit(row.id)
        },
    }
)

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('merchant.club.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('merchant.club.Id'), width: 70 },
            { label: t('merchant.club.user_id'), prop: 'user.nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('merchant.club.Fuzzy query'), width: 140 },
            { label: t('merchant.club.club_name'), prop: 'club_name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('merchant.club.Fuzzy query') },
            { label: t('merchant.club.leader_name'), prop: 'leader_name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('merchant.club.Fuzzy query'), width: 120 },
            { label: t('merchant.club.leader_mobile'), prop: 'leader_mobile', align: 'center', operator: 'LIKE', operatorPlaceholder: t('merchant.club.Fuzzy query'), width: 140 },
            { label: t('merchant.club.username'), prop: 'username', align: 'center', operator: 'LIKE', operatorPlaceholder: t('merchant.club.Fuzzy query'), width: 140 },
            {
                label: t('merchant.club.audit_status'),
                prop: 'audit_status',
                align: 'center',
                render: 'tag',
                custom: { pending: 'warning', pass: 'success', reject: 'danger' },
                replaceValue: {
                    pending: t('merchant.club.Pending'),
                    pass: t('merchant.club.Pass'),
                    reject: t('merchant.club.Reject'),
                },
                width: 120,
            },
            { label: t('merchant.club.audit_remark'), prop: 'audit_remark', align: 'center', operator: 'LIKE', operatorPlaceholder: t('merchant.club.Fuzzy query'), showOverflowTooltip: true, width: 200 },
            { label: t('merchant.club.tag_names'), prop: 'tag_names', align: 'center', operator: false, showOverflowTooltip: true, width: 200 },
            { label: t('merchant.club.platform_commission_rate'), prop: 'platform_commission_rate', align: 'center', operator: false, width: 120 },
            { label: t('merchant.club.game_zone_commission_rate'), prop: 'game_zone_commission_rate', align: 'center', operator: false, width: 120 },
            { label: t('merchant.club.accompany_commission_rate'), prop: 'accompany_commission_rate', align: 'center', operator: false, width: 120 },
            { label: t('merchant.club.audit_time'), prop: 'audit_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('merchant.club.Create time'), prop: 'createtime', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('merchant.club.is_new_store'), prop: 'is_new_store', render: 'slot', slotName: 'newStore', align: 'center', operator: false, width: 110 },
            { label: t('merchant.club.is_home_club'), prop: 'is_home_club', render: 'slot', slotName: 'homeClub', align: 'center', operator: false, width: 110 },
            {
                label: t('merchant.club.Operate'),
                align: 'center',
                width: '220',
                fixed: 'right',
                render: 'buttons',
                buttons: optButtons,
                operator: false,
            },
        ],
        dblClickNotEditColumn: [undefined],
    },
    {
        defaultItems: {
            status: 'enable',
            audit_status: 'pending',
            praise_rate: 0,
            experience_count: 0,
            tag_ids: [],
        },
    }
)

// 批量审核通过
const onAuditPass = () => {
    const ids = baTable.table.selection?.map((item: anyObj) => item.id) || []
    if (ids.length === 0) {
        return
    }
    ElMessageBox.confirm(t('merchant.club.Confirm audit pass'), t('merchant.club.Audit pass'), {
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
        ElMessage.warning(t('merchant.club.Please enter change amount'))
        return
    }
    if (!depositDialog.form.memo) {
        ElMessage.warning(t('merchant.club.Please enter memo'))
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

// 新店开业开关
const onToggleNewStore = (row: anyObj, val: boolean) => {
    setNewStore(row.id, val ? 1 : 0)
        .then(() => {
            row.is_new_store = val ? 1 : 0
        })
        .catch(() => {})
}

// 首页俱乐部开关
const onToggleHomeClub = (row: anyObj, val: boolean) => {
    setHomeClub(row.id, val ? 1 : 0)
        .then(() => {
            row.is_home_club = val ? 1 : 0
        })
        .catch(() => {})
}

provide('baTable', baTable)

onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()
})
</script>

<style scoped lang="scss">
.table-header-buttons {
    margin-left: 10px;
}

.table-header-operate {
    margin-left: 8px;

    &:first-child {
        margin-left: 0;
    }
}
</style>

