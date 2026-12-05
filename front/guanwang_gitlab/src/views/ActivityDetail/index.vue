<template>
  <div class="min-h-screen bg-white">
    <SiteHeader active-key="activity" />

    <main class="bg-white pt-16">
      <section class="px-[5vw] py-8 sm:py-12">
        <div class="mx-auto w-full max-w-[1560px] [@media(min-width:1921px)]:max-w-[2160px]">
          <div class="mb-6 flex items-center gap-3 text-sm text-slate-500">
            <button class="transition hover:text-slate-700" type="button" @click="goHome">首页</button>
            <span>/</span>
            <button class="transition hover:text-slate-700" type="button" @click="goActivity">活动</button>
            <span>/</span>
            <span class="text-slate-700">{{ activity?.title || "活动详情" }}</span>
          </div>

          <div class="flex justify-center">
            <div class="w-full max-w-[1100px] [@media(min-width:1920px)]:max-w-[1400px] rounded-2xl bg-white p-3 shadow-sm ring-1 ring-black/5 sm:p-6">
              <div class="text-2xl font-bold text-slate-900 text-center text-2xl pb-8">{{ activity?.title }}</div>
              <div class="border-b border-slate-200 flex justify-center items-center pb-4 mb-4">
                <div class="text-sm text-slate-500 text-center">
                  <span>活动时间：</span>
                  <span>{{ timestampToDateTime(Number(activity?.start_time) * 1000) }}</span>
                  <span class="mx-2">-</span>
                  <span>{{ timestampToDateTime(Number(activity?.end_time) * 1000) }}</span>
                </div>
              </div>
              <div v-if="activity?.content" v-html="activity?.content" class="w-full rounded-xl bg-slate-100 html-content"></div>
              <div v-else class="flex min-h-[420px] items-center justify-center text-sm text-slate-500">未找到活动</div>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from "vue";
import SiteHeader from "@/components/SiteHeader.vue";
import { useRoute, useRouter } from "vue-router";
import { timestampToDateTime } from "@/utils/timeFormat";
import { getActivityDetail, getDownloadLinks } from "@/api/index";

type ActivityDetail = {
  id: string | number;
  title: string;
  image: string;
  content: string;
  is_ended: number;
  start_time: string | number;
  end_time: string | number;
};

const router = useRouter();
const route = useRoute();

const activityId = computed(() => String(route.params.id ?? ""));
const activity = ref<ActivityDetail>();
getActivityDetail(activityId.value).then((res) => {
  activity.value = res.data;
});
const goHome = () => {
  router.push({ path: "/" });
};

const goActivity = () => {
  router.push({ path: "/activity" });
};

const goHelp = () => {
  router.push({ path: "/help" });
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
</script>
<style scoped lang="scss">
.html-content :deep(img) {
  width: 100%;
}
</style>
