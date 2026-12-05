<template>
    <el-dialog
        class="ba-operate-dialog after-sale-detail-dialog"
        :close-on-click-modal="false"
        :destroy-on-close="true"
        :model-value="baTable.form.operate === 'detail'"
        @close="baTable.toggleForm('')"
        width="760px"
    >
        <template #header>
            <div class="title" v-drag="['.ba-operate-dialog', '.el-dialog__header']" v-zoom="'.ba-operate-dialog'">
                {{ t('order.afterSale.Detail') }}
            </div>
        </template>
        <el-scrollbar class="ba-table-form-scrollbar" v-loading="detailLoading">
            <div class="detail-body" v-if="detailData">
                <el-descriptions :column="2" border>
                    <el-descriptions-item :label="t('order.afterSale.order_no')">{{ detailData.order?.order_no || '-' }}</el-descriptions-item>
                    <el-descriptions-item :label="t('order.afterSale.order_type')">{{ orderTypeText }}</el-descriptions-item>
                    <el-descriptions-item :label="t('order.afterSale.reason')">{{ detailData.reason || '-' }}</el-descriptions-item>
                    <el-descriptions-item :label="t('order.afterSale.status')">{{ statusText }}</el-descriptions-item>
                    <el-descriptions-item :label="t('order.afterSale.refund_amount')">{{ detailData.refund_amount ?? 0 }}</el-descriptions-item>
                    <el-descriptions-item :label="t('order.afterSale.service_deduct_amount')">{{ detailData.service_deduct_amount ?? 0 }}</el-descriptions-item>
                    <el-descriptions-item :span="2" :label="t('order.afterSale.description')">{{ detailData.description || '-' }}</el-descriptions-item>
                    <el-descriptions-item :span="2" :label="t('order.afterSale.process_remark')">{{ detailData.process_remark || '-' }}</el-descriptions-item>
                </el-descriptions>

                <div class="evidence-section">
                    <div class="section-title">{{ t('order.afterSale.Evidence images') }}</div>
                    <div class="image-list" v-if="evidenceImages.length">
                        <el-image
                            v-for="(item, idx) in evidenceImages"
                            :key="'evidence-' + idx"
                            :src="item"
                            fit="cover"
                            :preview-src-list="evidenceImages"
                            preview-teleported
                            hide-on-click-modal
                            class="image-item"
                        />
                    </div>
                    <el-empty v-else :description="t('order.afterSale.No evidence')" :image-size="60" />
                </div>

                <div class="evidence-section">
                    <div class="section-title">{{ t('order.afterSale.Order screenshots') }}</div>
                    <div class="image-list" v-if="orderScreenshots.length">
                        <el-image
                            v-for="(item, idx) in orderScreenshots"
                            :key="'screenshot-' + idx"
                            :src="item"
                            fit="cover"
                            :preview-src-list="orderScreenshots"
                            preview-teleported
                            hide-on-click-modal
                            class="image-item"
                        />
                    </div>
                    <el-empty v-else :description="t('order.afterSale.No screenshots')" :image-size="60" />
                </div>
            </div>
        </el-scrollbar>
    </el-dialog>
</template>

<script setup lang="ts">
import { computed, inject } from 'vue'
import { useI18n } from 'vue-i18n'
import type baTableClass from '/@/utils/baTable'
import { fullUrl } from '/@/utils/common'

defineOptions({
    name: 'merchant/order/afterSale/detailDialog',
})

const { t } = useI18n()
const baTable = inject('baTable') as baTableClass

const detailLoading = computed(() => Boolean(baTable.form.extend?.detailLoading))
const detailData = computed(() => (baTable.form.extend?.detail as anyObj | null) || null)
const evidenceImages = computed<string[]>(() => (detailData.value?.images || []).map((item: string) => fullUrl(item)))
const orderScreenshots = computed<string[]>(() => (detailData.value?.order?.screenshots || []).map((item: string) => fullUrl(item)))

const statusText = computed(() => {
    const status = detailData.value?.status
    if (status === 'processing') return t('order.afterSale.Processing')
    if (status === 'processed') return t('order.afterSale.Processed')
    if (status === 'cancelled') return t('order.afterSale.Cancelled')
    return status || '-'
})

const orderTypeText = computed(() => {
    const orderType = detailData.value?.order?.order_type
    if (orderType === 'accompany') return t('order.afterSale.Accompany order')
    if (orderType === 'game_zone') return t('order.afterSale.Game zone order')
    return orderType || '-'
})
</script>

<style scoped lang="scss">
.detail-body {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.evidence-section {
    background: var(--el-fill-color-lighter);
    border-radius: 8px;
    padding: 12px;
}

.section-title {
    font-weight: 600;
    margin-bottom: 12px;
}

.image-list {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.image-item {
    width: 108px;
    height: 108px;
    border-radius: 4px;
}
</style>
