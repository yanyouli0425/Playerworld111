<template>
    <teleport to="body">
        <!-- 与顶部铃铛共用 store；无未读且无列表时整块不展示 -->
        <div v-if="store.unreadCount > 0 || store.recentList.length > 0" class="ba-backend-order-dock">
            <div class="ba-backend-order-dock__header">
                <span class="ba-backend-order-dock__title">
                    <Icon class="ba-backend-order-dock__icon" name="el-icon-Bell" size="20px" />
                    {{ t('layouts.Order messages') }}
                </span>
                <el-button link type="primary" @click="onMarkAll">{{ t('layouts.Mark all read') }}</el-button>
            </div>
            <el-scrollbar max-height="300px">
                <div v-if="store.recentList.length === 0" class="ba-backend-order-dock__empty">{{ t('layouts.No notifications') }}</div>
                <div
                    v-for="item in store.recentList"
                    :key="item.id"
                    class="ba-backend-order-dock__item"
                    @click="onItemClick(item)"
                >
                    <div class="ba-backend-order-dock__item-head">
                        <div class="ba-backend-order-dock__item-title">{{ item.title }}</div>
                        <div v-if="formatItemTime(item)" class="ba-backend-order-dock__item-time">{{ formatItemTime(item) }}</div>
                    </div>
                    <div class="ba-backend-order-dock__item-summary">{{ item.summary }}</div>
                </div>
            </el-scrollbar>
        </div>
    </teleport>
</template>

<script setup lang="ts">
import { onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import Icon from '/@/components/icon/index.vue'
import { useBackendNotifyStore, type BackendNotifyItem } from '/@/stores/backendNotify'
import { routePush } from '/@/utils/router'
import { isMerchantApp, timeFormat } from '/@/utils/common'
import adminBaseRoute from '/@/router/static/adminBase'
import merchantBaseRoute from '/@/router/static/merchantBase'

const { t } = useI18n()
const store = useBackendNotifyStore()

onMounted(() => {
    store.fetchRecent()
})

function formatItemTime(item: BackendNotifyItem) {
    const t = item.create_time
    if (t === undefined || t === null || t === '') return ''
    return timeFormat(t as string | number)
}

function onMarkAll() {
    store.markAllRead()
}

function onItemClick(item: BackendNotifyItem) {
    const scene = item.scene || ''
    void store.markRead(item.id)

    const base = isMerchantApp() ? merchantBaseRoute.path : adminBaseRoute.path
    if (scene.includes('after_sale') || scene.startsWith('after_sale')) {
        routePush({ path: `${base}/order/afterSale` })
        return
    }
    if (scene.includes('game_zone') || scene === 'game_zone_order_paid') {
        routePush({ path: `${base}/order/order` })
        return
    }
    routePush({ path: `${base}/order/accompany` })
}
</script>

<!-- Teleport 到 body 时，scoped 选择器可能挂不上，改用非 scoped + 根类前缀 -->
<style lang="scss">
.ba-backend-order-dock {
    position: fixed;
    right: 16px;
    bottom: 16px;
    z-index: 9999;
    width: 420px;
    max-width: calc(100vw - 24px);
    min-height: 120px;
    box-sizing: border-box;
    background-color: var(--el-bg-color, #fff);
    border-radius: 12px;
    border: 1px solid var(--el-border-color, #dcdfe6);
    border-left: 4px solid var(--el-color-primary);
    box-shadow:
        0 4px 6px -1px rgba(0, 0, 0, 0.1),
        0 16px 32px -4px rgba(0, 0, 0, 0.16);
}
.ba-backend-order-dock__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 16px 14px 14px;
    font-size: var(--el-font-size-base);
    font-weight: 600;
    color: var(--el-text-color-primary);
    border-bottom: 1px solid var(--el-border-color-lighter);
    background-color: var(--el-bg-color, #fff);
}
.ba-backend-order-dock__title {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.ba-backend-order-dock__icon {
    color: var(--el-color-primary);
    flex-shrink: 0;
}
.ba-backend-order-dock__empty {
    padding: 24px 16px;
    text-align: center;
    color: var(--el-text-color-secondary);
    font-size: var(--el-font-size-base);
}
.ba-backend-order-dock__item {
    padding: 14px 16px;
    cursor: pointer;
    border-bottom: 1px solid var(--el-border-color-extra-light);
    transition: background 0.15s ease;
    &:hover {
        background: var(--el-fill-color-light);
    }
}
.ba-backend-order-dock__item-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 8px;
}
.ba-backend-order-dock__item-title {
    font-size: 15px;
    font-weight: 600;
    color: var(--el-text-color-primary);
    line-height: 1.35;
    flex: 1;
    min-width: 0;
}
.ba-backend-order-dock__item-time {
    flex-shrink: 0;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    line-height: 1.35;
    white-space: nowrap;
}
.ba-backend-order-dock__item-summary {
    font-size: 13px;
    color: var(--el-text-color-regular);
    line-height: 1.55;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
