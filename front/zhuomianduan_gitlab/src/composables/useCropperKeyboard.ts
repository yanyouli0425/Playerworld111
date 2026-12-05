import { onBeforeUnmount, watch, type Ref } from 'vue'

export const CROP_MOVE_STEP = 10

/** 裁剪弹窗打开时，方向键移动图片（固定裁剪框、拖动图片场景） */
export function useCropperKeyboard(isCropping: Ref<boolean>, moveImage: (x: number, y: number) => void) {
  const onKeydown = (e: KeyboardEvent) => {
    if (!isCropping.value) return
    switch (e.key) {
      case 'ArrowUp':
        e.preventDefault()
        moveImage(0, -CROP_MOVE_STEP)
        break
      case 'ArrowDown':
        e.preventDefault()
        moveImage(0, CROP_MOVE_STEP)
        break
      case 'ArrowLeft':
        e.preventDefault()
        moveImage(-CROP_MOVE_STEP, 0)
        break
      case 'ArrowRight':
        e.preventDefault()
        moveImage(CROP_MOVE_STEP, 0)
        break
      default:
        break
    }
  }

  const bind = () => window.addEventListener('keydown', onKeydown)
  const unbind = () => window.removeEventListener('keydown', onKeydown)

  watch(isCropping, open => {
    if (open) bind()
    else unbind()
  })

  onBeforeUnmount(unbind)
}

export function waitImageReady(el: HTMLImageElement) {
  return new Promise<void>((resolve, reject) => {
    if (el.complete && el.naturalWidth > 0) {
      resolve()
      return
    }
    el.onload = () => resolve()
    el.onerror = () => reject(new Error('图片加载失败'))
  })
}
