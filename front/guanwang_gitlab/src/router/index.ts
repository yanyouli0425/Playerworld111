import { createRouter, createWebHashHistory } from "vue-router";
import type { RouteRecordRaw } from "vue-router";
import { useLoginStore } from "@/store/login";

const routes: RouteRecordRaw[] = [
  {
    path: "/",
    name: "Home",
    component: () => import("@/views/Home/index.vue"),
  },
  {
    path: "/activity",
    name: "Activity",
    component: () => import("@/views/Activity/index.vue"),
  },
  {
    path: "/activity/:id",
    name: "ActivityDetail",
    component: () => import("@/views/ActivityDetail/index.vue"),
  },
  {
    path: "/help",
    name: "HelpCenter",
    component: () => import("@/views/HelpCenter/index.vue"),
  },
  {
    path: "/login",
    name: "Login",
    component: () => import("@/views/Login/index.vue"),
  },
  {
    path: "/recharge",
    name: "Recharge",
    component: () => import("@/views/Recharge/index.vue"),
    meta: { requiresAuth: true },
  },
  {
    path: "/recharge/return",
    name: "RechargeReturn",
    component: () => import("@/views/Recharge/return.vue"),
  },
];

const router = createRouter({
  history: createWebHashHistory(),
  routes,
});

router.beforeEach((to) => {
  const loginStore = useLoginStore();
  if (to.meta.requiresAuth && !loginStore.isLogin) {
    return { path: "/login", query: { redirect: to.fullPath } };
  }
});

export default router;
