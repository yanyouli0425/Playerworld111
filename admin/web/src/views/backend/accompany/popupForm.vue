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
                        :label="t('accompany.accompany.user_id')"
                        v-model="baTable.form.items!.user_id"
                        type="remoteSelect"
                        :placeholder="t('accompany.accompany.Please select field', { field: t('accompany.accompany.user_id') })"
                        :input-attr="{
                            pk: 'user.id',
                            field: 'nickname',
                            remoteUrl: '/admin/user.User/index',
                        }"
                    />
                    <FormItem
                        prop="type_id"
                        :label="t('accompany.accompany.type_id')"
                        v-model="baTable.form.items!.type_id"
                        type="remoteSelect"
                        :placeholder="t('accompany.accompany.Please select field', { field: t('accompany.accompany.type_id') })"
                        :input-attr="{
                            pk: 'id',
                            field: 'name',
                            remoteUrl: '/admin/accompany.type/index',
                        }"
                    />
                    <el-form-item prop="mobile" :label="t('accompany.accompany.mobile')">
                        <el-input
                            v-model="baTable.form.items!.mobile"
                            type="string"
                            :placeholder="t('accompany.accompany.Please input field', { field: t('accompany.accompany.mobile') })"
                        ></el-input>
                    </el-form-item>
                    <el-form-item prop="email" :label="t('accompany.accompany.email')">
                        <el-input
                            v-model="baTable.form.items!.email"
                            type="string"
                            :placeholder="t('accompany.accompany.Please input field', { field: t('accompany.accompany.email') })"
                        ></el-input>
                    </el-form-item>
                    <el-form-item prop="birthday" :label="t('accompany.accompany.birthday')">
                        <el-date-picker
                            v-model="baTable.form.items!.birthday"
                            type="date"
                            value-format="X"
                            :placeholder="t('accompany.accompany.Please select field', { field: t('accompany.accompany.birthday') })"
                        />
                    </el-form-item>
                    <FormItem
                        prop="voice_auth"
                        :label="t('accompany.accompany.voice_auth')"
                        v-model="baTable.form.items!.voice_auth"
                        type="file"
                        :input-attr="{ accept: 'audio/*' }"
                    />
                    <FormItem
                        prop="real_photo"
                        :label="t('accompany.accompany.real_photo')"
                        v-model="baTable.form.items!.real_photo"
                        type="image"
                    />
                    <el-form-item prop="rating" :label="t('accompany.accompany.rating')">
                        <el-input-number
                            v-model="baTable.form.items!.rating"
                            :min="0"
                            :max="5"
                            :precision="1"
                            :step="0.1"
                            :placeholder="t('accompany.accompany.Please input field', { field: t('accompany.accompany.rating') })"
                        />
                    </el-form-item>
                    <el-form-item prop="order_count" :label="t('accompany.accompany.order_count')">
                        <el-input-number
                            v-model="baTable.form.items!.order_count"
                            :min="0"
                            :placeholder="t('accompany.accompany.Please input field', { field: t('accompany.accompany.order_count') })"
                        />
                    </el-form-item>
                    <FormItem
                        prop="online_status"
                        :label="t('accompany.accompany.online_status')"
                        v-model="baTable.form.items!.online_status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { online: t('accompany.accompany.Online'), offline: t('accompany.accompany.Offline') },
                        }"
                    />
                    <FormItem
                        prop="status"
                        :label="t('accompany.accompany.status')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { disable: t('Disable'), enable: t('Enable') },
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
    name: 'accompany/popupForm',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    user_id: [buildValidatorData({ name: 'required', title: t('accompany.accompany.user_id') })],
    type_id: [buildValidatorData({ name: 'required', title: t('accompany.accompany.type_id') })],
    mobile: [
        buildValidatorData({ name: 'required', title: t('accompany.accompany.mobile') }),
        { pattern: /^1[3-9]\d{9}$/, message: t('accompany.accompany.mobile') + '格式不正确', trigger: 'blur' },
    ],
    email: [
        buildValidatorData({ name: 'required', title: t('accompany.accompany.email') }),
        { type: 'email', message: t('accompany.accompany.email') + '格式不正确', trigger: 'blur' },
    ],
    status: [buildValidatorData({ name: 'required', title: t('accompany.accompany.status') })],
})
</script>

<style scoped lang="scss"></style>
