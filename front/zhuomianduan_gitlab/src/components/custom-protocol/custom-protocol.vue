<template>
  <div class="flex items-start gap-2">
    <img class="mt-0.5 h-4 w-4 cursor-pointer select-none" :src="checked ? checkedActiveIcon : checkedIcon" alt=""
      role="checkbox" :aria-checked="checked" tabindex="0" @click="toggle" @keydown.enter.prevent="toggle"
      @keydown.space.prevent="toggle" />

    <!-- 登录：两项协议 + emit -->
    <div v-if="isDualMode" class="text-xs leading-5 text-[rgba(47,58,74,0.65)]">
      <span>{{ prefixText }}</span>
      <span :class="['mx-0.5 cursor-pointer select-none', linkClass]" @click.stop="emit('open-service')">
        {{ serviceText }}
      </span>
      <span>和</span>
      <span :class="['mx-0.5 cursor-pointer select-none', linkClass]" @click.stop="emit('open-privacy')">
        {{ privacyText }}
      </span>
    </div>

    <!-- 通用：多条协议（站内路由） -->
    <div v-else class="flex flex-wrap items-center gap-x-0.5 text-xs leading-5 text-[rgba(47,58,74,0.65)]">
      <span>{{ prefixText }}</span>
      <template v-for="(link, idx) in normalizedLinks" :key="`${link.id}-${idx}`">
        <span v-if="idx > 0" class="mx-0.5">{{ separatorBefore(idx, normalizedLinks.length) }}</span>
        <span :class="['cursor-pointer select-none', linkClass]" @click.stop="goProtocol(link.id)">
          {{ link.label }}
        </span>
      </template>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, h, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessageBox } from 'element-plus'
import { props as protocolProps } from './props.js'
import checkedIcon from '@/assets/common/checked.png'
import checkedActiveIcon from '@/assets/common/checked_active.png'

type ProtocolLink = { id: number | string; label: string }

const props = defineProps(protocolProps)
const emit = defineEmits<{
  (e: 'update:modelValue', v: boolean): void
  (e: 'open-service'): void
  (e: 'open-privacy'): void
}>()

const router = useRouter()
const checked = computed(() => props.modelValue)
const serviceText = computed(() => props.serviceText)
const privacyText = computed(() => props.privacyText)
const isDualMode = computed(() => props.mode !== 'protocol-list')

const normalizedLinks = computed<ProtocolLink[]>(() => {
  const raw = props.protocolLinks as ProtocolLink[]
  if (!Array.isArray(raw)) return []
  return raw.filter(x => x && x.label != null && x.id != null)
})

const separatorBefore = (index: number, total: number) => {
  if (index <= 0) return ''
  if (index === total - 1) return '和'
  return '、'
}

const toggle = () => {
  emit('update:modelValue', !checked.value)
}

const goProtocol = (id: number | string) => {
  router.push(`/settings/protocol/${id}`)
}

const visible = ref(false)
let resolver: ((ok: boolean) => void) | null = null

const buildListPromptVnode = () => {
  const links = normalizedLinks.value
  return h('div', { class: 'flex flex-col' }, [
    h('div', { class: 'text-center text-[13px] leading-6 text-[#969799]' }, '请先阅读并同意以下协议，方可继续。'),
    h(
      'div',
      {
        class: 'mt-4 flex flex-wrap items-center justify-center gap-x-0.5 text-xs leading-5 text-[rgba(47,58,74,0.65)]'
      },
      [
        h('span', null, props.prefixText),
        ...links.flatMap((link, idx) => {
          const nodes: ReturnType<typeof h>[] = []
          if (idx > 0) {
            nodes.push(h('span', { class: 'mx-0.5' }, separatorBefore(idx, links.length)))
          }
          nodes.push(
            h(
              'span',
              {
                class: `mx-0.5 cursor-pointer select-none ${props.linkClass}`,
                onClick: (e: Event) => {
                  e.stopPropagation()
                  ElMessageBox.close()
                  goProtocol(link.id)
                  if (resolver) resolver(false)
                  resolver = null
                }
              },
              link.label
            )
          )
          return nodes
        })
      ]
    )
  ])
}

const buildDualPromptVnode = () => {
  return h('div', { class: 'flex flex-col items-center pt-3' }, [
    h('div', { class: 'text-center text-[14px] leading-6 text-[#969799]' }, '请先阅读并同意协议，方可登录使用。'),
    h('div', { class: 'mt-4 flex items-center justify-center gap-2' }, [h('div', { class: 'flex items-center text-[14px] leading-5 text-[rgba(47,58,74,0.65)] -ml-2' }, [
      h('span', null, props.prefixText),
      h(
        'span',
        {
          class: `mx-0.5 cursor-pointer select-none ${props.linkClass}`,
          onClick: (e: Event) => {
            e.stopPropagation()
            ElMessageBox.close()
            emit('open-service')
            if (resolver) resolver(false)
            resolver = null
          }
        },
        serviceText.value
      ),
      h('span', null, '和'),
      h(
        'span',
        {
          class: `mx-0.5 cursor-pointer select-none ${props.linkClass}`,
          onClick: (e: Event) => {
            e.stopPropagation()
            ElMessageBox.close()
            emit('open-privacy')
            if (resolver) resolver(false)
            resolver = null
          }
        },
        privacyText.value
      )
    ])
    ])
  ])
}

const open = () => {
  visible.value = true
  return new Promise<boolean>(resolve => {
    resolver = resolve
    const message = isDualMode.value ? buildDualPromptVnode() : buildListPromptVnode()
    ElMessageBox({
      title: '温馨提示',
      message,
      showCancelButton: true,
      confirmButtonText: '同意',
      cancelButtonText: '不同意',
      customClass: 'pw-protocol-message-box',
      confirmButtonClass: '!border-0'
    })
      .then(() => {
        onAgree()
      })
      .catch(() => {
        onDisagree()
      })
  })
}

const close = () => {
  visible.value = false
  if (resolver) resolver(false)
  resolver = null
}

const onDisagree = () => {
  visible.value = false
  if (resolver) resolver(false)
  resolver = null
}

const onAgree = () => {
  emit('update:modelValue', true)
  visible.value = false
  if (resolver) resolver(true)
  resolver = null
}

defineExpose({ open, close })
</script>

<style lang="scss">
.pw-protocol-message-box {
  border-radius: 18px !important;
  padding-left: 20px !important;
  padding-right: 20px !important;
  border: 1px solid rgba(236, 244, 255, 1) !important;
}
</style>
