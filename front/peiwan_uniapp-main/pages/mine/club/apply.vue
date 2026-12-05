<template>
  <view class="h-full bg-page flex-col">
    <custom-navbar title="加入俱乐部" bg-color="#ffffff"></custom-navbar>

    <view class="p-30 flex-1 h-0">
      <view v-if="pageLoading" class="bg-fff round-20 p-30">
        <text class="text-28 color-666">加载中...</text>
      </view>

      <template v-else>
        <view v-if="clubStatus.status === 'pending'" class="bg-fff round-20 p-30">
          <view class="flex items-center gap-20 mb-30">
            <image v-if="clubStatus.data?.logo" :src="clubLogoUrl(clubStatus.data.logo)" class="size-80 round-20"></image>
            <view class="flex-1 w-0">
              <view class="text-32 font-bold color-333 up-line-1">{{ clubStatus.data?.club_name || "俱乐部" }}</view>
              <view class="text-26 color-999 mt-10">申请时间：{{ clubStatus.data?.apply_time || "-" }}</view>
            </view>
          </view>
          <view class="bg-page round-20 p-20">
            <text class="text-28 color-333">当前状态：待审核</text>
          </view>
          <view class="mt-40">
            <custom-button text="刷新状态" :loading="submitting" @click="refreshStatus"></custom-button>
          </view>
        </view>

        <view v-else-if="clubStatus.status === 'rejected' && !forceForm" class="bg-fff round-20 p-30">
          <view class="flex items-center gap-20 mb-30">
            <image v-if="clubStatus.data?.logo" :src="clubLogoUrl(clubStatus.data.logo)" class="size-80 round-20"></image>
            <view class="flex-1 w-0">
              <view class="text-32 font-bold color-333 up-line-1">{{ clubStatus.data?.club_name || "俱乐部" }}</view>
              <view class="text-26 color-999 mt-10">驳回原因：{{ clubStatus.data?.audit_remark || "-" }}</view>
            </view>
          </view>
          <view class="flex gap-20 mt-40">
            <view class="flex-1">
              <custom-button text="查看原因" color="#f7f8fa" font-color="#333" @click="goRejectedDetail"></custom-button>
            </view>
            <view class="flex-1">
              <custom-button text="重新提交" @click="forceForm = true"></custom-button>
            </view>
          </view>
        </view>

        <view v-else class="bg-fff round-20 p-30">
          <view class="text-32 font-bold color-333 mb-30">申请加入俱乐部</view>

          <view class="mb-30">
            <view class="text-28 color-333 mb-16">选择俱乐部</view>
            <view class="bg-page round-20 px-24 py-22 flex items-center justify-between" @click="openClubPicker">
              <text class="text-28" :class="selectedClubName ? 'color-333' : 'color-999'">
                {{ selectedClubName || "请选择俱乐部" }}
              </text>
              <up-icon name="arrow-right" size="32rpx" color="#999"></up-icon>
            </view>
          </view>

          <view class="mb-10">
            <view class="text-28 color-333 mb-16">申请备注</view>
            <view class="bg-page round-20">
              <up-textarea v-model="form.apply_remark" placeholder="请输入申请备注" maxlength="200" count border="none" height="240rpx" autoHeight :customStyle="textareaStyle"></up-textarea>
            </view>
          </view>

          <view class="mt-40">
            <custom-button text="提交申请" :loading="submitting" @click="submit"></custom-button>
          </view>
        </view>
      </template>
    </view>
  </view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onLoad, onShow, onUnload } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";

const pageLoading = ref(true);
const submitting = ref(false);

const clubStatus = ref({ status: "none", data: null });
const forceForm = ref(false);

const selectedClub = ref(null);

const form = ref({
  merchant_id: "",
  apply_remark: "",
});

const textareaStyle = {
  backgroundColor: "transparent",
  borderRadius: "16rpx",
  padding: "24rpx",
};

const selectedClubName = computed(() => {
  if (selectedClub.value?.club_name) return selectedClub.value.club_name;
  if (clubStatus.value?.data?.club_name && String(clubStatus.value.data.id) === String(form.value.merchant_id)) return clubStatus.value.data.club_name;
  return "";
});

const clubLogoUrl = (logo) => {
  if (!logo) return "";
  if (String(logo).startsWith("http")) return logo;
  return `${uni.$imageURL}${logo}`;
};

const fetchStatus = async () => {
  pageLoading.value = true;
  try {
    const res = await uni.$api.getMyClubStatus();
    clubStatus.value = res?.data || { status: "none", data: null };

    const { status, data } = clubStatus.value;
    if (status === "club" && data?.id) {
      uni.redirectTo({
        url: "/pages/home/club/detail",
        params: { id: data.id },
      });
      return;
    }

    if ((status === "pending" || status === "rejected") && data?.id && !form.value.merchant_id) {
      form.value.merchant_id = data.id;
    }
  } catch (e) {
    clubStatus.value = { status: "none", data: null };
  } finally {
    pageLoading.value = false;
  }
};

const openClubPicker = () => {
  uni.navigateTo({
    url: "/pages/home/club/list",
    params: {
      mode: "select",
      selected_id: form.value.merchant_id || "",
    },
  });
};

const submit = async () => {
  if (!form.value.merchant_id) return toast("请选择俱乐部");
  if (!form.value.apply_remark) return toast("请输入申请备注");
  if (submitting.value) return;

  submitting.value = true;
  try {
    const res = await uni.$api.applyAccompanyClub({
      merchant_id: form.value.merchant_id,
      apply_remark: form.value.apply_remark,
    });
    toast(res?.msg || "提交成功");
    forceForm.value = false;
    await fetchStatus();
  } catch (e) {
  } finally {
    submitting.value = false;
  }
};

const refreshStatus = async () => {
  if (submitting.value) return;
  submitting.value = true;
  try {
    await fetchStatus();
  } finally {
    submitting.value = false;
  }
};

const goRejectedDetail = () => {
  const data = clubStatus.value?.data || {};
  uni.navigateTo({
    url: "/pages/mine/club/apply-rejected",
    params: {
      merchant_id: data.id || "",
      club_name: data.club_name || "",
      logo: data.logo || "",
      audit_remark: data.audit_remark || "",
    },
  });
};

onLoad((options) => {
  if (options?.merchant_id) {
    form.value.merchant_id = decodeURIComponent(options.merchant_id);
  }
  if (options?.force) {
    forceForm.value = decodeURIComponent(options.force) === "1";
  }
});

const onClubSelected = (club) => {
  if (!club?.id) return;
  selectedClub.value = club;
  form.value.merchant_id = club.id;
};

onLoad(() => {
  uni.$on("clubSelected", onClubSelected);
});

onUnload(() => {
  uni.$off("clubSelected", onClubSelected);
});

onShow(() => {
  fetchStatus();
});
</script>

<style lang="scss" scoped></style>
