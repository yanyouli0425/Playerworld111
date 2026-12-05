import { nextTick, onActivated, onBeforeUnmount, onDeactivated, onMounted, type Ref } from 'vue'

const scrollTopCache = new Map<string, number>()

const setScrollTopInstant = (element: HTMLElement, top: number) => {
  const previousBehavior = element.style.scrollBehavior
  element.style.scrollBehavior = 'auto'
  element.scrollTop = top

  window.requestAnimationFrame(() => {
    if (previousBehavior) {
      element.style.scrollBehavior = previousBehavior
      return
    }
    element.style.removeProperty('scroll-behavior')
  })
}

export const useKeepAliveScroll = (scrollRef: Ref<HTMLElement | null>, cacheKey: string) => {
  let removeScrollListener: (() => void) | null = null

  let isActive = true

  const saveScrollPosition = () => {
    const element = scrollRef.value
    if (!element) return
    scrollTopCache.set(cacheKey, element.scrollTop)
  }

  const bindScrollListener = () => {
    removeScrollListener?.()
    const element = scrollRef.value
    if (!element) return

    const onScroll = () => {
      if (!isActive) return
      scrollTopCache.set(cacheKey, element.scrollTop)
    }

    element.addEventListener('scroll', onScroll, { passive: true })
    removeScrollListener = () => {
      element.removeEventListener('scroll', onScroll)
      removeScrollListener = null
    }
  }

  const restoreScrollPosition = async () => {
    const top = scrollTopCache.get(cacheKey)
    if (typeof top !== 'number') return

    await nextTick()
    let remainingFrames = 8

    const applyRestore = () => {
      const element = scrollRef.value
      if (!element || !isActive) return

      setScrollTopInstant(element, top)
      remainingFrames -= 1

      if (remainingFrames > 0 && Math.abs(element.scrollTop - top) > 1) {
        window.requestAnimationFrame(applyRestore)
      }
    }

    window.requestAnimationFrame(applyRestore)
  }

  onMounted(() => {
    isActive = true
    bindScrollListener()
    void restoreScrollPosition()
  })

  onActivated(() => {
    isActive = true
    bindScrollListener()
    restoreScrollPosition()
  })

  onDeactivated(() => {
    isActive = false
  })

  onBeforeUnmount(() => {
    isActive = false
    removeScrollListener?.()
  })

  return {
    saveScrollPosition,
    restoreScrollPosition
  }
}
