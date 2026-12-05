<template>
    <div class="default-main">
        <div class="banner">
            <el-row :gutter="10">
                <el-col :md="24" :lg="18">
                    <div class="welcome suspension">
                        <img class="welcome-img" :src="headerSvg" alt="" />
                        <div class="welcome-text">
                            <div class="welcome-title">{{ adminInfo.nickname + t('utils.comma') + getGreet() }}</div>
                            <div class="welcome-note">{{ t('dashboard.Welcome back') }}</div>
                        </div>
                    </div>
                </el-col>
                <el-col :lg="6" class="hidden-md-and-down">
                    <div class="working">
                        <img class="working-coffee" :src="coffeeSvg" alt="" />
                        <div class="working-text">
                            {{ t('dashboard.You have worked today') }}<span class="time">{{ state.workingTimeFormat }}</span>
                        </div>
                        <div @click="onChangeWorkState()" class="working-opt working-rest">
                            {{ state.pauseWork ? t('dashboard.Continue to work') : t('dashboard.have a bit of rest') }}
                        </div>
                    </div>
                </el-col>
            </el-row>
        </div>

        <!-- 财务与用户统计 -->
        <div class="small-panel-box">
            <el-row :gutter="20">
                <el-col :sm="12" :lg="6">
                    <div class="small-panel user-reg suspension">
                        <div class="small-panel-title">用户总数</div>
                        <div class="small-panel-content">
                            <div class="content-left">
                                <Icon color="#8595F4" size="20" name="fa fa-users" />
                                <el-statistic :value="state.overview.user_total" :value-style="statisticValueStyle" />
                            </div>
                        </div>
                    </div>
                </el-col>
                <el-col :sm="12" :lg="6">
                    <div class="small-panel file suspension">
                        <div class="small-panel-title">今日新增用户</div>
                        <div class="small-panel-content">
                            <div class="content-left">
                                <Icon color="#AD85F4" size="20" name="fa fa-user-plus" />
                                <el-statistic :value="state.overview.user_today" :value-style="statisticValueStyle" />
                            </div>
                        </div>
                    </div>
                </el-col>
                <el-col :sm="12" :lg="6">
                    <div class="small-panel users suspension">
                        <div class="small-panel-title">总充值金额 (元)</div>
                        <div class="small-panel-content">
                            <div class="content-left">
                                <Icon color="#74A8B5" size="20" name="fa fa-cny" />
                                <el-statistic :value="state.overview.recharge_total" :precision="2" :value-style="statisticValueStyle" />
                            </div>
                        </div>
                    </div>
                </el-col>
                <el-col :sm="12" :lg="6">
                    <div class="small-panel addons suspension">
                        <div class="small-panel-title">总提现金额 (元)</div>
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

        <!-- 平台收益统计 -->
        <div class="small-panel-box" style="margin-top: 0;">
            <el-row :gutter="20">
                <el-col :sm="12" :lg="12">
                    <div class="small-panel user-reg suspension">
                        <div class="small-panel-title">平台总收益 (元)</div>
                        <div class="small-panel-content">
                            <div class="content-left">
                                <Icon color="#FF9F43" size="20" name="fa fa-line-chart" />
                                <el-statistic :value="state.overview.platform_income_total" :precision="2" :value-style="statisticValueStyle" />
                            </div>
                        </div>
                    </div>
                </el-col>
                <el-col :sm="12" :lg="12">
                    <div class="small-panel file suspension">
                        <div class="small-panel-title">今日平台收益 (元)</div>
                        <div class="small-panel-content">
                            <div class="content-left">
                                <Icon color="#28C76F" size="20" name="fa fa-bar-chart" />
                                <el-statistic :value="state.overview.platform_income_today" :precision="2" :value-style="statisticValueStyle" />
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
                        <div class="small-panel-title">陪玩订单总数</div>
                        <div class="small-panel-content">
                            <div class="content-left">
                                <Icon color="#FF9F43" size="20" name="fa fa-list-alt" />
                                <el-statistic :value="state.overview.order_total" :value-style="statisticValueStyle" />
                            </div>
                        </div>
                    </div>
                </el-col>
                <el-col :sm="12" :lg="6">
                    <div class="small-panel file suspension">
                        <div class="small-panel-title">今日订单数</div>
                        <div class="small-panel-content">
                            <div class="content-left">
                                <Icon color="#28C76F" size="20" name="fa fa-cart-plus" />
                                <el-statistic :value="state.overview.order_today" :value-style="statisticValueStyle" />
                            </div>
                        </div>
                    </div>
                </el-col>
                <el-col :sm="12" :lg="6">
                    <div class="small-panel users suspension">
                        <div class="small-panel-title">总交易额 (元)</div>
                        <div class="small-panel-content">
                            <div class="content-left">
                                <Icon color="#EA5455" size="20" name="fa fa-line-chart" />
                                <el-statistic :value="state.overview.order_amount" :precision="2" :value-style="statisticValueStyle" />
                            </div>
                        </div>
                    </div>
                </el-col>
                <el-col :sm="12" :lg="6">
                    <div class="small-panel addons suspension">
                        <div class="small-panel-title">今日交易额 (元)</div>
                        <div class="small-panel-content">
                            <div class="content-left">
                                <Icon color="#7367F0" size="20" name="fa fa-bar-chart" />
                                <el-statistic :value="state.overview.order_amount_today" :precision="2" :value-style="statisticValueStyle" />
                            </div>
                        </div>
                    </div>
                </el-col>
            </el-row>
        </div>

        <!-- 图表 -->
        <div class="growth-chart">
            <el-row :gutter="20">
                <el-col class="lg-mb-20" :xs="24" :sm="24" :md="12" :lg="12">
                    <el-card shadow="hover" header="近7日陪玩订单趋势">
                        <div class="chart-container" :ref="chartRefs.set"></div>
                    </el-card>
                </el-col>
                <el-col class="lg-mb-20" :xs="24" :sm="24" :md="12" :lg="12">
                    <el-card shadow="hover" header="近7日新增用户趋势">
                        <div class="chart-container" :ref="chartRefs.set"></div>
                    </el-card>
                </el-col>
                <el-col class="lg-mb-20" :xs="24" :sm="24" :md="24" :lg="24">
                    <el-card shadow="hover" header="近7日平台收益趋势">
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
import { CSSProperties, nextTick, onActivated, onBeforeMount, onMounted, onUnmounted, reactive, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { index } from '/@/api/backend/dashboard'
import coffeeSvg from '/@/assets/dashboard/coffee.svg'
import headerSvg from '/@/assets/dashboard/header-1.svg'
import { useAdminInfo } from '/@/stores/adminInfo'
import { WORKING_TIME } from '/@/stores/constant/cacheKey'
import { useNavTabs } from '/@/stores/navTabs'
import { getGreet } from '/@/utils/common'
import { Local } from '/@/utils/storage'

let workTimer: number

defineOptions({
    name: 'dashboard',
})

const d = new Date()
const { t } = useI18n()
const navTabs = useNavTabs()
const adminInfo = useAdminInfo()
const chartRefs = useTemplateRefsList<HTMLDivElement>()

const state = reactive({
    charts: [] as any[],
    workingTimeFormat: '',
    pauseWork: false,
    overview: {
        user_total: 0,
        user_today: 0,
        user_money: 0,
        recharge_total: 0,
        withdraw_total: 0,
        order_total: 0,
        order_today: 0,
        order_amount: 0,
        order_amount_today: 0,
        platform_income_total: 0,
        platform_income_today: 0,
    },
    chartData: {
        dates: [],
        order_trend: [],
        order_amount_trend: [],
        user_trend: [],
        platform_income_trend: [],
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

    // 用户趋势图
    if (chartRefs.value[1]) {
        const userChart = echarts.init(chartRefs.value[1] as HTMLElement)
        const userOption = {
            tooltip: {
                trigger: 'axis'
            },
            xAxis: {
                type: 'category',
                data: state.chartData.dates
            },
            yAxis: {
                type: 'value'
            },
            series: [{
                data: state.chartData.user_trend,
                type: 'line',
                smooth: true,
                areaStyle: {
                    color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                        { offset: 0, color: 'rgba(133, 149, 244, 0.5)' },
                        { offset: 1, color: 'rgba(133, 149, 244, 0.01)' }
                    ])
                },
                itemStyle: { color: '#8595F4' }
            }]
        }
        userChart.setOption(userOption)
        state.charts.push(userChart)
    }

    // 平台收益趋势图
    if (chartRefs.value[2]) {
        const incomeChart = echarts.init(chartRefs.value[2] as HTMLElement)
        const incomeOption = {
            tooltip: {
                trigger: 'axis'
            },
            xAxis: {
                type: 'category',
                data: state.chartData.dates
            },
            yAxis: {
                type: 'value'
            },
            series: [{
                data: state.chartData.platform_income_trend,
                type: 'line',
                smooth: true,
                areaStyle: {
                    color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                        { offset: 0, color: 'rgba(255, 159, 67, 0.5)' },
                        { offset: 1, color: 'rgba(255, 159, 67, 0.01)' }
                    ])
                },
                itemStyle: { color: '#FF9F43' }
            }]
        }
        incomeChart.setOption(incomeOption)
        state.charts.push(incomeChart)
    }
}

const echartsResize = () => {
    nextTick(() => {
        for (const key in state.charts) {
            state.charts[key].resize()
        }
    })
}

const onChangeWorkState = () => {
    const time = parseInt((new Date().getTime() / 1000).toString())
    const workingTime = Local.get(WORKING_TIME)
    if (state.pauseWork) {
        // 继续工作
        workingTime.pauseTime += time - workingTime.startPauseTime
        workingTime.startPauseTime = 0
        Local.set(WORKING_TIME, workingTime)
        state.pauseWork = false
        startWork()
    } else {
        // 暂停工作
        workingTime.startPauseTime = time
        Local.set(WORKING_TIME, workingTime)
        clearInterval(workTimer)
        state.pauseWork = true
    }
}

const startWork = () => {
    const workingTime = Local.get(WORKING_TIME) || { date: '', startTime: 0, pauseTime: 0, startPauseTime: 0 }
    const currentDate = d.getFullYear() + '-' + (d.getMonth() + 1) + '-' + d.getDate()
    const time = parseInt((new Date().getTime() / 1000).toString())

    if (workingTime.date != currentDate) {
        workingTime.date = currentDate
        workingTime.startTime = time
        workingTime.pauseTime = workingTime.startPauseTime = 0
        Local.set(WORKING_TIME, workingTime)
    }

    let startPauseTime = 0
    if (workingTime.startPauseTime <= 0) {
        state.pauseWork = false
        startPauseTime = 0
    } else {
        state.pauseWork = true
        startPauseTime = time - workingTime.startPauseTime // 已暂停时间
    }

    let workingSeconds = time - workingTime.startTime - workingTime.pauseTime - startPauseTime

    state.workingTimeFormat = formatSeconds(workingSeconds)
    if (!state.pauseWork) {
        workTimer = window.setInterval(() => {
            workingSeconds++
            state.workingTimeFormat = formatSeconds(workingSeconds)
        }, 1000)
    }
}

const formatSeconds = (seconds: number) => {
    var secondTime = 0 // 秒
    var minuteTime = 0 // 分
    var hourTime = 0 // 小时
    var dayTime = 0 // 天
    var result = ''

    if (seconds < 60) {
        secondTime = seconds
    } else {
        minuteTime = Math.floor(seconds / 60)
        secondTime = Math.floor(seconds % 60)
        if (minuteTime >= 60) {
            hourTime = Math.floor(minuteTime / 60)
            minuteTime = Math.floor(minuteTime % 60)
            if (hourTime >= 24) {
                dayTime = Math.floor(hourTime / 24)
                hourTime = Math.floor(hourTime % 24)
            }
        }
    }

    result =
        hourTime +
        t('dashboard.hour') +
        ((minuteTime >= 10 ? minuteTime : '0' + minuteTime) + t('dashboard.minute')) +
        ((secondTime >= 10 ? secondTime : '0' + secondTime) + t('dashboard.second'))
    if (dayTime > 0) {
        result = dayTime + t('dashboard.day') + result
    }
    return result
}

onActivated(() => {
    echartsResize()
})

onMounted(() => {
    startWork()
    getData()
    useEventListener(window, 'resize', echartsResize)
})

onBeforeMount(() => {
    for (const key in state.charts) {
        state.charts[key].dispose()
    }
})

onUnmounted(() => {
    clearInterval(workTimer)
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
.working {
    height: 130px;
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    height: 100%;
    position: relative;
    &:hover {
        .working-coffee {
            -webkit-transform: translateY(-4px) scale(1.02);
            -moz-transform: translateY(-4px) scale(1.02);
            -ms-transform: translateY(-4px) scale(1.02);
            -o-transform: translateY(-4px) scale(1.02);
            transform: translateY(-4px) scale(1.02);
            z-index: 999;
        }
    }
    .working-coffee {
        transition: all 0.3s ease;
        width: 80px;
    }
    .working-text {
        display: block;
        width: 100%;
        font-size: 15px;
        text-align: center;
        color: var(--el-text-color-primary);
    }
    .working-opt {
        position: absolute;
        top: -40px;
        right: 10px;
        background-color: rgba($color: #000000, $alpha: 0.3);
        padding: 10px 20px;
        border-radius: 20px;
        color: var(--ba-bg-color-overlay);
        transition: all 0.3s ease;
        cursor: pointer;
        opacity: 0;
        z-index: 999;
        &:active {
            background-color: rgba($color: #000000, $alpha: 0.6);
        }
    }
    &:hover {
        .working-opt {
            opacity: 1;
            top: 0;
        }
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
        }
        .content-right {
            font-size: 18px;
            margin-left: auto;
        }
    }
}
.growth-chart {
    margin-bottom: 20px;
}
.chart-container {
    height: 300px;
}

@media screen and (max-width: 425px) {
    .welcome-img {
        display: none;
    }
}
@media screen and (max-width: 1200px) {
    .lg-mb-20 {
        margin-bottom: 20px;
    }
}
html.dark {
    .welcome {
        background-color: var(--ba-bg-color-overlay);
    }
    .working-opt {
        color: var(--el-text-color-primary);
        background-color: var(--ba-border-color);
    }
    .small-panel {
        background-color: var(--ba-bg-color-overlay);
        .small-panel-content {
            color: var(--el-text-color-regular);
        }
    }
}
</style>
