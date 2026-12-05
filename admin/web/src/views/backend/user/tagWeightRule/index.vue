<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" title="全局权重规则配置（单条记录，不可新增/删除）" type="warning" :closable="false" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader :buttons="['refresh']" />

        <!-- 表格 -->
        <Table ref="tableRef" />

        <!-- 表单 -->
        <PopupForm />
    </div>
</template>

<script setup lang="ts">
import { onMounted, provide, useTemplateRef } from 'vue'
import baTableClass from '/@/utils/baTable'
import PopupForm from './popupForm.vue'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { defaultOptButtons } from '/@/components/table'

defineOptions({
    name: 'user/tagWeightRule/index',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')
const optButtons = defaultOptButtons(['edit'])

const baTable = new baTableClass(
    new baTableApi('/admin/user.tagWeightRule/'),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('user.tagWeightRule.Id'), prop: 'id', align: 'center', width: 70, operator: false },
            { label: t('user.tagWeightRule.time_decay_rate'), prop: 'time_decay_rate', align: 'center', operator: false },
            { label: t('user.tagWeightRule.max_total_weight'), prop: 'max_total_weight', align: 'center', operator: false },
            { label: t('user.tagWeightRule.min_effect_count'), prop: 'min_effect_count', align: 'center', operator: false },
            { label: t('user.tagWeightRule.min_effect_weight'), prop: 'min_effect_weight', align: 'center', operator: false },
            { label: t('user.tagWeightRule.Update time'), prop: 'update_time', align: 'center', render: 'datetime', sortable: 'custom', operator: false },
            { label: t('user.tagWeightRule.Operate'), align: 'center', width: 100, render: 'buttons', operator: false, buttons: optButtons },
        ],
        dblClickNotEditColumn: ['all'],
    },
    {
        defaultItems: { time_decay_rate: 0.95, max_total_weight: 200, min_effect_count: 2, min_effect_weight: 10 },
    }
)

provide('baTable', baTable)

onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()
})
</script>
