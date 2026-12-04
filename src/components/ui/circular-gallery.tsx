import * as React from 'react'
export interface GalleryItem { common:string; binomial:string; photo:{url:string;text:string;pos?:string;by:string} }
interface CircularGalleryProps extends React.HTMLAttributes<HTMLDivElement> {
  items:GalleryItem[]; radius?:number; autoRotateSpeed?:number;
  renderItem?:(item:GalleryItem,index:number)=>React.ReactNode;
}
/** Circular 3D gallery adapted from the supplied template for a fixed mobile viewport. */
export const CircularGallery=React.forwardRef<HTMLDivElement,CircularGalleryProps>(function CircularGallery({items,radius=240,autoRotateSpeed=.02,renderItem,className='',...props},ref){
  const [rotation,setRotation]=React.useState(0),[reduced,setReduced]=React.useState(false)
  const drag=React.useRef<{id:number;x:number;rotation:number}|null>(null)
  const pauseUntil=React.useRef(0)
  React.useEffect(()=>{const query=matchMedia('(prefers-reduced-motion: reduce)');const update=()=>setReduced(query.matches);update();query.addEventListener('change',update);return()=>query.removeEventListener('change',update)},[])
  React.useEffect(()=>{if(reduced||autoRotateSpeed===0)return;let frame=0,last=performance.now();const tick=(now:number)=>{const elapsed=Math.min(50,now-last);last=now;if(!drag.current&&now>pauseUntil.current)setRotation(value=>value+autoRotateSpeed*elapsed*.06);frame=requestAnimationFrame(tick)};frame=requestAnimationFrame(tick);return()=>cancelAnimationFrame(frame)},[reduced,autoRotateSpeed])
  const step=360/Math.max(1,items.length)
  return <div {...props} ref={ref} role="region" aria-label="明星陪玩环形展示，可左右拖动" tabIndex={0} className={`circular-gallery ${className}`} style={{perspective:'1200px'}} onPointerDown={e=>{if(e.button>0)return;drag.current={id:e.pointerId,x:e.clientX,rotation};e.currentTarget.setPointerCapture(e.pointerId)}} onPointerMove={e=>{if(drag.current?.id===e.pointerId)setRotation(drag.current.rotation+(e.clientX-drag.current.x)*.35)}} onPointerUp={()=>{drag.current=null;pauseUntil.current=performance.now()+1500}} onPointerCancel={()=>{drag.current=null}} onKeyDown={e=>{if(e.key==='ArrowLeft'||e.key==='ArrowRight'){e.preventDefault();pauseUntil.current=performance.now()+2500;setRotation(value=>value+(e.key==='ArrowRight'?-step:step))}}}>
    <div className="circular-gallery-ring" style={{transform:`translateZ(-${radius}px) rotateY(${rotation}deg)`}}>
      {items.map((item,index)=>{const angle=index*step,relative=((angle+rotation)%360+360)%360,distance=Math.min(relative,360-relative);return <div key={item.photo.url} role="group" aria-label={item.common} className="circular-gallery-item" style={{transform:`rotateY(${angle}deg) translateZ(${radius}px)`,opacity:Math.max(.25,1-distance/210)}}>{renderItem?renderItem(item,index):<div className="circular-gallery-photo"><img src={item.photo.url} alt={item.photo.text} draggable={false} style={{objectPosition:item.photo.pos||'center'}}/><div><h2>{item.common}</h2><em>{item.binomial}</em><p>{item.photo.by}</p></div></div>}</div>})}
    </div>
  </div>
})
