/* Ruang Baca Spatial Library, an original dependency-free WebGL1 book renderer.
   Each object comprises independent UV mapped front, spine, back, page block and edges.
   Offline implementation chosen due to lack of a locally vendorable Three.js distribution.
   No flat card or pre-rendered scene is used for the actual gallery. */
(()=>{'use strict';
const host=document.querySelector('[data-spatial-library]'); if(!host)return;
const initial=JSON.parse(document.getElementById('rb-books-json').textContent||'[]');
const canvas=host.querySelector('canvas'),status=host.querySelector('[data-scene-status]'),fallback=host.querySelector('.gallery-fallback'),controls=host.querySelector('[data-gallery-filters]');
const previous=host.querySelector('[data-previous]'),next=host.querySelector('[data-next]'),detail=host.querySelector('[data-focused-book]');
let frameId=null, ready=false, stopped=false;
function invalidate(){if(ready && !stopped && !document.hidden && frameId===null)frameId=requestAnimationFrame(frame);}
const reduced=matchMedia('(prefers-reduced-motion: reduce)').matches;
let items=initial.slice(),selected=Math.min(4,Math.floor(initial.length/2)),position=Math.min(4,Math.floor(initial.length/2)),goal=Math.min(4,Math.floor(initial.length/2)),drag=false,moved=false,startX=0,startPos=0,lastX=0,lastT=0,velocity=0,touchTarget=null,activeFilter='all',focusPending=false;
const categories=[...new Set(initial.map(x=>x.category))];
for(const cat of ['all',...categories]){let b=document.createElement('button');b.type='button';b.textContent=cat==='all'?'Semua':cat;b.dataset.category=cat;b.className='gallery-filter'+(cat==='all'?' is-active':'');controls.appendChild(b);}
function updateMeta(){invalidate();if(!items.length){detail.textContent='Tidak ada buku';return;}const i=Math.max(0,Math.min(items.length-1,Math.round(goal))),book=items[i];selected=i;detail.querySelector('strong').textContent=book.title;detail.querySelector('small').textContent=book.author;detail.querySelector('a').href=book.link;host.querySelector('[data-gallery-position]').textContent=String(i+1).padStart(2,'0')+' / '+String(items.length).padStart(2,'0');if(host.classList.contains('without-webgl'))scrollFallback();}
function scrollFallback(){const target=fallback.children[selected];if(target){fallback.scrollTo({left:Math.max(0,target.offsetLeft-fallback.offsetLeft-fallback.clientWidth/2+target.clientWidth/2),behavior:reduced?'instant':'smooth'});}}
function select(i){goal=Math.max(0,Math.min(items.length-1,i));if(reduced)position=goal;updateMeta();}
controls.addEventListener('click',e=>{const b=e.target.closest('button[data-category]');if(!b)return; if(b.dataset.category==='all' && host.dataset.serverFiltered==='1'){window.location.href='index.php?page=katalog';return;}activeFilter=b.dataset.category;items=initial.filter(x=>activeFilter==='all'||x.category===activeFilter);controls.querySelectorAll('button').forEach(x=>x.classList.toggle('is-active',x===b));position=goal=Math.floor(Math.max(0,items.length-1)/2);updateMeta();populateFallback();});
previous.addEventListener('click',()=>select(Math.round(goal)-1));next.addEventListener('click',()=>select(Math.round(goal)+1));
function populateFallback(){fallback.replaceChildren();items.forEach((b,i)=>{const a=document.createElement('a');a.href=b.link;a.className='fallback-book';a.innerHTML='<img loading="lazy" alt="" src="'+b.cover+'"><span></span>';a.querySelector('span').textContent=b.title;fallback.appendChild(a)});}
populateFallback();updateMeta();
function pointerDown(e){if(!items.length)return;drag=true;moved=false;focusPending=false;startX=lastX=e.clientX;startPos=position;lastT=performance.now();velocity=0;canvas.setPointerCapture?.(e.pointerId);host.classList.add('is-dragging');}
function pointerMove(e){if(!drag)return;invalidate();let dx=e.clientX-startX;if(Math.abs(dx)>5)moved=true;position=Math.max(-.65,Math.min(items.length-.35,startPos-dx/92));goal=position;let t=performance.now();if(t-lastT>8){velocity=(lastX-e.clientX)/(t-lastT)*14;lastT=t;lastX=e.clientX;}}
function pointerUp(e){if(!drag)return;drag=false;host.classList.remove('is-dragging');let wasMoved=moved;if(wasMoved){select(Math.round(position+Math.max(-1,Math.min(1,velocity*.26))));} else {const rect=canvas.getBoundingClientRect();const nx=(e.clientX-rect.left-rect.width/2);const pitch=rect.width>780?78:Math.max(40,rect.width*.083);const approx=Math.round(position+nx/pitch);if(Math.abs(nx)<pitch*.57){const b=items[Math.round(goal)];if(b){host.classList.add('is-opening');setTimeout(()=>{location.href=b.link},reduced?0:520);}} else select(approx);} }
canvas.addEventListener('pointerdown',pointerDown);canvas.addEventListener('pointermove',pointerMove);canvas.addEventListener('pointerup',pointerUp);canvas.addEventListener('pointercancel',()=>{drag=false;select(Math.round(position));});
host.addEventListener('keydown',e=>{if(e.target.closest('input,textarea,select'))return;if(e.key==='ArrowLeft'||e.key==='ArrowRight'){e.preventDefault();select(Math.round(goal)+(e.key==='ArrowRight'?1:-1));} if(e.key==='Enter'&&e.target===canvas){let b=items[Math.round(goal)];if(b)location.href=b.link;}});
let gl;try{gl=canvas.getContext('webgl',{alpha:true,antialias:true,depth:true,preserveDrawingBuffer:false,powerPreference:'default'});}catch(e){}
if(!gl){host.classList.add('without-webgl');host.tabIndex=0;host.setAttribute('aria-label','Galeri buku. Gunakan tombol panah untuk memilih, atau gulir sampul dan tekan Enter untuk membuka.');scrollFallback();status.textContent='Galeri alternatif tersedia';return;}
const vs=`attribute vec3 aPosition;attribute vec3 aNormal;attribute vec2 aUv;uniform mat4 uMvp;uniform mat4 uModel;varying vec2 vUv;varying float vLight;varying vec3 vPos;void main(){vec3 n=normalize(mat3(uModel)*aNormal);vec3 key=normalize(vec3(-.65,1.0,1.9));float diffuse=max(dot(n,key),0.0);vLight=.40+diffuse*.54;vUv=aUv;vec4 wp=uModel*vec4(aPosition,1.);vPos=wp.xyz;gl_Position=uMvp*vec4(aPosition,1.);}`;
const fs=`precision mediump float;uniform sampler2D uTexture;uniform float uKind;varying vec2 vUv;varying float vLight;varying vec3 vPos;void main(){vec4 color=texture2D(uTexture,vUv);float bevel=.9+.1*smoothstep(0.,.035,min(vUv.x,1.-vUv.x));float shine=pow(max(0.,1.-abs(vUv.x-.82)*2.3),8.)*.11;vec3 shaded=color.rgb*(vLight*bevel+shine);if(uKind>1.5)shaded*=.85;gl_FragColor=vec4(shaded,1.);}`;
function shader(kind,source){let s=gl.createShader(kind);gl.shaderSource(s,source);gl.compileShader(s);if(!gl.getShaderParameter(s,gl.COMPILE_STATUS))throw Error(gl.getShaderInfoLog(s));return s}
let program;try{program=gl.createProgram();gl.attachShader(program,shader(gl.VERTEX_SHADER,vs));gl.attachShader(program,shader(gl.FRAGMENT_SHADER,fs));gl.linkProgram(program);if(!gl.getProgramParameter(program,gl.LINK_STATUS))throw Error(gl.getProgramInfoLog(program));}catch(e){console.warn('Book gallery:',e);host.classList.add('without-webgl');status.textContent='Galeri alternatif tersedia';return;}
gl.useProgram(program);const aPos=gl.getAttribLocation(program,'aPosition'),aNormal=gl.getAttribLocation(program,'aNormal'),aUv=gl.getAttribLocation(program,'aUv');const uMvp=gl.getUniformLocation(program,'uMvp'),uModel=gl.getUniformLocation(program,'uModel'),uTexture=gl.getUniformLocation(program,'uTexture'),uKind=gl.getUniformLocation(program,'uKind');
// Each UV face is a real rectangle in 3D; book dimensions: width=1.15, height=1.90, depth=.16.
const W=.59,H=.96,D=.093;
const planes=[
 {name:'cover',normal:[0,0,1],corners:[[-W,-H,D],[W,-H,D],[W,H,D],[-W,H,D]]},
 {name:'back',normal:[0,0,-1],corners:[[W,-H,-D],[-W,-H,-D],[-W,H,-D],[W,H,-D]]},
 {name:'spine',normal:[-1,0,0],corners:[[-W,-H,-D],[-W,-H,D],[-W,H,D],[-W,H,-D]]},
 {name:'page',normal:[1,0,0],corners:[[W,-H,D],[W,-H,-D],[W,H,-D],[W,H,D]]},
 {name:'page',normal:[0,1,0],corners:[[-W,H,D],[W,H,D],[W,H,-D],[-W,H,-D]]},
 {name:'page',normal:[0,-1,0],corners:[[-W,-H,-D],[W,-H,-D],[W,-H,D],[-W,-H,D]]}
];
let mesh=[];for(const surface of planes){const uv=[[0,1],[1,1],[1,0],[0,0]];const output=[];for(const n of [0,1,2,0,2,3])output.push(...surface.corners[n],...surface.normal,...uv[n]);const buff=gl.createBuffer();gl.bindBuffer(gl.ARRAY_BUFFER,buff);gl.bufferData(gl.ARRAY_BUFFER,new Float32Array(output),gl.STATIC_DRAW);mesh.push({...surface,buffer:buff});}
function texture(url){const t=gl.createTexture();gl.bindTexture(gl.TEXTURE_2D,t);gl.texImage2D(gl.TEXTURE_2D,0,gl.RGBA,1,1,0,gl.RGBA,gl.UNSIGNED_BYTE,new Uint8Array([150,136,115,255]));gl.texParameteri(gl.TEXTURE_2D,gl.TEXTURE_MIN_FILTER,gl.LINEAR);gl.texParameteri(gl.TEXTURE_2D,gl.TEXTURE_MAG_FILTER,gl.LINEAR);gl.texParameteri(gl.TEXTURE_2D,gl.TEXTURE_WRAP_S,gl.CLAMP_TO_EDGE);gl.texParameteri(gl.TEXTURE_2D,gl.TEXTURE_WRAP_T,gl.CLAMP_TO_EDGE);let img=new Image();img.onload=()=>{gl.bindTexture(gl.TEXTURE_2D,t);gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL,false);gl.texImage2D(gl.TEXTURE_2D,0,gl.RGBA,gl.RGBA,gl.UNSIGNED_BYTE,img);invalidate();};img.onerror=()=>{};img.src=url;return t;}
let textures=new Map();function tex(path){if(!textures.has(path))textures.set(path,texture(path));return textures.get(path)}
const pageTex=tex('assets/img/sampul/pages.jpg');
function ident(){return [1,0,0,0,0,1,0,0,0,0,1,0,0,0,0,1]}
function mul(a,b){let c=new Array(16).fill(0);for(let j=0;j<4;j++)for(let i=0;i<4;i++)for(let k=0;k<4;k++)c[j*4+i]+=a[k*4+i]*b[j*4+k];return c}
function trans(x,y,z){let m=ident();m[12]=x;m[13]=y;m[14]=z;return m}
function rotateY(t){let c=Math.cos(t),s=Math.sin(t);return [c,0,-s,0,0,1,0,0,s,0,c,0,0,0,0,1]}
function rotateX(t){let c=Math.cos(t),s=Math.sin(t);return [1,0,0,0,0,c,s,0,0,-s,c,0,0,0,0,1]}
function scale(s){let m=ident();m[0]=m[5]=m[10]=s;return m}
function proj(aspect){let f=1/Math.tan(44*Math.PI/360),z0=.1,z1=100;return [f/aspect,0,0,0,0,f,0,0,0,0,(z1+z0)/(z0-z1),-1,0,0,2*z1*z0/(z0-z1),0]}
let last=performance.now(),w=0,h=0;function resize(){let r=canvas.getBoundingClientRect(),d=Math.min(devicePixelRatio||1,innerWidth<768?1.25:1.5);let nw=Math.max(1,Math.round(r.width*d)),nh=Math.max(1,Math.round(r.height*d));if(nw!==w||nh!==h){w=canvas.width=nw;h=canvas.height=nh;gl.viewport(0,0,w,h);}};
function frame(now){frameId=null;if(stopped || document.hidden)return;let dt=Math.min(40,now-last)/16.66;last=now;resize();if(!drag){position+=(goal-position)*(reduced?1:1-Math.pow(.81,dt));}
gl.clearColor(0,0,0,0);gl.clearDepth(1);gl.enable(gl.DEPTH_TEST);gl.depthFunc(gl.LEQUAL);gl.disable(gl.CULL_FACE);gl.clear(gl.COLOR_BUFFER_BIT|gl.DEPTH_BUFFER_BIT);
let rect=canvas.getBoundingClientRect(),aspect=Math.max(.25,rect.width/rect.height),baseProj=proj(aspect),cam=trans(0,-.09,-5.8),pv=mul(baseProj,cam);
let bookScale=rect.width<520?.88:rect.width<860?.94:1.12;let step=rect.width<520?.60:rect.width<860?.71:.82;
const render=[];items.forEach((book,i)=>{let dx=i-position;if(Math.abs(dx)>10)return;let active=Math.max(0,1-Math.abs(dx)*1.45);let y=dx*.095-.10+active*.02;let z=dx*.11+active*.32;let x=dx*step;const rot=.38+dx*.022-active*.12,sc=bookScale*(1+active*.09);render.push({book,x,y,z,rot,sc,index:i});});
render.sort((a,b)=>a.z-b.z);
for(const b of render){const model=mul(mul(mul(trans(b.x,b.y,b.z),rotateY(b.rot)),rotateX(-.02)),scale(b.sc));gl.uniformMatrix4fv(uModel,false,new Float32Array(model));gl.uniformMatrix4fv(uMvp,false,new Float32Array(mul(pv,model)));
 for(const surface of mesh){let path=surface.name==='page'?'assets/img/sampul/pages.jpg':b.book[surface.name];gl.activeTexture(gl.TEXTURE0);gl.bindTexture(gl.TEXTURE_2D,tex(path));gl.uniform1i(uTexture,0);gl.uniform1f(uKind,surface.name==='page'?2:0);gl.bindBuffer(gl.ARRAY_BUFFER,surface.buffer);gl.enableVertexAttribArray(aPos);gl.vertexAttribPointer(aPos,3,gl.FLOAT,false,32,0);gl.enableVertexAttribArray(aNormal);gl.vertexAttribPointer(aNormal,3,gl.FLOAT,false,32,12);gl.enableVertexAttribArray(aUv);gl.vertexAttribPointer(aUv,2,gl.FLOAT,false,32,24);gl.drawArrays(gl.TRIANGLES,0,6);}
}
if(Math.abs(goal-position)>.001)invalidate();}
canvas.addEventListener('webglcontextlost',e=>{e.preventDefault();stopped=true;host.classList.add('without-webgl');scrollFallback();});
status.textContent='Galeri 3D interaktif siap';ready=true;invalidate();
const observer=new ResizeObserver(invalidate);observer.observe(canvas);
document.addEventListener('visibilitychange',()=>{if(document.hidden && frameId!==null){cancelAnimationFrame(frameId);frameId=null;}else invalidate();});
window.addEventListener('pagehide',()=>{stopped=true;if(frameId!==null)cancelAnimationFrame(frameId);observer.disconnect();for(const t of textures.values())gl.deleteTexture(t);for(const surface of mesh)gl.deleteBuffer(surface.buffer);gl.deleteProgram(program);},{once:true});
window.addEventListener('pageshow',event=>{if(event.persisted)location.reload();});
})();
