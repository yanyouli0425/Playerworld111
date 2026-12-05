<template>
    <div class="default-main">
        <div class="banner">
            <el-row :gutter="10">
                <el-col :md="24" :lg="18">
                    <div class="welcome suspension">
                        <img class="welcome-img" :src="headerSvg" alt="" />
                        <div class="welcome-text">
                            <div class="welcome-title">{{ adminInfo.nickname + t('utils.comma') + getGreet() }}</div>
                            <div class="welcome-note">欢迎回来，祝您生意兴隆！</div>
                        </div>
                    </div>
                </el-col>
            </el-row>
        </div>

        <!-- 财务概览 -->
        <div class="small-panel-box">
            <el-row :gutter="20">
                <el-col :sm="12" :lg="6">
                    <div class="small-panel user-reg suspension">
                        <div class="small-panel-title">当前收益 (元)</div>
                        <div class="small-panel-content">
                            <div class="content-left">
                                <Icon color="#8595F4" size="20" name="fa fa-yen" />
                                <el-statistic :value="state.overview.money" :precision="2" :value-style="statisticValueStyle" />
                            </div>
                        </div>
                    </div>
                </el-col>
                <el-col :sm="12" :lg="6">
                    <div class="small-panel file suspension">
                        <div class="small-panel-title">总收益 (元)</div>
                        <div class="small-panel-content">
                            <div class="content-left">
                                <Icon color="#AD85F4" size="20" name="fa fa-line-chart" />
                                <el-statistic :value="state.overview.total_money" :precision="2" :value-style="statisticValueStyle" />
                            </div>
                        </div>
                    </div>
                </el-col>
                <el-col :sm="12" :lg="6">
                    <div class="small-panel users suspension">
                        <div class="small-panel-title">当前保证金 (元)</div>
                        <div class="small-panel-content">
                            <div class="content-left">
                                <Icon color="#74A8B5" size="20" name="fa fa-shield" />
                                <el-statistic :value="state.overview.deposit" :precision="2" :value-style="statisticValueStyle" />
                            </div>
                        </div>
                    </div>
                </el-col>
                <el-col :sm="12" :lg="6">
                    <div class="small-panel addons suspension">
                        <div class="small-panel-title">需保证金 (元)</div>
                        <div class="small-panel-content">
                            <div class="content-left">
                                <Icon color="#F48595" size="20" name="fa fa-exclamation-circle" />
                                <el-statistic :value="state.overview.required_deposit" :precision="2" :value-style="statisticValueStyle" />
                            </div>
                        </div>
                    </div>
                </el-col>
            </el-row>
        </div>

        <!-- 核心指标统计 -->
        <div class="small-panel-box" style="margin-top: 0;">
            <el-row :gutter="20">
                <el-col :sm="12" :lg="6">
                    <div class="small-panel user-reg suspension">
                        <div class="small-panel-title">陪玩师总数 / 活跃</div>
                        <div class="small-panel-content">
                            <div class="content-left">
                                <Icon color="#8595F4" size="20" name="fa fa-users" />
                                <span class="statistic-value">{{ state.overview.accompany_total }} / {{ state.overview.accompany_active }}</span>
                            </div>
                        </div>
                    </div>
                </el-col>
                <el-col :sm="12" :lg="6">
                    <div class="small-panel file suspension">
                        <div class="small-panel-title">今日订单数</div>
                        <div class="small-panel-content">
                            <div class="content-left">
                                <Icon color="#AD85F4" size="20" name="fa fa-list-alt" />
                                <el-statistic :value="state.overview.order_today" :value-style="statisticValueStyle" />
                            </div>
                        </div>
                    </div>
                </el-col>
                <el-col :sm="12" :lg="6">
                    <div class="small-panel users suspension">
                        <div class="small-panel-title">累计交易额 (元)</div>
                        <div class="small-panel-content">
                            <div class="content-left">
                                <Icon color="#74A8B5" size="20" name="fa fa-cny" />
                                <el-statistic :value="state.overview.order_amount" :precision="2" :value-style="statisticValueStyle" />
                            </div>
                        </div>
                    </div>
                </el-col>
                <el-col :sm="12" :lg="6">
                    <div class="small-panel addons suspension">
                        <div class="small-panel-title">已提现金额 (元)</div>
                        <div class="small-panel-content">
                            <div class="content-left">
                                <Icon color="#F48595" size="20" name="fa fa-money" />
                                <el-statistic :value="state.overview.withdraw_total" :precision="2" :value-style="statisticValueStyle" />
                            </div>
                        </div>
                    </div>
                </el-col>
            </el-row>
        </div>

        <!-- 订单统计 -->
        <div class="small-panel-box" style="margin-top: 0;">
            <el-row :gutter="20">
                <el-col :sm="12" :lg="6">
                    <div class="small-panel user-reg suspension">
                        <div class="small-panel-title">总订单数</div>
                        <div class="small-panel-content">
                            <div class="content-left">
                                <Icon color="#FF9F43" size="20" name="fa fa-shopping-bag" />
                                <el-statistic :value="state.overview.order_total" :value-style="statisticValueStyle" />
                            </div>
                        </div>
                    </div>
                </el-col>
                <el-col :sm="12" :lg="6">
                    <div class="small-panel file suspension">
                        <div class="small-panel-title">今日交易额 (元)</div>
                        <div class="small-panel-content">
                            <div class="content-left">
                                <Icon color="#28C76F" size="20" name="fa fa-bar-chart" />
                                <el-statistic :value="state.overview.order_amount_today" :precision="2" :value-style="statisticValueStyle" />
                            </div>
                        </div>
                    </div>
                </el-col>
                <el-col :sm="12" :lg="6">
                    <div class="small-panel users suspension">
                        <div class="small-panel-title">提现中金额 (元)</div>
                        <div class="small-panel-content">
                            <div class="content-left">
                                <Icon color="#EA5455" size="20" name="fa fa-clock-o" />
                                <el-statistic :value="state.overview.withdraw_pending" :precision="2" :value-style="statisticValueStyle" />
                            </div>
                        </div>
                    </div>
                </el-col>
            </el-row>
        </div>

        <!-- 图表 -->
        <div class="growth-chart">
            <el-row :gutter="20">
                <el-col class="lg-mb-20" :xs="24" :sm="24" :md="24" :lg="24">
                    <el-card shadow="hover" header="近7日订单趋势">
                        <div class="chart-container" :ref="chartRefs.set"></div>
                    </el-card>
                </el-col>
            </el-row>
        </div>
    </div>
</template>

<script setup lang="ts">
import { useEventListener, useTemplateRefsList } from '@vueuse/core'
import * as echarts from 'echarts'
import { CSSProperties, nextTick, onActivated, onBeforeMount, onMounted, reactive, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { index } from '/@/api/merchant/dashboard'
import headerSvg from '/@/assets/dashboard/header-1.svg'
import { useAdminInfo } from '/@/stores/adminInfo'
import { useNavTabs } from '/@/stores/navTabs'
import { getGreet } from '/@/utils/common'

defineOptions({
    name: 'merchant/dashboard',
})

const { t } = useI18n()
const adminInfo = useAdminInfo()
const navTabs = useNavTabs()
const chartRefs = useTemplateRefsList<HTMLDivElement>()

const state = reactive({
    charts: [] as any[],
    overview: {
        money: 0,
        total_money: 0,
        deposit: 0,
        required_deposit: 0,
        accompany_total: 0,
        accompany_active: 0,
        order_total: 0,
        order_today: 0,
        order_amount: 0,
        order_amount_today: 0,
        withdraw_total: 0,
        withdraw_pending: 0,
    },
    chartData: {
        dates: [],
        order_trend: [],
        order_amount_trend: [],
    }
})

const statisticValueStyle: CSSProperties = {
    fontSize: '28px',
}

const getData = () => {
    index().then((res) => {
        state.overview = res.data.overview
        state.chartData = res.data.charts
        initCharts()
    })
}

const initCharts = () => {
    // 销毁旧图表
    for (const key in state.charts) {
        state.charts[key].dispose()
    }
    state.charts = []

    // 订单趋势图
    if (chartRefs.value[0]) {
        const orderChart = echarts.init(chartRefs.value[0] as HTMLElement)
        const orderOption = {
            tooltip: {
                trigger: 'axis',
                axisPointer: { type: 'cross' }
            },
            legend: {
                data: ['订单数', '交易额(元)']
            },
            xAxis: {
                type: 'category',
                data: state.chartData.dates,
                axisPointer: { type: 'shadow' }
            },
            yAxis: [
                {
                    type: 'value',
                    name: '订单数',
                    min: 0,
                },
                {
                    type: 'value',
                    name: '交易额',
                    min: 0,
                }
            ],
            series: [
                {
                    name: '订单数',
                    type: 'bar',
                    data: state.chartData.order_trend,
                    itemStyle: { color: '#7367F0' }
                },
                {
                    name: '交易额(元)',
                    type: 'line',
                    yAxisIndex: 1,
                    data: state.chartData.order_amount_trend,
                    itemStyle: { color: '#EA5455' }
                }
            ]
        }
        orderChart.setOption(orderOption)
        state.charts.push(orderChart)
    }
}

const echartsResize = () => {
    nextTick(() => {
        for (const key in state.charts) {
            state.charts[key].resize()
        }
    })
}

onActivated(() => {
    echartsResize()
})

onMounted(() => {
    getData()
    useEventListener(window, 'resize', echartsResize)
})

onBeforeMount(() => {
    for (const key in state.charts) {
        state.charts[key].dispose()
    }
})

watch(
    () => navTabs.state.tabFullScreen,
    () => {
        echartsResize()
    }
)
</script>

<style scoped lang="scss">
.welcome {
    background: #e1eaf9;
    border-radius: 6px;
    display: flex;
    align-items: center;
    padding: 15px 20px !important;
    box-shadow: 0 0 30px 0 rgba(82, 63, 105, 0.05);
    .welcome-img {
        height: 100px;
        margin-right: 10px;
        user-select: none;
    }
    .welcome-title {
        font-size: 1.5rem;
        line-height: 30px;
        color: var(--ba-color-primary-light);
    }
    .welcome-note {
        padding-top: 6px;
        font-size: 15px;
        color: var(--el-text-color-primary);
    }
}
.small-panel-box {
    margin-top: 20px;
}
.small-panel {
    background-color: #e9edf2;
    border-radius: var(--el-border-radius-base);
    padding: 25px;
    margin-bottom: 20px;
    .small-panel-title {
        color: #92969a;
        font-size: 15px;
    }
    .small-panel-content {
        display: flex;
        align-items: flex-end;
        margin-top: 20px;
        color: #2c3f5d;
        .content-left {
            display: flex;
            align-items: center;
            font-size: 24px;
            .icon {
                margin-right: 10px;
            }
            .statistic-value {
                font-size: 28px;
                font-weight: bold;
            }
        }
    }
}
.growth-chart {
    margin-bottom: 20px;
}
.chart-container {
    height: 350px;
}

@media screen and (max-width: 425px) {
    .welcome-img {
        display: none;
    }
}
html.dark {
    .welcome {
        background-color: var(--ba-bg-color-overlay);
    }
    .small-panel {
        background-color: var(--ba-bg-color-overlay);
        .small-panel-content {
            color: var(--el-text-color-regular);
        }
    }
}
</style>
