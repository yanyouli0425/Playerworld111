<!--
  私聊内各类自定义消息展示（对齐 App pages/message/privateChat + terminate + messageNotification）
-->
<template>
  <div
    class="im-order-card min-w-[280px] max-w-[420px] rounded-[12px] border border-[#ECF4FF] bg-white p-4 text-[14px] text-[#333] shadow-sm">
    <!-- 提前结束申请 terminate -->
    <template v-if="type === 'terminate'">
      <div class="border-b border-[#F0F0F0] pb-3 text-[15px] font-medium">发起了提前结束</div>
      <div v-if="terminateLoading" class="py-4 text-center text-[13px] text-[#969799]">加载中...</div>
      <template v-else>
        <div class="mt-3 flex items-center gap-2">
          <img v-if="payload.game_icon" :src="normalizeImg(payload.game_icon)" class="size-10 rounded-full object-cover"
            alt="" />
          <span class="font-medium">{{ payload.game_name || '订单' }}</span>
        </div>
        <ImOrderRow label="订单编号" :value="payload.order_no" />
        <ImOrderRow label="下单时长" :value="formatOrderDuration(payload)" />
        <ImOrderRow label="提前原因" :value="payload.reason" />
        <ImOrderRow label="实付金额" :value="payload.pay_amount" />
        <ImOrderRow label="申退金额" :value="payload.refund_amount" />
        <div v-if="terminateStatusText" class="mt-3 text-center text-[13px] text-[#969799]">
          {{ terminateStatusText }}
        </div>
        <div v-else-if="showTerminateActions" class="mt-4 flex gap-3">
          <el-button type="primary" class="!flex-1 !rounded-[8px]" :loading="terminateActing" @click="onAgreeTerminate">
            同意结束
          </el-button>
          <el-button class="!flex-1 !rounded-[8px]" :disabled="terminateActing" @click="onRejectTerminate">
            拒绝结束
          </el-button>
        </div>
      </template>
    </template>

    <!-- 提前结束结果 terminate_result -->
    <template v-else-if="type === 'terminate_result'">
      <template v-if="payload.status === 'agreed'">
        <div class="text-[15px] font-medium">已同意提前结束订单</div>
      </template>
      <template v-else-if="payload.status === 'completed'">
        <div class="border-b border-[#F0F0F0] pb-3 text-[15px] font-medium">已结束订单</div>
        <ImOrderRow class="mt-3" label="订单编号" :value="payload.order_no" />
        <p class="mt-2 text-[13px] text-[#666]">请前往订单详情页确认完成</p>
      </template>
      <template v-else>
        <div class="text-[15px] font-medium">已拒绝提前结束订单</div>
        <p v-if="payload.reason" class="mt-2 text-[13px] text-[#969799]">拒绝原因：{{ payload.reason }}</p>
      </template>
      <ImLinkAction label="查看详情" @click="goOrder" />
    </template>

    <!-- 接单 accept_orders -->
    <template v-else-if="type === 'accept_orders'">
      <p class="text-[#333]">{{ payload.text || '我已接单，请问什么时候开始？' }}</p>
      <ImLinkAction label="查看详情" @click="goOrder" />
    </template>

    <!-- 订单通知 order_notify -->
    <template v-else-if="type === 'order_notify'">
      <template v-if="payload.scene === 'accompany_order_player_accepted'">
        <div class="flex items-center gap-2 border-b border-[#F0F0F0] pb-3">
          <img v-if="payload.game_image" :src="normalizeImg(payload.game_image)"
            class="size-10 rounded-full object-cover" alt="" />
          <span class="font-medium">{{ payload.game_name }}</span>
        </div>
        <ImOrderRow label="订单编号" :value="payload.order_no" copyable />
        <ImOrderRow v-if="payload.zone_title" label="玩法名称" :value="payload.zone_title" />
        <ImOrderRow label="俱乐部名称" :value="payload.club_name" />
        <ImOrderRow label="支付金额" :value="payload.pay_amount" />
        <ImOrderRow label="操作时间" :value="formatNotifyTime(payload.notify_time)" />
        <ImOrderRow v-if="payload.text" label="" :value="payload.text" />
      </template>
      <template v-else-if="payload.scene === 'coupon_arrived'">
        <div class="border-b border-[#F0F0F0] pb-3 font-medium">{{ payload.text }}</div>
        <ImOrderRow label="优惠券数量" :value="`${payload.coupon_count ?? 0}张`" highlight />
        <ImOrderRow label="到账时间" :value="formatNotifyTime(payload.notify_time)" />
      </template>
      <template v-else>
        <p>{{ payload.text || '[订单通知]' }}</p>
      </template>
    </template>

    <!-- 多人陪玩群聊 message_notify -->
    <template v-else-if="type === 'message_notify' && isAccompanyGroupNotify">
      <div class="flex items-center gap-3 border-b border-[#F0F0F0] pb-3">
        <GroupCompositeAvatar v-if="payload.member_avatars?.length" :members="payload.member_avatars" :size="48" />
        <span class="text-[15px] font-medium">{{ groupNotifyTitle }}</span>
      </div>
      <p v-if="payload.text" class="mt-3 text-[13px] leading-relaxed">{{ payload.text }}</p>
      <ImOrderRow v-if="payload.order_no" label="订单编号" :value="payload.order_no" copyable />
      <ImOrderRow v-if="payload.notify_time" label="通知时间" :value="formatNotifyTime(payload.notify_time)" />
      <div v-if="payload.scene === 'accompany_group_created'" class="mt-4">
        <el-button type="primary" class="!w-full !rounded-[8px]" @click="enterGroupChat">进入群聊</el-button>
      </div>
      <ImLinkAction v-else-if="payload.scene === 'accompany_group_accepted'" label="查看订单" @click="goOrderById" />
    </template>

    <!-- 俱乐部/陪玩/押金/售后等 notify -->
    <template v-else-if="isGenericNotify">
      <p class="leading-relaxed">{{ payload.text || lastMessagePreview(message) }}</p>
      <ImLinkAction v-if="payload.scene === 'club_member_joined'" label="查看店铺" @click="goMerchant" />
      <ImLinkAction v-else-if="payload.scene === 'club_apply_reject'" label="重新提交" @click="goMerchantApply" />
      <ImLinkAction v-else-if="payload.scene === 'after_sale_new_to_counterparty'" label="查看订单" @click="goOrderById" />
    </template>

    <template v-else>
      <p>{{ lastMessagePreview(message) }}</p>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed, defineComponent, h, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { agree_early_end, get_order_detail, reject_early_end } from '@/api/order'
import type { OrderRoleType } from '@/stores/orderTypes'
import { IM_SCENE } from '@/utils/goeasy'
import { sendTerminateResultImMessage } from '@/utils/im-order-message'
import { formatChatMessageTime, lastMessagePreview } from '@/utils/im-format'
import { normalizeImg } from '@/utils/normalizeImg'
import { useUserStore } from '@/stores/user'
import GroupCompositeAvatar from '@/components/GroupCompositeAvatar.vue'
import { buildGroupChatTitle } from '@/utils/groupAvatarComposite'
import { joinOrderGroupOnCreated } from '@/utils/goeasyGroup'
import { formatOrderDuration, navigateToOrderFromImMessage, normalizeImMessage } from '@/views/message/utils/orderMessageNav'

const props = defineProps<{
  message: Record<string, any>
  peerId: string
  peerName?: string
  peerAvatar?: string
  /** 私聊 / 群聊，影响提前结束回复消息发送目标 */
  chatScene?: 'private' | 'group'
}>()

const ACCOMPANY_GROUP_NOTIFY_SCENES = ['accompany_group_created', 'accompany_group_accepted', 'accompany_group_system']

const emit = defineEmits<{
  (e: 'responded'): void
  (e: 'open-group-chat', payload: { groupId: string; title: string; groupAvatars?: string }): void
}>()

const router = useRouter()
const userStore = useUserStore()

const normalizedMessage = computed(() => normalizeImMessage(props.message))
const type = computed(() => String(normalizedMessage.value?.type || ''))
const payload = computed(() => normalizedMessage.value?.payload || {})

const isGenericNotify = computed(() =>
  ['club_notify', 'accompany_notify', 'deposit_notify', 'after_sale_notify'].includes(type.value)
)

const isAccompanyGroupNotify = computed(() => {
  if (type.value !== 'message_notify') return false
  return ACCOMPANY_GROUP_NOTIFY_SCENES.includes(String(payload.value.scene || ''))
})

const groupNotifyTitle = computed(() => {
  const map: Record<string, string> = {
    accompany_group_created: '群聊已创建',
    accompany_group_accepted: '陪玩已接单',
    accompany_group_system: '群聊通知'
  }
  return map[String(payload.value.scene)] || '订单通知'
})

const currentUserId = computed(() => String(userStore.userinfo?.id ?? ''))
const isSender = computed(() => String(normalizedMessage.value?.senderId) === currentUserId.value)

const terminateLoading = ref(true)
const terminateActing = ref(false)
const terminateExpired = ref(false)
const terminateOrderStatus = ref('')
const earlyEndId = ref<string | number>('')

const terminateStatusText = computed(() => {
  if (terminateOrderStatus.value === 'agreed') return '已同意提前结束'
  if (terminateOrderStatus.value === 'rejected') return '已拒绝提前结束'
  if (terminateExpired.value) return '申请已失效'
  return ''
})

const showTerminateActions = computed(
  () =>
    type.value === 'terminate' &&
    !terminateLoading.value &&
    !isSender.value &&
    !terminateExpired.value &&
    !terminateOrderStatus.value
)

function buildTerminateReplyTarget() {
  if (props.chatScene === 'group') {
    return {
      id: props.peerId,
      type: IM_SCENE.GROUP,
      data: {
        name: String(props.peerName || ''),
        avatar: String(props.peerAvatar || '')
      }
    }
  }
  return {
    id: props.peerId,
    type: IM_SCENE.PRIVATE,
    data: {
      name: String(props.peerName || ''),
      avatar: String(props.peerAvatar || '')
    }
  }
}

async function loadTerminateStatus() {
  const orderId = payload.value.id ?? payload.value.order_id
  if (type.value !== 'terminate' || !orderId) {
    terminateLoading.value = false
    return
  }
  terminateLoading.value = true
  try {
    const applicant = String(payload.value.applicant_type || '')
    const userType: OrderRoleType =
      currentUserId.value === String(normalizedMessage.value.senderId)
        ? (applicant as OrderRoleType)
        : applicant === 'user'
          ? 'accompany'
          : 'user'

    const data = await get_order_detail({ order_id: orderId, user_type: userType })
    const order = data?.order ?? data

    if (order?.early_end?.status === 'agreed') {
      terminateOrderStatus.value = 'agreed'
      return
    }
    if (order?.early_end?.status === 'rejected') {
      terminateOrderStatus.value = 'rejected'
      return
    }

    if (order?.early_end?.id) earlyEndId.value = order.early_end.id

    if (order?.order_status !== 'playing' || (order?.early_end && order.early_end.status !== 'pending')) {
      terminateExpired.value = true
    }
  } catch {
    terminateExpired.value = true
  } finally {
    terminateLoading.value = false
  }
}

function formatNotifyTime(ts?: string | number) {
  if (!ts) return ''
  return formatChatMessageTime(ts)
}

function goOrder() {
  navigateToOrderFromImMessage(
    router,
    normalizedMessage.value,
    currentUserId.value,
    Number(userStore.userinfo?.is_accompany) === 1
  )
}

function goOrderById() {
  const id = payload.value.order_id
  if (!id) return
  const name = Number(userStore.userinfo?.is_accompany) === 1 ? 'accompany-order-detail' : 'service-order-detail'
  router.push({ name, params: { orderId: String(id) } }).catch(() => { })
}

function goMerchant() {
  const id = payload.value.merchant_id
  if (!id) return
  router.push({ name: 'home-club-detail', params: { id: String(id) } }).catch(() => { })
}

function goMerchantApply() {
  router.push({ name: 'profile-settle-club' }).catch(() => { })
}

function enterGroupChat() {
  const groupId = String(payload.value.group_id || '').trim()
  if (!groupId) return
  void joinOrderGroupOnCreated(payload.value, userStore.userinfo)
  const title = buildGroupChatTitle({ order_no: payload.value.order_no })
  const avatars = Array.isArray(payload.value.member_avatars)
    ? payload.value.member_avatars.map((m: any) => m?.avatar).filter(Boolean).join(',')
    : ''
  emit('open-group-chat', { groupId, title, groupAvatars: avatars })
}

async function onAgreeTerminate() {
  if (!earlyEndId.value) {
    ElMessage.warning('未找到提前结束申请信息')
    return
  }
  try {
    await ElMessageBox.confirm('确定同意提前结束吗？', '提示', { type: 'warning' })
  } catch {
    return
  }
  terminateActing.value = true
  try {
    await agree_early_end({ early_end_id: earlyEndId.value })
    ElMessage.success('已同意结束')
    await sendTerminateResultImMessage(buildTerminateReplyTarget(), {
      order_id: payload.value.id ?? payload.value.order_id,
      order_no: payload.value.order_no,
      status: 'agreed',
      applicant_type: payload.value.applicant_type === 'user' ? 'accompany' : 'user'
    })
    terminateOrderStatus.value = 'agreed'
    emit('responded')
  } finally {
    terminateActing.value = false
  }
}

async function onRejectTerminate() {
  if (!earlyEndId.value) {
    ElMessage.warning('未找到提前结束申请信息')
    return
  }
  let reason = ''
  try {
    const { value } = await ElMessageBox.prompt('请输入拒绝原因', '拒绝结束', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      inputPattern: /\S+/,
      inputErrorMessage: '请输入拒绝原因'
    })
    reason = String(value).trim()
  } catch {
    return
  }
  terminateActing.value = true
  try {
    await reject_early_end({ early_end_id: earlyEndId.value, reject_reason: reason })
    ElMessage.success('已拒绝结束')
    await sendTerminateResultImMessage(buildTerminateReplyTarget(), {
      order_id: payload.value.id ?? payload.value.order_id,
      order_no: payload.value.order_no,
      status: 'rejected',
      reason,
      applicant_type: payload.value.applicant_type === 'user' ? 'accompany' : 'user'
    })
    terminateOrderStatus.value = 'rejected'
    emit('responded')
  } finally {
    terminateActing.value = false
  }
}

onMounted(() => {
  if (type.value === 'terminate') void loadTerminateStatus()
})

watch(
  () => props.message?.messageId,
  () => {
    terminateExpired.value = false
    terminateOrderStatus.value = ''
    earlyEndId.value = ''
    if (type.value === 'terminate') void loadTerminateStatus()
  }
)

/** 行展示子组件 */
const ImOrderRow = defineComponent({
  name: 'ImOrderRow',
  props: {
    label: { type: String, default: '' },
    value: { type: [String, Number], default: '' },
    copyable: Boolean,
    highlight: Boolean
  },
  setup(rowProps, { attrs }) {
    return () =>
      h(
        'div',
        {
          class: ['mt-2 flex gap-2 text-[13px]', attrs.class].filter(Boolean).join(' ')
        },
        [
          rowProps.label ? h('span', { class: 'shrink-0 text-[#666] whitespace-nowrap' }, `${rowProps.label}：`) : null,
          h(
            'span',
            {
              class: rowProps.highlight ? 'text-[#59A3FF]' : 'text-[#333] break-all',
              onClick: rowProps.copyable
                ? () => {
                  void navigator.clipboard?.writeText(String(rowProps.value))
                  ElMessage.success('已复制')
                }
                : undefined,
              style: rowProps.copyable ? { cursor: 'pointer' } : undefined
            },
            String(rowProps.value ?? '-')
          )
        ]
      )
  }
})

const ImLinkAction = defineComponent({
  name: 'ImLinkAction',
  props: { label: { type: String, default: '查看详情' } },
  emits: ['click'],
  setup(linkProps, { emit: linkEmit }) {
    return () =>
      h(
        'div',
        {
          class: 'mt-3 cursor-pointer text-right text-[13px] text-[#59A3FF]',
          onClick: () => linkEmit('click')
        },
        linkProps.label
      )
  }
})
</script>
