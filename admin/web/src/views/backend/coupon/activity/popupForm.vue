<template>
    <!-- 对话框表单 -->
    <el-dialog
        class="ba-operate-dialog"
        :close-on-click-modal="false"
        :destroy-on-close="true"
        :model-value="['Add', 'Edit'].includes(baTable.form.operate!)"
        @close="baTable.toggleForm"
        width="85%"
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
                    <el-form-item prop="title" :label="t('coupon.activity.title')">
                        <el-input
                            v-model="baTable.form.items!.title"
                            type="string"
                            :placeholder="t('coupon.activity.Please input field', { field: t('coupon.activity.title') })"
                        ></el-input>
                    </el-form-item>
                    <FormItem
                        prop="type"
                        :label="t('coupon.activity.type')"
                        v-model="baTable.form.items!.type"
                        type="select"
                        :input-attr="{
                            content: {
                                order_amount: t('coupon.activity.Order amount'),
                                invite_count: t('coupon.activity.Invite count'),
                                new_user: t('coupon.activity.New user'),
                                register_time: t('coupon.activity.Register time'),
                                time_limit: t('coupon.activity.Time limit'),
                                cdk: t('coupon.activity.CDK'),
                                vip_monthly: t('coupon.activity.Vip monthly'),
                                vip_buy_today: t('coupon.activity.Vip buy today'),
                                all_user_once: t('coupon.activity.All user once'),
                                fixed_vip_once: t('coupon.activity.Fixed vip once'),
                            },
                        }"
                    />
                    <el-form-item 
                        v-if="['order_amount', 'invite_count', 'register_time'].includes(baTable.form.items!.type)"
                        prop="limit_number" 
                        :label="t('coupon.activity.limit_number')"
                    >
                        <el-input-number v-model="baTable.form.items!.limit_number" :min="0" :precision="2" :step="0.01" />
                    </el-form-item>
                    <el-form-item 
                        v-if="baTable.form.items!.type === 'cdk'"
                        prop="limit_str" 
                        :label="t('coupon.activity.limit_str')"
                    >
                        <el-input v-model="baTable.form.items!.limit_str" type="string" />
                    </el-form-item>
                    <el-form-item
                        v-if="['vip_monthly', 'vip_buy_today', 'fixed_vip_once'].includes(baTable.form.items!.type)"
                        prop="target_vip_ids"
                        :label="t('coupon.activity.target_vip_ids')"
                    >
                        <el-select
                            :model-value="selectedVipIds"
                            @update:model-value="onTargetVipIdsChange"
                            multiple
                            filterable
                            clearable
                            style="width: 100%"
                            :placeholder="t('coupon.activity.Please select vip card')"
                        >
                            <el-option
                                v-for="vip in vipList"
                                :key="vip.id"
                                :label="vip.name"
                                :value="vip.id"
                            />
                        </el-select>
                    </el-form-item>
                    <FormItem
                        v-if="baTable.form.items!.type === 'vip_monthly'"
                        prop="monthly_issue_enabled"
                        :label="t('coupon.activity.monthly_issue_enabled')"
                        v-model="baTable.form.items!.monthly_issue_enabled"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { 1: t('coupon.activity.Enable'), 0: t('coupon.activity.Disable') },
                        }"
                    />
                    <el-form-item
                        v-if="['all_user_once', 'fixed_vip_once'].includes(baTable.form.items!.type)"
                        prop="once_dispatched"
                        :label="t('coupon.activity.once_dispatched')"
                    >
                        <el-tag :type="`${baTable.form.items!.once_dispatched ? 'success' : 'info'}`">
                            {{ baTable.form.items!.once_dispatched ? t('coupon.activity.Dispatched') : t('coupon.activity.Not dispatched') }}
                        </el-tag>
                    </el-form-item>
                    <el-form-item prop="start_time" :label="t('coupon.activity.start_time')">
                        <el-date-picker
                            v-model="baTable.form.items!.start_time"
                            type="datetime"
                            value-format="X"
                            :placeholder="t('coupon.activity.Please select field', { field: t('coupon.activity.start_time') })"
                        />
                    </el-form-item>
                    <el-form-item prop="end_time" :label="t('coupon.activity.end_time')">
                        <el-date-picker
                            v-model="baTable.form.items!.end_time"
                            type="datetime"
                            value-format="X"
                            :placeholder="t('coupon.activity.Please select field', { field: t('coupon.activity.end_time') })"
                        />
                    </el-form-item>
                    <!-- <FormItem
                        prop="is_show"
                        :label="t('coupon.activity.is_show')"
                        v-model="baTable.form.items!.is_show"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { 0: t('coupon.activity.Not visible'), 1: t('coupon.activity.Visible') },
                        }"
                    /> -->
                    <FormItem
                        prop="status"
                        :label="t('coupon.activity.status')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { disable: t('coupon.activity.Disable'), enable: t('coupon.activity.Enable') },
                        }"
                    />
                    <el-form-item prop="weigh" :label="t('coupon.activity.weigh')">
                        <el-input-number v-model="baTable.form.items!.weigh" :min="0" />
                    </el-form-item>
                    <el-form-item :label="t('coupon.activity.coupon_details')">
                        <div class="coupon-details-wrapper">
                            <el-table 
                                :data="baTable.form.items!.coupon_details || []" 
                                border
                                stripe
                                style="width: 70%"
                                :empty-text="t('coupon.activity.No coupon tip')"
                            >
                                <el-table-column :label="t('coupon.activity.coupon_id')" width="250">
                                    <template #default="{ row }">
                                        <el-select 
                                            v-model="row.coupon_id" 
                                            :placeholder="t('coupon.activity.Please select coupon')" 
                                            filterable
                                            style="width: 100%"
                                            clearable
                                        >
                                            <el-option
                                                v-for="coupon in couponList"
                                                :key="coupon.id"
                                                :label="coupon.name"
                                                :value="coupon.id"
                                            >
                                                <span style="float: left">{{ coupon.name }}</span>
                                                <span style="float: right; color: #8492a6; font-size: 13px">
                                                    {{ coupon.type === 'full_reduce' ? t('coupon.activity.Full reduce') : t('coupon.activity.No threshold') }}
                                                </span>
                                            </el-option>
                                        </el-select>
                                    </template>
                                </el-table-column>
                                <el-table-column :label="t('coupon.activity.quantity')" width="150" align="center">
                                    <template #default="{ row }">
                                        <el-input-number 
                                            v-model="row.quantity" 
                                            :min="1" 
                                            :max="9999"
                                            style="width: 100%"
                                            controls-position="right"
                                        />
                                    </template>
                                </el-table-column>
                                <el-table-column :label="t('coupon.activity.Operate')" width="100" align="center">
                                    <template #default="{ $index }">
                                        <el-button 
                                            type="danger" 
                                            size="small" 
                                            @click="removeCouponDetail($index)"
                                            :icon="Delete"
                                        >
                                            {{ t('coupon.activity.Delete') }}
                                        </el-button>
                                    </template>
                                </el-table-column>
                            </el-table>
                            <div class="coupon-add-btn-wrapper">
                                <el-button 
                                    type="primary" 
                                    size="default" 
                                    @click="addCouponDetail"
                                    :icon="Plus"
                                >
                                    {{ t('coupon.activity.Add coupon') }}
                                </el-button>
                            </div>
                        </div>
                    </el-form-item>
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
import { inject, reactive, ref, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { Delete, Plus } from '@element-plus/icons-vue'
import type baTableClass from '/@/utils/baTable'
import type { FormItemRule } from 'element-plus'
import FormItem from '/@/components/formItem/index.vue'
import { buildValidatorData } from '/@/utils/validate'
import { useConfig } from '/@/stores/config'
import { indexUrl as couponIndexUrl } from '/@/api/backend/coupon/coupon'
import createAxios from '/@/utils/axios'

defineOptions({
    name: 'coupon/activity/popupForm',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()
const couponList = ref<any[]>([])
const vipList = ref<any[]>([])
const selectedVipIds = ref<number[]>([])

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    title: [buildValidatorData({ name: 'required', title: t('coupon.activity.title') })],
    type: [buildValidatorData({ name: 'required', title: t('coupon.activity.type') })],
    status: [buildValidatorData({ name: 'required', title: t('coupon.activity.status') })],
})

const addCouponDetail = () => {
    if (!baTable.form.items!.coupon_details) {
        baTable.form.items!.coupon_details = []
    }
    baTable.form.items!.coupon_details.push({
        coupon_id: 0,
        quantity: 1,
    })
}

const removeCouponDetail = (index: number) => {
    baTable.form.items!.coupon_details?.splice(index, 1)
}

const parseTargetVipIds = (value: string): number[] => {
    if (!value) {
        return []
    }
    return value
        .split(',')
        .map((id) => Number(id))
        .filter((id) => id > 0)
}

const onTargetVipIdsChange = (ids: number[]) => {
    selectedVipIds.value = ids
    if (!baTable.form.items) {
        return
    }
    baTable.form.items.target_vip_ids = ids.join(',')
}

onMounted(async () => {
    // 加载优惠券列表
    try {
        const res = await createAxios({
            url: couponIndexUrl,
            method: 'get',
            params: { limit: 1000 },
        })
        if (res.data && res.data.list) {
            couponList.value = res.data.list
        }
    } catch (e) {
        console.error('加载优惠券列表失败', e)
    }

    // 加载VIP卡列表
    try {
        const vipRes = await createAxios({
            url: '/admin/vip.Vip/index',
            method: 'get',
            params: { limit: 1000 },
        })
        if (vipRes.data && vipRes.data.list) {
            vipList.value = vipRes.data.list
        }
    } catch (e) {
        console.error('加载VIP卡列表失败', e)
    }
})

if (!baTable.form.extend) {
    baTable.form.extend = {}
}

baTable.form.extend.beforeSubmit = () => {
    if (!baTable.form.items) {
        return
    }
    baTable.form.items.target_vip_ids = selectedVipIds.value.join(',')
}

baTable.form.extend.onMounted = ({ formType }) => {
    if (!baTable.form.items) {
        return
    }

    if (formType === 'Add') {
        baTable.form.items.target_vip_ids = ''
        baTable.form.items.monthly_issue_enabled = 1
        baTable.form.items.once_dispatched = 0
    }

    selectedVipIds.value = parseTargetVipIds(baTable.form.items.target_vip_ids || '')
}
</script>

<style scoped lang="scss">
.coupon-details-wrapper {
    width: 100%;
    
    .coupon-add-btn-wrapper {
        margin-top: 15px;
        text-align: left;
    }
}

:deep(.el-table) {
    .el-table__header {
        th {
            background-color: #f5f7fa;
            font-weight: 600;
        }
    }
    
    .el-table__body {
        td {
            padding: 12px 0;
        }
    }
}

:deep(.el-select) {
    width: 100%;
}

</style>
