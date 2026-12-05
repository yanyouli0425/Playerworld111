import type { App, Component } from 'vue'
import AddPaymentAccountDialog from '@/components/withdraw/AddPaymentAccountDialog.vue'
import CustomAudioBar from '@/components/custom-audio-bar/custom-audio-bar.vue'
import CustomAvatar from '@/components/custom-avatar/custom-avatar.vue'
import CustomBreadcrumb from '@/components/common/CustomBreadcrumb.vue'
import CustomDiamondRecharge from '@/components/custom-diamond-recharge/custom-diamond-recharge.vue'
import CustomGameCategoryPicker from '@/components/custom-game-category-picker/custom-game-category-picker.vue'
import CustomLoginPanel from '@/components/custom-login-panel/custom-login-panel.vue'
import CustomOrderCouponAccordion from '@/components/common/CustomOrderCouponAccordion.vue'
import CustomPositiveIntegerStepper from '@/components/common/CustomPositiveIntegerStepper.vue'
import CustomProtocol from '@/components/custom-protocol/custom-protocol.vue'
import CustomRectCropUpload from '@/components/custom-rect-crop-upload/custom-rect-crop-upload.vue'
import CustomSettleVoice from '@/components/custom-settle-voice/custom-settle-voice.vue'
import CustomUpload from '@/components/custom-upload/custom-upload.vue'
import CustomVipLevelBadge from '@/components/custom-vip-level-badge/custom-vip-level-badge.vue'
import DepositRechargeDialog from '@/components/deposit-recharge-dialog/deposit-recharge-dialog.vue'
import DesktopTitleBar from '@/components/desktop-title-bar/desktop-title-bar.vue'
import GroupCompositeAvatar from '@/components/GroupCompositeAvatar.vue'
import OnlineStatusBadge from '@/components/OnlineStatusBadge.vue'
import PaymentAccountManageDialog from '@/components/withdraw/PaymentAccountManageDialog.vue'
import PaymentPasswordDialog from '@/components/payment-password-dialog/payment-password-dialog.vue'
import RealnameAuthDialog from '@/components/realname-auth-dialog/realname-auth-dialog.vue'
import RechargeQrPayDialog from '@/components/recharge-qr-pay-dialog/recharge-qr-pay-dialog.vue'
import TradePasswordSetDialog from '@/components/trade-password-set-dialog/trade-password-set-dialog.vue'
import WithdrawApplyDialog from '@/components/withdraw/WithdrawApplyDialog.vue'
import WithholdDispatchFloat from '@/components/common/WithholdDispatchFloat.vue'

const globalComponents: Record<string, Component> = {
  AddPaymentAccountDialog,
  CustomAudioBar,
  CustomAvatar,
  CustomBreadcrumb,
  CustomDiamondRecharge,
  CustomGameCategoryPicker,
  CustomLoginPanel,
  CustomOrderCouponAccordion,
  CustomPositiveIntegerStepper,
  CustomProtocol,
  CustomRectCropUpload,
  CustomSettleVoice,
  CustomUpload,
  CustomVipLevelBadge,
  DepositRechargeDialog,
  DesktopTitleBar,
  GroupCompositeAvatar,
  OnlineStatusBadge,
  PaymentAccountManageDialog,
  PaymentPasswordDialog,
  RealnameAuthDialog,
  RechargeQrPayDialog,
  TradePasswordSetDialog,
  WithdrawApplyDialog,
  WithholdDispatchFloat
}

/** 全局注册业务组件，避免 unplugin-vue-components 在部分 Windows 路径下扫描失败 */
export function registerGlobalComponents(app: App) {
  Object.entries(globalComponents).forEach(([name, component]) => {
    app.component(name, component)
  })
}
