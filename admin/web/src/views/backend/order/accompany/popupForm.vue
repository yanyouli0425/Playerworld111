<template>
    <!-- 对话框表单 -->
    <el-dialog
        class="ba-operate-dialog"
        :close-on-click-modal="false"
        :destroy-on-close="true"
        :model-value="['Add', 'Edit'].includes(baTable.form.operate!)"
        @close="baTable.toggleForm"
        width="80%"
    >
        <template #header>
            <div class="title" v-drag="['.ba-operate-dialog', '.el-dialog__header']" v-zoom="'.ba-operate-dialog'">
                {{ baTable.form.operate ? t(baTable.form.operate) : '' }}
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
                        <el-input v-model="baTable.form.items!.order_no" type="string" />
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
                    <FormItem
                        prop="user_id"
                        :label="t('order.accompany.user_id')"
                        v-model="baTable.form.items!.user_id"
                        type="remoteSelect"
                        :placeholder="t('order.accompany.Please select field', { field: t('order.accompany.user_id') })"
                        :input-attr="{
                            pk: 'user.id',
                            field: 'nickname',
                            remoteUrl: '/admin/user.User/index',
                        }"
                    />
                    <!-- 陪玩订单特有字段 -->
                    <template v-if="baTable.form.items!.order_type !== 'game_zone'">
                        <FormItem
                            prop="accompany_user_id"
                            :label="t('order.accompany.accompany_user_id')"
                            v-model="baTable.form.items!.accompany_user_id"
                            type="remoteSelect"
                            :placeholder="t('order.accompany.Please select field', { field: t('order.accompany.accompany_user_id') })"
                            :input-attr="{
                                pk: 'user.id',
                                field: 'nickname',
                                remoteUrl: '/admin/user.User/index',
                            }"
                        />
                        <FormItem
                            prop="withhold_id"
                            :label="t('order.accompany.withhold_id')"
                            v-model="baTable.form.items!.withhold_id"
                            type="remoteSelect"
                            :placeholder="t('order.accompany.Please select field', { field: t('order.accompany.withhold_id') })"
                            :input-attr="{
                                pk: 'id',
                                field: 'id',
                                remoteUrl: '/admin/withhold.WithholdOrder/index',
                            }"
                        />
                    </template>
                    <!-- 玩法专区订单特有字段 -->
                    <template v-if="baTable.form.items!.order_type === 'game_zone'">
                        <FormItem
                            prop="zone_id"
                            :label="t('order.accompany.zone_id')"
                            v-model="baTable.form.items!.zone_id"
                            type="remoteSelect"
                            :placeholder="t('order.accompany.Please select field', { field: t('order.accompany.zone_id') })"
                            :input-attr="{
                                pk: 'id',
                                field: 'title',
                                remoteUrl: '/admin/gameZone.gameZone/index',
                            }"
                        />
                        <FormItem
                            prop="gender_requirement"
                            :label="t('order.accompany.gender_requirement')"
                            v-model="baTable.form.items!.gender_requirement"
                            type="radio"
                            :input-attr="{
                                border: true,
                                content: {
                                    none: t('order.accompany.Gender None'),
                                    male: t('order.accompany.Gender Male'),
                                    female: t('order.accompany.Gender Female'),
                                },
                            }"
                        />
                    </template>
                    <FormItem
                        prop="game_id"
                        :label="t('order.accompany.game_id')"
                        v-model="baTable.form.items!.game_id"
                        type="remoteSelect"
                        :placeholder="t('order.accompany.Please select field', { field: t('order.accompany.game_id') })"
                        :input-attr="{
                            pk: 'id',
                            field: 'name',
                            remoteUrl: '/admin/game.game/index',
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
                    <FormItem
                        prop="coupon_id"
                        :label="t('order.accompany.coupon_id')"
                        v-model="baTable.form.items!.coupon_id"
                        type="remoteSelect"
                        :placeholder="t('order.accompany.Please select field', { field: t('order.accompany.coupon_id') })"
                        :input-attr="{
                            pk: 'id',
                            field: 'coupon_name',
                            remoteUrl: '/admin/coupon.UserCoupon/index',
                        }"
                    />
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
                        <el-form-item :label="t('order.accompany.chat_group_id')">
                            <el-input v-model="baTable.form.items!.chat_group_id" readonly />
                        </el-form-item>
                        <el-form-item :label="t('order.accompany.refund_total')">
                            <el-input v-model="baTable.form.items!.refund_total" readonly />
                        </el-form-item>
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
                                <el-table-column prop="coupon_share" :label="t('order.accompany.Participant Coupon Share')" width="100" />
                                <el-table-column prop="pay_amount" :label="t('order.accompany.Participant Pay Amount')" width="100" />
                                <el-table-column :label="t('order.accompany.Participant Status')" width="100">
                                    <template #default="{ row }">
                                        <el-tag :type="participantStatusTag(row.status)">
                                            {{ participantStatusText(row.status) }}
                                        </el-tag>
                                    </template>
                                </el-table-column>
                                <el-table-column prop="platform_commission" :label="t('order.accompany.Participant Platform Commission')" width="110" />
                                <el-table-column prop="club_commission" :label="t('order.accompany.Participant Club Commission')" width="110" />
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
import { computed, inject, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import type baTableClass from '/@/utils/baTable'
import type { FormItemRule } from 'element-plus'
import FormItem from '/@/components/formItem/index.vue'
import { buildValidatorData } from '/@/utils/validate'
import { useConfig } from '/@/stores/config'

defineOptions({
    name: 'order/accompany/popupForm',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()

// 多陪玩订单参与陪玩列表(由后端 edit 接口将 participants 字段挂在 row 上)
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

// 监听订单类型变化，清空不相关字段
watch(
    () => baTable.form.items!.order_type,
    (newType) => {
        if (newType === 'game_zone') {
            // 玩法专区订单，清空陪玩相关字段
            baTable.form.items!.accompany_user_id = 0
            baTable.form.items!.accompany_id = 0
            baTable.form.items!.withhold_id = 0
        } else if (newType === 'accompany') {
            // 陪玩订单，清空玩法专区相关字段
            baTable.form.items!.zone_id = 0
            baTable.form.items!.gender_requirement = 'none'
        }
    }
)

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    order_type: [buildValidatorData({ name: 'required', title: t('order.accompany.order_type') })],
    user_id: [buildValidatorData({ name: 'required', title: t('order.accompany.user_id') })],
    game_id: [buildValidatorData({ name: 'required', title: t('order.accompany.game_id') })],
    unit_price: [buildValidatorData({ name: 'required', title: t('order.accompany.unit_price') })],
    price_unit: [buildValidatorData({ name: 'required', title: t('order.accompany.price_unit') })],
    duration: [buildValidatorData({ name: 'required', title: t('order.accompany.duration') })],
    total_amount: [buildValidatorData({ name: 'required', title: t('order.accompany.total_amount') })],
    pay_amount: [buildValidatorData({ name: 'required', title: t('order.accompany.pay_amount') })],
    pay_status: [buildValidatorData({ name: 'required', title: t('order.accompany.pay_status') })],
    order_status: [buildValidatorData({ name: 'required', title: t('order.accompany.order_status') })],
    // 陪玩订单特有字段验证
    accompany_user_id: [
        {
            validator: (rule: any, value: any, callback: Function) => {
                if (baTable.form.items!.order_type !== 'game_zone' && !value) {
                    callback(new Error(t('order.accompany.Please select field', { field: t('order.accompany.accompany_user_id') })))
                } else {
                    callback()
                }
            },
            trigger: 'blur',
        },
    ],
    // 玩法专区订单特有字段验证
    zone_id: [
        {
            validator: (rule: any, value: any, callback: Function) => {
                if (baTable.form.items!.order_type === 'game_zone' && !value) {
                    callback(new Error(t('order.accompany.Please select field', { field: t('order.accompany.zone_id') })))
                } else {
                    callback()
                }
            },
            trigger: 'blur',
        },
    ],
    gender_requirement: [
        {
            validator: (rule: any, value: any, callback: Function) => {
                if (baTable.form.items!.order_type === 'game_zone' && !value) {
                    callback(new Error(t('order.accompany.Please select field', { field: t('order.accompany.gender_requirement') })))
                } else {
                    callback()
                }
            },
            trigger: 'blur',
        },
    ],
})
</script>

<style scoped lang="scss"></style>
