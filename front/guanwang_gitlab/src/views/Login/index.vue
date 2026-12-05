<template>
  <div class="min-h-screen bg-slate-100">
    <SiteHeader />

    <div class="flex min-h-[calc(100vh-64px)] items-center justify-center px-4 pb-10 pt-20 sm:px-6" :class="isMobile ? '' : 'p-6'">
      <div class="w-full overflow-hidden bg-white/95 shadow-[0_18px_60px_rgba(16,24,40,0.15)]" :class="isMobile ? 'max-w-md rounded-2xl' : 'max-w-[1060px] rounded-[18px] border border-white/70'">
        <div v-if="!isMobile" class="grid min-h-[560px] grid-cols-2">
          <div
            class="relative min-h-full w-full overflow-hidden"
            :style="{
              backgroundImage: `url(${leftBg})`,
              backgroundRepeat: 'no-repeat',
              backgroundPosition: 'center',
              backgroundSize: 'cover',
            }"
          />
          <div class="px-10 py-12">
            <LoginFormPanel @success="onSuccess" />
          </div>
        </div>
        <div v-else class="px-6 py-8">
          <div class="mb-6 flex flex-col items-center">
            <img :src="logoSrc" class="size-20 object-contain" alt="" />
            <div class="mt-3 text-lg font-bold text-slate-900">Player World</div>
            <p class="mt-1 text-sm text-slate-500">登录后可使用充值中心</p>
          </div>
          <LoginFormPanel @success="onSuccess" />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, onUnmounted, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import SiteHeader from "@/components/SiteHeader.vue";
import logoSrc from "@/assets/logo.png";
import leftBg from "@/assets/login/login.png";
import LoginFormPanel from "./LoginFormPanel.vue";

const route = useRoute();
const router = useRouter();

const isMobile = ref(typeof window !== "undefined" && window.innerWidth < 640);
const syncLayout = () => {
  isMobile.value = window.innerWidth < 640;
};
onMounted(() => {
  syncLayout();
  window.addEventListener("resize", syncLayout);
});
onUnmounted(() => window.removeEventListener("resize", syncLayout));

const onSuccess = () => {
  const redirect = String(route.query.redirect || "/recharge");
  router.replace(redirect.startsWith("/") ? redirect : `/${redirect}`);
};
</script>
