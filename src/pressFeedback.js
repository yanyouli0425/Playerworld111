import { onMounted, onBeforeUnmount } from 'vue'
import { attachPress } from '../vendor/glassy-liquid/src/interaction/press.ts'
import { getSurface } from '../vendor/glassy-liquid/src/engine/surface.ts'

// Native buttons retain their form, disabled, focus and click behavior.
// Custom glass controls already own their pointer gestures.
export function usePressFeedback(root) {
  const controls = new Map()
  let observer
  let queued = false
  let disposed = false
  function sync() {
    queued = false
    if (disposed || !root.value) return
    const buttons = new Set([...root.value.querySelectorAll('button')].filter(button =>
      !button.closest('glass-button, glass-menu, glass-tab-bar, glass-segmented')))
    for (const [button, controller] of controls) {
      if (!buttons.has(button)) { controller.dispose(); controls.delete(button) }
    }
    for (const button of buttons) {
      if (!controls.has(button)) controls.set(button, attachPress(button, getSurface(button) ?? null, {
        grow: button.offsetWidth <= 56 ? .065 : .03,
        stretch: false,
      }))
    }
  }
  onMounted(() => {
    sync()
    observer = new MutationObserver(() => {
      if (!queued) { queued = true; queueMicrotask(sync) }
    })
    observer.observe(root.value, { childList: true, subtree: true })
  })
  onBeforeUnmount(() => {
    disposed = true
    observer?.disconnect()
    for (const controller of controls.values()) controller.dispose()
    controls.clear()
  })
}
