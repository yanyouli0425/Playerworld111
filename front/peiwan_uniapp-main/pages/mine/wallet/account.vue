<template>
  <view class="h-full bg-page flex-col">
    <custom-navbar title="提现账户">
      <template #right>
        <custom-button text="添加账户" height="60" size="24" @click="accountTypeShow = true"></custom-button>
      </template>
    </custom-navbar>

    <z-paging ref="paging" v-model="dataList" @query="queryList" :fixed="false" class="flex-1 h-0">
      <view class="p-30">
        <view v-for="(item, index) in dataList" :key="index" class="bg-fff round-20 p-30 mb-20 flex justify-between items-center">
          <view class="flex items-center gap-20">
            <view v-if="isWechat(item.type)" class="size-80 flex items-center justify-center">
              <image :src="`${uni.$imageURL}/app-static/common/wechat.png`" mode="widthFix" class="size-80" />
            </view>
            <view v-else-if="isAlipay(item.type)" class="size-80 flex items-center justify-center">
              <image :src="`${uni.$imageURL}/app-static/common/alipay.png`" mode="widthFix" class="size-80" />
            </view>
            <view v-else-if="isBank(item.type)" class="size-80 flex items-center justify-center">
              <image :src="`${uni.$imageURL}/app-static/common/icon_wallet.png`" mode="widthFix" class="size-80" />
            </view>
            <view>
              <view class="text-30 color-333 font-bold mb-10 flex items-center">
                {{ getTypeName(item.type) }}
                <text v-if="item.real_name" class="text-28 color-666 font-normal ml-10">({{ maskRealName(item.real_name) }})</text>
              </view>
              <view class="text-28 color-999">
                <text v-if="isBank(item.type)">{{ item.bank_name ? `${item.bank_name} ` : "" }}</text>
                {{ maskAccountInfo(item.bank_account || item.account || item.mobile) }}
              </view>
            </view>
          </view>
          <view class="flex items-center gap-20">
            <view class="text-28 color-blue" @click="onAddAccount(item.type, item)">编辑</view>
            <view class="text-28 color-blue" @click="handleUnbind(item)">解绑</view>
          </view>
        </view>
      </view>
    </z-paging>
    <view>
      <custom-modal v-model:show="showDeleteModal" title="提示" content="确定要解绑该账户吗？" @confirm="confirmDelete"></custom-modal>
      <up-popup v-model:show="accountTypeShow" round="40rpx" mode="bottom">
        <view class="flex-row justify-center items-center p-30" style="border-radius: 40rpx 40rpx 0 0">
          <view class="flex-1 pl-40 grid place-items-center">
            <text class="text-32 font-bold color-333">添加提现账户</text>
          </view>
          <view @click="accountTypeShow = false">
            <up-icon name="close" size="40rpx" color="#999"></up-icon>
          </view>
        </view>
        <view class="pb-30">
          <up-cell-group :border="false">
            <up-cell title="微信" :border="false" isLink @click="onAddAccount('wechat')">
              <template #icon>
                <image :src="`${uni.$imageURL}/app-static/common/wechat.png`" mode="widthFix" class="size-60 mr-20" />
              </template>
              <template #right-icon>
                <up-icon name="arrow-right" size="32rpx" color="#999"></up-icon>
              </template>
            </up-cell>
            <up-cell title="支付宝" :border="false" isLink @click="onAddAccount('alipay')">
              <template #icon>
                <image :src="`${uni.$imageURL}/app-static/common/alipay.png`" mode="widthFix" class="size-60 mr-20" />
              </template>
              <template #right-icon>
                <up-icon name="arrow-right" size="32rpx" color="#999"></up-icon>
              </template>
            </up-cell>
            <up-cell title="银行卡" :border="false" isLink @click="onAddAccount('bank')">
              <template #icon>
                <image :src="`${uni.$imageURL}/app-static/common/icon_wallet.png`" mode="widthFix" class="size-60 mr-20" />
              </template>
              <template #right-icon>
                <up-icon name="arrow-right" size="32rpx" color="#999"></up-icon>
              </template>
            </up-cell>
          </up-cell-group>
        </view>
        <view class="px-100 pb-40">
          <custom-button text="取消" color="#f7f8fa" font-color="#333" @click="accountTypeShow = false"></custom-button>
        </view>
      </up-popup>
    </view>
  </view>
</template>

<script setup>
import { ref, nextTick } from "vue";
import { onShow } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";

const paging = ref(null);
const dataList = ref([]);
const accountTypeShow = ref(false);
const showDeleteModal = ref(false);
const currentDeleteItem = ref(null);

onShow(() => {
  nextTick(() => {
    paging.value.reload();
  });
});
const queryList = () => {
  uni.$api
    .getPaymentAccountList()
    .then((res) => {
      // 兼容返回结构
      const list = Array.isArray(res.data) ? res.data : res.data.list || [];
      paging.value.complete(list);
    })
    .catch(() => {
      paging.value.complete(false);
    });
};

// 简单的类型判断，根据后端返回调整
const isWechat = (type) => ["wechat", "wx", 1, "1"].includes(type);
const isAlipay = (type) => ["alipay", "ali", 2, "2"].includes(type);
const isBank = (type) => ["bank", 3, "3"].includes(type);

const getTypeName = (type) => {
  if (isWechat(type)) return "微信";
  if (isAlipay(type)) return "支付宝";
  if (isBank(type)) return "银行卡";
  return "账户";
};

// 姓名脱敏
const maskRealName = (name) => {
  if (!name) return "";
  if (name.length === 2) {
    return name.substring(0, 1) + "*"; // 张三 -> 张*
  } else if (name.length > 2) {
    return name.substring(0, 1) + "*".repeat(name.length - 2) + name.substring(name.length - 1); // 张小三 -> 张*三
  }
  return name;
};

// 账号脱敏
const maskAccountInfo = (account) => {
  if (!account) return "";
  if (account.includes("@")) {
    const atIndex = account.indexOf("@");
    if (atIndex <= 3) return "****" + account.substring(atIndex);
    return account.substring(0, 3) + "****" + account.substring(atIndex);
  }
  if (/^\d{12,30}$/.test(account)) {
    return account.substring(0, 4) + "****" + account.substring(account.length - 4);
  }
  if (account.length >= 11) {
    return account.substring(0, 3) + "****" + account.substring(account.length - 4);
  }
  if (account.length > 4) {
    return account.substring(0, 2) + "****" + account.substring(account.length - 2);
  }
  return account;
};

const onAddAccount = (type, item) => {
  accountTypeShow.value = false;
  uni.navigateTo({
    url: `/pages/mine/wallet/add-account`,
    params: {
      type,
      item,
    },
  });
};

const handleUnbind = (item) => {
  currentDeleteItem.value = item;
  showDeleteModal.value = true;
};

const confirmDelete = () => {
  if (!currentDeleteItem.value) return;

  uni.$api
    .unbindPaymentAccount({ account_id: currentDeleteItem.value.id })
    .then(() => {
      toast("解绑成功");
      showDeleteModal.value = false;
      paging.value.reload();
    })
    .catch(() => {
      // 失败时不关闭弹窗或根据需求处理
    });
};
</script>

<style lang="scss" scoped>
.size-60 {
  width: 60rpx;
  height: 60rpx;
}
.round-30 {
  border-radius: 30rpx;
}
.round-full {
  border-radius: 50%;
}
</style>
