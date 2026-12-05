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
                    <FormItem
                        prop="type"
                        :label="t('user.paymentAccount.type')"
                        v-model="baTable.form.items!.type"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { 
                                wechat: t('user.paymentAccount.Wechat'), 
                                alipay: t('user.paymentAccount.Alipay'),
                                bank: t('user.paymentAccount.BankCard'),
                            },
                        }"
                    />
                    <el-form-item 
                        prop="account" 
                        :label="t('user.paymentAccount.account')"
                        v-if="baTable.form.items!.type !== 'bank'"
                    >
                        <el-input
                            v-model="baTable.form.items!.account"
                            type="string"
                            :placeholder="t('user.paymentAccount.Please input field', { field: t('user.paymentAccount.account') })"
                        ></el-input>
                    </el-form-item>
                    <el-form-item prop="real_name" :label="t('user.paymentAccount.real_name')">
                        <el-input
                            v-model="baTable.form.items!.real_name"
                            type="string"
                            :placeholder="t('user.paymentAccount.Please input field', { field: t('user.paymentAccount.real_name') })"
                        ></el-input>
                    </el-form-item>
                    <el-form-item
                        prop="mobile"
                        :label="t('user.paymentAccount.mobile')"
                        v-if="baTable.form.items!.type === 'wechat'"
                    >
                        <el-input
                            v-model="baTable.form.items!.mobile"
                            type="string"
                            :placeholder="t('user.paymentAccount.Please input field', { field: t('user.paymentAccount.mobile') })"
                        ></el-input>
                    </el-form-item>
                    <el-form-item
                        prop="bank_name"
                        :label="t('user.paymentAccount.bank_name')"
                        v-if="baTable.form.items!.type === 'bank'"
                    >
                        <el-input
                            v-model="baTable.form.items!.bank_name"
                            type="string"
                            :placeholder="t('user.paymentAccount.Please input field', { field: t('user.paymentAccount.bank_name') })"
                        ></el-input>
                    </el-form-item>
                    <el-form-item
                        prop="bank_account"
                        :label="t('user.paymentAccount.bank_account')"
                        v-if="baTable.form.items!.type === 'bank'"
                    >
                        <el-input
                            v-model="baTable.form.items!.bank_account"
                            type="string"
                            :placeholder="t('user.paymentAccount.Please input field', { field: t('user.paymentAccount.bank_account') })"
                        ></el-input>
                    </el-form-item>
                    <FormItem
                        prop="qr_code"
                        :label="t('user.paymentAccount.qr_code')"
                        v-model="baTable.form.items!.qr_code"
                        type="image"
                        v-if="baTable.form.items!.type !== 'bank'"
                    />
                    <FormItem
                        prop="status"
                        :label="t('user.paymentAccount.status')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { enable: t('user.paymentAccount.Enable'), disable: t('user.paymentAccount.Disable') },
                        }"
                    />
                    <FormItem
                        prop="is_default"
                        :label="t('user.paymentAccount.is_default')"
                        v-model="baTable.form.items!.is_default"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { 1: t('user.paymentAccount.Yes'), 0: t('user.paymentAccount.No') },
                        }"
                    />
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
import { inject, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import type baTableClass from '/@/utils/baTable'
import type { FormItemRule } from 'element-plus'
import FormItem from '/@/components/formItem/index.vue'
import { buildValidatorData } from '/@/utils/validate'
import { useConfig } from '/@/stores/config'

defineOptions({
    name: 'user/paymentAccount/popupForm',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    type: [buildValidatorData({ name: 'required', title: t('user.paymentAccount.type') })],
    account: [
        {
            validator: (rule: any, value: string, callback: Function) => {
                if (baTable.form.items!.type !== 'bank' && !value) {
                    callback(new Error(t('user.paymentAccount.Please input field', { field: t('user.paymentAccount.account') })))
                } else {
                    callback()
                }
            },
            trigger: 'blur',
        },
    ],
    real_name: [buildValidatorData({ name: 'required', title: t('user.paymentAccount.real_name') })],
    bank_name: [
        {
            validator: (rule: any, value: string, callback: Function) => {
                if (baTable.form.items!.type === 'bank' && !value) {
                    callback(new Error(t('user.paymentAccount.Please input field', { field: t('user.paymentAccount.bank_name') })))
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
                    callback(new Error(t('user.paymentAccount.Please input field', { field: t('user.paymentAccount.bank_account') })))
                } else {
                    callback()
                }
            },
            trigger: 'blur',
        },
    ],
    status: [buildValidatorData({ name: 'required', title: t('user.paymentAccount.status') })],
})
</script>

<style scoped lang="scss"></style>
