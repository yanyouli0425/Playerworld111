<template>
    <!-- 对话框表单 -->
    <el-dialog
        class="ba-operate-dialog"
        :close-on-click-modal="false"
        :destroy-on-close="true"
        :model-value="['Add', 'Edit'].includes(baTable.form.operate!)"
        @close="baTable.toggleForm"
        width="70%"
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
                    <el-form-item prop="title" :label="t('activity.activity.title')">
                        <el-input v-model="baTable.form.items!.title" :placeholder="t('activity.activity.Please input field', { field: t('activity.activity.title') })" />
                    </el-form-item>

                    <el-form-item prop="type" :label="t('activity.activity.type')">
                        <el-radio-group v-model="baTable.form.items!.type">
                            <el-radio value="normal">{{ t('activity.activity.type_normal') }}</el-radio>
                            <el-radio value="lottery">{{ t('activity.activity.type_lottery') }}</el-radio>
                            <el-radio value="guaranteed">{{ t('activity.activity.type_guaranteed') }}</el-radio>
                        </el-radio-group>
                    </el-form-item>

                    <el-form-item prop="participation_type" :label="t('activity.activity.participation_type')">
                        <el-radio-group v-model="baTable.form.items!.participation_type">
                            <el-radio value="direct">{{ t('activity.activity.participation_direct') }}</el-radio>
                            <el-radio value="post_tag">{{ t('activity.activity.participation_post_tag') }}（自动报名）</el-radio>
                            <el-radio value="post_view">{{ t('activity.activity.participation_post_view') }}（自动报名）</el-radio>
                        </el-radio-group>
                        <div v-if="baTable.form.items!.participation_type !== 'direct'" class="participation-tip">
                            <el-text type="info" size="small">
                                用户满足条件后系统自动添加报名，报名信息使用用户的昵称和手机号
                            </el-text>
                        </div>
                    </el-form-item>

                    <FormItem
                        v-if="baTable.form.items!.participation_type === 'post_tag'"
                        prop="participation_tag_id"
                        :label="t('activity.activity.participation_tag_id')"
                        type="remoteSelect"
                        v-model="baTable.form.items!.participation_tag_id"
                        :input-attr="{
                            pk: 'id',
                            field: 'name',
                            remoteUrl: '/admin/post.UserTag/index',
                            params: { audit_status: 'pass' },
                        }"
                        :placeholder="t('activity.activity.Please select field', { field: t('activity.activity.participation_tag_id') })"
                    />

                    <el-form-item v-if="baTable.form.items!.participation_type === 'post_view'" prop="participation_view_count" :label="t('activity.activity.participation_view_count')">
                        <el-input-number v-model="baTable.form.items!.participation_view_count" :min="1" />
                        <el-text type="info" size="small" style="margin-left: 10px;">用户帖子浏览量达到此数值时自动报名</el-text>
                    </el-form-item>

                    <FormItem prop="cover" :label="t('activity.activity.cover')" type="image" v-model="baTable.form.items!.cover" />

                    <el-form-item prop="description" :label="t('activity.activity.description')">
                        <el-input v-model="baTable.form.items!.description" type="textarea" :rows="3" :placeholder="t('activity.activity.Please input field', { field: t('activity.activity.description') })" />
                    </el-form-item>

                    <FormItem prop="detail" :label="t('activity.activity.detail')" type="editor" v-model="baTable.form.items!.detail" />

                    <el-form-item prop="start_time" :label="t('activity.activity.start_time')">
                        <el-date-picker v-model="baTable.form.items!.start_time" type="datetime" :placeholder="t('activity.activity.Please select')" value-format="YYYY-MM-DD HH:mm:ss" />
                    </el-form-item>

                    <el-form-item prop="end_time" :label="t('activity.activity.end_time')">
                        <el-date-picker v-model="baTable.form.items!.end_time" type="datetime" :placeholder="t('activity.activity.Please select')" value-format="YYYY-MM-DD HH:mm:ss" />
                    </el-form-item>

                    <!-- 奖励列表 -->
                    <el-form-item v-if="baTable.form.items!.type !== 'normal'" :label="t('activity.activity.rewards')">
                        <div class="rewards-container">
                            <!-- 奖励配置说明 -->
                            <el-alert
                                :title="baTable.form.items!.type === 'lottery' ? '抽奖活动说明' : '百分百中奖说明'"
                                type="info"
                                :closable="false"
                                style="margin-bottom: 10px"
                            >
                                <template #default>
                                    <div v-if="baTable.form.items!.type === 'lottery'" class="reward-tips">
                                        <p>1. <b>奖励数量</b>：表示该奖品可中奖人数，活动结束后系统将从报名用户中随机抽取对应数量的中奖者</p>
                                        <p>2. <b>奖励权重</b>：数值越大越优先分配，如设置一等奖权重100，二等奖权重50，则先分配一等奖</p>
                                        <p>3. <b>奖励数值</b>：积分/钻石奖励时填写具体数量，线下礼物时可为0</p>
                                        <p>4. <b>奖励名称</b>：线下礼物必填礼物名称，积分/钻石可留空（系统自动生成）</p>
                                    </div>
                                    <div v-else class="reward-tips">
                                        <p style="color: #E6A23C; font-weight: bold;">重要提示：所有奖励数量的总和必须 ≥ 预期报名人数，才能确保每个参与者都中奖！</p>
                                        <p>1. <b>奖励数量</b>：表示该奖品的总数量，按报名时间先后顺序分配，先报名先得</p>
                                        <p>2. <b>奖励权重</b>：数值越大越优先分配，如设置一等奖权重100，二等奖权重50，则先分配一等奖</p>
                                        <p>3. <b>奖励数值</b>：积分/钻石奖励时填写具体数量，线下礼物时可为0</p>
                                        <p>4. <b>奖励名称</b>：线下礼物必填礼物名称，积分/钻石可留空（系统自动生成）</p>
                                        <p>5. 建议设置一个"参与奖"作为兜底奖品，数量设置足够大（如9999），确保人人有奖</p>
                                        <p style="color: #909399;">示例：一等奖(数量2) + 二等奖(数量5) + 参与奖(数量9999) = 可满足10006人参与</p>
                                    </div>
                                </template>
                            </el-alert>
                            <el-table :data="baTable.form.items!.rewards" border style="width: 100%" class="reward-table">
                                <el-table-column :label="t('activity.activity.reward_type')" min-width="130">
                                    <template #header>
                                        <span>{{ t('activity.activity.reward_type') }}</span>
                                        <el-tooltip :content="t('activity.activity.reward_type_tooltip')" placement="top">
                                            <el-icon style="margin-left: 4px; cursor: help;"><QuestionFilled /></el-icon>
                                        </el-tooltip>
                                    </template>
                                    <template #default="scope">
                                        <el-select v-model="scope.row.reward_type" style="width: 100%" @change="onRewardTypeChange(scope.row)">
                                            <el-option label="积分" value="score" />
                                            <el-option label="钻石" value="diamond" />
                                            <el-option :label="t('activity.activity.reward_type_coupon')" value="coupon" />
                                            <el-option label="线下礼物" value="gift" />
                                        </el-select>
                                    </template>
                                </el-table-column>
                                <el-table-column :label="t('activity.activity.reward_name')" min-width="140">
                                    <template #header>
                                        <span>{{ t('activity.activity.reward_name') }}</span>
                                        <el-tooltip content="线下礼物必填名称，积分/钻石可留空" placement="top">
                                            <el-icon style="margin-left: 4px; cursor: help;"><QuestionFilled /></el-icon>
                                        </el-tooltip>
                                    </template>
                                    <template #default="scope">
                                        <el-input
                                            v-model="scope.row.reward_name"
                                            :placeholder="
                                                scope.row.reward_type === 'gift'
                                                    ? '必填礼物名称'
                                                    : scope.row.reward_type === 'coupon'
                                                      ? t('activity.activity.coupon_name_optional')
                                                      : '可为空'
                                            "
                                        />
                                    </template>
                                </el-table-column>
                                <el-table-column :label="t('activity.activity.reward_value')" min-width="140">
                                    <template #header>
                                        <span>{{ t('activity.activity.reward_value') }}</span>
                                        <el-tooltip :content="t('activity.activity.reward_value_tip')" placement="top">
                                            <el-icon style="margin-left: 4px; cursor: help;"><QuestionFilled /></el-icon>
                                        </el-tooltip>
                                    </template>
                                    <template #default="scope">
                                        <FormItem
                                            v-if="scope.row.reward_type === 'coupon'"
                                            label=""
                                            type="remoteSelect"
                                            v-model="scope.row.reward_value"
                                            class="reward-coupon-select"
                                            :input-attr="{
                                                pk: 'id',
                                                field: 'name',
                                                remoteUrl: '/admin/coupon.Coupon/index',
                                            }"
                                            :placeholder="t('activity.activity.select_coupon_template')"
                                        />
                                        <el-input-number
                                            v-else
                                            v-model="scope.row.reward_value"
                                            :min="0"
                                            :disabled="scope.row.reward_type === 'gift'"
                                            style="width: 100%"
                                        />
                                    </template>
                                </el-table-column>
                                <el-table-column :label="t('activity.activity.reward_quantity')" min-width="140">
                                    <template #header>
                                        <span>{{ t('activity.activity.reward_quantity') }}</span>
                                        <el-tooltip :content="baTable.form.items!.type === 'lottery' ? '可中奖人数' : '奖品总数量'" placement="top">
                                            <el-icon style="margin-left: 4px; cursor: help;"><QuestionFilled /></el-icon>
                                        </el-tooltip>
                                    </template>
                                    <template #default="scope">
                                        <el-input-number v-model="scope.row.reward_quantity" :min="1" style="width: 100%" />
                                    </template>
                                </el-table-column>
                                <el-table-column :label="t('activity.activity.reward_weigh')" min-width="130">
                                    <template #header>
                                        <span>{{ t('activity.activity.reward_weigh') }}</span>
                                        <el-tooltip content="数值越大越优先分配" placement="top">
                                            <el-icon style="margin-left: 4px; cursor: help;"><QuestionFilled /></el-icon>
                                        </el-tooltip>
                                    </template>
                                    <template #default="scope">
                                        <el-input-number v-model="scope.row.weigh" :min="0" style="width: 100%" />
                                    </template>
                                </el-table-column>
                                <el-table-column :label="t('activity.activity.Operate')" width="90" fixed="right">
                                    <template #default="scope">
                                        <el-button type="danger" size="small" @click="removeReward(scope.$index)">删除</el-button>
                                    </template>
                                </el-table-column>
                            </el-table>
                            <el-button type="primary" @click="addReward" style="margin-top: 10px">添加奖励</el-button>
                        </div>
                    </el-form-item>

                    <el-form-item prop="weigh" :label="t('activity.activity.weigh')">
                        <el-input-number v-model="baTable.form.items!.weigh" :min="0" />
                    </el-form-item>

                    <FormItem
                        prop="status"
                        :label="t('activity.activity.status')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { disable: t('activity.activity.Disable'), enable: t('activity.activity.Enable') },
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
import { QuestionFilled } from '@element-plus/icons-vue'

defineOptions({
    name: 'activity/index/popupForm',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    title: [buildValidatorData({ name: 'required', title: t('activity.activity.title') })],
    type: [buildValidatorData({ name: 'required', title: t('activity.activity.type') })],
    cover: [buildValidatorData({ name: 'required', title: t('activity.activity.cover') })],
    start_time: [buildValidatorData({ name: 'required', title: t('activity.activity.start_time') })],
    end_time: [buildValidatorData({ name: 'required', title: t('activity.activity.end_time') })],
    participation_type: [buildValidatorData({ name: 'required', title: t('activity.activity.participation_type') })],
    status: [buildValidatorData({ name: 'required', title: t('activity.activity.status') })],
})

const addReward = () => {
    if (!baTable.form.items!.rewards) {
        baTable.form.items!.rewards = []
    }
    baTable.form.items!.rewards.push({
        reward_type: 'score',
        reward_name: '',
        reward_value: 0,
        reward_quantity: 1,
        weigh: 0,
    })
}

const removeReward = (index: number) => {
    baTable.form.items!.rewards.splice(index, 1)
}

const onRewardTypeChange = (row: any) => {
    if (row.reward_type === 'coupon') {
        row.reward_value = undefined
    } else if (row.reward_type === 'gift') {
        row.reward_value = 0
    } else {
        row.reward_value = row.reward_value ? Number(row.reward_value) : 0
    }
}
</script>

<style scoped lang="scss">
.reward-coupon-select :deep(.el-form-item__label) {
    display: none;
}
.reward-coupon-select :deep(.el-form-item) {
    margin-bottom: 0;
}
.rewards-container {
    width: 100%;
}
.reward-tips {
    font-size: 12px;
    line-height: 1.8;
    p {
        margin: 0;
    }
}
.reward-table {
    :deep(.el-input-number) {
        width: 100% !important;
    }
}
.reward-coupon-select :deep(.el-form-item__label) {
    display: none;
}
.reward-coupon-select :deep(.el-form-item) {
    margin-bottom: 0;
}
.participation-tip {
    margin-top: 5px;
}
</style>
