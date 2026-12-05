<template>
<view class="bg-fff h-full flex-col">
  <custom-navbar title="确认下单" bgColor="#fff"></custom-navbar>

  <scroll-view scroll-y class="flex-1 h-0">
    <view class="p-30 bg-fff">
      <!-- Address Section -->
      <view class="bg-fff round-30 px-30 py-40 mb-20 flex items-center justify-between shadow"
        @click="handleSelectAddress">
        <view class="flex-1" v-if="address.id">
          <view class="flex items-center mb-10">
            <text class="text-32 color-333 font-bold mr-20">{{ address.receiver_name }}</text>
            <text class="text-32 color-333 font-bold">{{ address.receiver_mobile }}</text>
          </view>
          <view class="flex items-center">
            <image :src="`${uni.$imageURL}/app-static/shop/location_2.png`" mode="widthFix" class="mr-10 size-40" />
            <text class="text-26 color-666 flex-1 up-line-2">{{ address.city_text }}{{ address.address }}</text>
          </view>
        </view>
        <view class="flex-1 flex items-center" v-else>
          <text class="text-28 color-333">请选择收货地址</text>
        </view>
        <up-icon name="arrow-right" size="40rpx" color="#999" class="ml-20"></up-icon>
      </view>

      <!-- Goods Section -->
      <view class="bg-fff round-30 p-30 mb-20 shadow">
        <view class="flex">
          <image :src="goods.image" mode="aspectFill" class="size-200 round-20 bg-f5f5f5 mr-20"></image>
          <view class="flex-1 flex-col justify-between">
            <view class="text-28 color-333 line-2 font-bold">{{ goods.name }}</view>
            <view class="text-24 color-999 mt-10" v-if="goods.sku_name">{{ goods.sku_name }}</view>
            <view class="flex items-center justify-between mt-10">
              <text class="text-32 color-red font-bold">{{ goods.price }}积分</text>
              <view class="flex items-center">
                <text class="text-32 color-666">x{{ goods.num }}</text>
              </view>
            </view>
          </view>
        </view>
      </view>

      <!-- Summary Section -->
      <view class="bg-fff round-30 px-30 py-40 flex-col gap-40 shadow">
        <view class="flex items-center justify-between">
          <text class="text-32 color-333">所需积分</text>
          <text class="text-28 color-333">{{ goods.price }}积分</text>
        </view>
        <view class="flex items-center justify-between">
          <text class="text-32 color-333">运费</text>
          <text class="text-28 color-333" v-if="Number(goods.freight || 0) > 0">￥{{ Number(goods.freight ||
            0).toFixed(2) }}</text>
          <text class="text-28 color-333" v-else>包邮</text>
        </view>
        <view class="flex items-center justify-between">
          <text class="text-32 color-333">总计</text>
          <text class="text-28 color-red">
            {{ goods.price }}积分
            <template v-if="Number(goods.freight || 0) > 0">+ ￥{{ Number(goods.freight || 0).toFixed(2) }}</template>
            <template v-else></template>
          </text>
        </view>
        <view class="flex items-start">
          <text class="text-28 color-333 mr-20 mt-12">订单备注</text>
          <view class="flex-1">
            <up-textarea v-model="remark" placeholder="请输入..." border="none" autoHeight count maxlength="50"
              :custom-style="customInputStyle"></up-textarea>
          </view>
        </view>
      </view>
    </view>

    <!-- Payment Section -->
    <view class="text-32 color-333 px-30 py-22 bg-page" v-if="Number(goods.freight) > 0">支付方式</view>
    <view class="bg-fff p-30 mx-30 pb-100" v-if="Number(goods.freight) > 0">
      <view class="flex-col gap-20">
        <view v-for="item in paymentMethods" :key="item.value" class="flex items-center justify-between py-20"
          @click="payType = item.value">
          <view class="flex items-center gap-20">
            <image :src="item.icon" mode="widthFix" class="size-48"></image>
            <view class="flex-col gap-10">
              <text class="text-30 color-333">{{ item.label }}</text>
              <text class="text-24 color-red" v-if="item.value === 'balance'">钻石 {{ userinfo.money }}</text>
            </view>
          </view>
          <image v-if="payType === item.value" :src="`${uni.$imageURL}/app-static/common/check_active.png`"
            mode="widthFix" class="size-48"></image>
          <image v-else :src="`${uni.$imageURL}/app-static/common/check.png`" mode="widthFix" class="size-48"></image>
        </view>
      </view>
    </view>
  </scroll-view>

  <!-- Bottom Bar -->

  <view class="bg-fff" style="border-radius: 40rpx 40rpx 0 0; box-shadow: 0rpx 2rpx 60rpx 0rpx rgba(0, 0, 0, 0.06)">
    <view class="px-30 py-40 flex justify-between items-center">
      <view class="text-28 color-333">
        应付:
        <text class="text-28 color-red">
          {{ goods.price }}积分
          <template v-if="Number(goods.freight || 0) > 0">+ ￥{{ Number(goods.freight || 0).toFixed(2) }}</template>
          <template v-else></template>
        </text>
      </view>
      <view>
        <custom-button :text="isExistingOrder ? '立即支付' : '提交订单'" width="220rpx" :loading="isSubmitting"
          @click="handleSubmit"></custom-button>
      </view>
    </view>
    <up-safe-bottom />
  </view>
  <!-- Address Popup -->
  <view>
    <up-popup v-model:show="chooseAddressShow" @close="chooseAddressShow = false" mode="bottom" round="30rpx">
      <view class="bg-fff relative flex-col" style="border-radius: 30rpx 30rpx 0 0">
        <view class="flex items-center justify-center py-30 border-bottom relative w-full">
          <text class="text-32 color-333 font-bold">选择收货地址</text>
          <view class="absolute" style="right: 30rpx" @click="chooseAddressShow = false">
            <up-icon name="close" size="36rpx" color="#999"></up-icon>
          </view>
        </view>

        <scroll-view scroll-y style="max-height: 60vh">
          <view v-for="(item, index) in addressList" :key="item.id" class="bg-fff round-20 p-30 mb-20 flex items-center"
            @click="onSelectAddress(item)">
            <view class="mr-20">
              <up-icon name="checkmark-circle-fill" size="40" color="#3c9cff" v-if="address.id === item.id"></up-icon>
              <view v-else class="size-40 round-full border-2 border-ccc"></view>
            </view>
            <view class="flex-1 flex-col gap-10">
              <view class="flex items-center">
                <text class="text-30 color-333 font-bold mr-20">{{ item.receiver_name }}</text>
                <text class="text-28 color-666">{{ item.receiver_mobile }}</text>
                <view v-if="item.is_default === 1" class="bg-primary px-10 py-2 round-4 ml-20">
                  <text class="text-20 color-fff">默认</text>
                </view>
              </view>
              <view class="text-26 color-666">{{ item.city_text ? item.city_text.replace(/,/g, "") : "" }} {{
                item.address
              }}</view>
            </view>
            <view class="p-20" @click.stop="onEditAddress(item)">
              <image :src="`${uni.$imageURL}/app-static/mine/edit.png`" mode="widthFix" class="size-32" />
            </view>
          </view>
          <view v-if="addressList.length === 0" class="py-50">
            <up-empty mode="address" text="暂无收货地址"></up-empty>
          </view>
        </scroll-view>

        <view class="bg-fff px-30 py-20 border-top shadow-top">
          <custom-button text="+ 添加新地址" @click="goToAddAddress" circle></custom-button>
        </view>
      </view>
    </up-popup>
  </view>
  <custom-realname-modal v-model:show="realnameTipsShow" />
  <custom-teen-mode-modal v-model:show="teenModeTipsShow" />
</view>
</template>

<script setup>
import { ref, computed } from "vue";
import { onLoad, onShow } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";
import { useUserStore } from "@/store/user";
import { payment } from "@/utils/payment";
import { useVersionStore } from "@/store/version";
import storage from "@/utils/storage";
const versionStore = useVersionStore();
const getState = computed(() => versionStore.getState);

const userStore = useUserStore();
const userinfo = computed(() => userStore.userinfo);
const is_realname = computed(() => userStore.userinfo?.is_realname);
const realnameTipsShow = ref(false);
const teenModeTipsShow = ref(false);
const isTeenModeEnabled = () => !!storage.get("teen_mode_enabled", 0);
const goods = ref({});
const remark = ref("");
const payType = ref("wechat");
const address = ref({});
const chooseAddressShow = ref(false);
const addressList = ref([]);

const paymentMethods = getState.value
  ? [
    {
      value: "wechat",
      label: "微信支付",
      icon: `${uni.$imageURL}/app-static/common/wechat.png`,
    },
    {
      value: "alipay",
      label: "支付宝支付",
      icon: `${uni.$imageURL}/app-static/common/alipay.png`,
    },
  ]
  : [{ value: "wechat", label: "微信支付", icon: `${uni.$imageURL}/app-static/common/wechat.png` }];

const isSubmitting = ref(false);
const isExistingOrder = ref(false);
const orderId = ref("");

onLoad((options) => {
  if (options.order_id) {
    // Existing order (e.g. from Order List -> Pay)
    orderId.value = options.order_id;
    isExistingOrder.value = true;
    loadOrderDetails(options.order_id);
  } else if (options.goodsInfo) {
    // New order from Goods Detail
    try {
      const params = JSON.parse(decodeURIComponent(options.goodsInfo));
      // Set default freight if not provided
      goods.value = {
        id: params.goodsInfo.id,
        name: params.goodsInfo.name,
        image: getImageUrl(params.goodsInfo.image),
        sku_code: params.sku.sku_code,
        sku_name: params.selectedText,
        price: params.sku.price,
        num: params.num,
        freight: params.goodsInfo.freight || 0,
      };
    } catch (e) {
      console.error(e);
    }
  } else {
    // Fallback
    goods.value = options;
  }
});

const loadOrderDetails = async (id) => {
  try {
    const res = await uni.$api.getScoreMallOrderDetail({ order_id: id });
    if (res.code === 1) {
      const info = res.data;
      goods.value = {
        id: info.goods_id,
        name: info.goods_name,
        image: getImageUrl(info.goods_image),
        sku_name: info.spec_info,
        price: info.price,
        num: info.quantity,
        freight: info.freight,
      };
      // Set address from order info if available, or keep user default
      // Usually existing order has fixed address, but here we might just display it.
      // However, the template allows changing address.
      // For existing order, changing address might not be allowed or supported by backend API update.
      // Assuming for now we just load info for payment.
      // We can pre-fill address to show where it's going.
      address.value = {
        id: info.address_id, // assuming backend returns address_id
        receiver_name: info.receiver_name,
        receiver_mobile: info.receiver_mobile,
        address: info.receiver_address,
        // city_text might be part of address string
      };
    }
  } catch (e) {
    console.error(e);
  }
};

onShow(() => {
  getAddress();
});

const getAddress = async () => {
  try {
    const res = await uni.$api.getUserAddressList();
    addressList.value = res.data.list || [];
    if (res.data.list && res.data.list.length > 0) {
      // If we already have a selected address, check if it's still in the list
      if (address.value.id) {
        const exists = res.data.list.find((item) => item.id === address.value.id);
        if (exists) {
          address.value = exists;
        } else {
          const defaultAddr = res.data.list.find((item) => item.is_default === 1);
          address.value = defaultAddr || res.data.list[0];
        }
      } else {
        const defaultAddr = res.data.list.find((item) => item.is_default === 1);
        address.value = defaultAddr || res.data.list[0];
      }
    } else {
      address.value = {};
    }
  } catch (e) {
    // Fallback mock
    address.value = {};
  }
};

const getImageUrl = (url) => {
  if (!url) return "";
  if (url.startsWith("http")) return url;
  return uni.$imageURL + url;
};

const handleSelectAddress = () => {
  chooseAddressShow.value = true;
};

const onSelectAddress = (item) => {
  address.value = item;
  chooseAddressShow.value = false;
};

const goToAddAddress = () => {
  uni.navigateTo({ url: "/pages/mine/address/edit" });
};

const onEditAddress = (item) => {
  uni.navigateTo({
    url: "/pages/mine/address/edit",
    params: { item },
  });
};

const handleSubmit = async () => {
  if (isSubmitting.value) return;
  const freightAmount = Number(goods.value.freight || 0);
  if (freightAmount > 0 && isTeenModeEnabled()) {
    teenModeTipsShow.value = true;
    return;
  }

  // Address check for new orders
  if (!isExistingOrder.value && !address.value.id) {
    return toast("请选择收货地址");
  }

  // Existing Order Payment
  if (isExistingOrder.value) {
    await userStore.getUser(true);
    if (is_realname.value !== 1) {
      realnameTipsShow.value = true;
      return;
    }
    isSubmitting.value = true;
    try {
      const payRes = await uni.$api.payScoreMallOrder({
        order_id: orderId.value,
        pay_type: payType.value,
      });
      if (payType.value === "balance") {
        uni.$emit("updateOrderState", { id: orderId.value, status: "pending" });
        uni.redirectTo({
          url: "/pages/shop/order-payment-result",
          params: {
            status: "success",
            orderId: orderId.value,
            amount: freightAmount,
          },
        });
      } else {
        await payment(payRes.data);
        // 支付成功
        uni.redirectTo({
          url: "/pages/shop/order-payment-result",
          params: {
            status: "success",
            orderId: orderId.value,
            amount: freightAmount,
          },
        });
      }
    } catch (payErr) {
      uni.redirectTo({
        url: "/pages/shop/order-payment-result",
        params: {
          status: "fail",
          msg: payErr.message || "支付异常",
        },
      });
    } finally {
      isSubmitting.value = false;
    }
    return;
  }

  // New Order Creation
  const params = {
    goods_id: goods.value.id,
    quantity: goods.value.num,
    address_id: address.value.id,
    remark: remark.value,
  };

  if (goods.value.sku_code) {
    params.sku_code = goods.value.sku_code;
  }

  isSubmitting.value = true;

  try {
    const res = await uni.$api.createScoreMallOrder(params);
    if (res.code === 1) {
      const newOrderId = res.data.order_id;
      if (freightAmount > 0) {
        await userStore.getUser(true);
        if (is_realname.value !== 1) {
          realnameTipsShow.value = true;
          isSubmitting.value = false;
          return;
        }
        // Need to pay freight
        try {
          const payRes = await uni.$api.payScoreMallOrder({
            order_id: newOrderId,
            pay_type: payType.value,
          });

          if (payRes.code === 1) {
            uni.$emit("updateOrderState", { id: newOrderId, status: "pending" });
            uni.redirectTo({
              url: "/pages/shop/order-payment-result",
              params: {
                status: "success",
                orderId: newOrderId,
                amount: freightAmount,
              },
            });
          } else {
            uni.redirectTo({
              url: "/pages/shop/order-payment-result",
              params: {
                status: "fail",
                msg: payRes.msg || "支付失败",
              },
            });
          }
        } catch (payErr) {
          uni.redirectTo({
            url: "/pages/shop/order-payment-result",
            params: {
              status: "fail",
              msg: payErr.message || "支付异常",
            },
          });
        }
      } else {
        // No freight, success
        uni.$emit("updateOrderState", { id: newOrderId, status: "pending" });
        uni.redirectTo({
          url: "/pages/shop/order-payment-result",
          params: {
            status: "success",
            orderId: newOrderId,
            amount: 0,
          },
        });
      }
    } else {
      uni.redirectTo({
        url: "/pages/shop/order-payment-result",
        params: {
          status: "fail",
          msg: res.msg || "下单失败",
        },
      });
    }
  } catch (err) {
    uni.redirectTo({
      url: "/pages/shop/order-payment-result",
      params: {
        status: "fail",
        msg: err.message || "网络异常",
      },
    });
  } finally {
    isSubmitting.value = false;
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

.shadow-top {
  box-shadow: 0 -2rpx 10rpx rgba(0, 0, 0, 0.05);
}

.bg-primary {
  background-color: #3c9cff;
}

.border-primary {
  border-color: #3c9cff;
}

.border-ccc {
  border-color: #ccc;
}

.border-top-eee {
  border-top: 1px solid #eee;
}
</style>
