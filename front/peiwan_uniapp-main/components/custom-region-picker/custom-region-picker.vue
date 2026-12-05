<template>
  <up-popup :show="show" mode="bottom" :round="10" :closeable="true" @close="onClose" :safeAreaInsetBottom="true">
    <view class="w-full bg-fff">
      <view class="p-30 text-center text-32 font-bold border-bottom">{{ title }}</view>

      <!-- Tabs -->
      <view class="mt-20">
        <up-tabs :list="tabsList" :current="currentTab" @change="onTabChange" lineColor="#3c9cff" :activeStyle="{ color: '#3c9cff' }"></up-tabs>
      </view>

      <!-- Content -->
      <view class="area-box" :style="{ height: '800rpx' }">
        <swiper :current="currentTab" class="h-full" @change="onSwiperChange">
          <swiper-item v-for="(levelData, levelIndex) in levelList" :key="levelIndex">
            <scroll-view scroll-y class="h-full">
              <view class="p-20">
                <view v-for="(item, index) in levelData" :key="index" class="flex items-center justify-between p-20 border-bottom-f5" @click="onSelect(levelIndex, item)">
                  <text class="text-28" :class="isSelected(levelIndex, item) ? 'color-primary font-bold' : 'color-333'">{{ item.label }}</text>
                  <up-icon v-if="isSelected(levelIndex, item)" name="checkbox-mark" color="#3c9cff" size="32rpx"></up-icon>
                </view>
              </view>
            </scroll-view>
          </swiper-item>
        </swiper>
      </view>
    </view>
  </up-popup>
</template>

<script setup>
import { ref, computed, watch, onMounted } from "vue";
import { props as componentProps } from "./props.js";

const props = defineProps(componentProps);
const emit = defineEmits(["update:show", "confirm", "close"]);

const currentTab = ref(0);
const levelList = ref([[]]); // [Provinces, Cities, Districts]
const selectedItems = ref([]); // [ProvObj, CityObj, DistObj]

const tabsList = computed(() => {
  const list = [];
  // Existing selections
  selectedItems.value.forEach((item) => {
    list.push({ name: item.label });
  });
  // Placeholder for next selection if not finished
  if (selectedItems.value.length < 3) {
    list.push({ name: "请选择" });
  }
  return list;
});

const isSelected = (level, item) => {
  return selectedItems.value[level] && selectedItems.value[level].value === item.value;
};

const getArea = async (params = {}) => {
  const res = await uni.$api.getArea(params);
  if (res.code === 1) {
    return res.data.map((item) => ({ label: item.label, value: item.value }));
  }
  return [];
};

const init = async () => {
  // Load provinces
  const provinces = await getArea();
  levelList.value = [provinces];

  // Handle default value
  if (props.defaultRegion && props.defaultRegion.length > 0) {
    await restoreSelection();
  }
};

const restoreSelection = async () => {
  // TODO: Implement restore if needed.
  // For now, start fresh or support defaultRegion later if requested.
  // Given the complexity of async restore, we'll skip for now unless crucial.
};

const onSelect = async (level, item) => {
  // Update selection
  selectedItems.value = selectedItems.value.slice(0, level);
  selectedItems.value[level] = item;

  // Clear subsequent levels data
  levelList.value = levelList.value.slice(0, level + 1);

  // Logic for next level
  let nextParams = {};
  if (level === 0) {
    // Province selected, fetch City
    nextParams = { province: item.value };
  } else if (level === 1) {
    // City selected, fetch District
    nextParams = { province: selectedItems.value[0].value, city: item.value };
  } else {
    // District selected (Level 2) -> Finish
    emitConfirm();
    return;
  }

  uni.showLoading({ title: "加载中" });
  const nextList = await getArea(nextParams);
  uni.hideLoading();

  if (nextList.length > 0) {
    levelList.value[level + 1] = nextList;
    // Switch to next tab
    setTimeout(() => {
      currentTab.value = level + 1;
    }, 100);
  } else {
    // No children (e.g. special districts), consider finished?
    // Or just stay. Assuming structure is always Prov->City->Dist
    emitConfirm();
  }
};

const onTabChange = (item) => {
  currentTab.value = item.index;
};

const onSwiperChange = (e) => {
  currentTab.value = e.detail.current;
};

const emitConfirm = () => {
  emit("confirm", selectedItems.value);
  emit("update:show", false);
};

const onClose = () => {
  emit("update:show", false);
  emit("close");
};

watch(
  () => props.show,
  (val) => {
    if (val && levelList.value[0].length === 0) {
      init();
    }
  },
);

// Initial load if show is true
onMounted(() => {
  if (props.show) init();
});
</script>

<style lang="scss" scoped>
.area-box {
  width: 100%;
}
.border-bottom-f5 {
  border-bottom: 1px solid #f5f5f5;
}
.color-primary {
  color: #3c9cff;
}
</style>
