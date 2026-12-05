<template>
    <!-- 对话框表单 -->
    <el-dialog
        class="ba-operate-dialog"
        :close-on-click-modal="false"
        :model-value="['Add', 'Edit'].includes(baTable.form.operate!)"
        @close="baTable.toggleForm"
        :destroy-on-close="true"
    >
        <template #header>
            <div class="title" v-drag="['.ba-operate-dialog', '.el-dialog__header']" v-zoom="'.ba-operate-dialog'">
                {{ baTable.form.operate ? t('paymentAccount.index.' + baTable.form.operate) : '' }}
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
                    <FormItem
                        :label="t('paymentAccount.index.type')"
                        v-model="baTable.form.items!.type"
                        type="radio"
                        prop="type"
                        :input-attr="{
                            border: true,
                            content: {
                                wechat: t('paymentAccount.index.WeChat'),
                                alipay: t('paymentAccount.index.Alipay'),
                                bank: t('paymentAccount.index.BankCard'),
                            },
                        }"
                    />
                    <FormItem
                        v-if="baTable.form.items!.type !== 'bank'"
                        :label="t('paymentAccount.index.account')"
                        v-model="baTable.form.items!.account"
                        type="string"
                        prop="account"
                        :placeholder="t('paymentAccount.index.Please input field', { field: t('paymentAccount.index.account') })"
                    />
                    <FormItem
                        :label="t('paymentAccount.index.real_name')"
                        v-model="baTable.form.items!.real_name"
                        type="string"
                        prop="real_name"
                        :placeholder="t('paymentAccount.index.Please input field', { field: t('paymentAccount.index.real_name') })"
                    />
                    <FormItem
                        v-if="baTable.form.items!.type === 'wechat'"
                        :label="t('paymentAccount.index.mobile')"
                        v-model="baTable.form.items!.mobile"
                        type="string"
                        prop="mobile"
                        :placeholder="t('paymentAccount.index.Please input field', { field: t('paymentAccount.index.mobile') })"
                    />
                    <FormItem
                        v-if="baTable.form.items!.type === 'bank'"
                        :label="t('paymentAccount.index.bank_name')"
                        v-model="baTable.form.items!.bank_name"
                        type="string"
                        prop="bank_name"
                        :placeholder="t('paymentAccount.index.Please input field', { field: t('paymentAccount.index.bank_name') })"
                    />
                    <FormItem
                        v-if="baTable.form.items!.type === 'bank'"
                        :label="t('paymentAccount.index.bank_account')"
                        v-model="baTable.form.items!.bank_account"
                        type="string"
                        prop="bank_account"
                        :placeholder="t('paymentAccount.index.Please input field', { field: t('paymentAccount.index.bank_account') })"
                    />
                    <FormItem
                        v-if="baTable.form.items!.type !== 'bank'"
                        :label="t('paymentAccount.index.qr_code')"
                        type="image"
                        v-model="baTable.form.items!.qr_code"
                    />
                    <FormItem
                        :label="t('paymentAccount.index.is_default')"
                        v-model="baTable.form.items!.is_default"
                        type="switch"
                        prop="is_default"
                    />
                    <FormItem
                        :label="t('paymentAccount.index.status')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        prop="status"
                        :input-attr="{
                            border: true,
                            content: {
                                enable: t('paymentAccount.index.Enable'),
                                disable: t('paymentAccount.index.Disable'),
                            },
                        }"
                    />
                </el-form>
            </div>
        </el-scrollbar>
        <template #footer>
            <div>
                <el-button @click="baTable.toggleForm">{{ t('paymentAccount.index.Cancel') }}</el-button>
                <el-button v-blur :loading="baTable.form.submitting" type="primary" @click="handleSubmit">
                    {{ t('paymentAccount.index.Save') }}
                </el-button>
            </div>
        </template>
    </el-dialog>
</template>

<script setup lang="ts">
import { inject, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import type baTableClass from '/@/utils/baTable'
import type { FormItemRule } from 'element-plus'
import FormItem from '/@/components/formItem/index.vue'
import { buildValidatorData } from '/@/utils/validate'
import { useConfig } from '/@/stores/config'

defineOptions({
    name: 'merchant/paymentAccount/popupForm',
})

const { t } = useI18n()
const formRef = ref()
const baTable = inject('baTable') as baTableClass
const config = useConfig()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    type: [buildValidatorData({ name: 'required', title: t('paymentAccount.index.type') })],
    account: [
        {
            validator: (rule: any, value: string, callback: Function) => {
                if (baTable.form.items!.type !== 'bank' && !value) {
                    callback(new Error(t('paymentAccount.index.Please input field', { field: t('paymentAccount.index.account') })))
                } else {
                    callback()
                }
            },
            trigger: 'blur',
        },
    ],
    real_name: [buildValidatorData({ name: 'required', title: t('paymentAccount.index.real_name') })],
    mobile: [
        {
            validator: (rule: any, value: string, callback: Function) => {
                if (baTable.form.items!.type === 'wechat' && !value) {
                    callback(new Error(t('paymentAccount.index.Please input field', { field: t('paymentAccount.index.mobile') })))
                } else {
                    callback()
                }
            },
            trigger: 'blur',
        },
    ],
    bank_name: [
        {
            validator: (rule: any, value: string, callback: Function) => {
                if (baTable.form.items!.type === 'bank' && !value) {
                    callback(new Error(t('paymentAccount.index.Please input field', { field: t('paymentAccount.index.bank_name') })))
                } else {
                    callback()
                }
            },
            trigger: 'blur',
        },
    ],
    bank_account: [
        {
            validator: (rule: any, value: string, callback: Function) => {
                if (baTable.form.items!.type === 'bank' && !value) {
                    callback(new Error(t('paymentAccount.index.Please input field', { field: t('paymentAccount.index.bank_account') })))
                } else {
                    callback()
                }
            },
            trigger: 'blur',
        },
    ],
})

const handleSubmit = () => {
    if (!baTable.form.operate) {
        return
    }
    if (!formRef.value) {
        return
    }
    baTable.onSubmit(formRef.value)
}
</script>
