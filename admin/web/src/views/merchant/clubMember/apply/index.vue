<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('clubMember.apply.Quick search placeholder')"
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
                    <span class="table-header-operate-text">{{ t('clubMember.apply.Batch audit pass') }}</span>
                </el-button>
                <el-button
                    v-blur
                    @click="onAuditReject"
                    type="danger"
                    class="table-header-operate"
                    :disabled="baTable.table.loading || !(baTable.table.selection && baTable.table.selection.length > 0)"
                >
                    <Icon color="#ffffff" size="14" name="el-icon-CircleClose" />
                    <span class="table-header-operate-text">{{ t('clubMember.apply.Batch audit reject') }}</span>
                </el-button>
            </div>
        </TableHeader>

        <!-- 表格 -->
        <Table ref="tableRef" />

        <!-- 审核对话框 -->
        <AuditDialog />
    </div>
</template>

<script setup lang="ts">
import { onMounted, provide, useTemplateRef } from 'vue'
import baTableClass from '/@/utils/baTable'
import AuditDialog from './auditDialog.vue'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import Icon from '/@/components/icon/index.vue'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { ElMessageBox } from 'element-plus'

defineOptions({
    name: 'clubMember/apply',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = [
    {
        render: 'tipButton' as const,
        name: 'auditPass',
        title: t('clubMember.apply.Audit pass'),
        text: t('clubMember.apply.Audit pass'),
        type: 'success' as const,
        icon: 'fa fa-check',
        click: (row: anyObj) => {
            ElMessageBox.confirm(t('clubMember.apply.Confirm audit pass'), t('clubMember.apply.Audit pass'), {
                confirmButtonText: t('Confirm'),
                cancelButtonText: t('Cancel'),
                type: 'warning',
            })
                .then(() => {
                    baTable.api.postData('auditPass', { ids: row.id.toString() }).then(() => {
                        baTable.onTableHeaderAction('refresh', {})
                    })
                })
                .catch(() => {})
        },
    },
    {
        render: 'tipButton' as const,
        name: 'auditReject',
        title: t('clubMember.apply.Audit reject'),
        text: t('clubMember.apply.Audit reject'),
        type: 'danger' as const,
        icon: 'fa fa-times',
        click: (row: anyObj) => {
            baTable.form.items = { id: row.id, audit_remark: '' }
            baTable.toggleForm('auditReject')
        },
    },
]

const baTable = new baTableClass(
    new baTableApi('/merchant/clubMember.Apply/'),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('clubMember.apply.Id'), prop: 'id', align: 'center', width: 70 },
            { label: t('clubMember.apply.nickname'), prop: 'user.nickname', align: 'center' },
            { label: t('clubMember.apply.mobile'), prop: 'user.mobile', align: 'center' },
            { label: t('clubMember.apply.apply_remark'), prop: 'apply_remark', align: 'center', showOverflowTooltip: true },
            { label: t('clubMember.apply.apply_time'), prop: 'apply_time', align: 'center', render: 'datetime', sortable: 'custom', width: 160 },
            {
                label: t('clubMember.apply.Operate'),
                align: 'center',
                width: 220,
                render: 'buttons',
                buttons: optButtons,
                operator: false,
            },
        ],
        dblClickNotEditColumn: [undefined],
    }
)

// 批量审核通过
const onAuditPass = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    const ids = baTable.table.selection.map((item: anyObj) => item.id)
    ElMessageBox.confirm(t('clubMember.apply.Confirm audit pass'), t('clubMember.apply.Audit pass'), {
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

// 批量审核拒绝
const onAuditReject = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    const ids = baTable.table.selection.map((item: anyObj) => item.id)
    baTable.form.items = { ids: ids, audit_remark: '' }
    baTable.toggleForm('auditReject')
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
    display: inline-flex;
    gap: 10px;
}

.table-header-operate {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
</style>
