<template>
    <el-dialog
        v-model="visible"
        :title="dialogTitle"
        width="980px"
        class="vip-member-list-dialog"
        :close-on-click-modal="false"
        @closed="onClosed"
    >
        <div class="vip-member-list-wrap">
            <TableHeader
                :buttons="['refresh', 'comSearch', 'quickSearch', 'columnDisplay']"
                :quick-search-placeholder="t('Quick search placeholder', { fields: t('vip.vip.member_quick_search_fields') })"
            />
            <Table ref="tableRef" />
        </div>
        <template #footer>
            <el-button @click="visible = false">{{ t('Cancel') }}</el-button>
        </template>
    </el-dialog>
</template>

<script setup lang="ts">
import { computed, nextTick, onMounted, provide, ref, useTemplateRef } from 'vue'
import { useI18n } from 'vue-i18n'
import baTableClass from '/@/utils/baTable'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import { baTableApi } from '/@/api/common'

defineOptions({
    name: 'vip/memberListDialog',
})

const { t } = useI18n()
const visible = ref(false)
const currentVipId = ref(0)
const vipTitle = ref('')
const tableRef = useTemplateRef('tableRef')

const dialogTitle = computed(() => {
    const name = vipTitle.value || ''
    return name ? `${t('vip.vip.member_list_title')} - ${name}` : t('vip.vip.member_list_title')
})

const memberBaTable = new baTableClass(
    new baTableApi('/admin/vip.UserVip/'),
    {
        showComSearch: true,
        filter: {
            page: 1,
            limit: 10,
            order: 'id,desc',
        },
        column: [
            { label: 'ID', prop: 'id', align: 'center', operator: '=', width: 70 },
            { label: t('vip.vip.user_id'), prop: 'user_id', align: 'center', operator: '=', width: 90 },
            {
                label: t('vip.vip.member_nickname'),
                prop: 'user.nickname',
                align: 'center',
                operator: 'LIKE',
                operatorPlaceholder: t('vip.vip.Fuzzy query'),
            },
            {
                label: t('vip.vip.member_status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { active: 'success', expired: 'info', cancelled: 'danger' },
                replaceValue: {
                    active: t('vip.vip.status_active'),
                    expired: t('vip.vip.status_expired'),
                    cancelled: t('vip.vip.status_cancelled'),
                },
                operator: '=',
            },
            {
                label: t('vip.vip.expire_time'),
                prop: 'expire_time',
                align: 'center',
                render: 'datetime',
                operator: 'RANGE',
                width: 170,
            },
            {
                label: t('vip.vip.start_time'),
                prop: 'start_time',
                align: 'center',
                render: 'datetime',
                operator: 'RANGE',
                width: 170,
            },
        ],
        dblClickNotEditColumn: [undefined],
    },
    {
        defaultItems: {},
    },
    {
        getData: () => {
            const id = currentVipId.value
            if (!id) {
                return false
            }
            const f = memberBaTable.table.filter!
            if (!f.search) {
                f.search = []
            }
            const rest = f.search.filter((s: any) => s.field !== 'vip_id')
            f.search = [{ field: 'vip_id', operator: '=', val: id }, ...rest]
            return true
        },
    },
    {}
)

provide('baTable', memberBaTable)

// mount() 内使用 useRoute()，须在组件生命周期中调用；async open() 经 await 后会丢失 Router 注入
onMounted(() => {
    memberBaTable.mount()
})

const onClosed = () => {
    currentVipId.value = 0
    vipTitle.value = ''
    memberBaTable.table.data = []
    memberBaTable.table.total = 0
}

const open = async (row: any) => {
    currentVipId.value = Number(row.id) || 0
    vipTitle.value = (row.name as string) || ''
    visible.value = true
    // 等弹窗与 Table 挂载完成后再绑定 ref、mount、拉数（单次 nextTick 时子组件可能尚未创建）
    await nextTick()
    await nextTick()
    memberBaTable.table.ref = tableRef.value
    await memberBaTable.getData()
}

defineExpose({ open })
</script>

<style scoped lang="scss">
.vip-member-list-wrap {
    min-height: 200px;
}
</style>
