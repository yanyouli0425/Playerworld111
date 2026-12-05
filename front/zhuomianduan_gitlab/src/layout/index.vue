<template>
  <div class="h-screen w-full overflow-hidden">
    <div class="h-full w-full flex gap-4">
      <div class="h-full flex shrink-0 gap-4">
        <div class="h-full w-[82px] overflow-hidden" :style="{
          backgroundImage: `url(${bgPrimaryMenu})`,
          backgroundRepeat: 'no-repeat',
          backgroundPosition: 'center',
          backgroundSize: 'cover'
        }">
          <div class="h-full w-full flex flex-col px-3 pt-4 pb-8">
            <div class="flex-col items-center gap-3">
              <img class="size-[54px] cursor-pointer select-none" :src="logoImg" alt="" role="button" tabindex="0"
                @click="onLogoClick" @keydown.enter.prevent="onLogoClick" @keydown.space.prevent="onLogoClick" />
              <!-- <div class="text-[16px] font-semibold text-[#59A3FF] tracking-wide leading-none">Player World</div> -->
            </div>

            <div class="mt-5 flex-1 overflow-auto flex flex-col gap-3">
              <el-tooltip v-for="item in menuItems" :key="item.key" :content="item.label" placement="right"
                :show-after="300" trigger="hover">
                <div class="size-[54px] rounded-2xl flex-center gap-2 cursor-pointer select-none transition" :class="activePrimaryKey === item.key
                  ? 'bg-[#59A3FF] text-[#ffffff]'
                  : 'bg-[rgba(89,163,255,0.1)] text-[#969799] hover:bg-[#EFF6FF] hover:text-[#969799]'
                  " @click="onPrimaryClick(item)">
                  <img class="size-[38px]" :src="item.icon" alt="" />
                  <!-- <div class="text-[13px] font-medium leading-none flex-1">{{ item.label }}</div> -->
                  <!-- <img class="size-5" v-if="activePrimaryKey === item.key" :src="menuRight" alt="" /> -->
                </div>
              </el-tooltip>
            </div>

            <div class="mt-3 flex items-center justify-center">
              <img
                class="size-[54px] rounded-full border-2 border-white/80 cursor-pointer select-none object-cover bg-white/60"
                :src="sidebarAvatarSrc" alt="" role="button" tabindex="0" @click="onAvatarClick"
                @keydown.enter.prevent="onAvatarClick" @keydown.space.prevent="onAvatarClick" />
            </div>
          </div>
        </div>
        <div v-if="showSubmenuColumn" class="py-4">
          <div
            class="h-full w-[154px] rounded-[20px] overflow-hidden border border-solid border-[#ECF4FF] backdrop-blur-[6px]"
            :style="{
              backgroundImage: 'linear-gradient(180deg, rgba(255,255,255,0.92) 0%, rgba(236,248,255,0.55) 100%)'
            }">
            <div class="h-full w-full p-3 flex flex-col gap-3">
              <div class="flex items-center justify-center gap-1 py-1">
                <div
                  class="pointer-events-none flex min-w-0 flex-1 select-none items-center justify-center gap-1 rounded-lg">
                  <img class="size-4 shrink-0" :src="menuLeft" alt="" />
                  <div class="truncate text-[14px] font-semibold text-[#59A3FF]">{{ submenuLabel }}</div>
                </div>
              </div>

              <div v-if="activePrimaryKey === 'order' && showOrderRoleToggle" class="flex items-center">
                <div role="button" tabindex="0"
                  class="flex-1 rounded-l-[10px] border border-solid py-1.5 text-center text-[12px] font-medium transition cursor-pointer select-none"
                  :class="!isAccompanyOrderView
                    ? 'border-[#59A3FF] bg-[#59A3FF] text-[#FFFFFF]'
                    : 'border-[#59A3FF] bg-[#ffffff] text-[#59A3FF]'
                    " @click="setOrderRole('user')" @keydown.enter.prevent="setOrderRole('user')"
                  @keydown.space.prevent="setOrderRole('user')">
                  个人
                </div>
                <div role="button" tabindex="0"
                  class="flex-1 rounded-r-[10px] border border-solid py-1.5 text-center text-[12px] font-medium transition cursor-pointer select-none"
                  :class="isAccompanyOrderView
                    ? 'border-[#59A3FF] bg-[#59A3FF] text-[#FFFFFF]'
                    : 'border-[#59A3FF] bg-[#ffffff] text-[#59A3FF]'
                    " @click="setOrderRole('accompany')" @keydown.enter.prevent="setOrderRole('accompany')"
                  @keydown.space.prevent="setOrderRole('accompany')">
                  陪玩
                </div>
              </div>

              <div v-if="isSubmenuOpen" class="flex-1 overflow-auto">
                <template v-if="isProfileOpen">
                  <div class="flex flex-col gap-4 pb-2">
                    <div v-for="group in profileGroups" :key="group.key">
                      <div class="text-[13px] font-semibold text-[#333] px-1">{{ group.label }}</div>
                      <div class="mt-2 flex flex-col gap-2">
                        <div v-for="child in group.children" :key="child.key"
                          class="h-10 rounded-[10px] border border-solid px-2 flex items-center gap-2 cursor-pointer select-none transition"
                          :class="isProfileRouteActive(resolveProfileRoute(child))
                            ? 'border-[#59A3FF] bg-[#59A3FF] text-[#FFFFFF]'
                            : 'border-[#59A3FF] bg-[#EFF6FF] text-[#59A3FF]'
                            " @click="onProfileChildClick(child)">
                          <img class="w-5 h-5 shrink-0" :src="child.icon" alt="" />
                          <div class="text-[13px] font-medium leading-none">
                            {{ child.label }}
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </template>

                <template v-else>
                  <div class="flex flex-col gap-3">
                    <div v-for="child in submenuChildren" :key="child.key"
                      class="h-10 rounded-[10px] border border-solid px-3 flex items-center cursor-pointer select-none transition"
                      :class="[
                        activePrimaryKey === 'settings' || activePrimaryKey === 'help' ? 'justify-center' : 'gap-2',
                        isRouteActive(child.to)
                          ? 'border-[#59A3FF] bg-[#59A3FF] text-[#FFFFFF]'
                          : 'border-[#59A3FF] bg-[#EFF6FF] text-[#59A3FF]'
                      ]" @click="onChildClick(child)">
                      <img v-if="activePrimaryKey !== 'settings' && activePrimaryKey !== 'help'"
                        class="w-5 h-5 shrink-0" :src="child.icon" alt="" />
                      <div class="text-[13px] font-medium leading-none text-center">
                        {{ child.label }}
                      </div>
                    </div>
                  </div>
                </template>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="flex-1 min-w-0 h-full py-4 pr-4">
        <app-main />
      </div>
    </div>
    <withhold-dispatch-float />
  </div>
</template>

<script setup lang="ts">
import AppMain from './layoutComponents/AppMain.vue'
import WithholdDispatchFloat from '@/components/common/WithholdDispatchFloat.vue'
import type { RouteLocationRaw } from 'vue-router'
import { ElMessageBox } from 'element-plus'
import { computed, onMounted, ref, watch, watchEffect } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useLoginStore } from '@/stores/login'
import { useUserStore } from '@/stores/user'
import { useWithholdDispatchStore } from '@/stores/withholdDispatch'
import type { OrderRoleType } from '@/stores/orderTypes'
import { checkLogin } from '@/utils/common'
import { normalizeImg } from '@/utils/normalizeImg'

type MenuChild = {
  key: string
  label: string
  to?: RouteLocationRaw
  icon: string
  iconActive?: string
}

type MenuItem = {
  key: string
  label: string
  to?: RouteLocationRaw
  children?: MenuChild[]
  icon: string
}

const router = useRouter()
const route = useRoute()
const loginStore = useLoginStore()
const userStore = useUserStore()
const withholdDispatchStore = useWithholdDispatchStore()
const isAccompanyOrderView = computed(() => route.path.includes('/order/accompany'))
import logoImg from '@/assets/common/logo.png'
import bgPrimaryMenu from '@/assets/menu/bg_menu-one.png'
import avatarImg from '@/assets/common/avatar.png'
import menuLeft from '@/assets/menu/menu_left.png'

import homeIcon from '@/assets/menu/home.png'
import dynamicIcon from '@/assets/menu/dynamic.png'
import announcementIcon from '@/assets/menu/announcement.png'
import pointsIcon from '@/assets/menu/points.png'
import chatIcon from '@/assets/menu/chat.png'
import orderIcon from '@/assets/menu/order.png'
import helpsIcon from '@/assets/menu/helps.png'
import settingIcon from '@/assets/menu/setting.png'
// 首页子菜单
import companionIcon from '@/assets/menu/children/companion.png'
import playingMethodIcon from '@/assets/menu/children/playingmethod.png'
import shoppingIcon from '@/assets/menu/children/shopping.png'
import quickOrderIcon from '@/assets/menu/children/quickorder.png'
// 动态子菜单
import recommendIcon from '@/assets/menu/children/recommend.png'
import followIcon from '@/assets/menu/children/follow.png'
// 公告子菜单
import platformIcon from '@/assets/menu/children/platform.png'
import activityIcon from '@/assets/menu/children/activity.png'
// 积分子菜单
import pointsShopIcon from '@/assets/menu/children/shop.png'
import addressIcon from '@/assets/menu/children/address.png'
import orderChildIcon from '@/assets/menu/children/order.png'
import payPendingIcon from '@/assets/menu/children/pay_pending.png'
import shippedIcon from '@/assets/menu/children/shipped.png'
import receivedIcon from '@/assets/menu/children/received.png'
import completedIcon from '@/assets/menu/children/completed.png'
import canceledIcon from '@/assets/menu/children/canceled.png'
import initiateAfterSalesIcon from '@/assets/menu/children/initiate_after_sales.png'
// 订单子菜单
import playOrderIcon from '@/assets/menu/children/play_order.png'
import pendingOrderIcon from '@/assets/menu/children/pending_order.png'
import servedIcon from '@/assets/menu/children/served.png'
import serviceIcon from '@/assets/menu/children/service.png'
import playCompletedIcon from '@/assets/menu/children/play_completed.png'
import playAfterSalesIcon from '@/assets/menu/children/play_after_sales_order.png'
// 个人中心二级菜单
import vipIcon from '@/assets/menu/children/vip.png'
import userIcon from '@/assets/menu/children/user.png'
import revenueIcon from '@/assets/menu/children/revenue.png'
import diamondIcon from '@/assets/menu/children/diamond.png'
import pointsWalletIcon from '@/assets/menu/children/points.png'
import settleIcon from '@/assets/menu/children/settle.png'
import manualIcon from '@/assets/menu/children/manual.png'
import skillIcon from '@/assets/menu/children/skill.png'
import marginDepositIcon from '@/assets/menu/children/margin_deposit.png'
import callingCardIcon from '@/assets/menu/children/calling_card.png'
import clubIcon from '@/assets/menu/children/club.png'
import couponIcon from '@/assets/menu/children/coupon.png'
import invitationIcon from '@/assets/menu/children/invitation.png'

/** 个人订单二级菜单（user_type: user） */
const userOrderChildren: MenuChild[] = [
  {
    key: 'order-order',
    label: '全部订单',
    icon: playOrderIcon,
    to: { path: '/order' }
  },
  {
    key: 'order-pending_order',
    label: '待接单',
    icon: pendingOrderIcon,
    to: { path: '/order', query: { status: 'pending' } }
  },
  {
    key: 'order-served',
    label: '待服务',
    icon: servedIcon,
    to: { path: '/order', query: { status: 'accepted' } }
  },
  {
    key: 'order-service',
    label: '服务中',
    icon: serviceIcon,
    to: { path: '/order', query: { status: 'playing' } }
  },
  {
    key: 'order-completed',
    label: '已完成',
    icon: playCompletedIcon,
    to: { path: '/order', query: { status: 'completed' } }
  },
  {
    key: 'order-after_sales_order',
    label: '投诉售后',
    icon: playAfterSalesIcon,
    to: { path: '/order', query: { status: 'after_sales' } }
  }
]

/** 陪玩订单二级菜单（user_type: accompany，与 App accompany/list 一致） */
const accompanyOrderChildren: MenuChild[] = [
  {
    key: 'order-order',
    label: '全部订单',
    icon: playOrderIcon,
    to: { path: '/order/accompany' }
  },
  {
    key: 'order-served',
    label: '待服务',
    icon: servedIcon,
    to: { path: '/order/accompany', query: { status: 'accepted' } }
  },
  {
    key: 'order-service',
    label: '服务中',
    icon: serviceIcon,
    to: { path: '/order/accompany', query: { status: 'playing' } }
  },
  {
    key: 'order-waiting_confirmation',
    label: '待确认',
    icon: pendingOrderIcon,
    to: { path: '/order/accompany', query: { status: 'waiting_confirmation' } }
  },
  {
    key: 'order-completed',
    label: '已完成',
    icon: playCompletedIcon,
    to: { path: '/order/accompany', query: { status: 'completed' } }
  }
]

const menuItems: MenuItem[] = [
  {
    key: 'home',
    label: '首页',
    to: { path: '/home/companion' },
    icon: homeIcon,
    children: [
      {
        key: 'home-companion',
        label: '陪玩列表',
        icon: companionIcon,
        to: { path: '/home/companion' }
      },
      {
        key: 'home-player',
        label: '玩法专区',
        icon: playingMethodIcon,
        to: { path: '/home/player' }
      },
      {
        key: 'home-clubs',
        label: '店铺列表',
        icon: shoppingIcon,
        to: { path: '/home/clubs' }
      },
      {
        key: 'home-order',
        label: '快速下单',
        icon: quickOrderIcon,
        to: { path: '/home/order' }
      }
    ]
  },
  {
    key: 'dynamic',
    label: '动态',
    to: { path: '/dynamic/recommend' },
    icon: dynamicIcon,
    children: []
  },
  {
    key: 'notice',
    label: '公告',
    to: { path: '/announcement/activity' },
    icon: announcementIcon,
    children: [
      {
        key: 'announcement-activity',
        label: '活动公告',
        icon: activityIcon,
        to: { path: '/announcement/activity' }
      },
      {
        key: 'announcement-platform',
        label: '平台公告',
        icon: platformIcon,
        to: { path: '/announcement/platform' }
      }
    ]
  },
  {
    key: 'points',
    label: '积分',
    icon: pointsIcon,
    children: [
      {
        key: 'points-shop',
        label: '商城主页',
        icon: pointsShopIcon,
        to: { path: '/points/shop' }
      },
      {
        key: 'points-address',
        label: '地址管理',
        icon: addressIcon,
        to: { path: '/points/address' }
      },
      {
        key: 'points-order',
        label: '全部订单',
        icon: orderChildIcon,
        to: { path: '/points/orders' }
      },
      {
        key: 'points-pay_pending',
        label: '待支付',
        icon: payPendingIcon,
        to: { path: '/points/orders', query: { status: 'unpaid' } }
      },
      {
        key: 'points-shipped',
        label: '待发货',
        icon: shippedIcon,
        to: { path: '/points/orders', query: { status: 'pending' } }
      },
      {
        key: 'points-received',
        label: '待收货',
        icon: receivedIcon,
        to: { path: '/points/orders', query: { status: 'shipped' } }
      },
      {
        key: 'points-completed',
        label: '已完成',
        icon: completedIcon,
        to: { path: '/points/orders', query: { status: 'completed' } }
      },
      {
        key: 'points-canceled',
        label: '已取消',
        icon: canceledIcon,
        to: { path: '/points/orders', query: { status: 'cancelled' } }
      }
    ]
  },
  { key: 'message', label: '消息', icon: chatIcon, to: { path: '/message' } },
  {
    key: 'order',
    label: '订单',
    icon: orderIcon,
    children: userOrderChildren
  },
  {
    key: 'help',
    label: '帮助',
    icon: helpsIcon,
    children: [
      {
        key: 'help-recharge-protocol',
        label: '充值协议',
        icon: platformIcon,
        to: { name: 'help-recharge-protocol' }
      },
      {
        key: 'help-withdraw-notice',
        label: '提现须知',
        icon: activityIcon,
        to: { name: 'help-withdraw-notice' }
      },
      {
        key: 'help-after-sales-rules',
        label: '售后规则',
        icon: initiateAfterSalesIcon,
        to: { name: 'help-after-sales-rules' }
      }
    ]
  },
  {
    key: 'settings',
    label: '设置',
    icon: settingIcon,
    children: [
      {
        key: 'settings-password',
        label: '修改密码',
        icon: userIcon,
        to: { path: '/settings/password' }
      },
      {
        key: 'settings-user-agreement',
        label: '用户协议',
        icon: platformIcon,
        to: { path: '/settings/user-agreement' }
      },
      {
        key: 'settings-privacy',
        label: '隐私政策',
        icon: activityIcon,
        to: { path: '/settings/privacy' }
      },
      {
        key: 'settings-cancel-account',
        label: '注销账号',
        icon: canceledIcon,
        to: { path: '/settings/cancel-account' }
      },
      {
        key: 'settings-logout',
        label: '退出登录',
        icon: helpsIcon
      }
    ]
  }
]

type ProfileGroup = { key: string; label: string; children: MenuChild[] }

const isAccompanyUser = computed(() => Number(userStore.userinfo?.is_accompany) === 1)

const profileGroups = computed<ProfileGroup[]>(() => {
  const settleChildren: MenuChild[] = [
    {
      key: 'settle',
      label: '申请入驻',
      icon: settleIcon,
      to: { path: '/profile/settle' }
    }
  ]
  if (isAccompanyUser.value) {
    settleChildren.push(
      {
        key: 'manual',
        label: '陪玩手册',
        icon: manualIcon,
        to: { path: '/profile/manual' }
      },
      { key: 'skill', label: '技能认证', icon: skillIcon, to: { path: '/profile/skill' } },
      {
        key: 'margin_deposit',
        label: '保证金',
        icon: marginDepositIcon,
        to: { path: '/profile/guarantee' }
      },
      {
        key: 'calling_card',
        label: '游戏名片',
        icon: callingCardIcon,
        to: { path: '/profile/game-card' }
      },
      { key: 'club', label: '加入俱乐部', icon: clubIcon, to: { path: '/profile/club' } }
    )
  }

  return [
    {
      key: 'profile-vip',
      label: '会员卡',
      children: [
        {
          key: 'vip',
          label: '会员中心',
          icon: vipIcon,
          to: { path: '/profile/vip' }
        }
      ]
    },
    {
      key: 'profile-user',
      label: '个人设置',
      children: [
        {
          key: 'user-home',
          label: '我的主页',
          icon: companionIcon,
          to: { path: '/profile/user-home' }
        },
        {
          key: 'user',
          label: '账号设置',
          icon: userIcon,
          to: { name: 'profile-account' }
        }
      ]
    },
    {
      key: 'profile-wallet',
      label: '我的钱包',
      children: [
        {
          key: 'revenue',
          label: '我的收益',
          icon: revenueIcon,
          to: { path: '/profile/revenue' }
        },
        {
          key: 'diamond',
          label: '我的钻石',
          icon: diamondIcon,
          to: { path: '/profile/diamond' }
        },
        {
          key: 'points',
          label: '我的积分',
          icon: pointsWalletIcon,
          to: { path: '/profile/points-wallet' }
        }
      ]
    },
    {
      key: 'profile-settle',
      label: '入驻功能',
      children: settleChildren
    },
    {
      key: 'profile-more',
      label: '更多功能',
      children: [
        {
          key: 'coupon',
          label: '优惠券',
          icon: couponIcon,
          to: { path: '/profile/coupon' }
        },
        {
          key: 'invitation',
          label: '我的邀请',
          icon: invitationIcon,
          to: { path: '/profile/invite' }
        }
      ]
    }
  ]
})

const activePrimaryKey = ref(menuItems[0]?.key ?? '')
const isSubmenuOpen = ref(true)

const resolveFullPath = (to?: RouteLocationRaw) => {
  if (!to) return ''
  return router.resolve(to).fullPath
}

const getActiveFullPath = () => {
  const activeMenu = route.meta?.activeMenu
  if (activeMenu) return router.resolve(String(activeMenu)).fullPath
  return route.fullPath
}

const isRouteActive = (to?: RouteLocationRaw) => {
  if (!to) return false
  const resolved = router.resolve(to)
  const activeMenu = route.meta?.activeMenu
  const basePath = activeMenu ? router.resolve(String(activeMenu)).path : route.path
  if (resolved.path !== basePath) return false

  const toObj = typeof to === 'string' ? { path: to } : (to as { path?: string; query?: Record<string, unknown> })
  const toQuery = (toObj.query || {}) as Record<string, unknown>
  if (Object.keys(toQuery).length > 0) {
    return Object.entries(toQuery).every(([k, v]) => String(route.query[k] ?? '') === String(v))
  }
  /** 「全部订单」无 query，避免与 ?status= 子 tab 同时高亮 */
  if (resolved.path === '/points/orders' && route.query.status != null && String(route.query.status) !== '') {
    return false
  }
  if (
    (resolved.path === '/order' || resolved.path === '/order/accompany') &&
    route.query.status != null &&
    String(route.query.status) !== ''
  ) {
    return false
  }
  return true
}

const isProfileRouteActive = (to?: RouteLocationRaw) => {
  if (!to) return false
  const resolved = router.resolve(to)
  if (route.path.startsWith('/profile')) {
    return route.path === resolved.path
  }
  if (resolved.name === 'home-user-detail' && route.name === 'home-user-detail') {
    const targetId = String((resolved.params as { id?: string }).id || '')
    const currentId = String(route.params.id || '')
    return targetId && targetId === currentId
  }
  return resolveFullPath(to) === getActiveFullPath()
}

const activeChildren = computed(() => {
  const active = menuItems.find(m => m.key === activePrimaryKey.value)
  return active?.children ?? []
})

const activePrimaryLabel = computed(() => menuItems.find(m => m.key === activePrimaryKey.value)?.label ?? '')

const isProfileOpen = ref(false)

const submenuChildren = computed<MenuChild[]>(() => {
  if (isProfileOpen.value) return []
  if (activePrimaryKey.value === 'order') {
    return isAccompanyOrderView.value ? accompanyOrderChildren : userOrderChildren
  }
  return (activeChildren.value || []) as MenuChild[]
})

/** 个人中心打开时 submenuChildren 为空，仍需展示二级栏 */
const showSubmenuColumn = computed(() => isProfileOpen.value || submenuChildren.value.length > 0)

const showOrderRoleToggle = computed(() => activePrimaryKey.value === 'order' && isAccompanyUser.value)

const sidebarAvatarSrc = computed(() => {
  const u = userStore.userinfo?.avatar
  if (u) {
    const url = normalizeImg(String(u))
    if (url) return url
  }
  return avatarImg
})

const submenuLabel = computed(() => {
  if (isProfileOpen.value) return '个人中心'
  return activePrimaryLabel.value
})

const syncActiveByRoute = () => {
  if (route.path.startsWith('/profile')) {
    isProfileOpen.value = true
    isSubmenuOpen.value = true
    return
  }
  if (route.path.startsWith('/dynamic')) {
    activePrimaryKey.value = 'dynamic'
    isSubmenuOpen.value = true
    isProfileOpen.value = false
    return
  }
  /** Hash / 环境差异下 fullPath 严格相等可能失败，积分相关统一按 path 前缀收敛 */
  if (route.path.startsWith('/points')) {
    activePrimaryKey.value = 'points'
    isSubmenuOpen.value = true
    isProfileOpen.value = false
    return
  }
  if (route.path.startsWith('/order')) {
    activePrimaryKey.value = 'order'
    isSubmenuOpen.value = true
    isProfileOpen.value = false
    return
  }
  if (route.path.startsWith('/message')) {
    activePrimaryKey.value = 'message'
    isSubmenuOpen.value = false
    isProfileOpen.value = false
    return
  }
  if (route.path.startsWith('/help')) {
    activePrimaryKey.value = 'help'
    isSubmenuOpen.value = true
    isProfileOpen.value = false
    return
  }

  const fullPath = getActiveFullPath()
  for (const m of menuItems) {
    if (
      m.children?.some(c => Boolean(c.to) && resolveFullPath(c.to) === fullPath) ||
      resolveFullPath(m.to) === fullPath
    ) {
      activePrimaryKey.value = m.key
      isSubmenuOpen.value = true
      isProfileOpen.value = false
      return
    }
  }
}

watchEffect(syncActiveByRoute)

const safeNavigate = async (to?: RouteLocationRaw): Promise<boolean> => {
  if (!to) return false
  const resolved = router.resolve(to)
  if (!resolved.matched.length) return false
  /** 同 path 不同 query（如积分订单 status 筛选）也需跳转 */
  if (resolved.fullPath === route.fullPath) return true
  try {
    await router.push(to)
    return true
  } catch {
    /** 路由被拦截（如扣单中取消离开）时，菜单选中应回到当前页 */
    syncActiveByRoute()
    return false
  }
}

const resolveProfileRoute = (child: MenuChild): RouteLocationRaw | undefined => {
  if (child.key === 'user-home') return { name: 'profile-user-home' }
  if (child.key === 'user') return { name: 'profile-account' }
  return child.to
}

const onPrimaryClick = async (item: MenuItem) => {
  isProfileOpen.value = false
  if (activePrimaryKey.value === item.key && item.children?.length) {
    return
  }

  isSubmenuOpen.value = true

  if (item.children?.length) {
    if (item.key === 'order' && isAccompanyUser.value) {
      await safeNavigate(accompanyOrderChildren[0]?.to)
      return
    }
    await safeNavigate(item.children[0]?.to)
    return
  }

  await safeNavigate(item.to)
}

const onProfileChildClick = async (child: MenuChild) => {
  if (!checkLogin()) return
  const to = resolveProfileRoute(child)
  if (!to) return
  await safeNavigate(to)
}

const onChildClick = async (child: MenuChild) => {
  if (child.key === 'settings-logout') {
    try {
      await ElMessageBox.confirm('确定要退出登录吗？', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      })
      await loginStore.logout(true)
      await router.replace('/login')
    } catch {
      /* 用户取消 */
    }
    return
  }
  if (child.key === 'order-after_sales_order') {
    await safeNavigate({ path: '/order', query: { status: 'after_sales' } })
    return
  }
  await safeNavigate(child.to)
}

const setOrderRole = async (role: OrderRoleType) => {
  if (!isAccompanyUser.value) return
  const onAccompany = route.path.includes('/order/accompany')
  if ((role === 'accompany') === onAccompany) return
  const q = { ...route.query } as Record<string, string>
  if (role === 'accompany') {
    if (q.status === 'after_sales' || q.status === 'pending') delete q.status
    await router.push({ path: '/order/accompany', query: q }).catch(() => { })
  } else {
    if (q.status === 'waiting_confirmation') delete q.status
    await router.push({ path: '/order', query: q }).catch(() => { })
  }
}

const onLogoClick = async () => {
  isProfileOpen.value = false
  isSubmenuOpen.value = true
  await safeNavigate({ path: '/home/companion' })
}

const onAvatarClick = () => {
  isProfileOpen.value = !isProfileOpen.value
  if (isProfileOpen.value) isSubmenuOpen.value = true
}

watch(
  () => route.fullPath,
  () => {
    if (loginStore.isLogin) void userStore.refreshSession(true)
    withholdDispatchStore.refresh()
  }
)

onMounted(() => {
  withholdDispatchStore.startGlobalListener()
})
</script>
