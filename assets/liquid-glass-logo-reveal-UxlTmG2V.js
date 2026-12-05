import{r as F,j as X}from"./react-runtime-B5cPmIIh.js";import{Q as ee}from"./index-DQiL8YRH.js";function te(t,e){const a=e*e,o=1e20,s=new Float64Array(a),l=new Float64Array(a);for(let r=0;r<a;r++){const h=t[r*4+3],v=h>=250?1:h<=5?0:h/255;if(v===1)s[r]=0,l[r]=o;else if(v===0)s[r]=o,l[r]=0;else{const d=.5-v;s[r]=d>0?d*d:0,l[r]=d<0?d*d:0}}const i=new Float64Array(e),m=new Float64Array(e+1),n=new Uint32Array(e);for(const r of[s,l]){for(let h=0;h<e;h++)V(r,h,e,e,i,n,m,o);for(let h=0;h<e;h++)V(r,h*e,1,e,i,n,m,o)}const c=new Float32Array(a);for(let r=0;r<a;r++)c[r]=(Math.sqrt(s[r])-Math.sqrt(l[r]))/e;return c}function V(t,e,a,o,s,l,i,m){l[0]=0,i[0]=-m,i[1]=m,s[0]=t[e];for(let n=1,c=0,r=0;n<o;n++){s[n]=t[e+n*a];do{const h=l[c];r=(s[n]-s[h]+n*n-h*h)/(n-h)/2}while(r<=i[c]&&--c>-1);c++,l[c]=n,i[c]=r,i[c+1]=m}for(let n=0,c=0;n<o;n++){for(;i[c+1]<n;)c++;const r=l[c];t[e+n*a]=s[r]+(n-r)*(n-r)}}const j={tileSize:256,logoScale:.7,finalScale:.69,logoOffset:[0,0],iconPlate:!1,keepPlate:!1,originalColors:!1,colorProtection:0,opticalDepth:1.1,dispersion:1.7,colorBleed:1.25,doubleBevel:1,bevelWidth:.14,corner:4.8,cornerPull:2.1,cornerWidth:2.2,cornerFocus:.58,edgeSmear:2.85,stretch:0,tilt:.35,bulge:1,specular:1,halo:0,shadow:1,ripple:1,bounce:0,response:.42,startSize:.2,startZoom:2.6,glide:2.3,present:2.4,drift:.12,swell:.5,focus:1,sheen:1,lightTurn:.9,hold:1,background:"#e9e9eb",plateColor:"#ffffff",logoColor:"#0e1428"},oe={light:j,dark:{...j,logoScale:.72,finalScale:1,iconPlate:!0,halo:1,shadow:0,ripple:.5,startZoom:1.6,drift:.05,opticalDepth:.75,bevelWidth:.22,dispersion:.9,colorBleed:.45,corner:5,cornerPull:1.4,edgeSmear:1.2,tilt:0,cornerWidth:1.2,cornerFocus:.4,background:"#000000",plateColor:"#05070b",logoColor:"#ffffff"}},p=1024,N=.75;function ae(t){return new Promise((e,a)=>{const o=new Image;t.startsWith("data:")||(o.crossOrigin="anonymous"),o.onload=()=>e(o),o.onerror=()=>a(new Error("GlassIconReveal: the logo could not be loaded")),o.src=t})}function le(t){return t.trimStart().startsWith("<")}function re(t){const e=new DOMParser().parseFromString(t,"image/svg+xml").documentElement;if(!e||e.nodeName.toLowerCase()!=="svg")throw new Error("GlassIconReveal: the SVG could not be read");let a=parseFloat(e.getAttribute("width")||""),o=parseFloat(e.getAttribute("height")||"");const s=(e.getAttribute("viewBox")||"").split(/[\s,]+/).map(Number);s.length===4&&s[2]>0&&s[3]>0&&([a,o]=[s[2],s[3]]),a>0&&o>0||(a=o=100);const l=p/Math.max(a,o);e.setAttribute("width",String(Math.round(a*l))),e.setAttribute("height",String(Math.round(o*l)));const i=new XMLSerializer().serializeToString(e).replace(/currentColor/g,"#ffffff");return"data:image/svg+xml;charset=utf-8,"+encodeURIComponent(i)}const Q=t=>le(t)?re(t):t;function ne(t,e,a){const o=document.createElement("canvas");o.width=o.height=p;const s=o.getContext("2d",{willReadFrequently:!0}),l=Math.min(p/e,p/a),i=(p-e*l)/2,m=(p-a*l)/2;s.drawImage(t,i,m,e*l,a*l);const n=s.getImageData(0,0,p,p).data;let c=!0;for(let u=3;u<n.length;u+=4*97)if(n[u]<250){c=!1;break}const r=[n[0],n[1],n[2]],h=(u,w,x)=>Math.min(1,Math.max(0,(Math.hypot(u-r[0],w-r[1],x-r[2])/441-.08)/.2));let v=p,d=p,f=-1,b=-1;for(let u=0;u<p;u++)for(let w=0;w<p;w++){const x=(u*p+w)*4;(c?h(n[x],n[x+1],n[x+2])*255:n[x+3])>8&&(w<v&&(v=w),w>f&&(f=w),u<d&&(d=u),u>b&&(b=u))}if(f<0)throw new Error("GlassIconReveal: the logo is empty");const g=f-v+1,k=b-d+1,R=p*N/Math.max(g,k),A=document.createElement("canvas");A.width=A.height=p;const y=A.getContext("2d",{willReadFrequently:!0});if(y.imageSmoothingQuality="high",y.drawImage(t,p/2-(v+g/2-i)*R,p/2-(d+k/2-m)*R,e*l*R,a*l*R),c){const u=y.getImageData(0,0,p,p),w=u.data;for(let x=0;x<w.length;x+=4)w[x+3]=Math.round(w[x+3]*h(w[x],w[x+1],w[x+2]));y.putImageData(u,0,0)}return A}function se(t){const e=t.getContext("2d",{willReadFrequently:!0}).getImageData(0,0,p,p).data;return te(e,p)}const z=new Map;function ie(t){let e=z.get(t);return e||(e=ae(Q(t)).then(a=>{const o=ne(a,a.naturalWidth||p,a.naturalHeight||p);return{canvas:o,sdf:se(o)}}),z.set(t,e),e.catch(()=>z.delete(t))),e}const ce=`#version 300 es
in vec2 aPos;
void main() { gl_Position = vec4(aPos, 0.0, 1.0); }`,ue=`#version 300 es
precision highp float;
out vec4 outColor;

uniform vec2 uCenter;      // device px, GL coords
uniform float uTile;       // tile size, device px
uniform sampler2D uSdf;    // signed distance, texture units, + outside
uniform sampler2D uCol;    // premultiplied colour, mipmapped
uniform float uTexSize;
uniform float uBoxFrac;

uniform float uPlateScale; // plate size relative to the tile
uniform float uShapeN;     // superellipse exponent: 2 = circle
uniform float uCornerN;    // final exponent, used by the ghost
uniform float uOptics;     // 1 = full refraction, 0 = flat
uniform float uPlateAlpha; // 1 = glass shown, 0 = bare logo
uniform float uLogoHalf;   // logo half size in plate units (zoom included)
uniform vec2 uLogoOff;     // logo centre, plate units
uniform float uBold;       // stroke swell, in logo half-size units
uniform float uBlur;       // edge softness, plate units
uniform float uFrost;      // milky lift inside a young bubble
uniform float uDome;       // lens bulge height
uniform float uDrop;       // 1 while the glass is a round droplet, 0 once it has spread into the tile
uniform float uPinch;      // the face's stretch toward its corners, at the rim
uniform float uTilt;       // extra stretch of the rising diagonal's corners (0–1)
uniform float uRim;
uniform float uHalo;
uniform float uShadow;
uniform float uGhost;
uniform float uRipR;       // ripple radius, plate sizes
uniform float uRipA;
uniform float uBare;       // 1 once the logo may show without glass (the ending)
uniform float uReach;      // the rim band's full width, plate units
uniform float uCornerPull; // how much harder the corners pull than the sides
uniform float uStreak;     // how far a corner smears content along the rim, in band widths
uniform float uWiden;      // how much wider the folding band grows toward the corners
uniform float uSlab;       // how far the slab stands above the logo, plate units
uniform float uEtaSpread;  // index spread across the spectrum (red highest)
uniform float uFocus;      // how far in along the diagonal a corner focuses, plate units
uniform float uFocusK;     // how quickly the view slides back from the focus across the band
uniform float uFocusSplit; // how much further in red meets than violet, plate units
uniform float uRimLine;    // how far across the band the sight line takes to turn in to the focus
uniform float uCornerOn;   // 0 while the glass is round, 1 once it has spread into the tile
uniform float uDissolve;   // 0 → 1 as the glass lets go of the logo
uniform float uGlow;       // colour bleed in the rim, plate units on screen
uniform float uFaceDisp;   // lateral colour across the face
uniform float uVivid;      // chroma lift of the dispersed light

uniform float uDisp;
uniform float uDouble;
uniform float uBevelW;
uniform float uSpec;
uniform float uIconPlate;
uniform float uUseColor;
uniform float uColorProtection;
uniform float uLightScene; // 1 = light backdrop, 0 = dark
uniform float uLightGlass; // the same for what the glass sits on (the plate, when there is one)
uniform float uKeep;       // 1 = the glass settles into a flat plate instead of letting go of it
uniform float uSheen;      // strength of the light band crossing the face
uniform float uSweep;      // where that band is, plate sizes along its diagonal
uniform float uLightAng;   // how far the rim light has turned, radians

uniform vec3 uBg;
uniform vec3 uPlateCol;
uniform vec3 uLogoCol;

float px; // one device pixel in plate units

vec2 rot(vec2 v, float a) { float c = cos(a), s = sin(a); return vec2(c * v.x - s * v.y, s * v.x + c * v.y); }

// aa: footprint of one screen pixel at q, plate units.
vec4 logoAt(vec2 q, float blur, float aa) {
  float L = uLogoHalf;
  float k = 0.5 * uBoxFrac / L;
  vec2 uv = vec2(0.5 + (q.x - uLogoOff.x) * k, 0.5 - (q.y - uLogoOff.y) * k);
  float d = texture(uSdf, uv).r / k;
  float w = 0.75 * aa + blur;
  float a = 1.0 - smoothstep(-w, w, d - uBold * L);
  vec3 c = uLogoCol;
  if (uUseColor > 0.5) {
    float lod = log2(max(1.0, w * k * uTexSize));
    vec4 c0 = textureLod(uCol, uv, lod);
    vec4 c1 = textureLod(uCol, uv, lod + 3.0);
    vec4 c2 = textureLod(uCol, uv, 7.0);
    c = c2.rgb / max(c2.a, 1e-4);
    c = mix(c, c1.rgb / max(c1.a, 1e-4), smoothstep(0.0, 0.06, c1.a));
    c = mix(c, c0.rgb / max(c0.a, 1e-4), smoothstep(0.02, 0.3, c0.a));
  }
  return vec4(c, a);
}

// Superellipse field. Returns signed distance (plate units, − inside); g = 1 on the rim.
float shape(vec2 p, float scale, float n, out vec2 nOut, out float g, out vec2 dg) {
  vec2 pp = p / scale;
  vec2 a = max(abs(pp), vec2(1e-6));
  g = pow(pow(a.x, n) + pow(a.y, n), 1.0 / n);
  dg = sign(pp) * pow(a, vec2(n - 1.0)) * pow(max(g, 1e-6), 1.0 - n);
  float dgl = max(length(dg), 1e-6);
  nOut = dg / dgl;
  return (g - 1.0) / dgl * scale;
}

// Curvature radius (plate units) of the shape's contour through p.
float contourRadius(vec2 p, float scale, float n) {
  vec2 a = max(abs(p / scale), vec2(1e-4));
  vec2 a1 = pow(a, vec2(n - 1.0));
  vec2 a2 = pow(a, vec2(n - 2.0));
  float k = (n - 1.0) * (a2.x * a1.y * a1.y + a2.y * a1.x * a1.x) / pow(max(dot(a1, a1), 1e-30), 1.5);
  return scale / max(k, 1e-3);
}

// Where the glass at x = s / bwF across its rounded edge looks: a slab uSlab above the logo with a
// quarter-round edge of radius bwF. A straight-down sight line bends inward by Snell's law, so the
// outer rim looks deepest and the view eases back to the face across the edge.
vec2 refractSample(float x, float bwF, float eta, float R, vec2 dirOut, vec2 p, float dome, float offMul) {
  float u = clamp(1.0 - x, 0.0, 0.995);
  float th = asin(u), thr = asin(u / eta);
  float z = uSlab + bwF * sqrt(1.0 - u * u);
  float off = offMul * z * tan(th - thr);
  off = off / (1.0 + off / (6.0 * R));
  return p - (dirOut * off + p * dome) * uOptics;
}

float gauss(float x, float c, float w) { float d = (x - c) / w; return exp(-0.5 * d * d); }
float band(float x, float a, float b, float w) { return smoothstep(a - w, a, x) * (1.0 - smoothstep(b, b + w, x)); }

// Visible spectrum, red (0) to violet (1).
float bump(float x, float c, float w) { float d = (x - c) / w; return exp(-0.5 * d * d); }
vec3 spectrum(float x) {
  return vec3(bump(x, 0.34, 0.2) + 0.08 * bump(x, 0.93, 0.05), bump(x, 0.58, 0.1), bump(x, 0.8, 0.11));
}

float hash(vec2 p) { return fract(sin(dot(p, vec2(12.9898, 78.233))) * 43758.5453); }

void main() {
  px = 2.0 / uTile;
  vec2 p = (gl_FragCoord.xy - uCenter) * px;

  vec4 lg = logoAt(p, uBlur, px);
  vec3 plain = mix(uBg, lg.rgb, lg.a * uBare);

  vec2 nOut, dg; float g;
  float sd = shape(p, uPlateScale, uShapeN, nOut, g, dg);
  float s = -sd;
  float bw = max(uBevelW, 0.004) * uPlateScale;
  float x = clamp(s / bw, 0.0, 1.0);
  float R = contourRadius(p, uPlateScale, uShapeN);
  vec2 pq = p * p;
  float diag = 4.0 * pq.x * pq.y / max((pq.x + pq.y) * (pq.x + pq.y), 1e-6);
  float tilt = mix(1.0 - uTilt, 1.0, smoothstep(-0.02, 0.02, p.x * p.y));
  float pinchPart = uPinch * min(g * g, 1.0) * diag * diag * tilt;
  float dome = uDome * (1.0 - min(g * g, 1.0)) + pinchPart;
  vec2 dirOut = normalize(mix(nOut, p / max(length(p), 1e-4), 0.2));
  // Rounded corners curve both ways, so they draw content in from deeper than the sides.
  float cornerness = max(smoothstep(0.1, 0.9, 4.0 * nOut.x * nOut.x * nOut.y * nOut.y), smoothstep(0.15, 0.75, diag));
  float offMul = 1.0 + 0.4 * max(uCornerPull - 1.0, 0.0) * tilt * cornerness * uCornerOn;
  // Around a corner every sight line meets at one focus a little way in along the diagonal.
  vec2 focus = sign(p) * (pow(0.5, 1.0 / uShapeN) - uFocus * 0.70710678) * uPlateScale;
  float focusW = tilt * cornerness * uOptics * uCornerOn;
  float bwF = max(uReach, 0.004) * (1.0 + uWiden * tilt * cornerness * uCornerOn);
  float xf = clamp(s / bwF, 0.0, 1.0);
  // Footprint of one pixel after refraction, measured in uniform control flow.
  vec2 qc = refractSample(xf, bwF, 1.5, R, dirOut, p, dome, offMul);
  float foot = max(max(length(dFdx(qc)), length(dFdy(qc))), 0.25 * px);

  // Backdrop: anticipation ghost, ripple, soft lift shadow and glow.
  vec3 bg = uBg;
  vec3 lift = mix(uBg + vec3(0.06), mix(uBg, vec3(1.0), 0.55), uLightScene);
  if (uGhost > 0.001) {
    vec2 gn, gdg; float gg;
    float gsd = shape(p, 1.0, uCornerN, gn, gg, gdg);
    bg = mix(bg, lift, uGhost * 0.12 * (1.0 - smoothstep(-0.16, 0.14, gsd)));
    bg *= 1.0 - uGhost * 0.03 * uLightScene * exp(-max(gsd, 0.0) / 0.12) * step(0.0, gsd);
  }
  float outside = max(sd, 0.0);
  if (uRipA > 0.001) {
    float d0 = (uRipR - 1.0) * uPlateScale;
    float rx = (sd - d0) / 0.022;
    float ring = exp(-rx * rx);
    bg += uRipA * ring * (0.04 * (0.55 + 0.45 * dot(nOut, normalize(vec2(-0.5, 0.8))))) * mix(0.5, 1.0, uLightScene);
    bg -= uRipA * 0.016 * uLightScene * exp(-(rx - 1.6) * (rx - 1.6));
  }
  float shadowFall = max(sd, 0.0) / (0.9 * uPlateScale);
  bg *= 1.0 - uShadow * 0.03 * exp(-shadowFall * shadowFall) * step(0.0, sd);
  vec3 haloCol = mix(vec3(0.62, 0.69, 0.80), vec3(1.0), uLightScene);
  bg = mix(bg, haloCol, clamp(uHalo * (0.30 * exp(-outside / (0.025 * uPlateScale)) + 0.07 * exp(-outside / (0.12 * uPlateScale))), 0.0, 1.0) * step(0.0, sd));

  vec3 col = bg;
  float soft = px + uBlur * 0.8 + 0.06 * uDissolve * (1.0 - uKeep) * uPlateScale;
  if (sd < soft) {
    // Lighting surface: a superellipse quarter, flat toward the face and steep at the rim.
    float y1 = 1.0 - x;
    const float K = 2.6;
    float base1 = max(1.0 - pow(y1, K), 1e-4);
    float db = min(pow(y1, K - 1.0) * pow(base1, 1.0 / K - 1.0), 25.0);
    // A second, lower step just inside the first draws the faint inner line.
    float s1 = bw * 0.62;
    float w2 = bw * 0.22;
    float t2 = clamp((s - s1) / w2, -1.0, 1.0);
    float dh2 = uDouble * bw * 0.16;
    float dd = dh2 * 0.5 * cos(t2 * 1.5707963) * 1.5707963 / w2 * step(abs(t2), 0.999);
    vec2 gDome = -uDome * 2.0 * g * dg * step(g, 1.0);
    vec2 grad = -(db + dd) * nOut + gDome;

    vec3 back = mix(uBg, uPlateCol, uIconPlate);
    vec3 liftG = mix(back + vec3(0.06), mix(back, vec3(1.0), 0.55), uLightGlass);
    float rblur = uBlur + 0.05 * length(qc - p) + min(uGlow * uOptics * (1.0 - xf) * foot / px, 0.04);

    // Each wavelength refracts by its own index, so everything the edge draws in fans into colour
    // while the face stays crisp. Around a corner the samples also smear along the rim.
    float cornerW = smoothstep(0.1, 0.9, 4.0 * nOut.x * nOut.x * nOut.y * nOut.y);
    float streak = 0.35 * uStreak * bw * mix(0.15, 1.0, cornerW) * pow(1.0 - xf, 1.5) * uOptics;
    vec2 tangent = vec2(-nOut.y, nOut.x);
    vec3 acc = vec3(0.0), wsum = vec3(0.0);
    for (int i = 0; i < 20; i++) {
      float lam = (float(i) + 0.5) / 20.0;
      float c = uDisp * (1.0 - 2.0 * lam);
      vec2 along = tangent * (streak * 2.0 * (fract(float(i) * 0.618034 + 0.31) - 0.5));
      float cf = uDisp * (1.0 - 2.0 * lam) * (lam > 0.5 ? 1.0 : 0.5);
      vec2 sp = refractSample(xf, bwF, 1.5 + uEtaSpread * c, R, dirOut, p + along,
                              dome + pinchPart * 0.3 * c, offMul);
      vec2 focusL = focus - sign(p) * (0.70710678 * uFocusSplit * c * uPlateScale);
      float wFocus = pow(1.0 - xf, uFocusK) * smoothstep(0.0, uRimLine * (1.0 + 0.6 * c), xf);
      sp = mix(sp, mix(p + along, focusL, wFocus), focusW);
      float faceOnly = smoothstep(0.7, 1.0, xf) * uOptics;
      sp *= 1.0 + uFaceDisp * cf * faceOnly;
      vec4 l = logoAt(sp, rblur + 0.12 * streak + uFaceDisp * 0.5 * max(c, 0.0) * faceOnly, foot);
      vec3 w = spectrum(lam);
      acc += mix(back, l.rgb, l.a) * w;
      wsum += w;
    }
    vec3 trans = acc / wsum;
    float tl = dot(trans, vec3(0.2126, 0.7152, 0.0722));
    trans = clamp(tl + (trans - tl) * (1.0 + uVivid * uOptics), 0.0, 1.0);
    // A young droplet is milky; the haze only ever lightens.
    float hazeLum = dot(trans, vec3(0.2126, 0.7152, 0.0722));
    float hazeGate = mix(1.0 - smoothstep(0.25, 0.75, hazeLum), smoothstep(0.25, 0.75, hazeLum), uLightGlass);
    trans = mix(trans, liftG, uFrost * 0.45 * hazeGate);

    float glassAmt = pow(1.0 - uDissolve, 1.5);
    float lit = uSpec * glassAmt;
    vec3 rimCol = mix(vec3(0.80, 0.87, 0.97), vec3(1.0), uLightGlass);

    // Light backdrop: the thick edge glows softly white over a clear face, with a hairline that is
    // bright along the top and right and a thin dark silhouette down the left and bottom.
    float sc = uPlateScale;
    float tLum = dot(trans, vec3(0.2126, 0.7152, 0.0722));
    float lightOnly = smoothstep(0.35, 0.85, tLum);
    float hw = smoothstep(-0.85, 0.5, dot(nOut, rot(vec2(0.5, 0.866), uLightAng)));
    float tileBand = band(s, 0.016 * sc, 0.075 * sc, 0.022 * sc);
    float dropBand = (1.0 - smoothstep(0.06 * sc, 0.13 * sc, s)) * smoothstep(0.0, 0.004 * sc, s);
    float glow = mix(0.32 * tileBand, 0.75 * dropBand, uDrop) * lightOnly;
    float edgeLine = gauss(s, 0.005 * sc, 0.0045 * sc);
    float lip = gauss(s, 0.15 * sc, 0.007 * sc) * uDouble * (1.0 - uDrop);
    vec3 lightGlass = mix(trans, vec3(1.0), glow * glassAmt);
    lightGlass += (0.075 * hw * edgeLine + 0.06 * (0.4 + 0.6 * hw) * lip) * lit;
    lightGlass *= 1.0 - 0.05 * (1.0 - hw) * edgeLine * glassAmt * (1.0 - uDrop);
    lightGlass = mix(lightGlass, vec3(1.0), 0.55 * uDrop * glassAmt * edgeLine);

    // Dark backdrop: a cool rim light that grows toward the steep edge, and a small key highlight.
    vec3 Nl = normalize(vec3(-grad, 1.0));
    float edge = 1.0 - Nl.z;
    vec2 ldir = rot(normalize(vec2(-0.62, 0.78)), uLightAng);
    float side = dot(nOut, ldir);
    float fres = pow(edge, 1.5);
    vec3 rim = rimCol * fres * (0.35 + 0.65 * max(side, -side * 0.8)) * uRim * 0.65;
    vec3 Hv = normalize(normalize(vec3(-0.45, 0.6, 0.66)) + vec3(0.0, 0.0, 1.0));
    float spc = pow(max(dot(Nl, Hv), 0.0), 140.0) * 0.8 * smoothstep(0.0, 0.25, y1);
    vec3 darkGlass = trans * (1.0 - 0.25 * fres) + (rim + vec3(spc)) * lit;
    darkGlass = mix(darkGlass, rimCol, uDrop * 0.4 * uSpec * (1.0 - smoothstep(0.0, 0.1 * uPlateScale, s)));
    vec3 glass = mix(darkGlass, lightGlass, uLightGlass);

    // While the glass holds the logo a soft band of light crosses the face, brightest near the rim.
    float sweepD = dot(p / uPlateScale, normalize(vec2(0.8, 0.6))) - uSweep;
    float sheen = uSheen * glassAmt * exp(-sweepD * sweepD / 0.03) * (0.55 + 0.45 * (1.0 - x));
    glass = mix(glass, vec3(1.0), sheen * mix(0.22, 0.42, uLightGlass));

    float cov = clamp(0.5 - sd / soft, 0.0, 1.0);
    col = mix(bg, glass, cov);
  }

  vec3 outc = mix(plain, col, uPlateAlpha);
  // Keep the coloured symbol crisp inside the clear face. Blue plate shading,
  // frosting and the moving light band must not recolour its original pixels.
  float clearFace = smoothstep(0.10, 0.28, -sd / max(uPlateScale, 0.001));
  outc = mix(outc, lg.rgb, lg.a * clearFace * uUseColor * uColorProtection);
  outc += (hash(gl_FragCoord.xy) - 0.5) / 255.0;
  outColor = vec4(outc, 1.0);
}`;function $(t){const e=t.getContext("webgl2",{antialias:!1,premultipliedAlpha:!1});if(!e)return null;const a=(f,b)=>{const g=e.createShader(f);if(e.shaderSource(g,b),e.compileShader(g),!e.getShaderParameter(g,e.COMPILE_STATUS))throw new Error(e.getShaderInfoLog(g)||"shader");return g},o=e.createProgram();if(e.attachShader(o,a(e.VERTEX_SHADER,ce)),e.attachShader(o,a(e.FRAGMENT_SHADER,ue)),e.linkProgram(o),!e.getProgramParameter(o,e.LINK_STATUS))throw new Error(e.getProgramInfoLog(o)||"program");e.useProgram(o),e.bindBuffer(e.ARRAY_BUFFER,e.createBuffer()),e.bufferData(e.ARRAY_BUFFER,new Float32Array([-1,-1,3,-1,-1,3]),e.STATIC_DRAW);const s=e.getAttribLocation(o,"aPos");e.enableVertexAttribArray(s),e.vertexAttribPointer(s,2,e.FLOAT,!1,0,0);const l={},i=e.getProgramParameter(o,e.ACTIVE_UNIFORMS);for(let f=0;f<i;f++){const b=e.getActiveUniform(o,f);l[b.name]=e.getUniformLocation(o,b.name)}const m=e.createTexture(),n=e.createTexture();e.uniform1i(l.uSdf,0),e.uniform1i(l.uCol,1);let c=!1;const r=f=>{e.texParameteri(e.TEXTURE_2D,e.TEXTURE_MIN_FILTER,f),e.texParameteri(e.TEXTURE_2D,e.TEXTURE_MAG_FILTER,e.LINEAR),e.texParameteri(e.TEXTURE_2D,e.TEXTURE_WRAP_S,e.CLAMP_TO_EDGE),e.texParameteri(e.TEXTURE_2D,e.TEXTURE_WRAP_T,e.CLAMP_TO_EDGE)};function h(f){e.activeTexture(e.TEXTURE0),e.bindTexture(e.TEXTURE_2D,m),e.pixelStorei(e.UNPACK_PREMULTIPLY_ALPHA_WEBGL,!1),e.texImage2D(e.TEXTURE_2D,0,e.R16F,p,p,0,e.RED,e.FLOAT,f.sdf),r(e.LINEAR),e.activeTexture(e.TEXTURE1),e.bindTexture(e.TEXTURE_2D,n),e.pixelStorei(e.UNPACK_PREMULTIPLY_ALPHA_WEBGL,!0),e.texImage2D(e.TEXTURE_2D,0,e.RGBA8,e.RGBA,e.UNSIGNED_BYTE,f.canvas),e.pixelStorei(e.UNPACK_PREMULTIPLY_ALPHA_WEBGL,!1),e.generateMipmap(e.TEXTURE_2D),r(e.LINEAR_MIPMAP_LINEAR),c=!0}function v(f,b,g,k){if(c){e.viewport(0,0,b,g),e.uniform2f(l.uCenter,b/2,g/2),e.uniform1f(l.uTile,k),e.uniform1f(l.uTexSize,p),e.uniform1f(l.uBoxFrac,N);for(const R in f){const A=f[R];typeof A=="number"&&l[R]&&e.uniform1f(l[R],A)}e.uniform3fv(l.uBg,f.uBg),e.uniform3fv(l.uPlateCol,f.uPlateCol),e.uniform3fv(l.uLogoCol,f.uLogoCol),e.uniform2fv(l.uLogoOff,f.uLogoOff),e.drawArrays(e.TRIANGLES,0,3)}}function d(){var f;(f=e.getExtension("WEBGL_lose_context"))==null||f.loseContext()}return{setLogo:h,render:v,dispose:d}}const fe=1.1,H=.5,he=t=>t.present+fe,q=t=>t<0?0:t>1?1:t,P=(t,e,a)=>t+(e-t)*a,C=(t,e,a)=>{const o=q((a-t)/(e-t));return o*o*(3-2*o)},K=(t,e,a)=>{const o=q((a-t)/(e-t));return o*o*o*(o*(o*6-15)+10)};function W(t){let e=t.replace("#","");e.length===3&&(e=e.replace(/./g,"$&$&"));const a=parseInt(e.slice(0,6),16)||0;return[(a>>16&255)/255,(a>>8&255)/255,(a&255)/255]}const Y=([t,e,a])=>.2126*t+.7152*e+.0722*a;function T(t,e,a){if(t<=0)return 0;const o=2*Math.PI/e;if(a>=1)return 1-Math.exp(-o*t)*(1+o*t);const s=o*Math.sqrt(1-a*a);return 1-Math.exp(-a*o*t)*(Math.cos(s*t)+a*o/s*Math.sin(s*t))}const Z=new Map;function J(t,e,a){const o=`${t}/${e}/${a}`;let s=Z.get(o);if(s===void 0){let l=0,i=3;for(let m=0;m<40;m++){const n=(l+i)/2;T(n,e,a)<t?l=n:i=n}Z.set(o,s=i)}return s}function de(t,e,a=0){const o=e.present,s=e.keepPlate?1:0,l=1-e.bounce,i=T(t+.01,e.response,l),m=J(.85,e.response,l)-.01,n=J(.92,e.response,l)-.01,c=T(t-n,.4,1),r=1-C(.05,1,c),h=C(0,.08,t),v=e.drift*T(t-.3,2.2,1),d=.25*T(t,.7,1)+.75*K(0,e.glide,t),f=T(t-.5,2.4,1),b=T(t-o,.95,1),g=T(t-o-.05,.65,1),k=.15*e.bulge*(1-C(.4,.95,i)),R=(1+(e.startZoom-1)*(1-d))*(1-.045*f)*P(1,e.finalScale,b)*(1-.06*a),A=P(e.bevelWidth,Math.max(e.bevelWidth,.4),r),y=P(e.startSize,1,i)*(1+v)*(1+.14*g*(1-s))*(1-s*(.03*g+.06*a)),u=W(e.background);return{uPlateScale:y,uShapeN:P(2,e.corner,c),uCornerN:e.corner,uOptics:1-C(.55,1,g),uPlateAlpha:s?h*(1-a):h*(1-C(.45,1,g)),uLogoHalf:e.logoScale*R,uLogoOff:[e.logoOffset[0]*R,e.logoOffset[1]*R],uKeep:s,uSheen:e.sheen,uSweep:P(-1.6,1.6,K(.9,o-.1,t)),uLightAng:e.lightTurn*K(.4,o+.4,t),uBold:e.swell*.03*(1-d),uBlur:e.focus*.05*(1-C(.3,.95,i))+.03*a,uFrost:e.focus*(1-C(.5,.95,i)),uPinch:.38*e.stretch*C(.1,.9,c)*C(.75,.97,d),uTilt:e.tilt,uDome:k,uDrop:r,uRim:1+.8*r,uHalo:e.halo*(.5+.5*r)*(1-s*g),uShadow:Math.max(e.shadow*C(.45,.8,i)*(1-C(0,.6,c)),.8*e.shadow*s*g),uGhost:C(0,.03,t)*(1-C(.04,.08,t)),uRipR:1+.9*Math.max(0,t-m),uRipA:e.ripple*C(m,m+.06,t)*Math.exp(-Math.max(0,t-m)/.6),uBare:(1-s)*C(o-.25,o,t)*(1-a),uReach:A*y,uCornerPull:e.cornerPull,uStreak:e.edgeSmear,uWiden:e.cornerWidth,uSlab:.3*e.opticalDepth,uEtaSpread:.06,uFocus:e.cornerFocus,uFocusK:1,uFocusSplit:.056*e.colorBleed,uRimLine:.09,uCornerOn:C(.35,1,c),uGlow:.012*e.colorBleed,uFaceDisp:.012*e.dispersion,uVivid:.85,uDissolve:g,uDisp:e.dispersion,uDouble:e.doubleBevel,uBevelW:A*(1-g),uSpec:e.specular,uIconPlate:e.iconPlate?1:0,uUseColor:e.originalColors?1:0,uColorProtection:e.colorProtection,uLightScene:Y(u)>.5?1:0,uLightGlass:Y(e.iconPlate?W(e.plateColor):u)>.5?1:0,uBg:u,uPlateCol:W(e.plateColor),uLogoCol:W(e.logoColor)}}function ge({logo:t,replayToken:e=0,look:a="light",background:o,logoColor:s,plateColor:l,iconPlate:i,keepPlate:m,originalColors:n,tileSize:c,logoScale:r,finalScale:h,logoOffset:v,loop:d=!0,hold:f,speed:b=1,time:g,tuning:k,label:R="Logo",className:A,style:y,onClick:u,...w}){const x=F.useRef(null),O=F.useRef(null),[G,I]=F.useState(!1),D=JSON.stringify(k??{}),M=v?v.join(","):"",S=F.useMemo(()=>{const E=Object.fromEntries(Object.entries({background:o,logoColor:s,plateColor:l,iconPlate:i,keepPlate:m,originalColors:n,tileSize:c,logoScale:r,finalScale:h,hold:f}).filter(([,U])=>U!==void 0));return M&&(E.logoOffset=M.split(",").map(Number)),{...oe[a],...E,...JSON.parse(D)}},[a,o,s,l,i,m,n,c,r,h,f,M,D]),_=F.useRef({settings:S,loop:d,speed:b,time:g});_.current={settings:S,loop:d,speed:b,time:g},F.useEffect(()=>{const L=x.current;if(!L)return;const E=me(L,_);if(!E){I(!0);return}return O.current=E,()=>{O.current=null,E.dispose()}},[]),F.useEffect(()=>{var L;(L=O.current)==null||L.invalidate()},[S,d,b,g]),F.useEffect(()=>{let L=!1;return ie(t).then(E=>{var U;L||(U=O.current)==null||U.setLogo(E)},E=>console.error(E)),()=>{L=!0}},[t]),F.useEffect(()=>{var L;e>0&&((L=O.current)==null||L.replay())},[e]);const B=F.useMemo(()=>G?Q(t):"",[G,t]);return X.jsx("div",{ref:x,role:"img","aria-label":R,className:ee("relative isolate cursor-pointer overflow-hidden select-none",A),style:{backgroundColor:G&&S.iconPlate?S.plateColor:S.background,...y},onClick:L=>{var E;(E=O.current)==null||E.replay(),u==null||u(L)},...w,children:G&&X.jsx("span",{"aria-hidden":!0,className:"absolute inset-0 m-auto block",style:{width:S.tileSize*S.logoScale*S.finalScale*N,height:S.tileSize*S.logoScale*S.finalScale*N,maxWidth:"40%",maxHeight:"40%",backgroundColor:S.originalColors?"transparent":S.logoColor,backgroundImage:S.originalColors?`url("${B}")`:void 0,backgroundSize:"contain",backgroundRepeat:"no-repeat",backgroundPosition:"center",maskImage:S.originalColors?"none":`url("${B}")`,WebkitMaskImage:S.originalColors?"none":`url("${B}")`,maskSize:"contain",WebkitMaskSize:"contain",maskRepeat:"no-repeat",WebkitMaskRepeat:"no-repeat",maskPosition:"center",WebkitMaskPosition:"center"}})})}function me(t,e){const a=document.createElement("canvas");a.setAttribute("aria-hidden","true"),a.style.cssText="position:absolute;inset:0;width:100%;height:100%;display:block",t.appendChild(a);let o=null;try{o=$(a)}catch(u){console.error(u)}if(!o)return a.remove(),null;const s=window.matchMedia("(prefers-reduced-motion: reduce)").matches;let l=null,i=s?1.4:0,m=!s,n=0,c=0,r=!0,h=!1,v=!1,d=0,f=0;function b(u){d=0;const w=Math.min(.1,(u-f)/1e3);f=u;const{settings:x,loop:O,speed:G,time:I}=e.current,D=he(x);if(I!==void 0)m=!1,i=I,c=q((I-D-Math.max(.05,x.hold))/H);else if(m&&l)if(n>0){n-=w;const M=c;c=q(1-n/H),n<=0&&(n=0,c=0,i=0),(c!==M||i===0)&&(r=!0)}else i+=w*G,i>=D&&(i=D,O?n=Math.max(.05,x.hold)+H:m=!1),r=!0;if(r&&l&&o&&!v){const M=Math.min(window.devicePixelRatio||1,2),S=a.clientWidth,_=a.clientHeight,B=Math.max(1,Math.round(S*M)),L=Math.max(1,Math.round(_*M));(a.width!==B||a.height!==L)&&(a.width=B,a.height=L);const E=Math.min(x.tileSize,Math.min(S,_)/1.75);o.render(de(Math.min(i,D),x,c),B,L,E*M),r=!1}h&&m&&l&&!v&&(d=requestAnimationFrame(b))}function g(){d||!h||v||(f=performance.now(),d=requestAnimationFrame(b))}const k=new IntersectionObserver(([u])=>{h=u.isIntersecting,h?g():d&&(cancelAnimationFrame(d),d=0)});k.observe(t);const R=new ResizeObserver(()=>{r=!0,g()});R.observe(t);const A=u=>{u.preventDefault(),v=!0},y=()=>{v=!1;try{o=$(a),o&&l&&o.setLogo(l)}catch(u){console.error(u)}r=!0,g()};return a.addEventListener("webglcontextlost",A),a.addEventListener("webglcontextrestored",y),{setLogo(u){l=u,o==null||o.setLogo(u),s||(i=0,m=!0,n=0,c=0),r=!0,g()},replay(){s||(i=0,m=!0,n=0,c=0,r=!0,g())},invalidate(){r=!0,g()},dispose(){d&&cancelAnimationFrame(d),k.disconnect(),R.disconnect(),a.removeEventListener("webglcontextlost",A),a.removeEventListener("webglcontextrestored",y),o==null||o.dispose(),a.remove()}}}const pe='<svg xmlns="http://www.w3.org/2000/svg" viewBox="247.7 247.8 330.4 330.4"><path fill-rule="evenodd" d="M543.595 247.8C562.596 247.8 578 263.209 578 282.217V492.158C578 494.06 576.46 495.6 574.559 495.6H471.345C469.445 495.6 467.906 497.141 467.906 499.042V574.758C467.906 576.66 466.364 578.2 464.464 578.2H282.12C263.118 578.2 247.714 562.791 247.714 543.783V499.499C247.714 497.081 248.988 494.84 251.061 493.597L374.676 419.4C377.484 417.714 376.542 413.562 373.535 413.054L372.915 413H251.156C249.254 413 247.714 411.46 247.714 409.558V333.842C247.714 331.941 249.254 330.4 251.156 330.4H381.893C383.792 330.4 385.334 328.86 385.334 326.958V251.242C385.334 249.341 386.874 247.8 388.773 247.8H543.595ZM388.773 330.4C386.874 330.4 385.334 331.941 385.334 333.842V492.158C385.334 494.06 386.874 495.6 388.773 495.6H464.464C466.364 495.6 467.906 494.06 467.906 492.158V333.842C467.906 331.941 466.364 330.4 464.464 330.4H388.773Z"/></svg>';function we({tuning:t,...e}){return X.jsx(ge,{logo:pe,label:"21st.dev",look:"light",logoColor:"#0045ff",logoScale:.6,finalScale:.8,...e,tuning:{startZoom:2.3,...t}})}export{ge as GlassIconReveal,we as GlassReveal21st,we as default};
