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
                    <FormItem
                        prop="user_id"
                        :label="t('post.post.Publisher')"
                        type="remoteSelect"
                        v-model="baTable.form.items!.user_id"
                        :input-attr="{ pk: 'user.id', field: 'nickname', remoteUrl: '/admin/user.User/index' }"
                        :placeholder="t('post.post.Please select field', { field: t('post.post.Publisher') })"
                    />
                    <el-form-item prop="title" :label="t('post.post.title')">
                        <el-input
                            v-model="baTable.form.items!.title"
                            type="string"
                            :placeholder="t('post.post.Please input field', { field: t('post.post.title') })"
                        ></el-input>
                    </el-form-item>
                    <el-form-item prop="content" :label="t('post.post.content')">
                        <el-input
                            v-model="baTable.form.items!.content"
                            type="textarea"
                            :rows="6"
                            :placeholder="t('post.post.Please input field', { field: t('post.post.content') })"
                        ></el-input>
                    </el-form-item>
                    <FormItem
                        prop="media_type"
                        :label="t('post.post.media_type')"
                        v-model="baTable.form.items!.media_type"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { image: t('post.post.Image text'), video: t('post.post.Video') },
                        }"
                    />
                    <el-form-item v-if="baTable.form.items!.media_type !== 'video'" prop="images" :label="t('post.post.images')">
                        <FormItem type="images" v-model="baTable.form.items!.images" :input-attr="{ limit: 3 }" />
                        <div class="form-item-tip">{{ t('post.post.Images tip') }}</div>
                    </el-form-item>
                    <template v-if="baTable.form.items!.media_type === 'video'">
                        <el-form-item prop="video" :label="t('post.post.video')">
                            <FormItem type="file" v-model="baTable.form.items!.video" :input-attr="{ accept: 'video/*' }" />
                            <div class="form-item-tip">{{ t('post.post.Video tip') }}</div>
                        </el-form-item>
                        <el-form-item prop="video_cover" :label="t('post.post.video_cover')">
                            <FormItem type="image" v-model="baTable.form.items!.video_cover" />
                            <div class="form-item-tip">{{ t('post.post.Video cover tip') }}</div>
                        </el-form-item>
                    </template>
                    <el-form-item prop="audit_status" :label="t('post.post.audit_status')">
                        <el-radio-group v-model="baTable.form.items!.audit_status">
                            <el-radio-button label="pending">{{ t('post.post.Pending') }}</el-radio-button>
                            <el-radio-button label="pass">{{ t('post.post.Pass') }}</el-radio-button>
                            <el-radio-button label="reject">{{ t('post.post.Reject') }}</el-radio-button>
                        </el-radio-group>
                    </el-form-item>
                    <FormItem
                        prop="status"
                        :label="t('post.post.status')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { disable: t('post.post.Disable'), enable: t('post.post.Enable') },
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
    name: 'post/popupForm',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    user_id: [buildValidatorData({ name: 'required', title: t('post.post.Publisher') })],
    title: [
        buildValidatorData({ name: 'required', title: t('post.post.title') }),
        { max: 100, message: t('post.post.title') + '长度不能超过100个字符', trigger: 'blur' },
    ],
    media_type: [buildValidatorData({ name: 'required', title: t('post.post.media_type') })],
    images: [
        {
            validator: (rule: any, val: any, callback: Function) => {
                // 仅图文帖校验图片
                if (baTable.form.items!.media_type === 'video') {
                    return callback()
                }
                if (!val || (Array.isArray(val) && val.length === 0)) {
                    return callback(new Error(t('post.post.Please input field', { field: t('post.post.images') })))
                }
                if (Array.isArray(val) && val.length > 3) {
                    return callback(new Error(t('post.post.Images tip')))
                }
                return callback()
            },
            trigger: 'change',
        },
    ],
    video: [
        {
            validator: (rule: any, val: any, callback: Function) => {
                if (baTable.form.items!.media_type === 'video' && !val) {
                    return callback(new Error(t('post.post.Please input field', { field: t('post.post.video') })))
                }
                return callback()
            },
            trigger: 'change',
        },
    ],
    video_cover: [
        {
            validator: (rule: any, val: any, callback: Function) => {
                if (baTable.form.items!.media_type === 'video' && !val) {
                    return callback(new Error(t('post.post.Please input field', { field: t('post.post.video_cover') })))
                }
                return callback()
            },
            trigger: 'change',
        },
    ],
    audit_status: [buildValidatorData({ name: 'required', title: t('post.post.audit_status') })],
    status: [buildValidatorData({ name: 'required', title: t('post.post.status') })],
})
</script>

<style scoped lang="scss">
.form-item-tip {
    font-size: 12px;
    color: var(--el-text-color-secondary);
    margin-top: 4px;
}
</style>
