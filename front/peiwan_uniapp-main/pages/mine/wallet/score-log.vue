<template>
  <view class="h-full bg-fff">
    <z-paging ref="paging" v-model="dataList" @query="queryList" :fixed="false">
      <template #top>
        <custom-navbar title="积分列表" bg-color="#fff" right-icon="filter_block" @rightClick="showFilter"></custom-navbar>
      </template>
      <view class="py-20">
        <view v-for="(item, index) in dataList" :key="index" class="bg-fff p-30 flex-col border-b">
          <view class="flex justify-between items-center gap-20 mb-20">
            <view class="text-30 color-333 mb-10">{{ item.memo || "积分变动" }}</view>
            <view class="text-32 font-bold" :class="item.score > 0 ? 'color-red' : 'color-333'">{{ item.score > 0 ? "+" : "" }}{{ item.score }}</view>
          </view>
          <view class="flex justify-between items-center gap-20">
            <view class="text-24 color-999">{{ time_format(item.create_time) }}</view>
            <view class="text-24 color-999">积分：{{ item.after }}</view>
          </view>
        </view>
      </view>
      <up-safe-bottom />
    </z-paging>

    <!-- 右侧筛选抽屉 -->
    <up-popup :show="showDrawer" mode="right" @close="closeDrawer" :safeAreaInsetBottom="true">
      <view class="flex-col h-full bg-fff" style="width: 600rpx">
        <view class="flex-1 overflow-y-auto">
          <view class="p-30">
			  <up-status-bar></up-status-bar>
            <view class="text-32 font-bold color-333 mb-30">快捷筛选</view>
            <view class="grid grid-cols-3 gap-20">
              <view class="px-30 py-16 round-20 bg-page text-center text-28 color-666" :class="{ 'bg-primary-light color-primary': quickFilter === 1 }" @click="setQuickFilter(1)">近1月</view>
              <view class="px-30 py-16 round-20 bg-page text-center text-28 color-666" :class="{ 'bg-primary-light color-primary': quickFilter === 3 }" @click="setQuickFilter(3)">近3月</view>
              <view class="px-30 py-16 round-20 bg-page text-center text-28 color-666" :class="{ 'bg-primary-light color-primary': quickFilter === 6 }" @click="setQuickFilter(6)">近半年</view>
            </view>
          </view>

          <view class="p-30">
            <view class="text-32 font-bold color-333 mb-30">自定义时间</view>
            <view class="flex items-center justify-between mb-20">
              <view class="flex-1 bg-page round-20 p-20 flex items-center justify-center" @click="openPicker('start')">
                <text class="text-28 color-333 flex-1 text-center">{{ tempStart || "开始日期" }}</text>
                <up-icon name="calendar" size="40rpx" />
              </view>
              <view class="mx-20 color-999">-</view>
              <view class="flex-1 bg-page round-20 p-20 flex items-center justify-center" @click="openPicker('end')">
                <text class="text-28 color-333 flex-1 text-center">{{ tempEnd || "结束日期" }}</text>
                <up-icon name="calendar" size="40rpx" />
              </view>
            </view>
          </view>
        </view>

        <!-- 底部按钮 -->
        <view class="p-30 flex gap-20 border-t">
          <custom-button text="重置" color="#f7f8fa" font-color="#333" @click="handleReset"></custom-button>
          <custom-button text="确定" @click="handleConfirm"></custom-button>
        </view>
      </view>
    </up-popup>

    <up-datetime-picker :show="showPicker" v-model="pickerValue" mode="date" @confirm="onPickerConfirm" @cancel="showPicker = false"></up-datetime-picker>
  </view>
</template>

<script setup>
import { ref } from "vue";
import { time_format } from "@/utils/mixins";
import { toast } from "@/utils/common";

const paging = ref(null);
const dataList = ref([]);

// 筛选状态
const showDrawer = ref(false);
const showPicker = ref(false);
const pickerType = ref(""); // 'start' | 'end'
const pickerValue = ref(Number(new Date()));

// 临时筛选条件（抽屉内操作）
const tempStart = ref("");
const tempEnd = ref("");
const quickFilter = ref(0); // 1, 3, 6

// 实际生效的筛选条件
const filterParams = ref({
  start_time: "",
  end_time: "",
});

const showFilter = () => {
  // 打开抽屉时，将当前生效的条件回显到临时变量
  // 这里简化处理，每次打开都显示当前的筛选状态，或者保持上次的状态
  // 保持 tempStart/tempEnd 不变即可
  showDrawer.value = true;
};

const closeDrawer = () => {
  showDrawer.value = false;
};

const openPicker = (type) => {
  pickerType.value = type;
  const dateStr = type === "start" ? tempStart.value : tempEnd.value;
  if (dateStr) {
    pickerValue.value = Number(new Date(dateStr.replace(/-/g, "/")));
  } else {
    pickerValue.value = Number(new Date());
  }
  showPicker.value = true;
};

const onPickerConfirm = (e) => {
  const date = time_format(e.value, "yyyy-mm-dd");
  if (pickerType.value === "start") {
    tempStart.value = date;
  } else {
    tempEnd.value = date;
  }
  quickFilter.value = 0; // 手动选择后清除快捷状态
  showPicker.value = false;
};

const setQuickFilter = (months) => {
  quickFilter.value = months;
  const end = new Date();
  const start = new Date();
  start.setMonth(start.getMonth() - (months - 1)); // 近1月是当前月，近3月是当前月+前2个月
  start.setDate(1); // 设置为该月1号

  tempEnd.value = time_format(end.getTime(), "yyyy-mm-dd");
  tempStart.value = time_format(start.getTime(), "yyyy-mm-dd");
};

const handleReset = () => {
  tempStart.value = "";
  tempEnd.value = "";
  quickFilter.value = 0;
};

const handleConfirm = () => {
  // 简单的校验
  if (tempStart.value && tempEnd.value && tempStart.value > tempEnd.value) {
    return toast("开始时间不能晚于结束时间");
  }

  // 构造查询参数
  let start = "";
  let end = "";

  if (tempStart.value) {
    start = `${tempStart.value} 00:00:00`;
  }
  if (tempEnd.value) {
    end = `${tempEnd.value} 23:59:59`;
  }

  filterParams.value = {
    start_time: start,
    end_time: end,
  };

  showDrawer.value = false;
  paging.value.reload();
};

const queryList = (pageNo, pageSize) => {
  const params = {
    page: pageNo,
    limit: pageSize,
    ...filterParams.value,
  };

  uni.$api
    .getScoreLogList(params)
    .then((res) => {
      // 兼容不同的返回结构
      const list = res.data.list || [];
      paging.value.complete(list);
    })
    .catch(() => {
      paging.value.complete(false);
    });
};
</script>

<style lang="scss" scoped>
.bg-primary-light {
  background-color: rgba(60, 156, 255, 0.1);
}
.color-primary {
  color: $u-primary;
}
.shadow-sm {
  box-shadow: 0 2rpx 10rpx rgba(0, 0, 0, 0.05);
}
.border {
  border: 1rpx solid #f5f5f5;
}
</style>
