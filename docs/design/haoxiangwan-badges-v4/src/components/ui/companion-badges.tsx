import * as React from 'react'
import LanyardBadge, { type BadgeRackMotion, type BadgeDragMotion } from './lanyard-badge'
import { useBadgeRackMotion } from './use-badge-rack-motion'
import { useRotatingBadgeRack } from './use-rotating-badge-rack'
import './companion-badges.css'
import { getPlayerLevel, getPlayerLevelBadge } from '../../data/playerLevels.js'
import { badgeBioSummary } from '../../data/badgeProfile.js'
import { HOURLY_RATE } from '../../data/pricing.js'

export interface Companion { userId?:string; name:string; body:string; img:string; shop:string; level:string | number | null; gender?:'female'|'male'; schedule?:string[]; rate?:number | null }
export interface CompanionBadgesProps { players:Companion[]; selected:string[]; onToggle:(player:Companion)=>void; game:string; level:string; active?:boolean; responders?:Companion[]; selectionLocked?:boolean; single?:boolean }
function Portrait({player}:{player:Companion}) {
  const [failed,setFailed]=React.useState(false)
  return <div className="badge-photo">{failed?<span>{player.name[0]}</span>:<img src={player.img} alt={player.name} draggable={false} onError={()=>setFailed(true)}/>}</div>
}
function BadgeGender({gender}:{gender:'female'|'male'}) {
  return <span className={`companion-gender badge-gender ${gender}`} role="img" aria-label={gender==='female'?'性别：女':'性别：男'}>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.1" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      {gender==='female'?<><circle cx="12" cy="8" r="5.1"/><path d="M12 13.2V22M8.5 18.5h7"/></>:<><circle cx="9" cy="15" r="5.7"/><path d="m13.2 10.8 7-7M14.5 3.8h5.7v5.7"/></>}
    </svg>
  </span>
}
export function BadgeFront({player,game,level,index,featured=false}:{player:Companion;game:string;level:string;index:number;featured?:boolean}) {
  const badgeLevel = player.level || level
  return <div className={`player-badge-face badge-theme-${player.gender || 'unknown'}${getPlayerLevel(badgeLevel).isStar?' badge-rank-star':''}`}><div className="badge-brand">豪响玩 <span>{featured?'明星展示':'陪玩工牌'}</span></div><div className="badge-line"/><Portrait player={player}/><div className="badge-name"><div className="badge-name-identity"><span>{player.name}</span>{player.gender && <BadgeGender gender={player.gender}/>}</div>{badgeLevel && <img className={`badge-level-icon${getPlayerLevel(badgeLevel).isStar?' is-star':''}`} src={getPlayerLevelBadge(badgeLevel,player.gender)} alt={getPlayerLevel(badgeLevel).value}/>}</div><div className="badge-shop">@{player.shop.trim().replace(/^@+/, '')}</div><p className="badge-intro">{badgeBioSummary(player.body)}</p><div className="badge-bottom"><span>{game}</span><strong>{player.rate === null ? '待询价' : `¥${player.rate ?? HOURLY_RATE}`}<small>{player.rate === null ? '' : ' / 小时'}</small></strong></div><div className="badge-serial"><span className="badge-uid">UID {player.userId || '待分配'}</span><span>豪响玩</span></div></div>
}
interface HangingCompanionProps {
  person:Companion; index:number; width:number; height:number; game:string; level:string;
  featured?:boolean; selected?:boolean; onActivate?:()=>void; onSwipe?:(direction:number)=>void; interactive?:boolean; animate?:boolean; selectionLocked?:boolean; single?:boolean;
  sharedMotion?:React.RefObject<BadgeRackMotion>; onDragMotion?:(motion:BadgeDragMotion)=>void; suspensionY?:number;
}
function HangingCompanion({person,index,width,height,game,level,featured=false,selected=false,onActivate,onSwipe,interactive=true,animate,selectionLocked=false,single=false,sharedMotion,onDragMotion,suspensionY}:HangingCompanionProps) {
  const palette = React.useMemo(()=>{
    const styles = typeof document === 'undefined' ? null : getComputedStyle(document.documentElement)
    return {male:styles?.getPropertyValue('--brand-blue').trim() || '#4387F4',female:styles?.getPropertyValue('--brand-red').trim() || '#DC3848',unknown:styles?.getPropertyValue('--brand-subtle').trim() || '#8391A5'}
  },[])
  return <LanyardBadge className={`companion-lanyard companion-lanyard-${person.gender || 'unknown'}`} settleOnMount interactive={interactive} animate={animate} sharedMotion={sharedMotion} onDragMotion={onDragMotion} suspensionY={suspensionY} disableFlip flipButton={false} onActivate={onActivate} onSwipe={onSwipe} selected={selected} ariaLabel={interactive?single?`${person.name}，拼单陪玩已确定`:selectionLocked?`${person.name}，系统已选中，左右滑动查看工牌`:`选择${person.name}，点击选择，左右滑动切换`:undefined} cardWidth={width} height={`${height}px`} strapText="一起开局" strapLabel={person.shop} strapColor={palette[person.gender || 'unknown']} inkColor="#FFFFFF" front={<div style={{width:176,height:264,transform:`scale(${width/176})`,transformOrigin:'top left'}}><BadgeFront player={person} game={game} level={level} index={index} featured={featured}/></div>}/>
}
function BadgeRack() {
  return <svg className="badge-rack-rail" viewBox="0 0 480 90" fill="none" aria-hidden="true">
    <defs><linearGradient id="badge-rack-metal" x1="0" y1="14" x2="0" y2="58" gradientUnits="userSpaceOnUse"><stop stopColor="#fcfdff"/><stop offset=".38" stopColor="#9eabbc"/><stop offset=".55" stopColor="#dbe2ed"/><stop offset="1" stopColor="#7e8da2"/></linearGradient></defs>
    <path d="M-48 54 Q240 -8 528 54" stroke="#60718c" strokeOpacity=".13" strokeWidth="12" transform="translate(0 4)"/>
    <path d="M-48 54 Q240 -8 528 54" stroke="url(#badge-rack-metal)" strokeWidth="8"/>
    <path d="M-48 52 Q240 -10 528 52" stroke="#fff" strokeOpacity=".82" strokeWidth="1.5"/>
    {[{x:28,y:39},{x:182,y:24},{x:298,y:24},{x:452,y:39}].map(({x,y})=><ellipse key={x} cx={x} cy={y} rx="5" ry="3.5" fill="#ced7e4" stroke="#78899f" strokeWidth="1"/>)}
  </svg>
}

export default function CompanionBadges({players,responders=[],selected,onToggle,game,level,active=true,selectionLocked=false,single=false}:CompanionBadgesProps) {
  const [cardWidth,setCardWidth] = React.useState(176)
  const [stageHeight,setStageHeight] = React.useState(480)
  const [stageWidth,setStageWidth] = React.useState(480)
  const [matchedFocus,setMatchedFocus] = React.useState(0)
  const displayOnly = responders.length === 0
  const { rigRef, motion, drag, nudge } = useBadgeRackMotion()
  const { cards, focused:starFocus, hold, move:rotate } = useRotatingBadgeRack(players.length, stageWidth, active && displayOnly)
  const host = React.useRef<HTMLDivElement>(null)
  const swipeStart = React.useRef<{id:number;x:number;y:number}|null>(null)
  const pointerHeld = React.useRef(false)
  const pendingFocus = React.useRef<number|null>(null)
  const focused = displayOnly ? starFocus : Math.min(matchedFocus, responders.length - 1)
  const shownPlayers = displayOnly ? players : responders

  React.useEffect(() => {
    const element = host.current
    if (!element) return
    const observer = new ResizeObserver(([entry]) => {
      const {height,width} = entry.contentRect
      if (height < 1 || width < 1) return
      setStageHeight(height)
      setStageWidth(width)
      setCardWidth(Math.max(1,Math.min(260,width*.56,Math.floor((height*.84-24)/1.9))))
    })
    observer.observe(element)
    return () => observer.disconnect()
  }, [])

  React.useEffect(() => {
    if (!responders.length) return
    if (pointerHeld.current) pendingFocus.current = responders.length - 1
    else { setMatchedFocus(responders.length - 1); nudge(.5) }
  }, [responders.length,nudge])

  const move = React.useCallback((direction:number) => {
    nudge(direction)
    if (displayOnly) rotate(direction)
    else setMatchedFocus(index => (index + direction + responders.length) % responders.length)
  }, [displayOnly,responders.length,nudge,rotate])

  const release = () => {
    pointerHeld.current = false
    hold(false)
    drag({x:0,y:0,dragging:false})
    if (pendingFocus.current !== null) {
      setMatchedFocus(pendingFocus.current)
      pendingFocus.current = null
      nudge(.5)
    }
  }

  return <div className="badge-browser">
    <div className={`matched-carousel ${displayOnly?'star-display-rack':'matched-selection-rack'}`} role="region"
      aria-label={single ? `${shownPlayers[0]?.name || '陪玩'}，拼单陪玩已确定` : displayOnly?'明星工牌展示，自动轮播，仅供欣赏':selectionLocked?`${responders.length}位陪玩已由系统选中，左右滑动查看工牌`:`${responders.length}位陪玩已响应，左右滑动，点击工牌选择`} tabIndex={0}
      onPointerDownCapture={event => { if (event.button === 0) { pointerHeld.current = true; hold(true) } }}
      onPointerUpCapture={release}
      onPointerCancelCapture={release}
      onPointerDown={event => {
        if (event.button > 0 || (event.target as HTMLElement).closest('[role="button"]')) return
        swipeStart.current = {id:event.pointerId,x:event.clientX,y:event.clientY}
        event.currentTarget.setPointerCapture(event.pointerId)
        drag({x:0,y:0,dragging:true})
      }}
      onPointerMove={event => {
        const start = swipeStart.current
        if (start?.id === event.pointerId) drag({x:(event.clientX-start.x)/Math.max(1,stageWidth*.5),y:(event.clientY-start.y)/Math.max(1,stageHeight*.5),dragging:true})
      }}
      onPointerUp={event => {
        const start = swipeStart.current
        swipeStart.current = null
        if (start?.id === event.pointerId && Math.abs(event.clientX-start.x)>45 && Math.abs(event.clientX-start.x)>Math.abs(event.clientY-start.y)) move(event.clientX<start.x?1:-1)
      }}
      onPointerCancel={() => { swipeStart.current = null }}
      onLostPointerCapture={() => { swipeStart.current = null; release() }}
      onKeyDown={event => {
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
          event.preventDefault()
          move(event.key === 'ArrowRight'?1:-1)
        }
      }}>
      <div ref={rigRef} className="badge-rack-rig">
        <BadgeRack/>
        {shownPlayers.map((person,index) => {
          let offset = index - focused
          if (offset > shownPlayers.length / 2) offset -= shownPlayers.length
          if (offset < -shownPlayers.length / 2) offset += shownPlayers.length
          const centered = offset === 0
          const visible = Math.abs(offset) <= 1
          return <div key={`${displayOnly?'star':'matched'}-${person.userId||person.name}`}
            ref={displayOnly ? element => { cards.current[index] = element } : undefined}
            className={displayOnly?'rotating-rack-card':`rack-carousel-card ${centered?'is-focused':'is-side'}`}
            aria-hidden={!centered} inert={displayOnly || !centered}
            style={displayOnly?undefined:{'--card-offset':offset,'--card-scale':centered?1:.82,'--card-y':centered?0:18,'--card-turn':-Math.sign(offset)*12,'--badge-side-depth':centered?0:1,'--badge-edge-angle':offset<0?'100deg':'260deg',opacity:visible?(centered?1:.88):0,zIndex:centered?3:1,pointerEvents:centered?'auto':'none'} as React.CSSProperties}>
            <HangingCompanion person={person} index={index} width={cardWidth} height={stageHeight} game={game} level={displayOnly?'':level}
              featured={displayOnly} selected={!displayOnly && selected.includes(person.userId || person.name)}
              onActivate={displayOnly || selectionLocked?undefined:() => onToggle(person)} onSwipe={displayOnly || single?undefined:move} selectionLocked={selectionLocked} single={single}
              sharedMotion={motion} onDragMotion={drag} suspensionY={24} interactive={!displayOnly && centered} animate={active && visible}/>
          </div>
        })}
        {!single && !displayOnly && responders.length === 1 && [-1,1].map(direction => <div key={`pending-${direction}`} className={`matched-ghost matched-ghost-${direction<0?'left':'right'}`} aria-hidden="true" inert>
          <div className="pending-ghost"><span className="pending-ghost-strap"/><div className="pending-ghost-card" style={{width:cardWidth,height:cardWidth*1.5}}>
            <small>豪响玩</small><span className="pending-ghost-avatar"/><span className="pending-ghost-line"/><span className="pending-ghost-line short"/>
          </div></div>
        </div>)}
      </div>
    </div>
    <div ref={host} className="badge-stage-measure" aria-hidden="true"/>
  </div>
}
