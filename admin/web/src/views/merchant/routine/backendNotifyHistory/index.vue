<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" type="info" :closable="false" show-icon>
            {{ t('routine.backendNotifyHistory.Tips') }}
        </el-alert>
        <TableHeader :buttons="['refresh', 'comSearch', 'quickSearch', 'columnDisplay']" :quick-search-placeholder="t('routine.backendNotifyHistory.Quick search placeholder')">
            <el-radio-group v-model="onlyUnreadMode" size="small" class="ml-12" @change="onOnlyUnreadChange">
                <el-radio-button :label="0">{{ t('routine.backendNotifyHistory.All messages') }}</el-radio-button>
                <el-radio-button :label="1">{{ t('routine.backendNotifyHistory.Unread only') }}</el-radio-button>
            </el-radio-group>
            <el-button class="ml-12" type="primary" plain @click="onReadAll" v-blur>{{ t('routine.backendNotifyHistory.Mark all read') }}</el-button>
        </TableHeader>
        <Table />
        <el-dialog v-model="detailVisible" :title="t('routine.backendNotifyHistory.Payload detail')" width="560px" destroy-on-close>
            <pre class="notify-payload-pre">{{ detailText }}</pre>
        </el-dialog>
    </div>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { ElMessageBox } from 'element-plus'
import { provide } from 'vue'
import baTableClass from '/@/utils/baTable'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import * as notifyApi from '/@/api/merchant/backendNotify'

defineOptions({
    name: 'merchant/routine/backendNotifyHistory',
})

const { t } = useI18n()
const sceneReplaceValue = () => ({
    game_zone_order_paid: t('routine.backendNotifyHistory.scene_game_zone_order_paid'),
    game_zone_order_accepted: t('routine.backendNotifyHistory.scene_game_zone_order_accepted'),
    order_confirmed: t('routine.backendNotifyHistory.scene_order_confirmed'),
    accompany_order_player_accepted: t('routine.backendNotifyHistory.scene_accompany_order_player_accepted'),
    after_sale_processed: t('routine.backendNotifyHistory.scene_after_sale_processed'),
    after_sale_new_apply: t('routine.backendNotifyHistory.scene_after_sale_new_apply'),
    after_sale_appeal: t('routine.backendNotifyHistory.scene_after_sale_appeal'),
})
const detailVisible = ref(false)
const detailRow = ref<anyObj | null>(null)
const onlyUnreadMode = ref(0)

const detailText = computed(() => {
    const p = detailRow.value?.payload
    if (p === undefined || p === null) return ''
    if (typeof p === 'string') return p
    try {
        return JSON.stringify(p, null, 2)
    } catch {
        return String(p)
    }
})

const api = new baTableApi('/merchant/BackendNotify/')
api.actionUrl.set('index', '/merchant/BackendNotify/history')

const optButtons: any[] = [
    {
        render: 'tipButton' as const,
        name: 'detail',
        title: t('routine.backendNotifyHistory.Detail'),
        text: '',
        type: 'primary' as const,
        icon: 'fa fa-eye',
        click: (row: anyObj) => {
            detailRow.value = row
            detailVisible.value = true
        },
    },
    {
        render: 'tipButton' as const,
        name: 'markRead',
        title: t('routine.backendNotifyHistory.Mark read'),
        text: '',
        type: 'success' as const,
        icon: 'fa fa-check',
        display: (row: anyObj) => Number(row.is_read) === 0,
        click: (row: anyObj) => {
            notifyApi.read(Number(row.id)).then(() => {
                baTable.onTableHeaderAction('refresh', {})
            })
        },
    },
]

const baTable = new baTableClass(
    api,
    {
        column: [
            { label: t('routine.backendNotifyHistory.Id'), prop: 'id', align: 'center', operator: '=', width: 80 },
            { label: t('routine.backendNotifyHistory.Title'), prop: 'title', align: 'center', operator: 'LIKE', operatorPlaceholder: t('Fuzzy query'), minWidth: 140, showOverflowTooltip: true },
            {
                label: t('routine.backendNotifyHistory.Scene'),
                prop: 'scene',
                align: 'center',
                render: 'tag',
                operator: 'LIKE',
                operatorPlaceholder: t('Fuzzy query'),
                replaceValue: sceneReplaceValue(),
                minWidth: 200,
                showOverflowTooltip: true,
            },
            {
                label: t('routine.backendNotifyHistory.Read status'),
                prop: 'is_read',
                align: 'center',
                render: 'tag',
                operator: '=',
                replaceValue: {
                    0: t('routine.backendNotifyHistory.Unread'),
                    1: t('routine.backendNotifyHistory.Read'),
                },
                custom: { 0: 'danger', 1: 'info' },
                width: 100,
            },
            { label: t('routine.backendNotifyHistory.Summary'), prop: 'summary', align: 'center', operator: 'LIKE', operatorPlaceholder: t('Fuzzy query'), minWidth: 200, showOverflowTooltip: true },
            { label: t('routine.backendNotifyHistory.Create time'), prop: 'create_time', align: 'center', render: 'datetime', operator: 'RANGE', width: 170 },
            { label: t('Operate'), align: 'center', width: 140, render: 'buttons', buttons: optButtons, operator: false },
        ],
        dblClickNotEditColumn: [undefined],
        filter: {
            only_unread: 0,
        },
    }
)

provide('baTable', baTable)

function onOnlyUnreadChange(val: string | number | boolean | undefined) {
    const v = Number(val)
    if (!baTable.table.filter) baTable.table.filter = {}
    baTable.table.filter.only_unread = v
    baTable.onTableHeaderAction('refresh', {})
}

function onReadAll() {
    ElMessageBox.confirm(t('routine.backendNotifyHistory.Mark all read confirm'), '', {
        type: 'warning',
    })
        .then(() => {
            return notifyApi.readAll()
        })
        .then(() => {
            baTable.onTableHeaderAction('refresh', {})
        })
        .catch(() => {})
}

baTable.mount()
baTable.getData()
</script>

<style scoped lang="scss">
.ml-12 {
    margin-left: 12px;
}
.notify-payload-pre {
    margin: 0;
    max-height: 420px;
    overflow: auto;
    font-size: 12px;
    line-height: 1.45;
    white-space: pre-wrap;
    word-break: break-all;
}
</style>
