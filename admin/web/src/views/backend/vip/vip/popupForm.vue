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
                    @keyup.enter="baTable.onSubmit(formRef)"
                    :model="baTable.form.items"
                    :label-position="config.layout.shrink ? 'top' : 'right'"
                    :label-width="baTable.form.labelWidth + 'px'"
                    :rules="rules"
                    v-if="!baTable.form.loading"
                >
                    <el-form-item prop="name" :label="t('vip.vip.name')">
                        <el-input
                            v-model="baTable.form.items!.name"
                            type="string"
                            :placeholder="t('vip.vip.Please input field', { field: t('vip.vip.name') })"
                        ></el-input>
                    </el-form-item>
                    <!-- 原价/价格/折扣/时长暂不需要
                    <el-form-item prop="original_price" :label="t('vip.vip.original_price')">
                        <el-input-number v-model="baTable.form.items!.original_price" :min="0" :precision="2" :step="0.01" />
                    </el-form-item>
                    <el-form-item prop="price" :label="t('vip.vip.price')">
                        <el-input-number v-model="baTable.form.items!.price" :min="0" :precision="2" :step="0.01" />
                    </el-form-item>
                    <el-form-item prop="discount" :label="t('vip.vip.discount')">
                        <el-input-number v-model="baTable.form.items!.discount" :min="0" :max="1" :precision="2" :step="0.01" />
                    </el-form-item>
                    <el-form-item prop="duration" :label="t('vip.vip.duration')">
                        <el-input-number v-model="baTable.form.items!.duration" :min="1" />
                    </el-form-item>
                    -->
                    <FormItem
                        prop="consume_level_id"
                        :label="t('vip.vip.consumeLevel')"
                        type="remoteSelect"
                        v-model="baTable.form.items!.consume_level_id"
                        :input-attr="{
                            pk: 'id',
                            field: 'name',
                            remoteUrl: '/admin/consume.Level/index',
                        }"
                        :placeholder="t('vip.vip.Please select field', { field: t('vip.vip.consumeLevel') })"
                    />
                    <FormItem
                        prop="benefit_ids"
                        :label="t('vip.vip.benefits')"
                        type="remoteSelect"
                        v-model="baTable.form.items!.benefit_ids"
                        :key="'benefit-' + (baTable.form.items!.id ?? 'new')"
                        :input-attr="{
                            multiple: true,
                            pk: 'id',
                            field: 'name',
                            remoteUrl: '/admin/vip.Benefit/index',
                        }"
                        :placeholder="t('vip.vip.Please select field', { field: t('vip.vip.benefits') })"
                    />
                    <el-form-item prop="weigh" :label="t('vip.vip.weigh')">
                        <el-input-number v-model="baTable.form.items!.weigh" :min="0" />
                    </el-form-item>
                    <FormItem
                        prop="status"
                        :label="t('vip.vip.status')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { disable: t('vip.vip.Disable'), enable: t('vip.vip.Enable') },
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
    name: 'vip/popupForm',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    name: [
        buildValidatorData({ name: 'required', title: t('vip.vip.name') }),
        { max: 50, message: t('vip.vip.name') + '长度不能超过50个字符', trigger: 'blur' },
    ],
    // original_price: [buildValidatorData({ name: 'required', title: t('vip.vip.original_price') })],
    // price: [buildValidatorData({ name: 'required', title: t('vip.vip.price') })],
    // discount: [buildValidatorData({ name: 'required', title: t('vip.vip.discount') })],
    // duration: [buildValidatorData({ name: 'required', title: t('vip.vip.duration') })],
    consume_level_id: [buildValidatorData({ name: 'required', title: t('vip.vip.consumeLevel') })],
    weigh: [buildValidatorData({ name: 'integer', title: t('vip.vip.weigh') })],
    status: [buildValidatorData({ name: 'required', title: t('vip.vip.status') })],
})
</script>

<style scoped lang="scss"></style>
