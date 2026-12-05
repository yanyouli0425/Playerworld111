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
                        prop="user_id"
                        :label="t('merchant.club.user_id')"
                        type="remoteSelect"
                        v-model="baTable.form.items!.user_id"
                        :input-attr="{
                            pk: 'id',
                            field: 'nickname_text',
                            remoteUrl: '/admin/user.User/index',
                        }"
                        :placeholder="t('merchant.club.Please select field', { field: t('merchant.club.user_id') })"
                    />

                    <el-form-item prop="club_name" :label="t('merchant.club.club_name')">
                        <el-input
                            v-model="baTable.form.items!.club_name"
                            type="string"
                            :placeholder="t('merchant.club.Please input field', { field: t('merchant.club.club_name') })"
                            maxlength="100"
                            show-word-limit
                        />
                    </el-form-item>

                    <el-form-item prop="leader_name" :label="t('merchant.club.leader_name')">
                        <el-input
                            v-model="baTable.form.items!.leader_name"
                            type="string"
                            :placeholder="t('merchant.club.Please input field', { field: t('merchant.club.leader_name') })"
                            maxlength="50"
                            show-word-limit
                        />
                    </el-form-item>

                    <el-form-item prop="leader_mobile" :label="t('merchant.club.leader_mobile')">
                        <el-input
                            v-model="baTable.form.items!.leader_mobile"
                            type="string"
                            :placeholder="t('merchant.club.Please input field', { field: t('merchant.club.leader_mobile') })"
                            maxlength="20"
                            show-word-limit
                        />
                    </el-form-item>

                    <el-form-item prop="leader_email" :label="t('merchant.club.leader_email')">
                        <el-input
                            v-model="baTable.form.items!.leader_email"
                            type="string"
                            :placeholder="t('merchant.club.Please input field', { field: t('merchant.club.leader_email') })"
                            maxlength="100"
                            show-word-limit
                        />
                    </el-form-item>

                    <FormItem prop="business_license" :label="t('merchant.club.business_license')" type="image" v-model="baTable.form.items!.business_license" />
                    <FormItem prop="logo" :label="t('merchant.club.logo')" type="image" v-model="baTable.form.items!.logo" />

                    <el-form-item prop="intro" :label="t('merchant.club.intro')">
                        <el-input
                            v-model="baTable.form.items!.intro"
                            type="string"
                            :placeholder="t('merchant.club.Please input field', { field: t('merchant.club.intro') })"
                            maxlength="255"
                            show-word-limit
                        />
                    </el-form-item>

                    <el-form-item prop="description" :label="t('merchant.club.description')">
                        <el-input
                            v-model="baTable.form.items!.description"
                            type="textarea"
                            :rows="5"
                            :placeholder="t('merchant.club.Please input field', { field: t('merchant.club.description') })"
                        />
                    </el-form-item>

                    <el-form-item prop="tag_ids" :label="t('merchant.club.tags')">
                        <el-select
                            v-model="baTable.form.items!.tag_ids"
                            multiple
                            filterable
                            clearable
                            style="width: 100%"
                            :placeholder="t('merchant.club.Please select field', { field: t('merchant.club.tags') })"
                        >
                            <el-option v-for="item in tagList" :key="item.id" :label="item.name" :value="item.id" />
                        </el-select>
                    </el-form-item>

                    <el-form-item prop="praise_rate" :label="t('merchant.club.praise_rate')">
                        <el-input-number v-model="baTable.form.items!.praise_rate" :min="0" :max="100" :precision="2" style="width: 100%" />
                    </el-form-item>

                    <el-form-item prop="experience_count" :label="t('merchant.club.experience_count')">
                        <el-input-number v-model="baTable.form.items!.experience_count" :min="0" :max="99999999" style="width: 100%" />
                    </el-form-item>

                    <el-form-item prop="platform_commission_rate" :label="t('merchant.club.platform_commission_rate')">
                        <el-input-number
                            v-model="baTable.form.items!.platform_commission_rate"
                            :min="0"
                            :max="1"
                            :precision="2"
                            :step="0.01"
                            style="width: 100%"
                            clearable
                            :placeholder="t('merchant.club.platform_commission_rate_placeholder')"
                        />
                        <div class="el-form-item__help">{{ t('merchant.club.platform_commission_rate_help') }}</div>
                    </el-form-item>
                    <el-form-item prop="game_zone_commission_rate" :label="t('merchant.club.game_zone_commission_rate')">
                        <el-input-number
                            v-model="baTable.form.items!.game_zone_commission_rate"
                            :min="0"
                            :max="1"
                            :precision="2"
                            :step="0.01"
                            style="width: 100%"
                            clearable
                            :placeholder="t('merchant.club.commission_rate_placeholder')"
                        />
                        <div class="el-form-item__help">{{ t('merchant.club.game_zone_commission_rate_help') }}</div>
                    </el-form-item>
                    <el-form-item prop="accompany_commission_rate" :label="t('merchant.club.accompany_commission_rate')">
                        <el-input-number
                            v-model="baTable.form.items!.accompany_commission_rate"
                            :min="0"
                            :max="1"
                            :precision="2"
                            :step="0.01"
                            style="width: 100%"
                            clearable
                            :placeholder="t('merchant.club.commission_rate_placeholder')"
                        />
                        <div class="el-form-item__help">{{ t('merchant.club.accompany_commission_rate_help') }}</div>
                    </el-form-item>

                    <FormItem
                        prop="status"
                        :label="t('merchant.club.status')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { disable: t('merchant.club.Disable'), enable: t('merchant.club.Enable') },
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
import { inject, reactive, ref, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import type baTableClass from '/@/utils/baTable'
import type { FormItemRule } from 'element-plus'
import FormItem from '/@/components/formItem/index.vue'
import { buildValidatorData } from '/@/utils/validate'
import { useConfig } from '/@/stores/config'
import createAxios from '/@/utils/axios'
import { indexUrl as tagIndexUrl } from '/@/api/backend/merchant/tag'

defineOptions({
    name: 'merchant/club/popupForm',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()
const tagList = ref<anyObj[]>([])

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    user_id: [buildValidatorData({ name: 'required', title: t('merchant.club.user_id') })],
    club_name: [buildValidatorData({ name: 'required', title: t('merchant.club.club_name') })],
    leader_name: [buildValidatorData({ name: 'required', title: t('merchant.club.leader_name') })],
    leader_mobile: [buildValidatorData({ name: 'required', title: t('merchant.club.leader_mobile') })],
    leader_email: [buildValidatorData({ name: 'required', title: t('merchant.club.leader_email') })],
    status: [buildValidatorData({ name: 'required', title: t('merchant.club.status') })],
})

onMounted(async () => {
    try {
        const res = await createAxios({
            url: tagIndexUrl,
            method: 'get',
            params: { limit: 1000 },
        })
        if (res.data && res.data.list) {
            tagList.value = res.data.list
        }
    } catch (e) {
        console.error(e)
    }
})
</script>

<style scoped lang="scss"></style>

