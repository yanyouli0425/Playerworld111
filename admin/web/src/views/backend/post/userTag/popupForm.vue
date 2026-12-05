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
                    <FormItem
                        prop="user_id"
                        :label="t('post.userTag.User')"
                        type="remoteSelect"
                        v-model="baTable.form.items!.user_id"
                        :input-attr="{ pk: 'user.id', field: 'username', remoteUrl: '/admin/user.User/index' }"
                        :placeholder="t('post.userTag.Please select field', { field: t('post.userTag.User') })"
                    />
                    <div class="form-item-tip">后台添加时可不填，留空表示系统标签</div>
                    <el-form-item prop="name" :label="t('post.userTag.name')">
                        <el-input
                            v-model="baTable.form.items!.name"
                            type="string"
                            :placeholder="t('post.userTag.Please input field', { field: t('post.userTag.name') })"
                        ></el-input>
                    </el-form-item>
                    <el-form-item prop="audit_status" :label="t('post.userTag.audit_status')">
                        <el-radio-group v-model="baTable.form.items!.audit_status">
                            <el-radio-button label="pending">{{ t('post.userTag.Pending') }}</el-radio-button>
                            <el-radio-button label="pass">{{ t('post.userTag.Pass') }}</el-radio-button>
                            <el-radio-button label="reject">{{ t('post.userTag.Reject') }}</el-radio-button>
                        </el-radio-group>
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
import { inject, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import type baTableClass from '/@/utils/baTable'
import type { FormItemRule } from 'element-plus'
import FormItem from '/@/components/formItem/index.vue'
import { buildValidatorData } from '/@/utils/validate'
import { useConfig } from '/@/stores/config'

defineOptions({
    name: 'post/userTag/popupForm',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    name: [
        buildValidatorData({ name: 'required', title: t('post.userTag.name') }),
        { max: 50, message: t('post.userTag.name') + '长度不能超过50个字符', trigger: 'blur' },
    ],
    audit_status: [buildValidatorData({ name: 'required', title: t('post.userTag.audit_status') })],
})
</script>

<style scoped lang="scss">
.form-item-tip {
    font-size: 12px;
    color: var(--el-text-color-secondary);
    margin-top: 4px;
    margin-bottom: 12px;
}
</style>
