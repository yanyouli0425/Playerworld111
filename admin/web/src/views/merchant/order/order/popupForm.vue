<template>
    <!-- 对话框表单 -->
    <el-dialog
        class="ba-operate-dialog"
        :close-on-click-modal="false"
        :destroy-on-close="true"
        :model-value="baTable.form.operate === 'Edit'"
        @close="baTable.toggleForm"
        width="80%"
    >
        <template #header>
            <div class="title" v-drag="['.ba-operate-dialog', '.el-dialog__header']" v-zoom="'.ba-operate-dialog'">
                {{ t('Edit') }}
            </div>
        </template>
        <el-scrollbar v-loading="baTable.form.loading" class="ba-table-form-scrollbar">
            <div
                class="ba-operate-form"
                :class="'ba-' + baTable.form.operate + '-form'"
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
                    <el-form-item prop="order_no" :label="t('order.accompany.order_no')">
                        <el-input v-model="baTable.form.items!.order_no" type="string" disabled />
                    </el-form-item>
                    <FormItem
                        prop="order_type"
                        :label="t('order.accompany.order_type')"
                        v-model="baTable.form.items!.order_type"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: {
                                accompany: t('order.accompany.Accompany Order'),
                                game_zone: t('order.accompany.Game Zone Order'),
                            },
                        }"
                    />
                    <el-form-item prop="unit_price" :label="t('order.accompany.unit_price')">
                        <el-input-number v-model="baTable.form.items!.unit_price" :min="0" :precision="2" :step="0.01" />
                    </el-form-item>
                    <FormItem
                        prop="price_unit"
                        :label="t('order.accompany.price_unit')"
                        v-model="baTable.form.items!.price_unit"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { hour: t('order.accompany.Hour'), round: t('order.accompany.Round') },
                        }"
                    />
                    <el-form-item prop="duration" :label="t('order.accompany.duration')">
                        <el-input-number v-model="baTable.form.items!.duration" :min="0" :precision="2" :step="0.01" />
                    </el-form-item>
                    <el-form-item prop="total_amount" :label="t('order.accompany.total_amount')">
                        <el-input-number v-model="baTable.form.items!.total_amount" :min="0" :precision="2" :step="0.01" />
                    </el-form-item>
                    <el-form-item prop="coupon_amount" :label="t('order.accompany.coupon_amount')">
                        <el-input-number v-model="baTable.form.items!.coupon_amount" :min="0" :precision="2" :step="0.01" />
                    </el-form-item>
                    <el-form-item prop="pay_amount" :label="t('order.accompany.pay_amount')">
                        <el-input-number v-model="baTable.form.items!.pay_amount" :min="0" :precision="2" :step="0.01" />
                    </el-form-item>
                    <FormItem
                        prop="pay_type"
                        :label="t('order.accompany.pay_type')"
                        v-model="baTable.form.items!.pay_type"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: {
                                wechat: t('order.accompany.Wechat'),
                                alipay: t('order.accompany.Alipay'),
                                balance: t('order.accompany.Balance'),
                            },
                        }"
                    />
                    <FormItem
                        prop="pay_status"
                        :label="t('order.accompany.pay_status')"
                        v-model="baTable.form.items!.pay_status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: {
                                unpaid: t('order.accompany.Unpaid'),
                                paid: t('order.accompany.Paid'),
                                cancelled: t('order.accompany.Cancelled'),
                                refunded: t('order.accompany.Refunded'),
                            },
                        }"
                    />
                    <FormItem
                        prop="order_status"
                        :label="t('order.accompany.order_status')"
                        v-model="baTable.form.items!.order_status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: {
                                pending: t('order.accompany.Pending'),
                                accepted: t('order.accompany.Accepted'),
                                playing: t('order.accompany.Playing'),
                                completed: t('order.accompany.Completed'),
                                cancelled: t('order.accompany.Cancelled'),
                                refunded: t('order.accompany.Refunded'),
                            },
                        }"
                    />
                    <el-form-item prop="customer_requirement" :label="t('order.accompany.customer_requirement')">
                        <el-input v-model="baTable.form.items!.customer_requirement" type="textarea" :rows="3" />
                    </el-form-item>
                    <el-form-item prop="remark" :label="t('order.accompany.remark')">
                        <el-input v-model="baTable.form.items!.remark" type="textarea" :rows="3" />
                    </el-form-item>

                    <template v-if="Number(baTable.form.items!.is_multi_accompany) === 1">
                        <el-divider content-position="left">{{ t('order.accompany.Multi Accompany Participants') }}</el-divider>
                        <el-form-item :label="t('order.accompany.Multi Accompany Participants')">
                            <el-table :data="participants" border size="small" style="width: 100%">
                                <el-table-column prop="accompany_nickname" :label="t('order.accompany.Participant Nickname')" min-width="120" />
                                <el-table-column prop="unit_price" :label="t('order.accompany.Participant Unit Price')" width="90" />
                                <el-table-column
                                    v-if="baTable.form.items!.order_type === 'game_zone'"
                                    prop="ratio"
                                    label="分成比例(%)"
                                    width="100"
                                />
                                <el-table-column prop="total_amount" :label="t('order.accompany.Participant Total Amount')" width="100" />
                                <el-table-column prop="pay_amount" :label="t('order.accompany.Participant Pay Amount')" width="100" />
                                <el-table-column :label="t('order.accompany.Participant Status')" width="100">
                                    <template #default="{ row }">
                                        <el-tag :type="participantStatusTag(row.status)">
                                            {{ participantStatusText(row.status) }}
                                        </el-tag>
                                    </template>
                                </el-table-column>
                                <el-table-column prop="accompany_income" :label="t('order.accompany.Participant Accompany Income')" width="110" />
                                <el-table-column prop="refund_amount" :label="t('order.accompany.Participant Refund Amount')" width="100" />
                                <el-table-column prop="decline_reason" :label="t('order.accompany.Participant Decline Reason')" min-width="140" />
                            </el-table>
                        </el-form-item>
                    </template>
                </el-form>
            </div>
        </el-scrollbar>
        <template #footer>
            <div>
                <el-button @click="baTable.toggleForm('')">{{ t('Cancel') }}</el-button>
                <el-button v-blur :loading="baTable.form.submitLoading" @click="baTable.onSubmit(formRef)" type="primary">
                    {{ t('Save') }}
                </el-button>
            </div>
        </template>
    </el-dialog>
</template>

<script setup lang="ts">
import { computed, inject, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import type baTableClass from '/@/utils/baTable'
import type { FormItemRule } from 'element-plus'
import FormItem from '/@/components/formItem/index.vue'
import { buildValidatorData } from '/@/utils/validate'
import { useConfig } from '/@/stores/config'

defineOptions({
    name: 'merchant/order/order/popupForm',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()

const participants = computed<any[]>(() => {
    const items = baTable.form.items as any
    return items && Array.isArray(items.participants) ? items.participants : []
})

const participantStatusText = (status: string): string => {
    const map: Record<string, string> = {
        pending: t('order.accompany.Participant Status Pending'),
        accepted: t('order.accompany.Participant Status Accepted'),
        playing: t('order.accompany.Participant Status Playing'),
        finished: t('order.accompany.Participant Status Finished'),
        declined: t('order.accompany.Participant Status Declined'),
        refunded: t('order.accompany.Participant Status Refunded'),
    }
    return map[status] || status
}

const participantStatusTag = (status: string): string => {
    const map: Record<string, string> = {
        pending: 'info',
        accepted: 'primary',
        playing: 'warning',
        finished: 'success',
        declined: 'danger',
        refunded: 'danger',
    }
    return map[status] || 'info'
}

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    order_type: [buildValidatorData({ name: 'required', title: t('order.accompany.order_type') })],
    unit_price: [buildValidatorData({ name: 'required', title: t('order.accompany.unit_price') })],
    price_unit: [buildValidatorData({ name: 'required', title: t('order.accompany.price_unit') })],
    duration: [buildValidatorData({ name: 'required', title: t('order.accompany.duration') })],
    total_amount: [buildValidatorData({ name: 'required', title: t('order.accompany.total_amount') })],
    pay_amount: [buildValidatorData({ name: 'required', title: t('order.accompany.pay_amount') })],
    pay_status: [buildValidatorData({ name: 'required', title: t('order.accompany.pay_status') })],
    order_status: [buildValidatorData({ name: 'required', title: t('order.accompany.order_status') })],
})
</script>
