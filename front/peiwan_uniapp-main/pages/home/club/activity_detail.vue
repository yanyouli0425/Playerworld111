<template>
  <view class="h-full flex-col bg-fff">
    <custom-navbar title="活动详情" />
    <view class="flex-1 h-0">
      <scroll-view scroll-y class="h-full">
        <view class="p-30 flex-col gap-20">
          <text class="text-36 font-bold color-333">{{ detail.title }}</text>
          <text class="text-28 color-999" v-if="detail.start_time">{{ formatTime(detail.start_time) }}-{{ formatTime(detail.end_time) }}</text>
          <text class="text-28 color-999" v-if="detail.description">{{ detail.description }}</text>
          <image v-if="detail.cover" :src="uni.$imageURL + detail.cover" mode="widthFix" class="w-full round-12" />
          <view class="mt-20">
            <up-parse :content="detail.detail"></up-parse>
          </view>
        </view>
        <view class="h-120"></view>
      </scroll-view>
    </view>

    <view class="w-full bg-fff border-t">
      <view class="px-30 py-20">
        <custom-button
          :text="is_ended ? '已结束' : is_registered ? '已报名' : '报名参加'"
          :color="is_registered || is_ended ? '#f7f8fa' : 'linear-gradient( 0deg, #92C3FF 0%,#59A3FF 100%)'"
          :font-color="is_registered || is_ended ? '#999' : '#fff'"
          @click="handleRegisterClick"></custom-button>
      </view>
      <up-safe-bottom></up-safe-bottom>
    </view>

    <custom-modal v-model:show="showModal" title="填写报名信息" showCancelButton showConfirmButton @confirm="submitRegister" :loading="submitting" asyncClose>
      <view class="w-full flex-col gap-30 mt-20">
        <up-input v-model="form.name" placeholder="请输入姓名" border="none" :customStyle="customInputStyle"></up-input>
        <up-input v-model="form.mobile" placeholder="请输入手机号" border="none" type="number" :customStyle="customInputStyle" maxlength="11"></up-input>
      </view>
    </custom-modal>
  </view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { time_format, is_phone, is_null } from "@/utils/mixins.js";
import { toast } from "@/utils/common";
import { useLoginStore } from "@/store/login";
import { useModalStore } from "@/store/modal";

const detail = ref({});
const showModal = ref(false);
const submitting = ref(false);
const form = ref({
  name: "",
  mobile: "",
});
const activityId = ref("");

onLoad((options) => {
  if (options.id) {
    activityId.value = options.id;
    getDetail(options.id);
  }
});

const getDetail = (id) => {
  uni.$api.getClubActivityDetail({ id }).then((res) => {
    detail.value = res.data.info || {};
  });
};

const formatTime = (time) => {
  if (!time) return "";
  return time_format(time, "yyyy/mm/dd");
};
const is_registered = computed(() => detail.value.is_registered);
const is_ended = computed(() => {
  if (!detail.value.end_time) return false;
  let end = detail.value.end_time;
  // Check if it is a date string like "yyyy-mm-dd hh:mm:ss"
  if (typeof end === "string" && end.includes("-")) {
    // Replace '-' with '/' for iOS compatibility
    end = new Date(end.replace(/-/g, "/")).getTime();
  } else if (String(end).length === 10) {
    // Check if it is seconds (10 digits)
    end = end * 1000;
  }
  return end < Date.now();
});

const handleRegisterClick = () => {
  const loginStore = useLoginStore();
  if (!loginStore.isLogin) {
    const modalStore = useModalStore();
    // 检查是否已经显示了授权弹窗
    if (!modalStore.status) modalStore.isOpen();
    return;
  }
  if (is_ended.value) {
    toast("活动已结束");
    return;
  }
  if (is_registered.value) {
    toast("您已报名该活动");
    return;
  }
  showModal.value = true;
};
const submitRegister = () => {
  if (is_null(form.value.name)) {
    toast("请输入姓名");
    submitting.value = false; // reset loading if validation fails
    return;
  }
  if (!is_phone(form.value.mobile)) {
    toast("请输入正确的手机号");
    submitting.value = false;
    return;
  }

  submitting.value = true;
  uni.$api
    .registerActivity({
      activity_id: activityId.value,
      name: form.value.name,
      mobile: form.value.mobile,
    })
    .then(() => {
      toast("报名成功");
      showModal.value = false;
      // Refresh detail to update status
      getDetail(activityId.value);
    })
    .finally(() => {
      submitting.value = false;
    });
};
</script>
