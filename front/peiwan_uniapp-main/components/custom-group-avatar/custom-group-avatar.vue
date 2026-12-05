<template>
  <view class="custom-group-avatar" :style="wrapStyle" v-if="!canvasOnly">
    <view v-if="displayMembers.length === 1" class="custom-group-avatar__single">
      <image class="custom-group-avatar__img" :src="displayMembers[0].avatarUrl" mode="aspectFill" />
    </view>
    <view v-else-if="displayMembers.length === 2" class="custom-group-avatar__row">
      <image v-for="(item, index) in displayMembers" :key="index" class="custom-group-avatar__half" :src="item.avatarUrl" mode="aspectFill" />
    </view>
    <view v-else-if="displayMembers.length === 3" class="custom-group-avatar__three">
      <image class="custom-group-avatar__three-left" :src="displayMembers[0].avatarUrl" mode="aspectFill" />
      <view class="custom-group-avatar__three-right">
        <image class="custom-group-avatar__three-cell" :src="displayMembers[1].avatarUrl" mode="aspectFill" />
        <image class="custom-group-avatar__three-cell" :src="displayMembers[2].avatarUrl" mode="aspectFill" />
      </view>
    </view>
    <view v-else class="custom-group-avatar__four">
      <image v-for="(item, index) in displayMembers" :key="index" class="custom-group-avatar__quarter" :src="item.avatarUrl" mode="aspectFill" />
    </view>
  </view>
  <canvas :canvas-id="canvasId" :id="canvasId" class="custom-group-avatar__canvas" :style="{ width: pixelSize + 'px', height: pixelSize + 'px' }" />
</template>

<script setup>
import { computed, getCurrentInstance } from "vue";
import { props as componentProps } from "./props.js";
import { addUnit } from "@/utils/mixins.js";
import { normalizeMemberAvatarUrl, getDisplayMembers } from "@/utils/groupAvatarComposite.js";
import { uploadFilePromise } from "@/utils/upload";
import { filesKey } from "@/config";

const props = defineProps(componentProps);
const instance = getCurrentInstance();
const canvasId = `group-avatar-canvas-${instance?.uid ?? Date.now()}`;

const pixelSize = 200;

const displayMembers = computed(() => {
  return getDisplayMembers(props.members).map((m) => ({
    ...m,
    avatarUrl: normalizeMemberAvatarUrl(m.avatar),
  }));
});

const wrapStyle = computed(() => ({
  width: addUnit(props.size),
  height: addUnit(props.size),
}));

const drawImage = (ctx, src, x, y, w, h) => {
  return new Promise((resolve) => {
    uni.getImageInfo({
      src,
      success: (info) => {
        try {
          ctx.drawImage(info.path, x, y, w, h);
        } catch (e) {
          console.warn("[group-avatar] drawImage fail", src, e);
        }
        resolve();
      },
      fail: () => resolve(),
    });
  });
};

const getCellRects = (count, size) => {
  const half = size / 2;
  if (count <= 1) return [{ x: 0, y: 0, w: size, h: size }];
  if (count === 2) {
    return [
      { x: 0, y: 0, w: half, h: size },
      { x: half, y: 0, w: half, h: size },
    ];
  }
  if (count === 3) {
    return [
      { x: 0, y: 0, w: half, h: size },
      { x: half, y: 0, w: half, h: half },
      { x: half, y: half, w: half, h: half },
    ];
  }
  return [
    { x: 0, y: 0, w: half, h: half },
    { x: half, y: 0, w: half, h: half },
    { x: 0, y: half, w: half, h: half },
    { x: half, y: half, w: half, h: half },
  ];
};

const runCompose = (members) => {
  const list = getDisplayMembers(members);
  const urls = list.map((m) => normalizeMemberAvatarUrl(m.avatar));
  const size = pixelSize;
  const ctx = uni.createCanvasContext(canvasId, instance?.proxy);

  return new Promise(async (resolve) => {
    ctx.setFillStyle("#f0f0f0");
    ctx.fillRect(0, 0, size, size);
    const rects = getCellRects(urls.length, size);
    for (let i = 0; i < urls.length; i++) {
      await drawImage(ctx, urls[i], rects[i].x, rects[i].y, rects[i].w, rects[i].h);
    }
    ctx.draw(false, () => {
      setTimeout(() => {
        uni.canvasToTempFilePath(
          {
            canvasId,
            width: size,
            height: size,
            destWidth: size,
            destHeight: size,
            fileType: "png",
            quality: 1,
            success: async (res) => {
              try {
                const uploaded = await uploadFilePromise(res.tempFilePath);
                resolve(uploaded?.[filesKey.url] || uploaded?.url || "");
              } catch (e) {
                resolve("");
              }
            },
            fail: () => resolve(""),
          },
          instance?.proxy,
        );
      }, 300);
    });
  });
};

const composeAndUpload = () => runCompose(props.members);

const composeMembersAndUpload = (members) => runCompose(members);

defineExpose({
  composeAndUpload,
  composeMembersAndUpload,
});
</script>

<style lang="scss" scoped>
.custom-group-avatar {
  border-radius: 12rpx;
  overflow: hidden;
  background: #f0f0f0;
  flex-shrink: 0;
}

.custom-group-avatar__single,
.custom-group-avatar__row,
.custom-group-avatar__three,
.custom-group-avatar__four {
  width: 100%;
  height: 100%;
}

.custom-group-avatar__img {
  width: 100%;
  height: 100%;
}

.custom-group-avatar__row {
  display: flex;
  flex-direction: row;
}

.custom-group-avatar__half {
  width: 50%;
  height: 100%;
}

.custom-group-avatar__three {
  display: flex;
  flex-direction: row;
}

.custom-group-avatar__three-left {
  width: 50%;
  height: 100%;
}

.custom-group-avatar__three-right {
  width: 50%;
  height: 100%;
  display: flex;
  flex-direction: column;
}

.custom-group-avatar__three-cell {
  width: 100%;
  height: 50%;
}

.custom-group-avatar__four {
  display: flex;
  flex-wrap: wrap;
}

.custom-group-avatar__quarter {
  width: 50%;
  height: 50%;
}

.custom-group-avatar__canvas {
  position: fixed;
  left: -9999px;
  top: -9999px;
  opacity: 0;
  pointer-events: none;
}
</style>
