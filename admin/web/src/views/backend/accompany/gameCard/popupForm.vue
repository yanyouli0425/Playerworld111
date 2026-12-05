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
                    <el-form-item :label="t('accompany.gameCard.accompany_id')">
                        <el-input
                            :model-value="accompanyDisplayName"
                            disabled
                            :placeholder="t('accompany.gameCard.accompany_id')"
                        />
                    </el-form-item>
                    <FormItem
                        prop="game_id"
                        :label="t('accompany.gameCard.game_id')"
                        v-model="baTable.form.items!.game_id"
                        type="remoteSelect"
                        :placeholder="t('accompany.gameCard.Please select field', { field: t('accompany.gameCard.game_id') })"
                        :input-attr="{
                            pk: 'id',
                            field: 'name',
                            remoteUrl: '/admin/game.game/index',
                        }"
                    />
                    <FormItem
                        prop="type_id"
                        :label="t('accompany.gameCard.type_id')"
                        v-model="baTable.form.items!.type_id"
                        type="select"
                        :input-attr="{
                            clearable: false,
                            content: typeOptions,
                        }"
                    />
                    <FormItem
                        prop="level_id"
                        :label="t('accompany.gameCard.level_id')"
                        v-model="baTable.form.items!.level_id"
                        type="select"
                        :input-attr="{
                            clearable: false,
                            content: levelOptions,
                        }"
                    />
                    <el-form-item prop="price" :label="t('accompany.gameCard.price')">
                        <el-input-number
                            v-model="baTable.form.items!.price"
                            :min="0"
                            :precision="2"
                            :placeholder="t('accompany.gameCard.Please input field', { field: t('accompany.gameCard.price') })"
                        />
                    </el-form-item>
                    <el-form-item prop="rank_tag" :label="t('accompany.gameCard.rank_tag')">
                        <el-input
                            v-model="baTable.form.items!.rank_tag"
                            :placeholder="t('accompany.gameCard.Please input field', { field: t('accompany.gameCard.rank_tag') })"
                            maxlength="50"
                            show-word-limit
                        />
                    </el-form-item>
                    <el-form-item prop="intro" :label="t('accompany.gameCard.intro')">
                        <el-input
                            v-model="baTable.form.items!.intro"
                            type="textarea"
                            :rows="5"
                            :placeholder="t('accompany.gameCard.Please input field', { field: t('accompany.gameCard.intro') })"
                        ></el-input>
                    </el-form-item>
                    <!-- home_image 已废弃，平台不再维护该字段 -->
                    <FormItem
                        prop="voice_intro"
                        :label="t('accompany.gameCard.voice_intro')"
                        v-model="baTable.form.items!.voice_intro"
                        type="file"
                        :input-attr="{ accept: 'audio/*' }"
                    />
                    <el-form-item prop="voice_intro_duration" :label="t('accompany.gameCard.voice_intro_duration')">
                        <el-input-number
                            v-model="baTable.form.items!.voice_intro_duration"
                            :min="0"
                            :max="3600"
                            :placeholder="t('accompany.gameCard.Please input field', { field: t('accompany.gameCard.voice_intro_duration') })"
                        />
                    </el-form-item>
                    <FormItem
                        prop="home_photos"
                        :label="t('accompany.gameCard.home_photos')"
                        v-model="baTable.form.items!.home_photos"
                        type="images"
                        :input-attr="{ limit: 3 }"
                    />
                    <FormItem
                        prop="is_priority"
                        :label="t('accompany.gameCard.is_priority')"
                        v-model="baTable.form.items!.is_priority"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { 0: t('accompany.gameCard.No'), 1: t('accompany.gameCard.Yes') },
                        }"
                    />
                    <FormItem
                        prop="status"
                        :label="t('accompany.gameCard.status')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { disable: t('accompany.gameCard.Disable'), enable: t('accompany.gameCard.Enable') },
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
import { inject, reactive, ref, computed, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import type baTableClass from '/@/utils/baTable'
import type { FormItemRule } from 'element-plus'
import FormItem from '/@/components/formItem/index.vue'
import { buildValidatorData } from '/@/utils/validate'
import { useConfig } from '/@/stores/config'
import { getGameAccompanyOptions } from '/@/api/backend/accompany/gameCard'

defineOptions({
    name: 'accompany/gameCard/popupForm',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()

const gameAccompanyTypes = ref<any[]>([])
const typeOptions = ref<Record<string, string>>({})
const levelOptions = ref<Record<string, string>>({})

// 获取陪玩显示名称（用户昵称）- 使用 computed 确保响应式更新
const accompanyDisplayName = computed(() => {
    const items = baTable.form.items
    if (!items) return ''

    if (items.user && items.user.nickname) {
        return items.user.nickname
    }

    if (items.accompany && items.accompany.user_id) {
        return items.accompany.user_id.toString()
    }

    if (items.user_id) {
        return items.user_id.toString()
    }

    return ''
})

async function initGameAccompanyOptions(gameId?: number | string) {
    const items: any = baTable.form.items
    const id = Number(gameId ?? items?.game_id ?? 0)
    if (!id) {
        gameAccompanyTypes.value = []
        typeOptions.value = {}
        levelOptions.value = {}
        return
    }

    // 编辑时后端已在 row 中返回 game_accompany_types，优先用其同步渲染类型/等级选项，避免等 API 导致等级回显失败
    const fromRow = items?.game_accompany_types && Array.isArray(items.game_accompany_types) && items.game_accompany_types.length > 0
    if (fromRow) {
        gameAccompanyTypes.value = items.game_accompany_types
        const typeContent: Record<string, string> = {}
        for (const t of gameAccompanyTypes.value) {
            const typeId = t.type_id ?? 0
            if (!typeId) continue
            const label = t.type_label || t.type_name || ''
            if (label) typeContent[String(typeId)] = label
        }
        typeOptions.value = typeContent
        if (items.type_id && !gameAccompanyTypes.value.some((t: any) => Number(t.type_id ?? 0) === Number(items.type_id))) {
            items.type_id = undefined
            items.level_id = undefined
        }
        updateLevelOptions(false)
        if (items.type_id != null && items.type_id !== '') items.type_id = String(items.type_id)
        if (items.level_id != null && items.level_id !== '') items.level_id = String(items.level_id)
        return
    }

    try {
        const res: any = await getGameAccompanyOptions(id)
        const list = res.data?.data?.list ?? res.data?.list ?? res.list ?? []
        gameAccompanyTypes.value = Array.isArray(list) ? list : []

        const typeContent: Record<string, string> = {}
        for (const t of gameAccompanyTypes.value) {
            const typeId = t.type_id ?? 0
            if (!typeId) continue
            const label = t.type_label || t.type_name || ''
            if (label) typeContent[String(typeId)] = label
        }
        typeOptions.value = typeContent

        if (items && items.type_id && !gameAccompanyTypes.value.some((t: any) => Number(t.type_id ?? 0) === Number(items.type_id))) {
            items.type_id = undefined
            items.level_id = undefined
        }

        updateLevelOptions(false)
        if (items) {
            if (items.type_id != null && items.type_id !== '') items.type_id = String(items.type_id)
            if (items.level_id != null && items.level_id !== '') items.level_id = String(items.level_id)
        }
    } catch (e) {
        gameAccompanyTypes.value = []
        typeOptions.value = {}
        levelOptions.value = {}
    }
}

function updateLevelOptions(clearInvalid = true) {
    const items: any = baTable.form.items
    const currentTypeId = items?.type_id ? Number(items.type_id) : 0
    const levelsContent: Record<string, string> = {}

    if (currentTypeId && Array.isArray(gameAccompanyTypes.value)) {
        const currentType = gameAccompanyTypes.value.find((t: any) => Number(t.type_id ?? 0) === currentTypeId)
        if (currentType && Array.isArray(currentType.levels)) {
            for (const level of currentType.levels) {
                levelsContent[String(level.id)] = level.level_name || ''
            }
        }
    }

    levelOptions.value = levelsContent

    // 当前选择的等级不在新的等级列表中时，自动清空（仅在需要时触发）
    if (clearInvalid && items) {
        const currentLevelId = items.level_id
        if (!currentLevelId || !Object.prototype.hasOwnProperty.call(levelOptions.value, String(currentLevelId))) {
            items.level_id = undefined
        }
    }
}

watch(
    () => (baTable.form.items as any)?.game_id,
    (newVal, oldVal) => {
        const items: any = baTable.form.items
        if (items && oldVal != null && newVal != null && oldVal !== newVal) {
            items.game_accompany_types = undefined
        }
        initGameAccompanyOptions(newVal)
    },
    { immediate: true }
)

watch(
    () => (baTable.form.items as any)?.type_id,
    () => {
        // 用户切换陪玩类型时，根据新类型刷新等级选项，并在不匹配时清空 level_id
        updateLevelOptions(true)
    },
    { immediate: false }
)

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    game_id: [buildValidatorData({ name: 'required', title: t('accompany.gameCard.game_id') })],
    level_id: [buildValidatorData({ name: 'required', title: t('accompany.gameCard.level_id') })],
    price: [
        buildValidatorData({ name: 'required', title: t('accompany.gameCard.price') }),
        { type: 'number', min: 0, message: t('accompany.gameCard.price') + '必须大于等于0', trigger: 'blur' },
    ],
    status: [buildValidatorData({ name: 'required', title: t('accompany.gameCard.status') })],
})
</script>

<style scoped lang="scss"></style>
