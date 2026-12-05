<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('accompany.gameAuth.skill_intro') })"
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
                    <span class="table-header-operate-text">{{ t('accompany.gameAuth.Batch audit pass') }}</span>
                </el-button>
                <el-button
                    v-blur
                    @click="onAuditReject"
                    type="danger"
                    class="table-header-operate"
                    :disabled="baTable.table.loading || !(baTable.table.selection && baTable.table.selection.length > 0)"
                >
                    <Icon color="#ffffff" size="14" name="el-icon-CircleClose" />
                    <span class="table-header-operate-text">{{ t('accompany.gameAuth.Batch audit reject') }}</span>
                </el-button>
            </div>
        </TableHeader>

        <!-- 表格 -->
        <Table ref="tableRef" />
    </div>
</template>

<script setup lang="ts">
import { onMounted, provide, useTemplateRef } from 'vue'
import baTableClass from '/@/utils/baTable'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import Icon from '/@/components/icon/index.vue'
import { useI18n } from 'vue-i18n'
import { baTableApi } from '/@/api/common'
import { url, auditPassUrl, auditRejectUrl } from '/@/api/backend/accompany/gameAuth'
import { ElMessageBox } from 'element-plus'

defineOptions({
    name: 'accompany/gameAuth',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = [
    {
        render: 'tipButton',
        name: 'auditPass',
        title: t('accompany.gameAuth.Audit pass'),
        text: t('accompany.gameAuth.Audit pass'),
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
        title: t('accompany.gameAuth.Audit reject'),
        text: t('accompany.gameAuth.Audit reject'),
        type: 'danger',
        icon: 'el-icon-CircleClose',
        class: 'ba-table-operate-audit-reject',
        disabledTip: false,
        display: (row: anyObj) => row.audit_status === 'pending',
        click: (row: anyObj) => {
            onAuditRejectSingle(row.id)
        },
    },
]

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('accompany.gameAuth.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('accompany.gameAuth.Id'), width: 70 },
            { label: t('accompany.gameAuth.user_id'), prop: 'user.nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.gameAuth.Fuzzy query') },
            { label: t('accompany.gameAuth.user_mobile'), prop: 'user.mobile', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.gameAuth.Fuzzy query') },
            { label: t('accompany.gameAuth.game_id'), prop: 'game.name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.gameAuth.Fuzzy query') },
            { label: t('accompany.gameAuth.type_id'), prop: 'type.name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.gameAuth.Fuzzy query') },
            { label: t('accompany.gameAuth.skill_intro'), prop: 'skill_intro', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.gameAuth.Fuzzy query'), showOverflowTooltip: true },
            {
                label: t('accompany.gameAuth.audit_status'),
                prop: 'audit_status',
                align: 'center',
                render: 'tag',
                custom: { pending: 'warning', pass: 'success', reject: 'danger' },
                replaceValue: {
                    pending: t('accompany.gameAuth.Audit Pending'),
                    pass: t('accompany.gameAuth.Audit Pass'),
                    reject: t('accompany.gameAuth.Audit Reject'),
                },
            },
            { label: t('accompany.gameAuth.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('accompany.gameAuth.Operate'),
                align: 'center',
                width: '200',
                render: 'buttons',
                buttons: optButtons,
                operator: false,
                fixed: 'right',
            },
        ],
        dblClickNotEditColumn: [undefined],
    }
)

provide('baTable', baTable)

const onAuditPass = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    const ids = baTable.table.selection.map((item: anyObj) => item.id)
    ElMessageBox.confirm(t('accompany.gameAuth.Are you sure to audit pass the selected items?'), t('accompany.gameAuth.Audit pass'), {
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
    ElMessageBox.prompt(t('accompany.gameAuth.Please enter rejection reason'), t('accompany.gameAuth.Audit reject'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        inputType: 'textarea',
        inputPlaceholder: t('accompany.gameAuth.Please enter rejection reason'),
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
    ElMessageBox.confirm(t('accompany.gameAuth.Are you sure to audit pass this item?'), t('accompany.gameAuth.Audit pass'), {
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
    ElMessageBox.prompt(t('accompany.gameAuth.Please enter rejection reason'), t('accompany.gameAuth.Audit reject'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        inputType: 'textarea',
        inputPlaceholder: t('accompany.gameAuth.Please enter rejection reason'),
    })
        .then(({ value }) => {
            baTable.api.postData('auditReject', { ids: id.toString(), remark: value || '' }).then(() => {
                baTable.onTableHeaderAction('refresh', {})
            })
        })
        .catch(() => {})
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
</style>
