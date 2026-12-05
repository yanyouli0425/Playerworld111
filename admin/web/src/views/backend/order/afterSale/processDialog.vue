<template>
    <el-dialog
        class="ba-operate-dialog after-sale-process-dialog"
        :close-on-click-modal="false"
        :destroy-on-close="true"
        :model-value="baTable.form.operate === 'process'"
        @close="baTable.toggleForm('')"
        :width="isGameZoneOrder ? '60%' : '56%'"
    >
        <template #header>
            <div class="title" v-drag="['.ba-operate-dialog', '.el-dialog__header']" v-zoom="'.ba-operate-dialog'">
                {{ dialogTitle }}
            </div>
        </template>
        <el-scrollbar v-loading="baTable.form.loading" class="ba-table-form-scrollbar">
            <div
                class="ba-operate-form"
                :style="config.layout.shrink ? '' : 'width: calc(100% - ' + baTable.form.labelWidth! / 2 + 'px)'"
            >
                <el-form
                    ref="formRef"
                    :model="baTable.form.items"
                    :label-position="config.layout.shrink ? 'top' : 'right'"
                    :label-width="baTable.form.labelWidth + 'px'"
                    :rules="rules"
                    v-if="!baTable.form.loading"
                >
                    <el-form-item prop="refund_amount" :label="t('order.afterSale.refund_amount')">
                        <el-input-number
                            v-model="baTable.form.items!.refund_amount"
                            :min="0"
                            :max="payAmountNum"
                            :precision="2"
                            :placeholder="t('order.afterSale.refund_amount')"
                            style="width: 100%"
                            @change="onRefundAmountChange"
                        />
                        <div class="form-tip" v-if="payAmountNum != null">{{ t('order.afterSale.Refund and service deduct tip', { payAmount: payAmountNum }) }}</div>
                    </el-form-item>
                    <el-form-item prop="service_deduct_amount" :label="t('order.afterSale.service_deduct_amount')">
                        <el-input-number
                            v-model="baTable.form.items!.service_deduct_amount"
                            :min="0"
                            :max="payAmountNum"
                            :precision="2"
                            :placeholder="t('order.afterSale.service_deduct_amount')"
                            style="width: 100%"
                            @change="onServiceDeductAmountChange"
                        />
                    </el-form-item>

                    <div
                        v-if="isGameZoneOrder"
                        class="game-zone-split-body finish-zone-form"
                        :class="{ 'is-label-top': config.layout.shrink }"
                        :style="gameZoneSplitBodyStyle"
                    >
                        <template v-if="showGameZoneSplitForm">
                        <div class="tips">{{ t('order.afterSale.Game zone split intro') }}</div>
                        <div class="participant-list" :key="'m-' + merchantIdNum">
                            <div v-for="(p, idx) in baTable.form.items!.participants" :key="idx" class="participant-row">
                                <div class="form-fields">
                                    <FormItem
                                        :label="t('order.afterSale.Participant')"
                                        type="remoteSelect"
                                        v-model="p.accompany_user_id"
                                        :input-attr="participantRemoteAttr"
                                    />
                                    <el-form-item :label="t('order.afterSale.Ratio percent')">
                                        <el-input
                                            v-model="p.ratio"
                                            type="number"
                                            :min="0"
                                            :max="100"
                                            :placeholder="t('order.afterSale.Ratio input placeholder')"
                                            style="width: 100%"
                                            @input="onRatioInput(p)"
                                        >
                                            <template #append>%</template>
                                        </el-input>
                                    </el-form-item>
                                </div>
                                <el-button class="remove-btn" type="danger" circle plain @click="removeParticipant(idx)">
                                    <Icon name="fa fa-trash" />
                                </el-button>
                            </div>
                        </div>
                        <div class="footer-actions">
                            <div class="footer-actions-left">
                                <el-button type="primary" plain class="footer-actions-btn" @click="addParticipant">
                                    <Icon name="fa fa-plus" style="margin-right: 5px" />
                                    {{ t('order.afterSale.Add participant') }}
                                </el-button>
                                <el-button
                                    type="success"
                                    plain
                                    class="footer-actions-btn"
                                    :disabled="!(baTable.form.items?.participants && baTable.form.items.participants.length > 0)"
                                    @click="oneClickEvenSplit"
                                >
                                    <Icon name="fa fa-balance-scale" style="margin-right: 5px" />
                                    {{ t('order.afterSale.Even split') }}
                                </el-button>
                            </div>
                            <div class="sum" :class="sumRatioClass">
                                {{ t('order.afterSale.Current ratio sum') }}：{{ sumRatio.toFixed(2) }}%
                            </div>
                        </div>
                        </template>
                        <div v-else class="game-zone-alert-wrap">
                            <el-alert type="info" :closable="false" show-icon class="game-zone-alert">
                                {{ t('order.afterSale.Game zone full refund no split tip') }}
                            </el-alert>
                        </div>
                    </div>

                    <el-form-item prop="process_remark" :label="t('order.afterSale.process_remark')">
                        <el-input
                            v-model="baTable.form.items!.process_remark"
                            type="textarea"
                            :rows="4"
                            :placeholder="t('order.afterSale.Please input field', { field: t('order.afterSale.process_remark') })"
                        ></el-input>
                    </el-form-item>
                </el-form>
            </div>
        </el-scrollbar>
        <template #footer>
            <div>
                <el-button @click="baTable.toggleForm('')">{{ t('Cancel') }}</el-button>
                <el-button
                    v-blur
                    :loading="baTable.form.submitLoading"
                    @click="onSubmit"
                    type="primary"
                    :disabled="showGameZoneSplitForm && !isSumValid"
                >
                    {{ t('Confirm') }}
                </el-button>
            </div>
        </template>
    </el-dialog>
</template>

<script setup lang="ts">
import { computed, inject, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import createAxios from '/@/utils/axios'
import type baTableClass from '/@/utils/baTable'
import type { FormItemRule } from 'element-plus'
import { buildValidatorData } from '/@/utils/validate'
import { useConfig } from '/@/stores/config'
import FormItem from '/@/components/formItem/index.vue'
import Icon from '/@/components/icon/index.vue'

defineOptions({
    name: 'order/afterSale/processDialog',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()
const syncingRef = ref(false)

const payAmountNum = computed(() => {
    const v = baTable.form.items?.pay_amount
    if (v == null || v === '') return undefined
    const n = Number(v)
    return Number.isFinite(n) ? n : undefined
})

const orderTypeStr = computed(() => {
    const items = baTable.form.items as Record<string, unknown> | undefined
    return (items?.order_type ?? (items as any)?.order?.order_type ?? '') as string
})

const isGameZoneOrder = computed(() => orderTypeStr.value === 'game_zone')

/** 服务扣除>0 时须填写陪玩分成（与 OrderService::processAfterSale 一致） */
const showGameZoneSplitForm = computed(() => isGameZoneOrder.value && Number(baTable.form.items?.service_deduct_amount ?? 0) > 0)

const dialogTitle = computed(() =>
    isGameZoneOrder.value ? t('order.afterSale.Zone process title') : t('order.afterSale.Process')
)

const merchantIdNum = computed(() => {
    const items = baTable.form.items as Record<string, unknown> | undefined
    return Number(items?.merchant_id ?? (items as any)?.order?.merchant_id ?? 0)
})

/** 与结束并分成一致：有俱乐部时只选该俱乐部入驻陪玩；无 merchant_id 时退化为全站用户（极少场景） */
const participantRemoteAttr = computed(() => {
    const mid = merchantIdNum.value
    if (mid > 0) {
        return {
            pk: 'user_id',
            field: 'user.nickname',
            remoteUrl: '/admin/accompany.ClubMember/index',
            params: { limit: 10, merchant_id: mid },
            pagination: true,
            placeholder: t('order.afterSale.Participant placeholder'),
            labelFormatter: (opt: any) =>
                opt.user ? (opt.user.nickname || '') + (opt.user.mobile ? '（' + opt.user.mobile + '）' : '') : '',
        }
    }
    return {
        pk: 'id',
        field: 'nickname',
        remoteUrl: '/admin/user.User/index',
        params: { limit: 10 },
        pagination: true,
        placeholder: t('order.afterSale.Participant placeholder'),
    }
})

const sumRatio = computed(() => {
    const list = baTable.form.items?.participants || []
    return list.reduce((acc: number, cur: any) => acc + Number(cur.ratio || 0), 0)
})

/** 软校验:总和 0~100 均可(+0.011 浮点漂移容忍),未分配部分结算时自动归俱乐部账户 */
const isSumValid = computed(() => sumRatio.value >= 0 && sumRatio.value <= 100.011)

const sumRatioClass = computed(() => ({
    'text-success': isSumValid.value,
    'text-danger': !isSumValid.value,
}))

/** 与外层 el-form label-width 对齐：说明文案、添加按钮与主表单项内容区左缘一致 */
const gameZoneSplitBodyStyle = computed(() => {
    if (config.layout.shrink) return {}
    const w = Number(baTable.form.labelWidth)
    return { '--process-form-label-width': `${Number.isFinite(w) && w > 0 ? w : 160}px` }
})

function addParticipant() {
    if (!baTable.form.items!.participants) {
        baTable.form.items!.participants = []
    }
    baTable.form.items!.participants.push({ accompany_user_id: '', ratio: '' })
}

function removeParticipant(idx: number) {
    baTable.form.items!.participants?.splice(idx, 1)
}

function onRatioInput(p: any) {
    if (Number(p.ratio) > 100) p.ratio = 100
    if (Number(p.ratio) < 0) p.ratio = 0
}

/** 一键均分：N 名陪玩按 floor(10000/N)/100 计算，最后一位补齐 100% */
function oneClickEvenSplit() {
    const list = baTable.form.items?.participants || []
    const n = list.length
    if (n <= 0) {
        ElMessage.warning(t('order.afterSale.Please add participant first'))
        return
    }
    const base = Math.floor(10000 / n) / 100
    let used = 0
    for (let i = 0; i < n - 1; i++) {
        list[i].ratio = base
        used = Math.round((used + base) * 100) / 100
    }
    list[n - 1].ratio = Math.round((100 - used) * 100) / 100
}

// 缓存最近一次成功 load 的 orderId，避免 watch 双触发(items.id 与 showGameZoneSplitForm 同帧变化)
// 导致同一接口在 axios 重复请求拦截器下被自动取消
let lastLoadedOrderId = 0

/** 拉取该订单的参与陪玩名单（accompany_order_participant），预填到分账列表 */
async function loadSelectedAccompaniesAndPrefill(orderId: number) {
    if (!orderId || orderId === lastLoadedOrderId) return
    lastLoadedOrderId = orderId
    try {
        const res = await createAxios({
            url: '/admin/withhold.WithholdOrder/getSelectedAccompaniesForOrder',
            method: 'get',
            params: { order_id: orderId },
        })
        const list = (res?.data?.list || []) as any[]
        if (!list.length) return
        const existing = (baTable.form.items?.participants || []) as any[]
        // 已有 participants（如商家 finish 已填）则保留，避免覆盖用户输入
        if (existing.length) return
        baTable.form.items!.participants = list.map((s: any) => ({
            accompany_user_id: s.user_id,
            ratio: Number(s.ratio) > 0 ? Number(s.ratio) : '',
        }))
        // ratio 全为 0(罕见:俱乐部 finishZoneWithParticipants 之前的售后) → 一键均分兜底
        // 有值则原样保留:后端 DistributionService 按 ratio 截分,俱乐部抽佣自动吸收 99.99 的 0.01 尾差
        const totalRatio = list.reduce((acc: number, cur: any) => acc + Number(cur.ratio || 0), 0)
        if (totalRatio <= 0) {
            oneClickEvenSplit()
        }
    } catch (e) {
        // 预填失败允许人工填写，并清空缓存以便后续重试
        lastLoadedOrderId = 0
    }
}

// 监听两类变化：
//   - items.id：弹窗打开 / 切换售后记录
//   - showGameZoneSplitForm：用户填入 service_deduct_amount > 0 时列表才显示，
//     此刻再预填可以避免列表出现却为空的体验
watch(
    [() => baTable.form.items?.id, () => showGameZoneSplitForm.value],
    ([afterSaleId, visible]) => {
        if (!isGameZoneOrder.value || !afterSaleId || !visible) return
        const items = baTable.form.items as Record<string, unknown> | undefined
        // 严格用 order_id（订单ID）；items.id 是售后单ID，绝不能 fallback 到它
        const orderId = Number(items?.order_id ?? 0)
        if (orderId > 0) loadSelectedAccompaniesAndPrefill(orderId)
    },
    { immediate: false }
)

function onRefundAmountChange(val: number | undefined) {
    if (syncingRef.value || payAmountNum.value == null) return
    syncingRef.value = true
    const pay = payAmountNum.value
    const refund = val != null ? Math.max(0, Math.min(pay, val)) : 0
    baTable.form.items!.service_deduct_amount = Math.round((pay - refund) * 100) / 100
    syncingRef.value = false
}

function onServiceDeductAmountChange(val: number | undefined) {
    if (syncingRef.value || payAmountNum.value == null) return
    syncingRef.value = true
    const pay = payAmountNum.value
    const service = val != null ? Math.max(0, Math.min(pay, val)) : 0
    baTable.form.items!.refund_amount = Math.round((pay - service) * 100) / 100
    syncingRef.value = false
}

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    process_remark: [buildValidatorData({ name: 'required', title: t('order.afterSale.process_remark') })],
})

const onSubmit = () => {
    formRef.value?.validate((valid: boolean) => {
        if (!valid) return
        if (showGameZoneSplitForm.value) {
            const list = baTable.form.items!.participants || []
            if (list.length === 0) {
                ElMessage.error(t('order.afterSale.Please select participant'))
                return
            }
            const uidSet = new Set<string | number>()
            for (const p of list) {
                if (!p.accompany_user_id) {
                    ElMessage.error(t('order.afterSale.Please select participant'))
                    return
                }
                const uid = p.accompany_user_id
                if (uidSet.has(uid)) {
                    ElMessage.error(t('order.afterSale.Participant duplicate'))
                    return
                }
                uidSet.add(uid)
                if (Number(p.ratio) < 0 || Number(p.ratio) > 100) {
                    ElMessage.error(t('order.afterSale.Ratio out of range'))
                    return
                }
            }
            if (!isSumValid.value) {
                ElMessage.error(t('order.afterSale.Ratio sum must 100'))
                return
            }
        }
        const ids = baTable.form.items!.ids || [baTable.form.items!.id]
        const idsStr = Array.isArray(ids) ? ids.join(',') : ids.toString()
        const payload: anyObj = { ids: idsStr, process_remark: baTable.form.items!.process_remark }
        if (baTable.form.items!.refund_amount != null) payload.refund_amount = baTable.form.items!.refund_amount
        if (baTable.form.items!.service_deduct_amount != null) payload.service_deduct_amount = baTable.form.items!.service_deduct_amount
        if (showGameZoneSplitForm.value && baTable.form.items!.participants) {
            payload.participants = baTable.form.items!.participants.map((p: any) => ({
                accompany_user_id: Number(p.accompany_user_id),
                ratio: Number(p.ratio),
            }))
        }
        baTable.api.postData('process', payload).then(() => {
            baTable.onTableHeaderAction('refresh', {})
            if (baTable.table.selection) {
                baTable.table.selection = []
            }
            baTable.toggleForm('')
        })
    })
}
</script>

<style scoped lang="scss">
.form-tip {
    font-size: 12px;
    color: var(--el-text-color-secondary);
    margin-top: 4px;
}
.tips {
    margin-bottom: 15px;
    color: #909399;
    font-size: 13px;
}
.game-zone-split-body {
    margin-top: 8px;
    padding-top: 18px;
    border-top: 1px dashed #ebeef5;
}
.game-zone-split-body .tips {
    margin-top: 0;
}
.game-zone-split-body:not(.is-label-top) .tips,
.game-zone-split-body:not(.is-label-top) .footer-actions,
.game-zone-split-body:not(.is-label-top) .game-zone-alert-wrap {
    padding-left: var(--process-form-label-width, 160px);
}
.game-zone-split-body.is-label-top .tips,
.game-zone-split-body.is-label-top .footer-actions {
    padding-left: 0;
}
.game-zone-alert {
    margin-bottom: 0;
}
.game-zone-alert-wrap {
    margin-bottom: 16px;
}
.participant-list {
    max-height: 50vh;
    overflow-y: auto;
    padding-right: 5px;
}
.participant-row {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    background-color: #f8f9fa;
    padding: 14px 0;
    border-radius: 6px;
    border: 1px solid #ebeef5;
    margin-bottom: 15px;
    transition: all 0.3s;

    &:hover {
        box-shadow: 0 2px 12px 0 rgba(0, 0, 0, 0.05);
    }

    .form-fields {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-wrap: nowrap;
        gap: 12px;
        align-items: flex-start;

        :deep(.el-form-item) {
            margin-bottom: 0;
            margin-right: 0;
        }

        /* 陪玩选择略窄，分成比例列更宽 */
        :deep(.ba-input-item-remoteSelect) {
            flex: 1 1 0;
            min-width: 0;
            max-width: 45%;
        }

        :deep(.el-form-item:not(.ba-input-item-remoteSelect)) {
            flex: 1 1 0;
            min-width: 260px;
            width: auto;
            max-width: none;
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
    gap: 28px;
    margin-top: 20px;
    padding-top: 15px;
    border-top: 1px dashed #ebeef5;
}

.footer-actions-left {
    display: flex;
    align-items: center;
    gap: 8px;
}

.footer-actions-btn {
    flex-shrink: 0;
}

.sum {
    flex-shrink: 0;
    font-size: 14px;
    font-weight: 600;

    &.text-success {
        color: var(--el-color-success);
    }
    &.text-danger {
        color: var(--el-color-danger);
    }
}

:deep(.el-input-group__append) {
    padding: 0 10px;
}
</style>
