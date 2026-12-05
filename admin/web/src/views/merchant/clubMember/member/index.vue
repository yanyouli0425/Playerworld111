<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('clubMember.member.Quick search placeholder')"
        />

        <!-- 表格 -->
        <Table ref="tableRef" />

        <!-- 踢出对话框 -->
        <KickDialog />
    </div>
</template>

<script setup lang="ts">
import { onMounted, provide, useTemplateRef } from 'vue'
import baTableClass from '/@/utils/baTable'
import KickDialog from './kickDialog.vue'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { ElMessageBox } from 'element-plus'

defineOptions({
    name: 'clubMember/member',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = [
    {
        render: 'tipButton' as const,
        name: 'kick',
        title: t('clubMember.member.Kick'),
        text: t('clubMember.member.Kick'),
        type: 'danger' as const,
        icon: 'fa fa-user-times',
        click: (row: anyObj) => {
            baTable.form.items = { id: row.id, leave_reason: '' }
            baTable.toggleForm('kick')
        },
    },
]

const baTable = new baTableClass(
    new baTableApi('/merchant/clubMember.Member/'),
    {
        column: [
            { label: t('clubMember.member.Id'), prop: 'id', align: 'center', width: 70 },
            { label: t('clubMember.member.nickname'), prop: 'user.nickname', align: 'center' },
            { label: t('clubMember.member.mobile'), prop: 'user.mobile', align: 'center' },
            { label: t('clubMember.member.join_time'), prop: 'join_time', align: 'center', render: 'datetime', sortable: 'custom', width: 160 },
            {
                label: t('clubMember.member.Operate'),
                align: 'center',
                width: 150,
                render: 'buttons',
                buttons: optButtons,
                operator: false,
            },
        ],
        dblClickNotEditColumn: [undefined],
    }
)

provide('baTable', baTable)

onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()
})
</script>
