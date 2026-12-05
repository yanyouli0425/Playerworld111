import * as React from 'react'
import type { BadgeRackMotion, BadgeDragMotion } from './lanyard-badge'

const clamp = (value:number, limit:number) => Math.max(-limit, Math.min(limit, value))
/** One spring drives the rail, camera and every hanging badge without per-frame React renders. */
export function useBadgeRackMotion() {
  const rigRef = React.useRef<HTMLDivElement>(null)
  const motion = React.useRef<BadgeRackMotion>({ x:0, y:0, vx:0, vy:0, dragging:false })
  const target = React.useRef({ x:0, y:0 })
  const reduced = React.useRef(false)
  const wake=React.useRef<()=>void>(()=>{})
  const drag = React.useCallback((input:BadgeDragMotion) => {
    motion.current.dragging = input.dragging
    target.current = input.dragging ? { x:clamp(input.x,1), y:clamp(input.y,.7) } : { x:0, y:0 }
    wake.current()
  }, [])
  const nudge = React.useCallback((direction:number) => {
    if (!reduced.current) motion.current.vx += clamp(direction,1) * 1.5
    wake.current()
  }, [])
  React.useEffect(() => {
    const query = matchMedia('(prefers-reduced-motion: reduce)')
    const update = () => { reduced.current = query.matches;wake.current() }
    update(); query.addEventListener('change',update)
    let frame=0, last=performance.now(), previousPose=''
    const tick=(now:number) => {
      frame=0
      const dt=Math.min(.032,(now-last)/1000); last=now
      const state=motion.current
      if (reduced.current) { state.x=target.current.x*.15; state.y=target.current.y*.15; state.vx=state.vy=0 }
      else {
        state.vx+=(110*(target.current.x-state.x)-17*state.vx)*dt
        state.vy+=(125*(target.current.y-state.y)-19*state.vy)*dt
        state.x=clamp(state.x+state.vx*dt,1.15)
        state.y=clamp(state.y+state.vy*dt,.8)
      }
      const rig=rigRef.current
      const pose=`${state.x.toFixed(4)}:${state.y.toFixed(4)}`
      if (rig && pose!==previousPose) {
        previousPose=pose
        rig.style.setProperty('--rack-turn',`${state.x*5}deg`)
        rig.style.setProperty('--rack-tilt',`${-state.y*7}deg`)
        rig.style.setProperty('--rack-roll',`${state.x*1.5}deg`)
        rig.style.setProperty('--rack-shift',`${state.x*6}px`)
        rig.style.setProperty('--rack-lift',`${state.y*8}px`)
      }
      if(!reduced.current && (Math.abs(state.x-target.current.x)+Math.abs(state.y-target.current.y)+Math.abs(state.vx)+Math.abs(state.vy)>.0001))frame=requestAnimationFrame(tick)
    }
    wake.current=()=>{if(!frame){last=performance.now();frame=requestAnimationFrame(tick)}}
    wake.current()
    return () => { wake.current=()=>{};cancelAnimationFrame(frame); query.removeEventListener('change',update) }
  }, [])
  return { rigRef, motion, drag, nudge }
}
