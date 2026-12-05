<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('order.accompany.Quick search placeholder')"
        >
            <el-button v-if="baTable.auth('export')" class="table-header-operate" style="margin-left: 12px;" type="warning" @click="onExport">
                <Icon name="fa fa-download" />
                <span class="table-header-operate-text">导出</span>
            </el-button>
        </TableHeader>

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
import { defaultOptButtons } from '/@/components/table'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { url, exportUrl } from '/@/api/backend/order/accompany'
import createAxios from '/@/utils/axios'
import { ElMessage, ElNotification } from 'element-plus'

defineOptions({
    name: 'order/accompany',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = defaultOptButtons(['edit', 'delete'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { type: 'expand', align: 'center', operator: false, width: 50 },
            { label: t('order.accompany.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('order.accompany.Id'), width: 70 },
            {
                label: t('order.accompany.order_type'),
                prop: 'order_type',
                align: 'center',
                render: 'tag',
                custom: { accompany: 'primary', game_zone: 'success' },
                replaceValue: {
                    accompany: t('order.accompany.Accompany Order'),
                    game_zone: t('order.accompany.Game Zone Order'),
                },
                operator: '=',
                operatorPlaceholder: t('order.accompany.order_type'),
                width: 120,
            },
            { label: t('order.accompany.order_no'), prop: 'order_no', align: 'center', operator: 'LIKE', operatorPlaceholder: t('order.accompany.Fuzzy query'), width: 150 },
            {
                label: t('order.accompany.is_multi_accompany'),
                prop: 'is_multi_accompany',
                align: 'center',
                render: 'tag',
                custom: { 0: 'info', 1: 'success' },
                replaceValue: {
                    0: t('order.accompany.Is Multi No'),
                    1: t('order.accompany.Is Multi Yes'),
                },
                operator: '=',
                operatorPlaceholder: t('order.accompany.is_multi_accompany'),
                width: 90,
            },
            { label: t('order.accompany.User nickname'), prop: 'user.nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('order.accompany.Fuzzy query'), width: 120 },
            { label: t('order.accompany.Accompany nickname'), prop: 'accompanyUser.nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('order.accompany.Fuzzy query'), width: 120 },
            { label: t('order.accompany.Game Zone Title'), prop: 'gameZone.title', align: 'center', operator: 'LIKE', operatorPlaceholder: t('order.accompany.Fuzzy query'), width: 150 },
            { label: t('order.accompany.Game name'), prop: 'game.name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('order.accompany.Fuzzy query'), width: 120 },
            { label: t('order.accompany.unit_price'), prop: 'unit_price', align: 'center', operator: '=', operatorPlaceholder: t('order.accompany.unit_price'), width: 100 },
            {
                label: t('order.accompany.price_unit'),
                prop: 'price_unit',
                align: 'center',
                render: 'tag',
                custom: { hour: 'primary', round: 'success' },
                replaceValue: { hour: t('order.accompany.Hour'), round: t('order.accompany.Round') },
            },
            { label: t('order.accompany.duration'), prop: 'duration', align: 'center', operator: '=', operatorPlaceholder: t('order.accompany.duration'), width: 100 },
            {
                label: t('order.accompany.gender_requirement'),
                prop: 'gender_requirement',
                align: 'center',
                render: 'tag',
                custom: { none: 'info', male: 'primary', female: 'danger' },
                replaceValue: {
                    none: t('order.accompany.Gender None'),
                    male: t('order.accompany.Gender Male'),
                    female: t('order.accompany.Gender Female'),
                },
                operator: '=',
                operatorPlaceholder: t('order.accompany.gender_requirement'),
                width: 100,
            },
            { label: t('order.accompany.total_amount'), prop: 'total_amount', align: 'center', operator: '=', operatorPlaceholder: t('order.accompany.total_amount'), width: 120 },
            { label: t('order.accompany.coupon_amount'), prop: 'coupon_amount', align: 'center', operator: '=', operatorPlaceholder: t('order.accompany.coupon_amount'), width: 120 },
            { label: t('order.accompany.pay_amount'), prop: 'pay_amount', align: 'center', operator: '=', operatorPlaceholder: t('order.accompany.pay_amount'), width: 120 },
            {
                label: t('order.accompany.pay_type'),
                prop: 'pay_type',
                align: 'center',
                render: 'tag',
                custom: { wechat: 'success', alipay: 'primary', balance: 'info' },
                replaceValue: {
                    wechat: t('order.accompany.Wechat'),
                    alipay: t('order.accompany.Alipay'),
                    balance: t('order.accompany.Balance'),
                },
            },
            {
                label: t('order.accompany.pay_status'),
                prop: 'pay_status',
                align: 'center',
                render: 'tag',
                custom: { unpaid: 'info', paid: 'success', cancelled: 'warning', refunded: 'danger' },
                replaceValue: {
                    unpaid: t('order.accompany.Unpaid'),
                    paid: t('order.accompany.Paid'),
                    cancelled: t('order.accompany.Cancelled'),
                    refunded: t('order.accompany.Refunded'),
                },
            },
            {
                label: t('order.accompany.order_status'),
                prop: 'order_status',
                align: 'center',
                render: 'tag',
                custom: { pending: 'info', accepted: 'primary', playing: 'warning', waiting_confirmation: 'warning', completed: 'success', cancelled: 'warning', refunded: 'danger' },
                replaceValue: {
                    pending: t('order.accompany.Pending'),
                    accepted: t('order.accompany.Accepted'),
                    playing: t('order.accompany.Playing'),
                    waiting_confirmation: t('order.accompany.Waiting Confirmation'),
                    completed: t('order.accompany.Completed'),
                    cancelled: t('order.accompany.Cancelled'),
                    refunded: t('order.accompany.Refunded'),
                },
            },
            { label: t('order.accompany.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('order.accompany.Operate'),
                align: 'center',
                width: '150',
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

const onExport = () => {
    let data = {
        ...baTable.table.filter,
        search: baTable.table.filter!.search ? baTable.table.filter!.search : [],
    }
    createAxios({
        url: exportUrl,
        method: 'get',
        params: data,
    }).then((res) => {
        if (res.code == 1 && res.data && res.data.task_id) {
            ElNotification({
                title: '导出任务已创建',
                message: '正在处理中，请稍候...',
                type: 'info',
                duration: 3000,
            })
            checkExportStatus(res.data.task_id)
        } else {
            ElMessage.success(res.msg || '操作成功')
        }
    })
}

const checkExportStatus = (taskId: number) => {
    setTimeout(() => {
        createAxios({
            url: '/admin/routine.export/check',
            method: 'get',
            params: { id: taskId },
        }).then((res) => {
            if (res.code == 1) {
                if (res.data.status == 2) { // 完成
                    ElNotification({
                        title: '导出完成',
                        message: '文件已生成，正在下载...',
                        type: 'success',
                        duration: 3000,
                    })
                    window.open(res.data.url, '_blank')
                } else {
                    // 继续轮询
                    checkExportStatus(taskId)
                }
            } else {
                ElNotification({
                    title: '导出失败',
                    message: res.msg,
                    type: 'error',
                })
            }
        }).catch(() => {
            // 忽略网络错误，继续重试
            checkExportStatus(taskId)
        })
    }, 2000)
}
</script>

<style scoped lang="scss"></style>
