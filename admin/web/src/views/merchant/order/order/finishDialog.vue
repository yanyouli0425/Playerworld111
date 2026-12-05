<template>
    <el-dialog v-model="state.dialogVisible" title="结束并分成(玩法专区)" :close-on-click-modal="false" :destroy-on-close="true" width="60%">
        <el-form :model="state.form" label-width="100px" class="finish-zone-form">
            <div class="tips">
                请确认参与陪玩及分成比例，总和不能超过100%；未分配给陪玩的部分自动进入俱乐部账户（比例可全部为0，即俱乐部全拿、线下结算陪玩）
                <span v-if="state.preFilledCount > 0" class="prefilled-hint">已自动预填 {{ state.preFilledCount }} 名扣单陪玩</span>
            </div>
            <div class="participant-list">
                <div v-for="(p, idx) in state.form.participants" :key="idx" class="participant-row">
                    <div class="form-fields">
                        <FormItem
                            :label="'陪玩成员'"
                            type="remoteSelect"
                            v-model="p.accompany_user_id"
                            :input-attr="{
                                pk: 'user_id',
                                field: 'user.nickname',
                                remoteUrl: '/merchant/clubMember.Member/index',
                                labelFormatter: (opt: any) => (opt.user ? (opt.user.nickname || '') + (opt.user.mobile ? '（' + opt.user.mobile + '）' : '') : ''),
                                params: { limit: 10 },
                                pagination: true,
                                placeholder: '输入昵称/手机号搜索已入驻陪玩',
                            }"
                        />
                        <el-form-item label="分成比例(%)">
                            <el-input 
                                v-model="p.ratio" 
                                type="number" 
                                :min="0" 
                                :max="100" 
                                placeholder="请输入比例" 
                                style="width: 100%"
                                @input="onRatioInput(p)"
                            >
                                <template #append>%</template>
                            </el-input>
                        </el-form-item>
                    </div>
                    <el-button class="remove-btn" type="danger" circle plain @click="remove(idx)">
                        <i class="fa fa-trash"></i>
                    </el-button>
                </div>
            </div>
            
            <div class="footer-actions">
                <div>
                    <el-button type="primary" plain @click="add">
                        <i class="fa fa-plus" style="margin-right: 5px;"></i> 添加陪玩成员
                    </el-button>
                    <el-button type="success" plain @click="oneClickEvenSplit" :disabled="!(state.form.participants && state.form.participants.length > 0)">
                        <i class="fa fa-balance-scale" style="margin-right: 5px;"></i> 一键均分
                    </el-button>
                </div>
                <div class="sum" :class="sumRatioClass">
                    当前合计：{{ sumRatio.toFixed(2) }}%
                </div>
            </div>
        </el-form>
        <template #footer>
            <el-button @click="state.dialogVisible = false">取消</el-button>
            <el-button type="primary" :disabled="!isSumValid" @click="submit">提交</el-button>
        </template>
    </el-dialog>
</template>

<script setup lang="ts">
import { computed, reactive } from 'vue'
import createAxios from '/@/utils/axios'
import { finishZoneWithParticipantsUrl, getSelectedAccompaniesForOrderUrl } from '/@/api/merchant/order/order'
import { ElMessage } from 'element-plus'
import FormItem from '/@/components/formItem/index.vue'

const emit = defineEmits(['success'])

const state = reactive({
    dialogVisible: false,
    preFilledCount: 0,
    form: {
        order_id: 0,
        participants: [] as any[],
    },
})

const sumRatio = computed(() => {
    return (state.form.participants || []).reduce((acc: number, cur: any) => acc + Number(cur.ratio || 0), 0)
})

// 软校验：总和 0~100 均可(+0.011 浮点漂移容忍)，未分配部分结算时自动归俱乐部账户
const isSumValid = computed(() => sumRatio.value >= 0 && sumRatio.value <= 100.011)

const sumRatioClass = computed(() => ({
    'text-success': isSumValid.value,
    'text-danger': !isSumValid.value,
}))

const add = () => {
    state.form.participants = state.form.participants || []
    state.form.participants.push({ accompany_user_id: '', ratio: '' })
}
const remove = (idx: number) => {
    state.form.participants.splice(idx, 1)
}

const onRatioInput = (p: any) => {
    if (p.ratio > 100) p.ratio = 100
    if (p.ratio < 0) p.ratio = 0
}

// 一键均分：N 名陪玩按 floor(10000/N)/100 计算，最后一位吃 0.01% 凑齐 100
// 后端结算时俱乐部抽佣会自动吸收任何尾差，确保 sum(陪玩)+platform+俱乐部 = pay_amount
const oneClickEvenSplit = () => {
    const list = state.form.participants || []
    const n = list.length
    if (n <= 0) {
        ElMessage.warning('请先添加陪玩成员')
        return
    }
    const base = Math.floor(10000 / n) / 100 // 例如 N=3 → 33.33
    let used = 0
    for (let i = 0; i < n - 1; i++) {
        list[i].ratio = base
        used = Math.round((used + base) * 100) / 100
    }
    list[n - 1].ratio = Math.round((100 - used) * 100) / 100
}

const submit = async () => {
    const participants = state.form.participants || []
    if (participants.length === 0) {
        ElMessage.error('请添加陪玩成员')
        return
    }

    const userIds = new Set()
    for (const p of participants) {
        if (!p.accompany_user_id) {
            ElMessage.error('请选择陪玩成员')
            return
        }
        if (userIds.has(p.accompany_user_id)) {
            ElMessage.error('每个陪玩成员只可选择一位，不可重复添加')
            return
        }
        userIds.add(p.accompany_user_id)

        if (Number(p.ratio) < 0 || Number(p.ratio) > 100) {
            ElMessage.error('单个陪玩分成比例必须在0~100之间')
            return
        }
    }

    if (!isSumValid.value) {
        ElMessage.error('分成比例总和不能超过100%')
        return
    }

    const payload = {
        order_id: state.form.order_id,
        participants: participants.map((p: any) => ({
            accompany_user_id: Number(p.accompany_user_id),
            ratio: Number(p.ratio),
        })),
    }
    await createAxios({ url: finishZoneWithParticipantsUrl, method: 'post', data: payload })
    state.dialogVisible = false
    ElMessage.success('操作成功')
    emit('success')
}

// 拉取该订单的扣单选中陪玩，自动预填到分账列表
const loadSelectedAccompanies = async (orderId: number): Promise<any[]> => {
    try {
        const res = await createAxios({
            url: getSelectedAccompaniesForOrderUrl,
            method: 'get',
            params: { order_id: orderId },
        })
        const list = (res?.data?.list || []) as any[]
        return list
    } catch (e) {
        return []
    }
}

const open = async (orderId: number) => {
    state.form.order_id = orderId
    state.form.participants = []
    state.preFilledCount = 0
    state.dialogVisible = true

    const selected = await loadSelectedAccompanies(orderId)
    if (selected.length > 0) {
        // 扣单生单时已勾选 N 名陪玩，预填 + 给一个默认均分
        state.form.participants = selected.map((s: any) => ({
            accompany_user_id: s.user_id,
            ratio: '',
        }))
        state.preFilledCount = selected.length
        // 默认按均分赋值，商家可二次调整
        oneClickEvenSplit()
    } else {
        // 兜底：手动加 1 行（极少出现，因为玩法订单必走扣单）
        add()
    }
}

defineExpose({ open })
</script>

<style scoped lang="scss">
.tips {
    margin-bottom: 15px;
    color: #909399;
    font-size: 13px;
    line-height: 1.6;
}

.prefilled-hint {
    display: inline-block;
    margin-left: 8px;
    padding: 2px 8px;
    border-radius: 4px;
    background-color: var(--el-color-success-light-9);
    color: var(--el-color-success);
    font-size: 12px;
}

.participant-list {
    max-height: 50vh;
    overflow-y: auto;
    padding-right: 5px;
}

.participant-row {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    background-color: #f8f9fa;
    padding: 20px 15px;
    border-radius: 6px;
    border: 1px solid #ebeef5;
    margin-bottom: 15px;
    transition: all 0.3s;

    &:hover {
        box-shadow: 0 2px 12px 0 rgba(0, 0, 0, 0.05);
    }
    
    .form-fields {
        flex: 1;
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        align-items: flex-start;
        
        :deep(.el-form-item) {
            margin-bottom: 0;
            margin-right: 0;
        }

        // 陪玩选择框容器
        :deep(.ba-input-item-remoteSelect) {
            flex: 2; // 占比大一些
            min-width: 300px;
        }
        
        // 比例输入框容器
        :deep(.el-form-item:not(.ba-input-item-remoteSelect)) {
            flex: 1;
            min-width: 200px;
        }
    }

    .remove-btn {
        margin-top: 2px;
        flex-shrink: 0;
    }
}

.footer-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 20px;
    padding-top: 15px;
    border-top: 1px dashed #ebeef5;
}

.sum {
    font-size: 14px;
    font-weight: 600;
    
    &.text-success {
        color: var(--el-color-success);
    }
    &.text-danger {
        color: var(--el-color-danger);
    }
}

/* 调整 append 样式 */
:deep(.el-input-group__append) {
    padding: 0 10px;
}
</style>
