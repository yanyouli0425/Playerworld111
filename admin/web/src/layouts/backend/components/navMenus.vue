<template>
    <div class="nav-menus" :class="configStore.layout.layoutMode">
        <!-- 需要重启 Vite 热更新服务警告 -->
        <el-popover
            ref="reloadHotServerPopover"
            @show="onCurrentNavMenu(true, 'reloadHotServer')"
            @hide="onCurrentNavMenu(false, 'reloadHotServer')"
            :width="360"
            v-if="hotUpdateState.dirtyFile"
        >
            <div>
                <div class="el-popover__title">{{ t('vite.Reload hot server title') }}</div>
                <div class="reload-hot-server-content">
                    <p>
                        <span>{{ t('vite.Reload hot server tips 1') }}</span>
                        <span>【{{ t(`vite.Close type ${hotUpdateState.closeType}`) }}】</span>
                        <span>{{ t('vite.Reload hot server tips 2') }}</span>
                    </p>
                    <p>{{ t('vite.Reload hot server tips 3') }}</p>
                    <div class="reload-hot-server-buttons">
                        <el-button @click="onHotServerOpt('cancel')">{{ t('vite.Later') }}</el-button>
                        <el-button @click="onHotServerOpt('reload')" type="primary">{{ t('vite.Restart hot update') }}</el-button>
                    </div>
                </div>
            </div>
            <template #reference>
                <div class="nav-menu-item" :class="state.currentNavMenu == 'reloadHotServer' ? 'hover' : ''">
                    <Icon color="var(--el-color-danger)" class="nav-menu-icon" name="el-icon-Warning" size="18" />
                </div>
            </template>
        </el-popover>

        <!-- 站点主页 -->
        <router-link class="h100" target="_blank" :title="t('Home')" to="/">
            <div class="nav-menu-item">
                <Icon :color="configStore.getColorVal('headerBarTabColor')" class="nav-menu-icon" name="el-icon-Monitor" size="18" />
            </div>
        </router-link>

        <!-- 订单/业务通知 -->
        <el-popover
            v-if="siteConfig.userInitialize"
            placement="bottom-end"
            :width="380"
            trigger="click"
            v-model:visible="state.showNotifyPopover"
            @show="onNotifyPopoverShow"
        >
            <template #reference>
                <div class="nav-menu-item pt2">
                    <el-badge :value="notifyStore.unreadCount" :hidden="notifyStore.unreadCount === 0" :max="99">
                        <Icon :color="configStore.getColorVal('headerBarTabColor')" class="nav-menu-icon" name="el-icon-Bell" size="18" />
                    </el-badge>
                </div>
            </template>
            <div class="notify-pop">
                <div class="notify-pop-head">
                    <span>{{ t('layouts.System messages') }}</span>
                    <el-button link type="primary" size="small" @click="onNotifyMarkAll">{{ t('layouts.Mark all read') }}</el-button>
                </div>
                <el-scrollbar max-height="280px">
                    <div v-if="notifyStore.recentList.length === 0" class="notify-empty">{{ t('layouts.No notifications') }}</div>
                    <div
                        v-for="item in notifyStore.recentList"
                        :key="item.id"
                        class="notify-item"
                        @click="onNotifyItemClick(item)"
                    >
                        <div class="notify-item-head">
                            <div class="notify-item-title">{{ item.title }}</div>
                            <div v-if="formatNotifyItemTime(item)" class="notify-item-time">{{ formatNotifyItemTime(item) }}</div>
                        </div>
                        <div class="notify-item-summary">{{ item.summary }}</div>
                    </div>
                </el-scrollbar>
            </div>
        </el-popover>

        <!-- 语言切换 -->
        <el-dropdown
            @visible-change="onCurrentNavMenu($event, 'lang')"
            class="h100"
            size="large"
            :hide-timeout="50"
            placement="bottom"
            trigger="click"
            :hide-on-click="true"
        >
            <div class="nav-menu-item pt2" :class="state.currentNavMenu == 'lang' ? 'hover' : ''">
                <Icon :color="configStore.getColorVal('headerBarTabColor')" class="nav-menu-icon" name="local-lang" size="18" />
            </div>
            <template #dropdown>
                <el-dropdown-menu class="dropdown-menu-box">
                    <el-dropdown-item v-for="item in configStore.lang.langArray" :key="item.name" @click="editDefaultLang(item.name)">
                        {{ item.value }}
                    </el-dropdown-item>
                </el-dropdown-menu>
            </template>
        </el-dropdown>

        <!-- 全屏切换 -->
        <div @click="onFullScreen" class="nav-menu-item" :class="state.isFullScreen ? 'hover' : ''">
            <Icon
                :color="configStore.getColorVal('headerBarTabColor')"
                class="nav-menu-icon"
                v-if="state.isFullScreen"
                name="local-full-screen-cancel"
                size="18"
            />
            <Icon :color="configStore.getColorVal('headerBarTabColor')" class="nav-menu-icon" v-else name="el-icon-FullScreen" size="18" />
        </div>

        <!-- 终端 - 仅超管，且仅管理端 -->
        <div v-if="adminInfo.super && !isMerchantApp()" @click="terminal.toggle()" class="nav-menu-item pt2">
            <el-badge :is-dot="terminal.state.showDot">
                <Icon :color="configStore.getColorVal('headerBarTabColor')" class="nav-menu-icon" name="local-terminal" size="26" />
            </el-badge>
        </div>

        <!-- 清理缓存 - 仅超管 -->
        <el-dropdown
            v-if="adminInfo.super"
            @visible-change="onCurrentNavMenu($event, 'clear')"
            class="h100"
            size="large"
            :hide-timeout="50"
            placement="bottom"
            trigger="click"
            :hide-on-click="true"
        >
            <div class="nav-menu-item" :class="state.currentNavMenu == 'clear' ? 'hover' : ''">
                <Icon :color="configStore.getColorVal('headerBarTabColor')" class="nav-menu-icon" name="el-icon-Delete" size="18" />
            </div>
            <template #dropdown>
                <el-dropdown-menu class="dropdown-menu-box">
                    <el-dropdown-item @click="onClearCache('tp')">{{ t('utils.Clean up system cache') }}</el-dropdown-item>
                    <el-dropdown-item @click="onClearCache('storage')">{{ t('utils.Clean up browser cache') }}</el-dropdown-item>
                    <el-dropdown-item @click="onClearCache('all')" divided>{{ t('utils.Clean up all cache') }}</el-dropdown-item>
                </el-dropdown-menu>
            </template>
        </el-dropdown>

        <!-- 管理员信息 -->
        <el-popover
            v-if="siteConfig.userInitialize"
            @show="onCurrentNavMenu(true, 'adminInfo')"
            @hide="onCurrentNavMenu(false, 'adminInfo')"
            placement="bottom-end"
            :hide-after="0"
            :width="260"
            trigger="click"
            popper-class="admin-info-box"
            v-model:visible="state.showAdminInfoPopover"
        >
            <template #reference>
                <div class="admin-info" :class="state.currentNavMenu == 'adminInfo' ? 'hover' : ''">
                    <el-avatar :size="25" :src="fullUrl(adminInfo.avatar)"></el-avatar>
                    <div class="admin-name">{{ adminInfo.nickname }}</div>
                </div>
            </template>
            <div>
                <div class="admin-info-base">
                    <el-avatar :size="70" :src="fullUrl(adminInfo.avatar)"></el-avatar>
                    <div class="admin-info-other">
                        <div class="admin-info-name">{{ adminInfo.nickname }}</div>
                        <div class="admin-info-lasttime">{{ timeFormat(adminInfo.last_login_time) }}</div>
                    </div>
                </div>
                <div class="admin-info-footer">
                    <el-button @click="onAdminInfo" type="primary" plain>{{ t('layouts.Profile') }}</el-button>
                    <el-button @click="onLogout" type="danger" plain>{{ t('layouts.Logout') }}</el-button>
                </div>
            </div>
        </el-popover>

        <!-- 配置 -->
        <div @click="configStore.setLayout('showDrawer', true)" class="nav-menu-item">
            <Icon :color="configStore.getColorVal('headerBarTabColor')" class="nav-menu-icon" name="fa fa-cogs" size="18" />
        </div>

        <Config />
        <Terminal />
    </div>
</template>

<script lang="ts" setup>
import { ElMessage } from 'element-plus'
import screenfull from 'screenfull'
import { reactive, useTemplateRef, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import Config from './config.vue'
import { logout } from '/@/api/backend/index'
import { postClearCache } from '/@/api/common'
import Terminal from '/@/components/terminal/index.vue'
import { editDefaultLang } from '/@/lang'
import router from '/@/router'
import { useAdminInfo } from '/@/stores/adminInfo'
import { useConfig } from '/@/stores/config'
import { ADMIN_INFO, BA_ACCOUNT, USER_INFO } from '/@/stores/constant/cacheKey'
import { useSiteConfig } from '/@/stores/siteConfig'
import { useTerminal } from '/@/stores/terminal'
import { fullUrl, isMerchantApp, timeFormat } from '/@/utils/common'
import { routePush } from '/@/utils/router'
import adminBaseRoute from '/@/router/static/adminBase'
import merchantBaseRoute from '/@/router/static/merchantBase'
import { useBackendNotifyStore, type BackendNotifyItem } from '/@/stores/backendNotify'
import { Local, Session } from '/@/utils/storage'
import { hotUpdateState, reloadServer } from '/@/utils/vite'

const { t } = useI18n()

const adminInfo = useAdminInfo()
const configStore = useConfig()
const terminal = useTerminal()
const siteConfig = useSiteConfig()
const notifyStore = useBackendNotifyStore()
const reloadHotServerPopover = useTemplateRef('reloadHotServerPopover')

const state = reactive({
    isFullScreen: false,
    currentNavMenu: '',
    showLayoutDrawer: false,
    showAdminInfoPopover: false,
    /** 系统消息气泡，无未读且无列表时自动收起 */
    showNotifyPopover: false,
})

watch(
    () => [notifyStore.unreadCount, notifyStore.recentList.length] as const,
    ([u, len]) => {
        if (u === 0 && len === 0) state.showNotifyPopover = false
    }
)

const onCurrentNavMenu = (status: boolean, name: string) => {
    state.currentNavMenu = status ? name : ''
}

const onHotServerOpt = (opt: 'reload' | 'cancel') => {
    if (opt == 'cancel') {
        reloadHotServerPopover.value?.hide()
    } else {
        reloadServer('manual')
    }
}

const onFullScreen = () => {
    if (!screenfull.isEnabled) {
        ElMessage.warning(t('layouts.Full screen is not supported'))
        return false
    }
    screenfull.toggle()
    screenfull.onchange(() => {
        state.isFullScreen = screenfull.isFullscreen
    })
}

const onAdminInfo = () => {
    state.showAdminInfoPopover = false
    routePush({ name: 'routine/adminInfo' })
}

const onLogout = () => {
    logout().then(() => {
        Local.remove(ADMIN_INFO)
        router.go(0)
    })
}

const onNotifyPopoverShow = () => {
    notifyStore.fetchRecent()
}

const onNotifyMarkAll = () => {
    notifyStore.markAllRead()
}

const formatNotifyItemTime = (item: BackendNotifyItem) => {
    const ts = item.create_time
    if (ts === undefined || ts === null || ts === '') return ''
    return timeFormat(ts as string | number)
}

const onNotifyItemClick = (item: BackendNotifyItem) => {
    const scene = item.scene || ''
    void notifyStore.markRead(item.id)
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

const onClearCache = (type: string) => {
    if (type == 'storage' || type == 'all') {
        // 保存登录信息，避免清除缓存时丢失
        const adminInfo = Local.get(ADMIN_INFO)
        const baAccount = Local.get(BA_ACCOUNT)
        const userInfo = Local.get(USER_INFO)
        Session.clear()
        Local.clear()
        // 恢复登录信息
        if (adminInfo) Local.set(ADMIN_INFO, adminInfo)
        if (baAccount) Local.set(BA_ACCOUNT, baAccount)
        if (userInfo) Local.set(USER_INFO, userInfo)
        if (type == 'storage') return
    }
    postClearCache(type).then(() => {})
}
</script>

<style scoped lang="scss">
.nav-menus.Default {
    border-radius: var(--el-border-radius-base);
    box-shadow: var(--el-box-shadow-light);
}
.reload-hot-server-content {
    font-size: var(--el-font-size-small);
    p {
        margin-bottom: 6px;
    }
    .reload-hot-server-buttons {
        display: flex;
        justify-content: flex-end;
    }
}
.nav-menus {
    display: flex;
    align-items: center;
    height: 100%;
    margin-left: auto;
    background-color: v-bind('configStore.getColorVal("headerBarBackground")');
    .nav-menu-item {
        height: 100%;
        width: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        .nav-menu-icon {
            box-sizing: content-box;
            color: v-bind('configStore.getColorVal("headerBarTabColor")');
        }
        &:hover {
            .icon {
                animation: twinkle 0.3s ease-in-out;
            }
        }
    }
    .admin-info {
        display: flex;
        height: 100%;
        padding: 0 10px;
        align-items: center;
        cursor: pointer;
        user-select: none;
        color: v-bind('configStore.getColorVal("headerBarTabColor")');
    }
    .admin-name {
        padding-left: 6px;
        white-space: nowrap;
    }
    .nav-menu-item:hover,
    .admin-info:hover,
    .nav-menu-item.hover,
    .admin-info.hover {
        background: v-bind('configStore.getColorVal("headerBarHoverBackground")');
    }
}
.dropdown-menu-box :deep(.el-dropdown-menu__item) {
    justify-content: center;
}
.admin-info-base {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    padding-top: 10px;
    .admin-info-other {
        display: block;
        width: 100%;
        text-align: center;
        padding: 10px 0;
        .admin-info-name {
            font-size: var(--el-font-size-large);
        }
    }
}
.admin-info-footer {
    padding: 10px 0;
    margin: 0 -12px -12px -12px;
    display: flex;
    justify-content: space-around;
}
.notify-pop-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 8px;
    font-size: var(--el-font-size-small);
    font-weight: 600;
}
.notify-empty {
    padding: 16px 0;
    text-align: center;
    color: var(--el-text-color-secondary);
    font-size: var(--el-font-size-small);
}
.notify-item {
    padding: 8px 4px;
    cursor: pointer;
    border-radius: var(--el-border-radius-small);
    &:hover {
        background: var(--el-fill-color-light);
    }
}
.notify-item-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 4px;
}
.notify-item-title {
    font-size: var(--el-font-size-small);
    color: var(--el-text-color-primary);
    flex: 1;
    min-width: 0;
    line-height: 1.35;
}
.notify-item-time {
    flex-shrink: 0;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    white-space: nowrap;
    line-height: 1.35;
}
.notify-item-summary {
    font-size: 12px;
    color: var(--el-text-color-secondary);
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.pt2 {
    padding-top: 2px;
}

@keyframes twinkle {
    0% {
        transform: scale(0);
    }
    80% {
        transform: scale(1.2);
    }
    100% {
        transform: scale(1);
    }
}
</style>
