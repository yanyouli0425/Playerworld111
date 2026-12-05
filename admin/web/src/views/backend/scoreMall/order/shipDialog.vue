<template>
    <!-- 发货对话框 -->
    <el-dialog
        class="ba-operate-dialog"
        :close-on-click-modal="false"
        :destroy-on-close="true"
        :model-value="baTable.form.operate === 'ship'"
        @close="baTable.toggleForm"
    >
        <template #header>
            <div class="title" v-drag="['.ba-operate-dialog', '.el-dialog__header']" v-zoom="'.ba-operate-dialog'">
                {{ t('scoreMall.order.Ship') }}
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
                    :model="formData"
                    :label-position="config.layout.shrink ? 'top' : 'right'"
                    :label-width="baTable.form.labelWidth + 'px'"
                    :rules="rules"
                    v-if="!baTable.form.loading"
                >
                    <el-form-item prop="express_company_id" :label="t('scoreMall.order.express_company_id')">
                        <el-select
                            v-model="formData.express_company_id"
                            :placeholder="t('scoreMall.order.Please select field', { field: t('scoreMall.order.express_company_id') })"
                            filterable
                            clearable
                        >
                            <el-option v-for="item in expressCompanyList" :key="item.id" :label="item.name" :value="item.id" />
                        </el-select>
                    </el-form-item>
                    <el-form-item prop="express_no" :label="t('scoreMall.order.express_no')">
                        <el-input
                            v-model="formData.express_no"
                            type="string"
                            :placeholder="t('scoreMall.order.Please input field', { field: t('scoreMall.order.express_no') })"
                        ></el-input>
                    </el-form-item>
                </el-form>
            </div>
        </el-scrollbar>
        <template #footer>
            <div>
                <el-button @click="baTable.toggleForm('')">{{ t('Cancel') }}</el-button>
                <el-button v-blur :loading="baTable.form.submitLoading" @click="onSubmit" type="primary">
                    {{ t('Save') }}
                </el-button>
            </div>
        </template>
    </el-dialog>
</template>

<script setup lang="ts">
import { inject, reactive, ref, onMounted, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import type baTableClass from '/@/utils/baTable'
import type { FormItemRule } from 'element-plus'
import { buildValidatorData } from '/@/utils/validate'
import { useConfig } from '/@/stores/config'
import createAxios from '/@/utils/axios'
import { url as expressCompanyUrl } from '/@/api/backend/scoreMall/expressCompany'

defineOptions({
    name: 'scoreMall/order/shipDialog',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()
const expressCompanyList = ref<any[]>([])
const formData = ref<{
    express_company_id: number | undefined
    express_no: string
}>({
    express_company_id: undefined,
    express_no: '',
})

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    express_company_id: [buildValidatorData({ name: 'required', title: t('scoreMall.order.express_company_id') })],
    express_no: [
        buildValidatorData({ name: 'required', title: t('scoreMall.order.express_no') }),
        {
            max: 50,
            message: t('scoreMall.order.Length cannot exceed 50 characters'),
            trigger: 'blur',
        },
    ],
})

// 监听表单打开，重置表单数据
watch(
    () => baTable.form.operate,
    (val) => {
        if (val === 'ship') {
            formData.value = {
                express_company_id: undefined,
                express_no: '',
            }
        }
    }
)

const onSubmit = async () => {
    if (!formRef.value) {
        console.error('formRef is null')
        return
    }
    
    await formRef.value.validate(async (valid: boolean) => {
        if (valid) {
            const row = baTable.form.items
            if (!row || !row.id) {
                baTable.toggleForm('')
                return
            }

            const submitData = { id: row.id, ...formData.value }
            baTable.form.submitLoading = true
            try {
                const res = await baTable.api.postData('ship', submitData)
                if (res.code == 1) {
                    baTable.onTableHeaderAction('refresh', {})
                    baTable.toggleForm('')
                }
            } catch (error) {
                console.error(error)
            } finally {
                baTable.form.submitLoading = false
            }
        }
    })
}

onMounted(async () => {
    // 加载快递公司列表
    try {
        const res = await createAxios({
            url: expressCompanyUrl(),
            method: 'get',
            params: { limit: 1000 },
        })
        if (res.data && res.data.list) {
            expressCompanyList.value = res.data.list.filter((item: any) => item.status === 'enable')
        }
    } catch (error) {
        console.error('Failed to load express company list:', error)
    }
})
</script>

<style scoped lang="scss"></style>
