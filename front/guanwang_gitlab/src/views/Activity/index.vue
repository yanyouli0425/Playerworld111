<template>
  <div class="min-h-screen bg-white">
    <SiteHeader active-key="activity" />

    <main class="bg-white pt-16">
      <section class="w-full">
        <div class="mx-auto w-full">
          <el-carousel class="overflow-hidden" :height="carouselHeight" arrow="always">
            <el-carousel-item v-for="(item, i) in carouselItems" :key="item.id">
              <img :src="`${image_URL}${item.image}`" class="h-full w-full object-cover" alt="" :loading="i === 0 ? 'eager' : 'lazy'" decoding="async" />
            </el-carousel-item>
          </el-carousel>
        </div>
      </section>

      <section class="px-[5vw] py-8 sm:py-12">
        <div class="mx-auto w-full max-w-[1560px] [@media(min-width:1921px)]:max-w-[2160px]">
          <div class="mb-6 flex items-center gap-3 text-sm text-slate-500">
            <button class="transition hover:text-slate-700" type="button" @click="goHome">首页</button>
            <span>/</span>
            <span class="text-slate-700">活动</span>
          </div>

          <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 [@media(min-width:1920px)]:grid-cols-4">
            <button
              v-for="item in activities"
              :key="item.id"
              class="group cursor-pointer overflow-hidden rounded-2xl bg-white text-left shadow-sm ring-1 ring-black/5 transition hover:-translate-y-0.5 hover:shadow-lg"
              type="button"
              @click="openDetail(item)"
            >
              <div class="relative aspect-video overflow-hidden bg-slate-100">
                <img :src="`${image_URL}${item.image}`" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]" alt="" loading="lazy" decoding="async" />
                <div class="absolute right-3 top-3 rounded-full bg-white/90 px-2.5 py-1 text-xs font-medium text-slate-700 ring-1 ring-black/5">
                  {{ item.is_ended === 1 ? "已结束" : "进行中" }}
                </div>
              </div>
              <div class="p-4">
                <div class="line-clamp-1 text-sm font-semibold text-slate-900 sm:text-base">{{ item.title }}</div>
                <div class="mt-2 flex items-center justify-between gap-3 text-xs text-slate-500">
                  <span class="truncate">活动时间：{{ timestampToDateTime(Number(item.start_time) * 1000) }} - {{ timestampToDateTime(Number(item.end_time) * 1000) }}</span>
                  <span class="shrink-0">{{ item.is_ended === 1 ? "已结束" : "进行中" }}</span>
                </div>
              </div>
            </button>
          </div>
        </div>
      </section>
    </main>
  </div>
</template>

<script setup lang="ts">
import { ref } from "vue";
import { useCarouselHeight } from "@/utils/common";
import { getBannerList, getActivityList } from "@/api";
import { getDownloadLinks } from "@/api/index";
import { timestampToDateTime } from "@/utils/timeFormat";
import { useRouter } from "vue-router";
import SiteHeader from "@/components/SiteHeader.vue";
const image_URL = import.meta.env.VITE_API_IMAGE_URL;
const router = useRouter();
const { carouselHeight } = useCarouselHeight();

type ActivityItem = {
  id: string | number;
  title: string;
  start_time: string | number;
  end_time: string | number;
  is_ended: number;
  image: string;
};

const activities = ref<ActivityItem[]>([]);
type carouselItem = {
  id: string | number;
  title: string;
  image: string;
};
const carouselItems = ref<carouselItem[]>([]);
getBannerList("activity").then((res) => {
  carouselItems.value = res.data.list || [];
});
getActivityList().then((res) => {
  activities.value = res.data.list || [];
});
const goHome = () => {
  router.push({ path: "/" });
};

const toast = (name: string) => {
  ElMessage.info(`${name} 敬请期待`);
};

const triggerDownload = (url: string) => {
  const a = document.createElement("a");
  a.href = url;
  a.download = "";
  a.rel = "noopener";
  document.body.appendChild(a);
  a.click();
  a.remove();
};

const downloadWindowsInstaller = async () => {
  const fallback = "";
  try {
    const res: any = await getDownloadLinks();
    const list = res?.data?.list || [];
    const windows = list.find((x: any) => x?.platform === "windows");
    const url = windows?.url || fallback;
    triggerDownload(url);
  } catch {
    triggerDownload(fallback);
  }
};

const goHelp = () => {
  router.push({ path: "/help" });
};

const openDetail = (item: ActivityItem) => {
  router.push({ path: `/activity/${item.id}` });
};
</script>
