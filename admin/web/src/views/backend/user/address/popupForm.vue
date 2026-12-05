<template>
    <!-- 对话框表单 -->
    <el-dialog
        class="ba-operate-dialog"
        :close-on-click-modal="false"
        :destroy-on-close="true"
        :model-value="['Add', 'Edit'].includes(baTable.form.operate!)"
        @close="baTable.toggleForm"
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
                        prop="user_id"
                        :label="t('user.address.user_id')"
                        v-model="baTable.form.items!.user_id"
                        type="remoteSelect"
                        :placeholder="t('user.address.Please select field', { field: t('user.address.user_id') })"
                        :input-attr="{
                            pk: 'user.id',
                            field: 'nickname',
                            remoteUrl: '/admin/user.User/index',
                        }"
                    />
                    <el-form-item prop="receiver_name" :label="t('user.address.receiver_name')">
                        <el-input
                            v-model="baTable.form.items!.receiver_name"
                            type="string"
                            :placeholder="t('user.address.Please input field', { field: t('user.address.receiver_name') })"
                        ></el-input>
                    </el-form-item>
                    <el-form-item prop="receiver_mobile" :label="t('user.address.receiver_mobile')">
                        <el-input
                            v-model="baTable.form.items!.receiver_mobile"
                            type="string"
                            :placeholder="t('user.address.Please input field', { field: t('user.address.receiver_mobile') })"
                        ></el-input>
                    </el-form-item>
                    <FormItem
                        prop="city"
                        :label="t('user.address.city')"
                        v-model="baTable.form.items!.city"
                        type="city"
                        :input-attr="{ maxlength: 100 }"
                    />
                    <el-form-item prop="address" :label="t('user.address.address')">
                        <el-input
                            v-model="baTable.form.items!.address"
                            type="textarea"
                            :rows="3"
                            :placeholder="t('user.address.Please input field', { field: t('user.address.address') })"
                        ></el-input>
                    </el-form-item>
                    <el-form-item prop="postal_code" :label="t('user.address.postal_code')">
                        <el-input
                            v-model="baTable.form.items!.postal_code"
                            type="string"
                            :maxlength="10"
                            :placeholder="t('user.address.Please input field', { field: t('user.address.postal_code') })"
                        ></el-input>
                    </el-form-item>
                    <FormItem
                        prop="is_default"
                        :label="t('user.address.is_default')"
                        v-model="baTable.form.items!.is_default"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { 0: t('user.address.No'), 1: t('user.address.Yes') },
                        }"
                    />
                    <FormItem
                        prop="status"
                        :label="t('user.address.status')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { disable: t('user.address.Disable'), enable: t('user.address.Enable') },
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
    name: 'user/address/popupForm',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    user_id: [buildValidatorData({ name: 'required', title: t('user.address.user_id') })],
    receiver_name: [
        buildValidatorData({ name: 'required', title: t('user.address.receiver_name') }),
        {
            validator: (rule: any, value: any, callback: Function) => {
                if (value && value.length > 50) {
                    callback(new Error(t('user.address.receiver_name') + '长度不能超过50个字符'))
                } else {
                    callback()
                }
            },
            trigger: 'blur',
        },
    ],
    receiver_mobile: [buildValidatorData({ name: 'required', title: t('user.address.receiver_mobile') }), buildValidatorData({ name: 'mobile', title: t('user.address.receiver_mobile') })],
    city: [
        buildValidatorData({ name: 'required', title: t('user.address.city') }),
        {
            validator: (rule: any, value: any, callback: Function) => {
                if (!value) {
                    callback()
                    return
                }
                // 城市选择器可能返回数组或字符串
                let cityStr = ''
                if (Array.isArray(value)) {
                    // 如果是数组，转换为字符串格式（如：北京市/北京市/东城区）
                    cityStr = value.join('/')
                } else if (typeof value === 'string') {
                    cityStr = value
                }
                if (cityStr && cityStr.length > 100) {
                    callback(new Error(t('user.address.city') + '长度不能超过100个字符'))
                } else {
                    callback()
                }
            },
            trigger: 'blur',
        },
    ],
    address: [
        buildValidatorData({ name: 'required', title: t('user.address.address') }),
        {
            validator: (rule: any, value: any, callback: Function) => {
                if (value && value.length > 255) {
                    callback(new Error(t('user.address.address') + '长度不能超过255个字符'))
                } else {
                    callback()
                }
            },
            trigger: 'blur',
        },
    ],
    postal_code: [
        {
            validator: (rule: any, value: any, callback: Function) => {
                if (value && value.length > 10) {
                    callback(new Error(t('user.address.postal_code') + '长度不能超过10个字符'))
                } else {
                    callback()
                }
            },
            trigger: 'blur',
        },
    ],
    status: [buildValidatorData({ name: 'required', title: t('user.address.status') })],
})
</script>

<style scoped lang="scss"></style>
