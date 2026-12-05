<template>
  <view class="bg-page h-full flex-col">
    <custom-navbar title="地址管理" bgColor="#fff"></custom-navbar>

    <scroll-view scroll-y class="flex-1">
      <view class="p-30">
        <view v-for="(item, index) in list" :key="item.id" class="bg-fff round-30 p-30 mb-20 flex-col gap-20">
          <!-- Info -->
          <view class="flex items-center">
            <text class="text-32 color-333 font-bold mr-20">{{ item.receiver_name }}</text>
            <text class="text-32 color-333 font-bold">{{ item.receiver_mobile }}</text>
          </view>
          <view class="text-28 color-666">{{ item.city_text ? item.city_text.replace(/,/g, "") : "" }}</view>
          <view class="text-28 color-666">{{ item.address }}</view>

          <!-- Actions -->
          <view class="flex items-center justify-between border-t pt-20">
            <!-- Default Checkbox -->
            <up-checkbox
              :customStyle="{ marginBottom: '0px' }"
              label="默认地址"
              name="default"
              usedAlone
              shape="circle"
              :checked="item.is_default === 1"
              activeColor="#3c9cff"
              @change="handleSetDefault(item)"></up-checkbox>

            <!-- Edit/Delete -->
            <view class="flex items-center">
              <view class="flex items-center mr-30" @click="handleEdit(item)">
                <image :src="`${uni.$imageURL}/app-static/mine/edit.png`" mode="widthFix" class="size-36" />
                <text class="text-26 color-333">编辑</text>
              </view>
              <view class="flex items-center" @click="handleDelete(item)">
                <image :src="`${uni.$imageURL}/app-static/mine/delete.png`" mode="widthFix" class="size-36" />
                <text class="text-26 color-333">删除</text>
              </view>
            </view>
          </view>
        </view>
      </view>

      <!-- Empty State -->
      <view v-if="list.length === 0" class="flex-col items-center justify-center" style="padding-top: 200rpx">
        <up-empty mode="address"></up-empty>
      </view>
    </scroll-view>

    <!-- Bottom Button -->
    <view class="bg-fff" style="border-radius: 40rpx 40rpx 0 0; box-shadow: 0rpx 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)">
      <view class="px-76 py-40">
        <custom-button text="+ 添加地址" @click="handleAdd"></custom-button>
      </view>
      <up-safe-bottom />
    </view>

    <!-- Delete Modal -->
    <custom-modal v-model:show="showDeleteModal" content="确定要删除该地址吗？" @confirm="confirmDelete" />
  </view>
</template>

<script setup>
import { ref } from "vue";
import { onShow } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";

const list = ref([]);
const showDeleteModal = ref(false);
const deleteId = ref(null);

onShow(() => {
  getList();
});

const getList = async () => {
  try {
    const res = await uni.$api.getUserAddressList();
    list.value = res.data.list || [];
  } catch (e) {
    console.error(e);
  }
};

const handleSetDefault = async (item) => {
  if (item.is_default === 1) return;
  try {
    const res = await uni.$api.setDefaultAddress({ id: item.id });
    if (res.code === 1) {
      toast("设置成功");
      getList();
    } else {
      toast(res.msg);
    }
  } catch (e) {
    toast("操作失败");
  }
};

const handleAdd = () => {
  uni.navigateTo({ url: "/pages/mine/address/edit" });
};

const handleEdit = (item) => {
  uni.navigateTo({
    url: `/pages/mine/address/edit`,
    params: {
      item,
    },
  });
};

const handleDelete = (item) => {
  deleteId.value = item.id;
  showDeleteModal.value = true;
};

const confirmDelete = async () => {
  try {
    const res = await uni.$api.deleteAddress({ id: deleteId.value });
    if (res.code === 1) {
      toast("删除成功");
      getList();
      showDeleteModal.value = false;
    } else {
      toast(res.msg);
    }
  } catch (e) {
    toast("操作失败");
  }
};
</script>

<style lang="scss" scoped>
.min-h-screen {
  min-height: 100vh;
}
.pb-200 {
  padding-bottom: 200rpx;
}
.border-bottom-eee {
  border-bottom: 1px solid #eee;
}
.border-ccc {
  border-color: #ccc;
}
.bg-primary {
  background-color: #3c9cff;
}
.border-primary {
  border-color: #3c9cff;
}
.color-primary {
  color: #3c9cff;
}
.shadow-top {
  box-shadow: 0 -2rpx 10rpx rgba(0, 0, 0, 0.05);
}
</style>
