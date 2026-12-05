import type { RouteRecordRaw } from 'vue-router'

/**
 * 商家端基础路由路径
 */
export const merchantBaseRoutePath = '/merchant'

/*
 * 商家端基础静态路由
 */
const merchantBaseRoute: RouteRecordRaw = {
    path: merchantBaseRoutePath,
    name: 'merchant',
    component: () => import('/@/layouts/backend/index.vue'),
    // 直接重定向到 loading 路由
    redirect: merchantBaseRoutePath + '/loading',
    meta: {
        title: `pagesTitle.merchant`,
    },
    children: [
        {
            path: 'loading/:to?',
            name: 'merchantMainLoading',
            component: () => import('/@/layouts/common/components/loading.vue'),
            meta: {
                title: `pagesTitle.loading`,
            },
        },
    ],
}

export default merchantBaseRoute
