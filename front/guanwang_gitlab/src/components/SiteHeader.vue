<template>
  <header class="fixed inset-x-0 top-0 z-30 h-16 border-b border-black/5 bg-white/90 shadow-[0_6px_18px_rgba(15,23,42,0.12)] backdrop-blur">
    <div class="mx-auto flex h-full w-full max-w-[1600px] items-center justify-between gap-4 px-4 sm:px-6 [@media(min-width:1920px)]:max-w-[2100px]">
      <div class="flex cursor-pointer select-none items-center gap-3" @click="goHome">
        <img :src="logoSrc" class="size-[50px] object-contain" alt="Player World" loading="eager" decoding="async" fetchpriority="high" />
        <div class="text-base font-bold text-slate-900">Player World</div>
      </div>

      <nav class="hidden items-center gap-6 sm:flex">
        <button
          v-for="item in desktopNav"
          :key="item.key"
          class="cursor-pointer text-sm transition"
          :class="item.key === activeKey ? 'font-semibold text-slate-900' : 'text-slate-900/75 hover:text-slate-900'"
          type="button"
          @click="onNav(item)"
        >
          {{ item.label }}
        </button>
      </nav>

      <button class="flex size-10 items-center justify-center rounded-lg text-slate-700 transition hover:bg-slate-100 sm:hidden" type="button" aria-label="打开菜单" @click="menuOpen = true">
        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
        </svg>
      </button>
    </div>

    <Teleport to="body">
      <div v-if="menuOpen" class="fixed inset-0 z-50 sm:hidden">
        <div class="absolute inset-0 bg-black/40" @click="menuOpen = false" />
        <div class="absolute right-0 top-0 flex h-full w-[min(88vw,320px)] flex-col bg-white shadow-2xl">
          <div class="flex items-center justify-between border-b border-black/5 px-4 py-4">
            <span class="text-base font-semibold text-slate-900">菜单</span>
            <button class="rounded-lg p-2 text-slate-500 hover:bg-slate-100" type="button" aria-label="关闭菜单" @click="menuOpen = false">
              <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
              </svg>
            </button>
          </div>
          <nav class="flex flex-1 flex-col gap-1 p-3">
            <button
              v-for="item in mobileNav"
              :key="item.key"
              class="rounded-xl px-4 py-3.5 text-left text-base transition"
              :class="item.key === activeKey ? 'bg-sky-50 font-semibold text-sky-600' : 'text-slate-800 hover:bg-slate-50'"
              type="button"
              @click="
                onNav(item);
                menuOpen = false;
              "
            >
              {{ item.label }}
            </button>
          </nav>
        </div>
      </div>
    </Teleport>
  </header>
</template>

<script setup lang="ts">
import { computed, ref } from "vue";
import { useRouter } from "vue-router";
import { getDownloadLinks } from "@/api/index";
import logoSrc from "@/assets/logo.png";

type NavKey = "home" | "activity" | "download" | "help" | "recharge";

type NavItem = { key: NavKey; label: string; action: NavKey };

const props = withDefaults(
  defineProps<{
    mode?: "home" | "default";
    activeKey?: NavKey | "";
  }>(),
  {
    mode: "default",
    activeKey: "",
  },
);

const router = useRouter();
const menuOpen = ref(false);

const desktopNav = computed<NavItem[]>(() => {
  const items: NavItem[] = [];
  if (props.mode === "default") {
    items.push({ key: "home", label: "首页", action: "home" });
  }
  items.push(
    { key: "activity", label: "活动", action: "activity" },
    { key: "download", label: "软件下载", action: "download" },
    { key: "help", label: "帮助中心", action: "help" },
    { key: "recharge", label: "充值中心", action: "recharge" },
  );
  return items;
});

const mobileNav = computed<NavItem[]>(() => {
  const base: NavItem[] =
    props.mode === "home"
      ? [
          { key: "home", label: "首页", action: "home" },
          { key: "activity", label: "活动", action: "activity" },
          { key: "help", label: "帮助中心", action: "help" },
          { key: "recharge", label: "充值中心", action: "recharge" },
        ]
      : desktopNav.value.filter((item) => item.key !== "download");
  return base;
});

const goHome = () => router.push({ path: "/" });

let windowsUrl = "";

const fetchWindowsUrl = async () => {
  try {
    const res: any = await getDownloadLinks();
    const list = res?.data?.list || [];
    const win = list.find((x: { platform?: string }) => x.platform === "windows");
    windowsUrl = win?.url || "";
  } catch {
    windowsUrl = "";
  }
};

void fetchWindowsUrl();

const triggerDownload = (url: string) => {
  if (!url) {
    ElMessage.warning("Windows 下载链接未配置");
    return;
  }
  const a = document.createElement("a");
  a.href = url;
  a.download = "";
  a.rel = "noopener";
  document.body.appendChild(a);
  a.click();
  a.remove();
};

const onNav = async (item: NavItem) => {
  switch (item.action) {
    case "home":
      goHome();
      break;
    case "activity":
      router.push({ path: "/activity" });
      break;
    case "help":
      router.push({ path: "/help" });
      break;
    case "recharge":
      router.push({ path: "/recharge" });
      break;
    case "download":
      if (!windowsUrl) await fetchWindowsUrl();
      triggerDownload(windowsUrl);
      break;
    default:
      break;
  }
};
</script>
