<template>
    <el-dialog
        v-model="visible"
        :title="'参与人员 - ' + activityTitle"
        width="1000px"
        :close-on-click-modal="false"
        @closed="onClosed"
    >
        <div class="registration-list">
            <el-table :data="list" v-loading="loading" border stripe style="width: 100%">
                <el-table-column label="ID" prop="id" width="70" align="center" />
                <el-table-column label="用户昵称" align="center" min-width="100">
                    <template #default="scope">
                        {{ scope.row.user?.nickname || '-' }}
                    </template>
                </el-table-column>
                <el-table-column label="报名姓名" prop="name" align="center" min-width="90" />
                <el-table-column label="手机号" prop="mobile" align="center" min-width="110" />
                <el-table-column label="是否中奖" align="center" width="90">
                    <template #default="scope">
                        <el-tag :type="scope.row.is_winner == 1 ? 'success' : 'info'" size="small">
                            {{ scope.row.is_winner == 1 ? '已中奖' : '未中奖' }}
                        </el-tag>
                    </template>
                </el-table-column>
                <el-table-column label="奖励名称" align="center" min-width="100">
                    <template #default="scope">
                        {{ scope.row.reward_name || '-' }}
                    </template>
                </el-table-column>
                <el-table-column label="发放状态" align="center" width="90">
                    <template #default="scope">
                        <el-tag v-if="scope.row.is_winner == 1" :type="getGrantStatusType(scope.row.grant_status)" size="small">
                            {{ getGrantStatusText(scope.row.grant_status) }}
                        </el-tag>
                        <span v-else>-</span>
                    </template>
                </el-table-column>
                <el-table-column label="报名时间" align="center" width="150">
                    <template #default="scope">
                        {{ formatTime(scope.row.create_time) }}
                    </template>
                </el-table-column>
                <el-table-column label="操作" align="center" width="100" fixed="right">
                    <template #default="scope">
                        <el-button
                            v-if="scope.row.is_winner == 1 && scope.row.grant_status == 'pending'"
                            type="success"
                            size="small"
                            @click="handleGrantReward(scope.row)"
                        >
                            发放
                        </el-button>
                        <span v-else>-</span>
                    </template>
                </el-table-column>
            </el-table>

            <div class="pagination-wrap" v-if="total > 0">
                <el-pagination
                    v-model:current-page="page"
                    v-model:page-size="pageSize"
                    :total="total"
                    :page-sizes="[10, 20, 50, 100]"
                    layout="total, sizes, prev, pager, next, jumper"
                    @size-change="getData"
                    @current-change="getData"
                />
            </div>

            <el-empty v-if="!loading && list.length === 0" description="暂无报名人员" />
        </div>

        <template #footer>
            <el-button @click="visible = false">关闭</el-button>
        </template>
    </el-dialog>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { getRegistrationList, grantSingleReward } from '/@/api/backend/activity/activity'
import { timeFormat } from '/@/utils/common'
import { ElMessageBox, ElMessage } from 'element-plus'

const visible = ref(false)
const loading = ref(false)
const activityId = ref(0)
const activityTitle = ref('')
const list = ref<any[]>([])
const total = ref(0)
const page = ref(1)
const pageSize = ref(10)

const open = (row: any) => {
    activityId.value = row.id
    activityTitle.value = row.title
    page.value = 1
    visible.value = true
    getData()
}

const getData = async () => {
    loading.value = true
    try {
        const res = await getRegistrationList(activityId.value, page.value, pageSize.value)
        list.value = res.data.list || []
        total.value = res.data.total || 0
    } finally {
        loading.value = false
    }
}

const onClosed = () => {
    list.value = []
    total.value = 0
}

const formatTime = (timestamp: number) => {
    if (!timestamp) return '-'
    return timeFormat(timestamp * 1000, 'yyyy-mm-dd hh:MM:ss')
}

const getGrantStatusType = (status: string): 'info' | 'success' | 'warning' | 'danger' => {
    const map: Record<string, 'info' | 'success' | 'warning' | 'danger'> = {
        pending: 'warning',
        success: 'success',
        failed: 'danger',
    }
    return map[status] || 'info'
}

const getGrantStatusText = (status: string) => {
    const map: Record<string, string> = {
        pending: '待发放',
        success: '已发放',
        failed: '发放失败',
    }
    return map[status] || status
}

const handleGrantReward = (row: any) => {
    ElMessageBox.confirm('确定要发放该用户的奖励吗？', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning',
    }).then(() => {
        grantSingleReward(row.id).then(() => {
            ElMessage.success('发放成功')
            getData()
        }).catch(() => {})
    }).catch(() => {})
}

defineExpose({ open })
</script>

<style scoped lang="scss">
.registration-list {
    min-height: 200px;
}
.pagination-wrap {
    margin-top: 15px;
    display: flex;
    justify-content: flex-end;
}
</style>
