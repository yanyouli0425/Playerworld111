<template>
  <div class="min-h-screen overflow-x-hidden bg-white">
    <header class="fixed inset-x-0 top-0 z-20 h-16 border-b border-black/5 bg-white/90 shadow-[0_6px_18px_rgba(15,23,42,0.12)] backdrop-blur">
      <div class="mx-auto flex h-full w-full items-center justify-between gap-4 px-6">
        <div class="flex cursor-pointer select-none items-center gap-3" @click="handleBrand">
          <img :src="qrPlaceholder" class="size-[50px] object-contain" alt="" srcset="" loading="eager" decoding="async" fetchpriority="high" />
          <div class="text-base font-bold text-slate-900">Player World</div>
        </div>

        <!-- <button class="text-sm text-slate-900/75 transition hover:text-slate-900 sm:hidden" type="button" @click="handleNav('菜单')">菜单</button> -->
        <div class="hidden items-center gap-6 sm:flex">
          <button class="text-sm text-slate-900/75 transition hover:text-slate-900 cursor-pointer" type="button" @click="handleNav('活动')">活动</button>
          <button class="text-sm text-slate-900/75 transition hover:text-slate-900 cursor-pointer" type="button" @click="handleNav('软件下载')">软件下载</button>
          <button class="text-sm text-slate-900/75 transition hover:text-slate-900 cursor-pointer" type="button" @click="handleNav('帮助中心')">帮助中心</button>
          <button class="text-sm text-slate-900/75 transition hover:text-slate-900 cursor-pointer" type="button" @click="handleNav('充值中心')">充值中心</button>
        </div>
        <button class="flex size-10 items-center justify-center rounded-lg text-slate-700 transition hover:bg-slate-100 sm:hidden" type="button" aria-label="打开菜单" @click="mobileMenuOpen = true">
          <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
          </svg>
        </button>
      </div>
    </header>

    <main class="bg-white pt-16">
      <section v-if="!isMobile" class="section-enter flex flex-col max-sm:bg-gradient-to-b max-sm:from-sky-50/70 max-sm:to-white sm:min-h-[calc(100vh-64px)]">
        <div class="flex min-h-0 flex-1 flex-col items-center justify-center px-[5vw] py-4 max-sm:min-h-[min(72dvh,calc(100dvh-64px-9rem))] sm:py-6">
          <!-- <video
            ref="videoRef"
            class="video block h-[74vh] w-full select-none bg-white object-contain"
            :src="videoSrc"
            autoplay
            muted
            loop
            playsinline
            webkit-playsinline
            disablePictureInPicture
            preload="auto" /> -->
          <img
            class="mx-auto block h-auto w-full max-w-full object-contain max-h-[min(56vh,118vw)] sm:max-h-[min(58vh,90vw)] md:max-h-[min(68vh,960px)] lg:max-h-[74vh]"
            :src="videoSrc"
            alt=""
            loading="lazy"
            decoding="async"
          />
        </div>

        <div class="shrink-0 px-[5vw] pb-5 pt-2 sm:pb-8 sm:pt-6">
          <div class="mx-auto flex w-full max-w-[1400px] items-center justify-center">
            <div class="flex flex-wrap items-center justify-center gap-3 text-slate-900/80 sm:gap-6">
              <div class="relative group" @mouseenter="hoveredPlatform = 'ios'" @mouseleave="hoveredPlatform = null">
                <button
                  class="flex items-center gap-2 rounded-full px-3 py-2 text-sm font-medium transition sm:px-4 sm:text-base"
                  type="button"
                  :class="activePlatform === 'ios' || hoveredPlatform === 'ios' ? 'bg-sky-500 text-white' : 'text-slate-900/80 hover:text-slate-900'"
                  @mouseenter="activePlatform = 'ios'"
                  @click="onPlatformActivate('ios')"
                >
                  <img class="h-5 w-5 object-contain" :src="activePlatform === 'ios' || hoveredPlatform === 'ios' ? iosIconWhite : iosIconBlack" alt="" loading="eager" decoding="async" />
                  IOS
                </button>
                <div
                  class="pointer-events-none absolute bottom-full left-1/2 mb-4 hidden -translate-x-1/2 translate-y-1 opacity-0 transition group-hover:translate-y-0 group-hover:opacity-100 sm:block"
                >
                  <div class="w-[120px] rounded-2xl bg-white p-3 shadow-xl ring-1 ring-black/10 sm:w-[140px]">
                    <img class="h-[100px] w-[100px] object-contain sm:h-[120px] sm:w-[120px]" :src="qrIosSrc" alt="iOS qr" loading="lazy" decoding="async" />
                    <div class="mt-2 text-center text-xs text-slate-500">扫码下载 iOS</div>
                  </div>
                </div>
              </div>

              <div class="hidden h-5 w-px bg-slate-200 sm:block" />

              <div class="relative group" @mouseenter="hoveredPlatform = 'android'" @mouseleave="hoveredPlatform = null">
                <button
                  class="flex items-center gap-2 rounded-full px-3 py-2 text-sm font-medium transition sm:px-4 sm:text-base"
                  type="button"
                  :class="activePlatform === 'android' || hoveredPlatform === 'android' ? 'bg-sky-500 text-white' : 'text-slate-900/80 hover:text-slate-900'"
                  @mouseenter="activePlatform = 'android'"
                  @click="onPlatformActivate('android')"
                >
                  <img
                    class="h-5 w-5 object-contain"
                    :src="activePlatform === 'android' || hoveredPlatform === 'android' ? androidIconWhite : androidIconBlack"
                    alt=""
                    loading="eager"
                    decoding="async"
                  />
                  Android
                </button>
                <div
                  class="pointer-events-none absolute bottom-full left-1/2 mb-4 hidden -translate-x-1/2 translate-y-1 opacity-0 transition group-hover:translate-y-0 group-hover:opacity-100 sm:block"
                >
                  <div class="w-[120px] rounded-2xl bg-white p-3 shadow-xl ring-1 ring-black/10 sm:w-[140px]">
                    <img class="h-[100px] w-[100px] object-contain sm:h-[120px] sm:w-[120px]" :src="qrAndroidSrc" alt="Android qr" loading="lazy" decoding="async" />
                    <div class="mt-2 text-center text-xs text-slate-500">扫码下载 Android</div>
                  </div>
                </div>
              </div>

              <div class="hidden h-5 w-px bg-slate-200 sm:block" />

              <div class="relative group hidden sm:block" @mouseenter="hoveredPlatform = 'windows'" @mouseleave="hoveredPlatform = null">
                <a
                  class="flex items-center gap-2 rounded-full px-3 py-2 text-sm font-medium transition sm:px-4 sm:text-base"
                  :class="activePlatform === 'windows' || hoveredPlatform === 'windows' ? 'bg-sky-500 text-white' : 'text-slate-900/80 hover:text-slate-900'"
                  :href="windowsHref"
                  :download="windowsDownloadAttr"
                  @mouseenter="activePlatform = 'windows'"
                  @click="activePlatform = 'windows'"
                >
                  <img
                    class="h-5 w-5 object-contain"
                    :src="activePlatform === 'windows' || hoveredPlatform === 'windows' ? windowsIconWhite : windowsIconBlack"
                    alt=""
                    loading="eager"
                    decoding="async"
                  />
                  Windows
                </a>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="section-enter relative px-[5vw] py-10 sm:py-16">
        <div class="mx-auto w-full max-w-[1400px]">
          <div v-if="isMobile" class="mb-10 rounded-3xl pb-6 pt-4">
            <div class="flex flex-col items-center justify-center">
              <img class="block h-auto w-full max-w-full object-contain max-h-[min(56vh,118vw)]" :src="videoSrc" alt="" loading="lazy" decoding="async" />
            </div>
            <div class="mt-5 flex justify-center">
              <div class="flex flex-wrap items-center justify-center gap-3 text-slate-900/80">
                <div class="relative group" @mouseenter="hoveredPlatform = 'ios'" @mouseleave="hoveredPlatform = null">
                  <button
                    class="flex items-center gap-2 rounded-full px-3 py-2 text-sm font-medium transition sm:px-4 sm:text-base"
                    type="button"
                    :class="activePlatform === 'ios' || hoveredPlatform === 'ios' ? 'bg-sky-500 text-white' : 'text-slate-900/80 hover:text-slate-900'"
                    @mouseenter="activePlatform = 'ios'"
                    @click="onPlatformActivate('ios')"
                  >
                    <img class="h-5 w-5 object-contain" :src="activePlatform === 'ios' || hoveredPlatform === 'ios' ? iosIconWhite : iosIconBlack" alt="" loading="eager" decoding="async" />
                    IOS
                  </button>
                  <div
                    class="pointer-events-none absolute bottom-full left-1/2 mb-4 hidden -translate-x-1/2 translate-y-1 opacity-0 transition group-hover:translate-y-0 group-hover:opacity-100 sm:block"
                  >
                    <div class="w-[120px] rounded-2xl bg-white p-3 shadow-xl ring-1 ring-black/10 sm:w-[140px]">
                      <img class="h-[100px] w-[100px] object-contain sm:h-[120px] sm:w-[120px]" :src="qrIosSrc" alt="iOS qr" loading="lazy" decoding="async" />
                      <div class="mt-2 text-center text-xs text-slate-500">扫码下载 iOS</div>
                    </div>
                  </div>
                </div>

                <div class="relative group" @mouseenter="hoveredPlatform = 'android'" @mouseleave="hoveredPlatform = null">
                  <button
                    class="flex items-center gap-2 rounded-full px-3 py-2 text-sm font-medium transition sm:px-4 sm:text-base"
                    type="button"
                    :class="activePlatform === 'android' || hoveredPlatform === 'android' ? 'bg-sky-500 text-white' : 'text-slate-900/80 hover:text-slate-900'"
                    @mouseenter="activePlatform = 'android'"
                    @click="onPlatformActivate('android')"
                  >
                    <img
                      class="h-5 w-5 object-contain"
                      :src="activePlatform === 'android' || hoveredPlatform === 'android' ? androidIconWhite : androidIconBlack"
                      alt=""
                      loading="eager"
                      decoding="async"
                    />
                    Android
                  </button>
                  <div
                    class="pointer-events-none absolute bottom-full left-1/2 mb-4 hidden -translate-x-1/2 translate-y-1 opacity-0 transition group-hover:translate-y-0 group-hover:opacity-100 sm:block"
                  >
                    <div class="w-[120px] rounded-2xl bg-white p-3 shadow-xl ring-1 ring-black/10 sm:w-[140px]">
                      <img class="h-[100px] w-[100px] object-contain sm:h-[120px] sm:w-[120px]" :src="qrAndroidSrc" alt="Android qr" loading="lazy" decoding="async" />
                      <div class="mt-2 text-center text-xs text-slate-500">扫码下载 Android</div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="text-center">
            <div class="text-3xl font-extrabold tracking-wide skew-x-[-5deg] text-sky-500 sm:text-5xl">
              <span class="text-sky-500">平台</span>
              <span class="text-[#333]">展示</span>
            </div>
            <div class="mt-3 text-base text-slate-500">主页、频道、聊天、大厅等功能齐全</div>
          </div>

          <div class="mt-6 hidden h-[560px] w-full flex-row items-center justify-center lg:flex">
            <div class="relative h-full flex-1">
              <img
                :src="pageTwo1"
                class="absolute right-20 top-0 w-[24vw] rounded-3xl bg-white shadow-xl ring-1 ring-black/10 transition-transform duration-300 hover:scale-[1.02]"
                alt=""
                loading="lazy"
                decoding="async"
              />
              <img
                :src="pageTwo2"
                class="absolute right-0 top-[8vw] w-[22vw] rounded-3xl bg-white shadow-xl ring-1 ring-black/10 transition-transform duration-300 hover:scale-[1.02]"
                alt=""
                loading="lazy"
                decoding="async"
              />
              <img
                :src="pageTwo3"
                class="absolute right-50 top-[15vw] w-[22vw] rounded-3xl bg-white shadow-xl ring-1 ring-black/10 transition-transform duration-300 hover:scale-[1.02]"
                alt=""
                loading="lazy"
                decoding="async"
              />
            </div>
            <img :src="qrPlaceholder" class="mx-10 w-[10vw] rounded-3xl bg-white" alt="" loading="lazy" decoding="async" />
            <div class="relative h-full flex-1">
              <img
                :src="pageTwo4"
                class="absolute left-20 top-0 w-[24vw] rounded-3xl bg-white shadow-xl ring-1 ring-black/10 transition-transform duration-300 hover:scale-[1.02]"
                alt=""
                loading="lazy"
                decoding="async"
              />
              <img
                :src="pageTwo5"
                class="absolute left-0 top-[8vw] w-[22vw] rounded-3xl bg-white shadow-xl ring-1 ring-black/10 transition-transform duration-300 hover:scale-[1.02]"
                alt=""
                loading="lazy"
                decoding="async"
              />
              <img
                :src="pageTwo6"
                class="absolute left-50 top-[15vw] w-[22vw] rounded-3xl bg-white shadow-xl ring-1 ring-black/10 transition-transform duration-300 hover:scale-[1.02]"
                alt=""
                loading="lazy"
                decoding="async"
              />
            </div>
          </div>

          <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:hidden">
            <img :src="pageTwo1" class="w-full rounded-3xl bg-white shadow-xl ring-1 ring-black/10" alt="" loading="lazy" decoding="async" />
            <img :src="pageTwo2" class="w-full rounded-3xl bg-white shadow-xl ring-1 ring-black/10" alt="" loading="lazy" decoding="async" />
            <img :src="pageTwo3" class="w-full rounded-3xl bg-white shadow-xl ring-1 ring-black/10" alt="" loading="lazy" decoding="async" />
            <img :src="pageTwo4" class="w-full rounded-3xl bg-white shadow-xl ring-1 ring-black/10" alt="" loading="lazy" decoding="async" />
            <img :src="pageTwo5" class="w-full rounded-3xl bg-white shadow-xl ring-1 ring-black/10" alt="" loading="lazy" decoding="async" />
            <img :src="pageTwo6" class="w-full rounded-3xl bg-white shadow-xl ring-1 ring-black/10" alt="" loading="lazy" decoding="async" />
          </div>
        </div>
      </section>
      <section class="section-enter relative px-[5vw] py-10 sm:py-16">
        <div class="mx-auto w-full max-w-[1400px]">
          <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-2 lg:gap-16">
            <div class="relative">
              <img :src="pageThree2" class="w-full rounded-3xl bg-white shadow-xl ring-1 ring-black/10" alt="" loading="lazy" decoding="async" />
            </div>

            <div class="relative">
              <div class="text-3xl font-extrabold tracking-wide text-sky-500 sm:text-5xl">
                <span class="text-sky-500">专业</span>
                <span class="text-[#333]">电竞服务平台</span>
              </div>
              <div class="mt-4 text-lg text-slate-600">安全放心、功能齐全、操作简单</div>
              <img
                :src="pageThree1"
                class="pointer-events-none absolute left-[-8vw] top-[3vw] mt-10 hidden w-50 select-none object-contain opacity-90 lg:block"
                alt=""
                loading="lazy"
                decoding="async"
              />
            </div>
          </div>
        </div>
      </section>

      <section class="section-enter relative px-[5vw] py-10 sm:py-16">
        <div class="mx-auto w-full max-w-[1400px]">
          <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-2 lg:gap-16">
            <div class="relative">
              <img :src="pageFour1" class="w-full rounded-3xl bg-white shadow-xl ring-1 ring-black/10" alt="" loading="lazy" decoding="async" />
              <img :src="pageFour4" class="pointer-events-none absolute -bottom-8 -right-20 w-20 select-none object-contain hidden sm:block" alt="" loading="lazy" decoding="async" />
              <img :src="pageFour2" class="pointer-events-none absolute -bottom-0 -right-20 w-20 select-none object-contain hidden sm:block" alt="" loading="lazy" decoding="async" />
            </div>

            <div class="relative pl-0 sm:pl-10">
              <div class="text-3xl font-extrabold tracking-wide text-sky-500 sm:text-5xl">游戏大厅</div>
              <div class="mt-5 space-y-3 text-base text-slate-600 sm:text-lg">
                <div>
                  <span class="font-semibold text-sky-500">照片</span>
                  <span class="text-[#333]">选择</span>
                </div>
                <div class="pl-0 sm:pl-10">
                  <span class="text-[#333]">陪玩视频验证，</span>
                  <span class="font-semibold text-sky-500">真实</span>
                  <span class="text-[#333]">可靠</span>
                </div>
                <div>
                  <span class="text-[#333]">大神超多，带你</span>
                  <span class="font-semibold text-sky-500">上分</span>
                </div>
              </div>
              <img :src="pageFour3" class="pointer-events-none absolute -bottom-8 -right-2 hidden w-24 select-none object-contain sm:block" alt="" loading="lazy" decoding="async" />
            </div>
          </div>
        </div>
      </section>
      <section class="section-enter relative px-[5vw] py-10 sm:py-16">
        <div class="mx-auto w-full max-w-[1400px]">
          <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="text-center lg:text-left">
              <div class="text-3xl font-extrabold tracking-wide sm:text-5xl">
                <span class="text-[#333]">实时</span>
                <span class="text-sky-500">动态</span>
              </div>
            </div>

            <div class="text-center lg:text-right">
              <div class="text-3xl font-extrabold tracking-wide sm:text-5xl">
                <span class="text-sky-500">关注</span>
                <span class="text-[#333]">点赞</span>
              </div>
              <div class="mt-3 text-base text-slate-500">成为Player World电竞热门红人</div>
            </div>
          </div>

          <div class="mt-10 grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-center">
            <div class="grid gap-8 lg:col-span-4">
              <div class="rounded-3xl bg-white shadow-xl ring-1 ring-black/10 transition-transform duration-300 hover:-translate-y-1 hover:shadow-2xl">
                <img :src="pageFive1" class="w-full rounded-3xl object-contain" alt="" loading="lazy" decoding="async" />
              </div>
              <div class="rounded-3xl bg-white shadow-xl ring-1 ring-black/10 transition-transform duration-300 hover:-translate-y-1 hover:shadow-2xl">
                <img :src="pageFive2" class="w-full rounded-3xl object-contain" alt="" loading="lazy" decoding="async" />
              </div>
            </div>

            <div class="lg:col-span-4">
              <div class="rounded-3xl bg-white shadow-xl ring-1 ring-black/10 transition-transform duration-300 hover:-translate-y-1 hover:shadow-2xl">
                <img :src="pageFive3" class="w-full rounded-3xl object-contain" alt="" loading="lazy" decoding="async" />
              </div>
            </div>

            <div class="lg:col-span-4">
              <div class="rounded-3xl bg-white shadow-xl ring-1 ring-black/10 transition-transform duration-300 hover:-translate-y-1 hover:shadow-2xl">
                <img :src="pageFive4" class="w-full rounded-3xl object-contain" alt="" loading="lazy" decoding="async" />
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="section-enter relative px-[5vw] py-16 sm:py-24">
        <div class="mx-auto w-full max-w-[1400px]">
          <div class="flex flex-col items-center justify-center text-center">
            <div class="flex items-center gap-6">
              <img :src="qrPlaceholder" class="h-24 w-24 select-none object-contain" alt="" loading="lazy" decoding="async" />
              <div class="text-4xl font-extrabold tracking-wide text-[#111] sm:text-6xl">Player World</div>
            </div>

            <div class="mt-10 flex flex-wrap items-center justify-center gap-3 text-slate-900/70 sm:gap-8">
              <div class="relative group" @mouseenter="hoveredPlatform = 'ios'" @mouseleave="hoveredPlatform = null">
                <button
                  class="flex items-center gap-2 rounded-full px-3 py-2 text-sm font-medium transition sm:px-4 sm:text-base"
                  type="button"
                  :class="activePlatform === 'ios' || hoveredPlatform === 'ios' ? 'bg-sky-500 text-white' : 'text-slate-900/70 hover:text-slate-900'"
                  @mouseenter="activePlatform = 'ios'"
                  @click="onPlatformActivate('ios')"
                >
                  <img class="h-5 w-5 object-contain" :src="activePlatform === 'ios' || hoveredPlatform === 'ios' ? iosIconWhite : iosIconBlack" alt="" loading="lazy" decoding="async" />
                  IOS
                </button>
                <div
                  class="pointer-events-none absolute bottom-full left-1/2 mb-4 hidden -translate-x-1/2 translate-y-1 opacity-0 transition group-hover:translate-y-0 group-hover:opacity-100 sm:block"
                >
                  <div class="w-[120px] rounded-2xl bg-white p-3 shadow-xl ring-1 ring-black/10 sm:w-[140px]">
                    <img class="h-[100px] w-[100px] object-contain sm:h-[120px] sm:w-[120px]" :src="qrIosSrc" alt="iOS qr" loading="lazy" decoding="async" />
                    <div class="mt-2 text-center text-xs text-slate-500">扫码下载 iOS</div>
                  </div>
                </div>
              </div>

              <div class="hidden h-5 w-px bg-slate-200 sm:block" />

              <div class="relative group" @mouseenter="hoveredPlatform = 'android'" @mouseleave="hoveredPlatform = null">
                <button
                  class="flex items-center gap-2 rounded-full px-3 py-2 text-sm font-medium transition sm:px-4 sm:text-base"
                  type="button"
                  :class="activePlatform === 'android' || hoveredPlatform === 'android' ? 'bg-sky-500 text-white' : 'text-slate-900/70 hover:text-slate-900'"
                  @mouseenter="activePlatform = 'android'"
                  @click="onPlatformActivate('android')"
                >
                  <img
                    class="h-5 w-5 object-contain"
                    :src="activePlatform === 'android' || hoveredPlatform === 'android' ? androidIconWhite : androidIconBlack"
                    alt=""
                    loading="lazy"
                    decoding="async"
                  />
                  Android
                </button>
                <div
                  class="pointer-events-none absolute bottom-full left-1/2 mb-4 hidden -translate-x-1/2 translate-y-1 opacity-0 transition group-hover:translate-y-0 group-hover:opacity-100 sm:block"
                >
                  <div class="w-[120px] rounded-2xl bg-white p-3 shadow-xl ring-1 ring-black/10 sm:w-[140px]">
                    <img class="h-[100px] w-[100px] object-contain sm:h-[120px] sm:w-[120px]" :src="qrAndroidSrc" alt="Android qr" loading="lazy" decoding="async" />
                    <div class="mt-2 text-center text-xs text-slate-500">扫码下载 Android</div>
                  </div>
                </div>
              </div>

              <div class="hidden h-5 w-px bg-slate-200 sm:block" />

              <div class="relative group hidden sm:block" @mouseenter="hoveredPlatform = 'windows'" @mouseleave="hoveredPlatform = null">
                <a
                  class="flex items-center gap-2 rounded-full px-3 py-2 text-sm font-medium transition sm:px-4 sm:text-base"
                  :class="activePlatform === 'windows' || hoveredPlatform === 'windows' ? 'bg-sky-500 text-white' : 'text-slate-900/70 hover:text-slate-900'"
                  :href="windowsHref"
                  :download="windowsDownloadAttr"
                  @mouseenter="activePlatform = 'windows'"
                  @click="activePlatform = 'windows'"
                >
                  <img
                    class="h-5 w-5 object-contain"
                    :src="activePlatform === 'windows' || hoveredPlatform === 'windows' ? windowsIconWhite : windowsIconBlack"
                    alt=""
                    loading="lazy"
                    decoding="async"
                  />
                  Windows
                </a>
              </div>
            </div>

            <div class="flex flex-col mx-auto items-center justify-around w-full max-w-[1400px] sm:gap-10 sm:flex-row sm:items-start">
              <div class="mt-16 space-y-2 text-sm text-slate-400 text-center" style="line-height: 20px">
                {{ contactInfo.company_name || "" }}
                <br />
                {{ contactInfo.company_address || "" }}
                <br />
                <a href="https://beian.miit.gov.cn/" target="_blank" rel="noopener noreferrer">
                  {{ contactInfo.record_number || "" }}
                </a>
              </div>
              <div class="mt-16 space-y-2 text-sm text-slate-400 text-left" style="line-height: 20px">
                联系我们
                <br />
                售后/服务邮箱：{{ contactInfo.after_sale_email || "" }}
                <br />
                招聘/考核邮箱：{{ contactInfo.recruit_email || "" }}
                <br />
                招商/合作邮箱：{{ contactInfo.cooperate_email || "" }}
              </div>
            </div>
          </div>
        </div>
      </section>
    </main>

    <Teleport to="body">
      <div
        v-if="showWeChatOpenTip"
        class="wechat-tip-root fixed inset-0 z-[100] flex flex-col items-center justify-end bg-black/65 px-6 pb-10 pt-20 sm:justify-center sm:pb-8"
        role="dialog"
        aria-modal="true"
        aria-labelledby="wechat-tip-title"
        @click.self="showWeChatOpenTip = false"
      >
        <div class="pointer-events-none absolute right-3 top-12 flex flex-col items-end gap-0 sm:right-6 sm:top-16">
          <div class="rounded-lg bg-white/95 px-2.5 py-1 text-[11px] font-semibold text-slate-800 shadow-lg ring-1 ring-black/5">···</div>
          <div class="wechat-tip-finger mt-1 text-4xl leading-none drop-shadow-md" aria-hidden="true">👆</div>
          <svg class="wechat-tip-arrow -mt-1 h-14 w-14 text-white opacity-95 drop-shadow-lg" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M8 52 C 28 38, 40 22, 52 8" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M44 6 L54 6 L54 16" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </div>

        <div class="pointer-events-auto w-full max-w-sm rounded-2xl bg-white p-5 text-center shadow-2xl ring-1 ring-black/10">
          <p id="wechat-tip-title" class="text-base font-bold text-slate-900">请在系统浏览器中打开</p>
          <p class="mt-3 text-left text-sm leading-relaxed text-slate-600">
            当前为微信内置浏览器，直接下载 Android 安装包可能受限。请点击右上角
            <span class="font-semibold text-slate-900">「···」</span>
            ，选择
            <span class="font-semibold text-sky-600">「在浏览器打开」</span>
            或
            <span class="font-semibold text-sky-600">「用默认浏览器打开」</span>
            ，再点击 Android 下载。
          </p>
          <button type="button" class="mt-5 w-full rounded-full bg-sky-500 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-600 active:scale-[0.99]" @click="showWeChatOpenTip = false">
            我知道了
          </button>
        </div>
      </div>
    </Teleport>

    <Teleport to="body">
      <div v-if="mobileMenuOpen" class="fixed inset-0 z-50 sm:hidden">
        <div class="absolute inset-0 bg-black/40" @click="mobileMenuOpen = false" />
        <div class="absolute right-0 top-0 flex h-full w-[min(88vw,320px)] flex-col bg-white shadow-2xl">
          <div class="flex items-center justify-between border-b border-black/5 px-4 py-4">
            <span class="text-base font-semibold text-slate-900">菜单</span>
            <button class="rounded-lg p-2 text-slate-500 hover:bg-slate-100" type="button" @click="mobileMenuOpen = false">×</button>
          </div>
          <nav class="flex flex-col gap-1 p-3">
            <button
              v-for="item in mobileNavItems"
              :key="item"
              class="rounded-xl px-4 py-3.5 text-left text-base text-slate-800 hover:bg-slate-50"
              type="button"
              @click="
                handleNav(item);
                mobileMenuOpen = false;
              "
            >
              {{ item }}
            </button>
          </nav>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from "vue";
import { useRouter } from "vue-router";
import { getDownloadLinks, getContactInfo } from "@/api/index";
// import videoSrc from "@/assets/home_gif.mp4";
import videoSrc from "@/assets/home_top.png";
import qrPlaceholder from "@/assets/logo.png";
import qrIosFallback from "@/assets/page-two-11.png";
import qrAndroidFallback from "@/assets/page-two-12.png";
import pageTwo1 from "@/assets/page-two-1.png";
import pageTwo2 from "@/assets/page-two-2.png";
import pageTwo3 from "@/assets/page-two-3.png";
import pageTwo4 from "@/assets/page-two-4.png";
import pageTwo5 from "@/assets/page-two-5.png";
import pageTwo6 from "@/assets/page-two-6.png";
import pageThree1 from "@/assets/page-three-1.png";
import pageThree2 from "@/assets/page-three-2.png";
import pageFour1 from "@/assets/page-four-1.png";
import pageFour2 from "@/assets/page-four-2.png";
import pageFour3 from "@/assets/page-four-3.png";
import pageFour4 from "@/assets/page-four-4.png";
import pageFive1 from "@/assets/page-five-1.png";
import pageFive2 from "@/assets/page-five-2.png";
import pageFive3 from "@/assets/page-five-3.png";
import pageFive4 from "@/assets/page-five-4.png";
import iosIconBlack from "@/assets/ios_1.png";
import iosIconWhite from "@/assets/ios_2.png";
import androidIconBlack from "@/assets/android_1.png";
import androidIconWhite from "@/assets/android_2.png";
import windowsIconBlack from "@/assets/windows_1.png";
import windowsIconWhite from "@/assets/windows_2.png";

const router = useRouter();
const mobileMenuOpen = ref(false);
const mobileNavItems = ["首页", "活动", "帮助中心", "充值中心"];

const videoRef = ref<HTMLVideoElement | null>(null);
const activePlatform = ref<"ios" | "android" | "windows">("ios");
const hoveredPlatform = ref<"ios" | "android" | "windows" | null>(null);

type DownloadLinkItem = {
  platform: "ios" | "android" | "windows";
  url: string;
  ios_qr_base64?: string;
  android_qr_base64?: string;
};

const downloadLinks = ref<Partial<Record<DownloadLinkItem["platform"], DownloadLinkItem>>>({});

const iosUrl = computed(() => downloadLinks.value.ios?.url || "");
const androidUrl = computed(() => downloadLinks.value.android?.url || "");
const windowsUrl = computed(() => downloadLinks.value.windows?.url || "");

const qrIosSrc = computed(() => downloadLinks.value.ios?.ios_qr_base64 || qrIosFallback);
const qrAndroidSrc = computed(() => downloadLinks.value.android?.android_qr_base64 || qrAndroidFallback);

const windowsHref = computed(() => windowsUrl.value || "");
const windowsDownloadAttr = computed(() => (windowsUrl.value ? undefined : ""));

const isMobile = ref(typeof window !== "undefined" && window.innerWidth < 640);

const showWeChatOpenTip = ref(false);

const isWeChatInApp = () => typeof navigator !== "undefined" && /MicroMessenger/i.test(navigator.userAgent);

const syncLayout = () => {
  const mobile = window.innerWidth < 640;
  isMobile.value = mobile;
  if (mobile && activePlatform.value === "windows") activePlatform.value = "ios";
};

const onPlatformActivate = (type: "ios" | "android") => {
  activePlatform.value = type;
  if (!isMobile.value) return;
  if (type === "android" && isWeChatInApp()) {
    showWeChatOpenTip.value = true;
    return;
  }
  const url = type === "ios" ? iosUrl.value : androidUrl.value;
  if (!url) {
    ElMessage.warning(`${type === "ios" ? "iOS" : "Android"} 下载链接未配置`);
    return;
  }
  triggerDownload(url);
};

const handleBrand = () => {
  router.push({ path: "/" });
};

const handleNav = (name: string) => {
  if (name === "首页") {
    router.push({ path: "/" });
    return;
  }
  if (name === "活动") {
    router.push({ path: "/activity" });
    return;
  }
  if (name === "软件下载") {
    void downloadWindowsInstaller();
    return;
  }
  if (name === "帮助中心") {
    router.push({ path: "/help" });
    return;
  }
  if (name === "充值中心") {
    router.push({ path: "/recharge" });
    return;
  }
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

const fetchDownloadLinks = async () => {
  const res: any = await getDownloadLinks();
  const list: DownloadLinkItem[] = res?.data?.list || [];
  const map: Partial<Record<DownloadLinkItem["platform"], DownloadLinkItem>> = {};
  for (const item of list) {
    if (!item?.platform) continue;
    map[item.platform] = item;
  }
  downloadLinks.value = map;
};

const downloadWindowsInstaller = async () => {
  try {
    if (!windowsUrl.value) await fetchDownloadLinks();
  } catch {}
  triggerDownload(windowsHref.value);
};
const contactInfo = ref<any>({});
const fetchContactInfo = async () => {
  const res: any = await getContactInfo();
  contactInfo.value = res?.data || {};
};
onMounted(() => {
  fetchDownloadLinks().catch(() => {});
  fetchContactInfo().catch(() => {});
  syncLayout();
  window.addEventListener("resize", syncLayout);

  const video = videoRef.value;
  if (!video) return;
  video.play().catch(() => {});
});

onUnmounted(() => {
  window.removeEventListener("resize", syncLayout);
});
</script>

<style scoped lang="scss">
.video::-webkit-media-controls,
.video::-webkit-media-controls-enclosure,
.video::-webkit-media-controls-panel,
.video::-webkit-media-controls-play-button,
.video::-webkit-media-controls-start-playback-button {
  display: none !important;
  -webkit-appearance: none;
}

.section-enter {
  animation: fadeUp 0.7s ease both;
}

.float-dot {
  animation: floatDot 6s ease-in-out infinite;
}

@keyframes fadeUp {
  from {
    opacity: 0;
    transform: translateY(14px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes floatDot {
  0%,
  100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(-10px);
  }
}

@media (prefers-reduced-motion: reduce) {
  .section-enter,
  .float-dot {
    animation: none;
  }

  .wechat-tip-finger,
  .wechat-tip-arrow {
    animation: none;
  }
}

@keyframes wechatTipNudge {
  0%,
  100% {
    transform: translate(0, 0) rotate(-28deg);
  }
  50% {
    transform: translate(10px, -14px) rotate(-18deg);
  }
}

.wechat-tip-finger {
  animation: wechatTipNudge 1.15s ease-in-out infinite;
}

.wechat-tip-arrow {
  animation: wechatTipNudge 1.15s ease-in-out infinite;
  animation-delay: 0.08s;
}

.wechat-tip-root {
  overscroll-behavior: contain;
}
</style>
