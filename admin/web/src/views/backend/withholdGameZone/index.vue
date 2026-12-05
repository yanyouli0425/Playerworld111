<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />
        <TableHeader
            :buttons="['refresh', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('withholdGameZone.Quick search placeholder')"
        />
        <Table />
    </div>
</template>

<script setup lang="ts">
import { onMounted, provide } from 'vue'
import { useI18n } from 'vue-i18n'
import baTableClass from '/@/utils/baTable'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import { baTableApi } from '/@/api/common'
import { defaultOptButtons } from '/@/components/table'

defineOptions({ name: 'withholdGameZone/index' })

const { t } = useI18n()

const optButtons = defaultOptButtons(['edit'])

const baTable = new baTableClass(new baTableApi('/admin/withhold.WithholdOrder/'), {
    filter: {
        search: [{ field: 'kind', operator: '=', val: 'game_zone' }],
    },
    column: [
        { type: 'selection', align: 'center', operator: false },
        { label: t('withholdGameZone.id'), prop: 'id', align: 'center', width: 70 },
        {
            label: t('withholdGameZone.zone_title'),
            prop: 'gameZone.title',
            align: 'left',
            width: 200,
            showOverflowTooltip: true,
        },
        {
            label: t('withholdGameZone.merchant_name'),
            prop: 'merchant.club_name',
            align: 'left',
            width: 180,
            showOverflowTooltip: true,
        },
        {
            label: t('withholdGameZone.user'),
            prop: 'user.nickname',
            align: 'left',
            width: 160,
            showOverflowTooltip: true,
        },
        {
            label: t('withholdGameZone.accompany_count_required'),
            prop: 'accompany_count_required',
            align: 'center',
            width: 90,
        },
        {
            label: t('withholdGameZone.duration'),
            prop: 'duration',
            align: 'center',
            width: 90,
        },
        {
            label: t('withholdGameZone.status'),
            prop: 'status',
            align: 'center',
            width: 100,
            render: 'tag',
            custom: {
                active: 'warning',
                closed: 'info',
                ordered: 'success',
            },
            replaceValue: {
                active: t('withholdGameZone.Status active'),
                closed: t('withholdGameZone.Status closed'),
                ordered: t('withholdGameZone.Status ordered'),
            },
        },
        {
            label: t('withholdGameZone.order_id'),
            prop: 'order_id',
            align: 'center',
            width: 100,
        },
        {
            label: t('withholdGameZone.create_time'),
            prop: 'create_time',
            align: 'center',
            render: 'datetime',
            width: 160,
        },
        {
            label: t('Operate'),
            align: 'center',
            width: 100,
            render: 'buttons',
            buttons: optButtons,
            operator: false,
        },
    ],
    dblClickNotEditColumn: [undefined],
})

provide('baTable', baTable)

onMounted(() => {
    baTable.mount()
    baTable.getIndex()
})
</script>

<style scoped lang="scss"></style>
