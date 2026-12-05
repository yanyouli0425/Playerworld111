import * as React from 'react'

const FULL_TURN = Math.PI * 2
const TURN_SECONDS = 48

/** Show the front arc of a large offscreen carousel; its return path stays outside the viewport. */
export function useRotatingBadgeRack(count:number, width:number, enabled:boolean) {
  const cards = React.useRef<Array<HTMLDivElement | null>>([])
  const [focused, setFocused] = React.useState(0)
  const focusedRef = React.useRef(0)
  const orbit = React.useRef({ phase:0, target:null as number | null, held:false, resumeAt:0 })

  const hold = React.useCallback((held:boolean) => {
    orbit.current.held = held
    if (held) orbit.current.target = null
    else orbit.current.resumeAt = performance.now() + 1800
  }, [])

  const move = React.useCallback((direction:number) => {
    if (!count) return
    const step = FULL_TURN / count
    orbit.current.target = (Math.round(orbit.current.phase / step) + direction) * step
    orbit.current.resumeAt = performance.now() + 2400
  }, [count])

  React.useLayoutEffect(() => {
    if (!count || !enabled) return
    const query = matchMedia('(prefers-reduced-motion: reduce)')
    let reduced = query.matches
    const updateMotion = () => { reduced = query.matches }
    query.addEventListener('change', updateMotion)
    const step = FULL_TURN / count
    let frame = 0, last = performance.now()

    const paint = () => {
      const phase = orbit.current.phase
      cards.current.forEach((card, index) => {
        if (!card || index >= count) return
        let offset = ((index - phase / step) % count + count) % count
        if (offset > count / 2) offset -= count
        const distance = Math.abs(offset)
        const edge = Math.min(1, distance)
        const x = offset * width * .76 * .59
        // Match the previous focused-card rack, with the loop wrapping beyond both screen edges.
        card.style.transform = `translate3d(${x.toFixed(2)}px,${(edge * 18).toFixed(2)}px,0) rotateY(${(-Math.sign(offset) * edge * 12).toFixed(2)}deg) scale(${(1 - edge * .18).toFixed(4)})`
        card.style.opacity = Math.max(0, 1 - .12 * edge - .88 * Math.max(0, distance - 1)).toFixed(3)
        card.style.setProperty('--badge-side-depth', edge.toFixed(3))
        card.style.setProperty('--badge-edge-angle', offset < 0 ? '100deg' : '260deg')
        card.style.zIndex = String(Math.max(1, 100 - Math.round(distance * 20)))
        card.style.visibility = distance <= 2 ? 'visible' : 'hidden'
      })
      const next = ((Math.round(phase / step) % count) + count) % count
      if (next !== focusedRef.current) {
        focusedRef.current = next
        setFocused(next)
      }
    }

    const tick = (now:number) => {
      const dt = Math.min(.04, (now - last) / 1000)
      last = now
      const state = orbit.current
      if (!document.hidden && !state.held) {
        if (state.target !== null) {
          state.phase += reduced ? state.target - state.phase : (state.target - state.phase) * (1 - Math.exp(-11 * dt))
          if (Math.abs(state.target - state.phase) < .0001) {
            state.phase = state.target
            state.target = null
          }
        } else if (!reduced && now >= state.resumeAt) {
          state.phase += FULL_TURN / TURN_SECONDS * dt
        }
        paint()
      }
      frame = requestAnimationFrame(tick)
    }

    paint()
    frame = requestAnimationFrame(tick)
    return () => { cancelAnimationFrame(frame); query.removeEventListener('change', updateMotion) }
  }, [count, width, enabled])

  return { cards, focused, hold, move }
}
