<template>
    <div class="default-main">
        <el-card shadow="never" class="profile-card" v-loading="loading">
            <template #header>
                <div class="header">
                    <div class="title">{{ t('club.profile.Title') }}</div>
                    <div class="status">
                        <span class="balance-info" style="margin-right: 20px; font-size: 14px; color: #606266;">
                            余额：<span style="color: #f56c6c; font-weight: bold;">{{ info.money || '0.00' }}</span>
                            <span style="margin: 0 10px; color: #dcdfe6;">|</span>
                            保证金：<span style="color: #e6a23c; font-weight: bold;">{{ info.deposit || '0.00' }}</span>
                            <span style="margin: 0 10px; color: #dcdfe6;">|</span>
                            累计收益：<span style="color: #67c23a; font-weight: bold;">{{ info.total_money || '0.00' }}</span>
                        </span>
                        <el-tag v-if="info.audit_status !== 'pass'" type="warning">{{ t('club.profile.Not audited') }}</el-tag>
                        <el-tag v-else-if="info.is_complete === 1" type="success">{{ t('club.profile.Completed') }}</el-tag>
                        <el-tag v-else type="info">{{ t('club.profile.Not completed') }}</el-tag>
                    </div>
                </div>
            </template>

            <el-form ref="formRef" :model="form" label-width="120px">
                <el-form-item :label="t('club.profile.Club name')">
                    <el-input v-model="info.club_name" disabled />
                </el-form-item>

                <FormItem :label="t('club.profile.logo')" type="image" v-model="form.logo" />

                <el-form-item :label="t('club.profile.intro')">
                    <el-input v-model="form.intro" type="text" :placeholder="t('club.profile.Please input')" maxlength="255" show-word-limit />
                </el-form-item>

                <el-form-item :label="t('club.profile.description')">
                    <el-input v-model="form.description" type="textarea" :rows="6" :placeholder="t('club.profile.Please input')" />
                </el-form-item>

                <el-form-item :label="t('club.profile.tags')">
                    <el-select v-model="form.tag_ids" multiple filterable clearable style="width: 100%" :placeholder="t('club.profile.Please select')">
                        <el-option v-for="item in tagList" :key="item.id" :label="item.name" :value="item.id" />
                    </el-select>
                </el-form-item>
                
                <el-form-item :label="t('club.profile.game_zone_commission_rate')">
                    <el-input v-model="form.game_zone_commission_rate" type="number" :placeholder="t('club.profile.Please input')" />
                    <div class="desc" style="color: #909399; font-size: 12px; margin-top: 5px;">
                        {{ t('club.profile.game_zone_commission_desc') }} (默认：{{ info.default_game_zone_commission_rate }}，留空则使用默认)
                    </div>
                </el-form-item>
                <el-form-item :label="t('club.profile.accompany_commission_rate')">
                    <el-input v-model="form.accompany_commission_rate" type="number" :placeholder="t('club.profile.Please input')" />
                    <div class="desc" style="color: #909399; font-size: 12px; margin-top: 5px;">
                        {{ t('club.profile.accompany_commission_desc') }} (默认：{{ info.default_accompany_commission_rate }}，留空则使用默认)
                    </div>
                </el-form-item>

                <el-divider content-position="left">{{ t('club.profile.msg_tpl_section') }}</el-divider>
                <div class="msg-tpl-section-desc">
                    {{ t('club.profile.msg_tpl_section_desc') }}
                </div>

                <el-form-item :label="t('club.profile.msg_tpl_pay')">
                    <div class="field-remark">{{ t('club.profile.msg_tpl_pay_remark') }}</div>
                    <el-input v-model="form.goeasy_tpl_order_pay_merchant" type="textarea" :rows="3" :placeholder="t('club.profile.Please input')" />
                    <div class="field-hint">{{ t('club.profile.msg_tpl_pay_placeholder', { p: msgTplLiteral.payPh }) }}</div>
                    <div class="field-example">{{ t('club.profile.msg_tpl_pay_example', { e: msgTplLiteral.payEx }) }}</div>
                </el-form-item>
                <el-form-item :label="t('club.profile.msg_tpl_accept')">
                    <div class="field-remark">{{ t('club.profile.msg_tpl_accept_remark') }}</div>
                    <el-input v-model="form.goeasy_tpl_order_accepted_user" type="textarea" :rows="3" :placeholder="t('club.profile.Please input')" />
                    <div class="field-hint">{{ t('club.profile.msg_tpl_accept_placeholder', { p: msgTplLiteral.acceptPh }) }}</div>
                    <div class="field-example">{{ t('club.profile.msg_tpl_accept_example', { e: msgTplLiteral.acceptEx }) }}</div>
                </el-form-item>
                <el-form-item :label="t('club.profile.msg_tpl_confirm')">
                    <div class="field-remark">{{ t('club.profile.msg_tpl_confirm_remark') }}</div>
                    <el-input v-model="form.goeasy_tpl_order_confirmed_user" type="textarea" :rows="3" :placeholder="t('club.profile.Please input')" />
                    <div class="field-hint">{{ t('club.profile.msg_tpl_confirm_placeholder', { p: msgTplLiteral.confirmPh }) }}</div>
                    <div class="field-example">{{ t('club.profile.msg_tpl_confirm_example', { e: msgTplLiteral.confirmEx }) }}</div>
                </el-form-item>
                <el-form-item :label="t('club.profile.msg_tpl_after')">
                    <div class="field-remark">{{ t('club.profile.msg_tpl_after_remark') }}</div>
                    <el-input v-model="form.goeasy_tpl_after_sale" type="textarea" :rows="4" :placeholder="t('club.profile.Please input')" />
                    <div class="field-hint">{{ t('club.profile.msg_tpl_after_placeholder', { p: msgTplLiteral.afterPh }) }}</div>
                    <div class="field-example">{{ t('club.profile.msg_tpl_after_example', { e: msgTplLiteral.afterEx }) }}</div>
                </el-form-item>

                <el-form-item>
                    <el-button type="primary" v-blur :loading="submitLoading" @click="onSubmit">{{ t('club.profile.Save') }}</el-button>
                </el-form-item>
            </el-form>
        </el-card>
    </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { ElMessage } from 'element-plus'
import createAxios from '/@/utils/axios'
import FormItem from '/@/components/formItem/index.vue'

defineOptions({
    name: 'club/profile',
})

const { t, locale } = useI18n()

/** 花括号占位符须通过参数传入，避免 vue-i18n 将 {order_no} 等当作插值吃掉 */
const msgTplLiteral = computed(() => {
    const l = String(locale.value || 'zh-cn')
    const isZh = l.startsWith('zh')
    if (isZh) {
        return {
            payPh: '{order_no}、{pay_amount}',
            payEx: '【玩法订单】已支付，订单号 {order_no}，实付 {pay_amount}',
            acceptPh: '{order_no}',
            acceptEx: '商家已接单，订单号 {order_no}',
            confirmPh: '{order_no}',
            confirmEx: '您的订单已确认完成，订单号 {order_no}',
            afterPh: '{order_no}、{pay_amount}、{refund_amount}、{service_deduct}、{remark}',
            afterEx: '售后已处理。订单 {order_no}，退款 {refund_amount}，说明 {remark}',
        }
    }
    return {
        payPh: '{order_no}, {pay_amount}',
        payEx: '[Game order] Paid, order no. {order_no}, amount {pay_amount}',
        acceptPh: '{order_no}',
        acceptEx: 'Order accepted, order no. {order_no}',
        confirmPh: '{order_no}',
        confirmEx: 'Your order is confirmed complete, order no. {order_no}',
        afterPh: '{order_no}, {pay_amount}, {refund_amount}, {service_deduct}, {remark}',
        afterEx: 'After-sale done. Order {order_no}, refund {refund_amount}, note {remark}',
    }
})

const loading = ref(false)
const submitLoading = ref(false)

const info = reactive<anyObj>({
    id: 0,
    club_name: '',
    audit_status: 'pending',
    is_complete: 0,
})

const tagList = ref<anyObj[]>([])

const form = reactive<anyObj>({
    logo: '',
    intro: '',
    description: '',
    tag_ids: [],
    game_zone_commission_rate: '',
    accompany_commission_rate: '',
    goeasy_tpl_order_pay_merchant: '',
    goeasy_tpl_order_accepted_user: '',
    goeasy_tpl_order_confirmed_user: '',
    goeasy_tpl_after_sale: '',
})

const loadData = async () => {
    loading.value = true
    try {
        const res = await createAxios({
            url: '/merchant/club.Profile/index',
            method: 'get',
        })
        if (res.data?.info) {
            Object.assign(info, res.data.info)
            form.logo = res.data.info.logo || ''
            form.intro = res.data.info.intro || ''
            form.description = res.data.info.description || ''
            form.tag_ids = res.data.info.tag_ids || []
            form.game_zone_commission_rate = res.data.info.game_zone_commission_rate ?? ''
            form.accompany_commission_rate = res.data.info.accompany_commission_rate ?? ''
            form.goeasy_tpl_order_pay_merchant = res.data.info.goeasy_tpl_order_pay_merchant ?? ''
            form.goeasy_tpl_order_accepted_user = res.data.info.goeasy_tpl_order_accepted_user ?? ''
            form.goeasy_tpl_order_confirmed_user = res.data.info.goeasy_tpl_order_confirmed_user ?? ''
            form.goeasy_tpl_after_sale = res.data.info.goeasy_tpl_after_sale ?? ''
        }
        tagList.value = res.data?.tag_list || []
    } finally {
        loading.value = false
    }
}

const onSubmit = async () => {
    submitLoading.value = true
    try {
        const res = await createAxios({
            url: '/merchant/club.Profile/save',
            method: 'post',
            data: form,
        })
        if (res.data?.is_complete !== undefined) {
            info.is_complete = res.data.is_complete
        }
        ElMessage.success(res.msg || t('club.profile.Save successful'))
        await loadData()
    } finally {
        submitLoading.value = false
    }
}

onMounted(() => {
    loadData()
})
</script>

<style scoped lang="scss">
.profile-card {
    max-width: 900px;
}

.header {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.title {
    font-size: 16px;
    font-weight: 600;
}

.msg-tpl-section-desc {
    color: #909399;
    font-size: 12px;
    margin: -8px 0 12px 120px;
}

.field-remark {
    color: #909399;
    font-size: 12px;
    line-height: 1.5;
    margin-bottom: 8px;
}

.field-hint {
    color: #909399;
    font-size: 12px;
    line-height: 1.5;
    margin-top: 8px;
}

.field-example {
    color: #606266;
    font-size: 12px;
    line-height: 1.5;
    margin-top: 4px;
    padding: 8px 10px;
    background: #f5f7fa;
    border-radius: 4px;
    border-left: 3px solid #dcdfe6;
}
</style>
