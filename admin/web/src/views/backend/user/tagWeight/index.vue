<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: '' })"
        />

        <!-- 表格 -->
        <Table />

        <!-- 调整权重对话框 -->
        <el-dialog v-model="adjustDialogVisible" title="调整权重" width="400px">
            <el-form :model="adjustForm" label-width="100px">
                <el-form-item label="用户ID">
                    <el-input v-model="adjustForm.user_id" disabled />
                </el-form-item>
                <el-form-item label="标签">
                    <el-input v-model="adjustForm.tag_name" disabled />
                </el-form-item>
                <el-form-item label="新权重">
                    <el-input-number v-model="adjustForm.weight" :min="0" :precision="2" style="width: 100%" />
                </el-form-item>
            </el-form>
            <template #footer>
                <el-button @click="adjustDialogVisible = false">取消</el-button>
                <el-button type="primary" @click="doAdjustWeight" :loading="adjustLoading">确定</el-button>
            </template>
        </el-dialog>
    </div>
</template>

<script setup lang="ts">
import { provide, ref } from 'vue'
import baTableClass from '/@/utils/baTable'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import { defaultOptButtons } from '/@/components/table'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { url, adjustWeight, resetTag, getUserTags } from '/@/api/backend/user/tagWeight'
import { ElMessage, ElMessageBox } from 'element-plus'

defineOptions({
    name: 'user/tagWeight',
})

const { t } = useI18n()

const adjustDialogVisible = ref(false)
const adjustLoading = ref(false)
const adjustForm = ref({
    user_id: 0,
    tag_id: 0,
    tag_name: '',
    weight: 0,
})

const optButtons = defaultOptButtons([])
optButtons.push(
    {
        render: 'tipButton',
        name: 'adjustWeight',
        title: t('user.tagWeight.Adjust weight'),
        text: '',
        type: 'primary',
        icon: 'el-icon-Edit',
        class: 'table-row-adjust',
        disabledTip: false,
        click: (row: anyObj) => {
            adjustForm.value = {
                user_id: row.user_id,
                tag_id: row.tag_id,
                tag_name: row.tag?.name || '',
                weight: parseFloat(row.total_weight) || 0,
            }
            adjustDialogVisible.value = true
        },
    },
    {
        render: 'tipButton',
        name: 'resetTag',
        title: t('user.tagWeight.Reset tag'),
        text: '',
        type: 'danger',
        icon: 'el-icon-Delete',
        class: 'table-row-reset',
        disabledTip: false,
        click: (row: anyObj) => {
            ElMessageBox.confirm('确定要重置该标签吗？', '提示', {
                type: 'warning',
            }).then(() => {
                resetTag(row.user_id, row.tag_id).then(() => {
                    ElMessage.success('重置成功')
                    baTable.getData()
                })
            })
        },
    },
    {
        render: 'tipButton',
        name: 'getUserTags',
        title: t('user.tagWeight.Get user tags'),
        text: '',
        type: 'info',
        icon: 'el-icon-View',
        class: 'table-row-get-user-tags',
        disabledTip: false,
        click: (row: anyObj) => {
            getUserTags(row.user_id).then((res) => {
                ElMessageBox.alert(
                    `<div style="line-height: 2;">
                        <p>用户ID: ${row.user_id}</p>
                        <p>标签数量: ${res.data.length}</p>
                        <pre style="max-height: 300px; overflow-y: auto;">${JSON.stringify(res.data, null, 2)}</pre>
                    </div>`,
                    '用户标签列表',
                    {
                        type: 'info',
                        dangerouslyUseHTMLString: true,
                    }
                )
            })
        },
    }
)

const doAdjustWeight = () => {
    adjustLoading.value = true
    adjustWeight(adjustForm.value.user_id, adjustForm.value.tag_id, adjustForm.value.weight)
        .then(() => {
            ElMessage.success('调整成功')
            adjustDialogVisible.value = false
            baTable.getData()
        })
        .finally(() => {
            adjustLoading.value = false
        })
}

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('user.tagWeight.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('user.tagWeight.Id'), width: 70 },
            {
                label: t('user.tagWeight.user_id'),
                prop: 'user.nickname',
                align: 'center',
                operator: 'LIKE',
                operatorPlaceholder: '模糊查询',
            },
            {
                label: t('user.tagWeight.tag_id'),
                prop: 'tag.name',
                align: 'center',
                operator: '=',
                operatorPlaceholder: t('user.tagWeight.tag_id'),
            },
            { label: t('user.tagWeight.weight'), prop: 'total_weight', align: 'center', operator: '=', operatorPlaceholder: t('user.tagWeight.weight'), sortable: 'custom', width: 120 },
            {
                label: t('user.tagWeight.last_behavior_time'),
                prop: 'last_trigger_time',
                align: 'center',
                render: 'datetime',
                sortable: 'custom',
                operator: 'RANGE',
                width: 160,
            },
            { label: t('user.tagWeight.trigger_count'), prop: 'trigger_count', align: 'center', operator: '=', operatorPlaceholder: t('user.tagWeight.trigger_count'), width: 100 },
            { label: t('user.tagWeight.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('user.tagWeight.Operate'),
                align: 'center',
                width: '250',
                render: 'buttons',
                buttons: optButtons,
                operator: false,
            },
        ],
        dblClickNotEditColumn: [undefined],
    }
)

baTable.mount()
baTable.getData()

provide('baTable', baTable)
</script>

<style scoped lang="scss"></style>
