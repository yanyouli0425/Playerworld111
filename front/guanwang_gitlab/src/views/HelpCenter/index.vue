<template>
  <div class="min-h-screen bg-white">
    <SiteHeader active-key="help" />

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
            <span class="text-slate-700">帮助中心</span>
            <span>/</span>
            <span class="text-slate-700">{{ activeItem?.title || "" }}</span>
          </div>

          <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <aside class="lg:col-span-3">
              <div class="rounded-2xl bg-white shadow-sm ring-1 ring-black/5">
                <div class="border-b border-black/5 px-4 py-3 text-sm font-semibold text-slate-800">帮助中心</div>
                <div class="p-2">
                  <button
                    v-for="item in helpItems"
                    :key="item.id"
                    class="group flex w-full items-center justify-between rounded-xl px-3 py-2 text-left transition cursor-pointer"
                    :class="item.id === activeKey ? 'bg-sky-50 text-sky-600' : 'text-slate-700 hover:bg-slate-50'"
                    type="button"
                    @click="selectItem(item.id)"
                  >
                    <span class="text-sm font-medium">{{ item.title }}</span>
                    <span class="text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-slate-500">›</span>
                  </button>
                </div>
              </div>
            </aside>

            <div class="lg:col-span-9">
              <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-black/5">
                <div class="flex items-center justify-between gap-3 border-b border-black/5 bg-white px-4 py-3">
                  <div class="truncate text-sm font-semibold text-slate-800">{{ activeItem?.title || "" }}</div>
                  <div class="flex items-center gap-2">
                    <button class="rounded-lg px-3 py-1.5 text-sm text-slate-700 transition hover:bg-slate-50 cursor-pointer" type="button" @click="openPdfInNewTab">新窗口打开</button>
                  </div>
                </div>

                <div class="min-h-[560px] bg-slate-100 p-3 sm:p-4">
                  <div v-if="pdfLoading" class="flex min-h-[560px] items-center justify-center text-sm text-slate-500">PDF 加载中...</div>
                  <div v-else-if="pdfError" class="flex min-h-[560px] items-center justify-center px-6 text-center text-sm text-slate-500">{{ pdfError }}</div>
                  <div v-else-if="!iframeSrc" class="flex min-h-[560px] items-center justify-center text-sm text-slate-500">未配置 PDF 地址</div>
                  <iframe v-else class="h-[560px] w-full rounded-xl bg-white shadow-sm ring-1 ring-black/5 sm:h-[720px]" :src="iframeSrc" title="PDF Preview" />
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from "vue";
import { useRouter } from "vue-router";
import { getBannerList, getDownloadLinks, getHelpList } from "@/api/index";
import SiteHeader from "@/components/SiteHeader.vue";
import { useCarouselHeight } from "@/utils/common";
const image_URL = import.meta.env.VITE_API_IMAGE_URL;
const { carouselHeight } = useCarouselHeight();

const router = useRouter();

type carouselItem = {
  id: string | number;
  title: string;
  image: string;
};
const carouselItems = ref<carouselItem[]>([]);
getBannerList("help").then((res) => {
  carouselItems.value = res.data.list || [];
});
type HelpItem = {
  id: string | number;
  title: string;
  pdf_url?: string;
};
const helpItems = ref<HelpItem[]>([]);
getHelpList().then((res) => {
  const list = res.data.list || [];
  helpItems.value = list;
  if (!activeKey.value && list[0]?.id != null) activeKey.value = list[0].id;
});
const activeKey = ref(helpItems.value[0]?.id ?? "");
const activeItem = computed(() => helpItems.value.find((x) => x.id === activeKey.value) ?? helpItems.value[0]);

const pdfUrl = computed(() => {
  const raw = activeItem.value?.pdf_url || "";
  if (!raw) return "";
  if (/^https?:\/\//i.test(raw)) return raw;
  return `${image_URL}${raw}`;
});

const pdfLoading = ref(false);
const pdfError = ref("");
const pdfBlobUrl = ref("");

let pdfAbortController: AbortController | null = null;
const revokePdfBlobUrl = () => {
  if (!pdfBlobUrl.value) return;
  URL.revokeObjectURL(pdfBlobUrl.value);
  pdfBlobUrl.value = "";
};

const loadPdfAsBlobUrl = async (url: string) => {
  pdfError.value = "";
  revokePdfBlobUrl();
  if (!url) return;

  pdfLoading.value = true;
  if (pdfAbortController) pdfAbortController.abort();
  pdfAbortController = new AbortController();

  try {
    const res = await fetch(url, { signal: pdfAbortController.signal });
    if (!res.ok) throw new Error(`PDF 请求失败 (${res.status})`);
    const blob = await res.blob();
    if (!blob || blob.size === 0) throw new Error("PDF 内容为空");
    pdfBlobUrl.value = URL.createObjectURL(blob);
  } catch (e: any) {
    if (e?.name === "AbortError") return;
    pdfError.value = `PDF 加载失败：${String(e?.message ?? e ?? "未知错误")}`;
  } finally {
    pdfLoading.value = false;
  }
};

watch(
  () => pdfUrl.value,
  async (url) => {
    await loadPdfAsBlobUrl(url);
  },
  { immediate: true },
);

onBeforeUnmount(() => {
  if (pdfAbortController) pdfAbortController.abort();
  revokePdfBlobUrl();
});

const iframeSrc = computed(() => pdfBlobUrl.value);
const toast = (name: string) => {
  ElMessage.info(`${name} 敬请期待`);
};

const goHome = () => {
  router.push({ path: "/" });
};

const goActivity = () => {
  router.push({ path: "/activity" });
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

const selectItem = (id: string | number) => {
  activeKey.value = id;
};

const openPdfInNewTab = () => {
  const url = iframeSrc.value || pdfUrl.value;
  if (!url) {
    ElMessage.warning("未配置 PDF 地址");
    return;
  }
  window.open(url, "_blank", "noopener,noreferrer");
};
</script>
