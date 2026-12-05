const designWidth = 1920
const baseFontSize = 16
const minWidth = 1366

const recalc = () => {
  const clientWidth = document.documentElement.clientWidth || designWidth
  const width = Math.max(clientWidth, minWidth)
  document.documentElement.style.fontSize = `${(baseFontSize * width) / designWidth}px`
}

window.addEventListener('resize', recalc, { passive: true })
document.addEventListener('DOMContentLoaded', recalc)
recalc()

export {}
