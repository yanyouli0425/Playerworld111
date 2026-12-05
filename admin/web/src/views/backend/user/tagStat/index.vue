<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('user.tagStat.name') })"
        />

        <!-- 表格 -->
        <Table />
    </div>
</template>

<script setup lang="ts">
import { provide } from 'vue'
import baTableClass from '/@/utils/baTable'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'

defineOptions({
    name: 'user/tagStat/index',
})

const { t } = useI18n()

const baTable = new baTableClass(
    new baTableApi('/admin/user.tagStat/'),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('user.tagStat.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('user.tagStat.Id'), width: 70 },
            { label: t('user.tagStat.name'), prop: 'name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.tagStat.name') },
            { label: t('user.tagStat.user_count'), prop: 'user_count', align: 'center', operator: '=', operatorPlaceholder: t('user.tagStat.user_count'), sortable: 'custom' },
            { label: t('user.tagStat.avg_weight'), prop: 'avg_weight', align: 'center', operator: '=', operatorPlaceholder: t('user.tagStat.avg_weight'), sortable: 'custom' },
            { label: t('user.tagStat.total_weight'), prop: 'total_weight', align: 'center', operator: '=', operatorPlaceholder: t('user.tagStat.total_weight'), sortable: 'custom' },
            { label: t('user.tagStat.avg_count'), prop: 'avg_count', align: 'center', operator: '=', operatorPlaceholder: t('user.tagStat.avg_count'), sortable: 'custom' },
        ],
        dblClickNotEditColumn: [undefined],
    }
)

baTable.mount()
baTable.getData()

provide('baTable', baTable)
</script>

<style scoped lang="scss"></style>

