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
                    @keyup.enter="baTable.onSubmit(formRef)"
                    :model="baTable.form.items"
                    :label-position="config.layout.shrink ? 'top' : 'right'"
                    :label-width="baTable.form.labelWidth + 'px'"
                    :rules="rules"
                    v-if="!baTable.form.loading"
                >
                    <el-form-item prop="type" :label="t('splash.guide.type')">
                        <el-radio-group v-model="baTable.form.items!.type">
                            <el-radio-button label="splash">{{ t('splash.guide.Splash') }}</el-radio-button>
                            <el-radio-button label="guide">{{ t('splash.guide.Guide') }}</el-radio-button>
                        </el-radio-group>
                    </el-form-item>
                    <el-form-item prop="title" :label="t('splash.guide.title')">
                        <el-input
                            v-model="baTable.form.items!.title"
                            type="string"
                            :placeholder="t('splash.guide.Please input field', { field: t('splash.guide.title') })"
                        ></el-input>
                    </el-form-item>
                    <FormItem prop="image" :label="t('splash.guide.image')" type="image" v-model="baTable.form.items!.image" />
                    <el-form-item prop="duration" :label="t('splash.guide.duration')" v-if="baTable.form.items!.type === 'splash'">
                        <el-input-number v-model="baTable.form.items!.duration" :min="1" :max="60" />
                        <div class="form-item-tip">启动页显示时长，单位：秒</div>
                    </el-form-item>
                    <el-form-item prop="platform" :label="t('splash.guide.platform')">
                        <el-radio-group v-model="baTable.form.items!.platform">
                            <el-radio-button label="all">{{ t('splash.guide.All') }}</el-radio-button>
                            <el-radio-button label="ios">{{ t('splash.guide.iOS') }}</el-radio-button>
                            <el-radio-button label="android">{{ t('splash.guide.Android') }}</el-radio-button>
                        </el-radio-group>
                    </el-form-item>
                    <el-form-item prop="weigh" :label="t('splash.guide.weigh')">
                        <el-input-number v-model="baTable.form.items!.weigh" :min="0" />
                    </el-form-item>
                    <FormItem
                        prop="status"
                        :label="t('splash.guide.status')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { disable: t('splash.guide.Disable'), enable: t('splash.guide.Enable') },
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
    name: 'splash/guide/popupForm',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    type: [buildValidatorData({ name: 'required', title: t('splash.guide.type') })],
    title: [
        buildValidatorData({ name: 'required', title: t('splash.guide.title') }),
        { max: 100, message: t('splash.guide.title') + '长度不能超过100个字符', trigger: 'blur' },
    ],
    image: [buildValidatorData({ name: 'required', title: t('splash.guide.image') })],
    duration: [
        {
            validator: (rule: any, val: number | null | undefined, callback: Function) => {
                if (val === null || val === undefined) {
                    return callback()
                }
                const num = Number(val)
                if (isNaN(num)) {
                    return callback(new Error(t('splash.guide.duration') + '必须是数字'))
                }
                if (num < 1 || num > 60) {
                    return callback(new Error(t('splash.guide.duration') + '必须在1-60秒之间'))
                }
                return callback()
            },
            trigger: 'blur',
        },
    ],
    platform: [buildValidatorData({ name: 'required', title: t('splash.guide.platform') })],
    weigh: [buildValidatorData({ name: 'integer', title: t('splash.guide.weigh') })],
    status: [buildValidatorData({ name: 'required', title: t('splash.guide.status') })],
})
</script>

<style scoped lang="scss">
.form-item-tip {
    font-size: 12px;
    color: var(--el-text-color-secondary);
    margin-top: 4px;
}
</style>
