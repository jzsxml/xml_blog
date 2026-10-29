import{n as e}from"./rolldown-runtime-Dd_uD5pT.js";var t=e({bindSwipe:()=>u,createBar:()=>a,createCanvas:()=>l,createOverlay:()=>o,createStage:()=>s,readBest:()=>r,saveBest:()=>i,useGameStyles:()=>c}),n=`games:best:`;function r(e){try{return Number(window.localStorage.getItem(`${n}${e}`))||0}catch{return 0}}function i(e,t){let i=r(e);if(t<=i)return i;try{window.localStorage.setItem(`${n}${e}`,String(t))}catch{}return t}function a(e=[]){let t=document.createElement(`div`);t.className=`flex flex-wrap items-center justify-between gap-3`;let n=document.createElement(`div`);n.className=`flex flex-wrap items-center gap-2`;let r=new Map;e.forEach(([e,t,i])=>{let a=document.createElement(`div`);a.className=`rounded-xl bg-slate-100 px-3 py-1.5`;let o=document.createElement(`span`);o.className=`text-[11px] text-slate-400`,o.textContent=`${t} `;let s=document.createElement(`span`);s.className=`font-mono text-sm font-semibold text-slate-700`,s.textContent=String(i??0),a.append(o,s),n.append(a),r.set(e,s)});let i=document.createElement(`div`);return i.className=`flex flex-wrap items-center gap-2`,t.append(n,i),{element:t,actions:i,set(e,t){let n=r.get(e);n&&(n.textContent=String(t))},button(e,t,{primary:n=!1}={}){let r=document.createElement(`button`);return r.type=`button`,r.className=n?`tool-btn`:`tool-chip`,r.textContent=e,r.addEventListener(`click`,t),i.append(r),r}}}function o(e){let t=document.createElement(`div`);t.className=`absolute inset-0 z-10 hidden place-items-center rounded-2xl bg-slate-900/55 p-4 text-center backdrop-blur-sm`;let n=document.createElement(`div`);n.className=`w-full max-w-xs rounded-2xl bg-white p-6 shadow-xl`;let r=document.createElement(`p`);r.className=`text-lg font-semibold text-slate-900`;let i=document.createElement(`p`);i.className=`mt-2 text-sm leading-relaxed text-slate-500`;let a=document.createElement(`button`);return a.type=`button`,a.className=`tool-btn mt-4 w-full justify-center`,n.append(r,i,a),t.append(n),e.append(t),{element:t,card:n,show({heading:e,message:n=``,label:o=`再来一局`,onAction:s}){r.textContent=e,i.textContent=n,a.textContent=o,t.classList.remove(`hidden`),t.classList.add(`grid`),a.onclick=()=>{t.classList.add(`hidden`),t.classList.remove(`grid`),s?.()}},hide(){t.classList.add(`hidden`),t.classList.remove(`grid`)}}}function s(e){let t=document.createElement(`div`);return t.className=`relative mx-auto flex w-full max-w-xl flex-col items-center gap-4 rounded-2xl bg-slate-50 p-4 sm:p-6`,e.append(t),t}function c(e,t=``){if(typeof document>`u`||(document.querySelector(`[data-game-stage]`)?.setAttribute(`data-active-game`,e),t===``))return;let n=`data-game-style-${e}`;if(document.head.querySelector(`[${n}]`))return;let r=document.createElement(`style`);r.setAttribute(n,``),r.textContent=t,document.head.append(r)}function l(e,{width:t=800,height:n=600,className:r=``}={}){let i=document.createElement(`canvas`);return i.className=`w-full max-w-xl touch-none rounded-2xl bg-slate-900 ${r}`.trim(),i.style.aspectRatio=`${t} / ${n}`,i.width=t,i.height=n,e.append(i),{canvas:i,ctx:i.getContext(`2d`),width:t,height:n}}function u(e,t){let n=0,r=0,i=e=>{let t=e.touches?.[0];t&&(n=t.clientX,r=t.clientY)},a=e=>{let i=e.changedTouches?.[0];if(!i)return;let a=i.clientX-n,o=i.clientY-r;Math.max(Math.abs(a),Math.abs(o))<24||t(Math.abs(a)>Math.abs(o)?a>0?`right`:`left`:o>0?`down`:`up`)};return e.addEventListener(`touchstart`,i,{passive:!0}),e.addEventListener(`touchend`,a,{passive:!0}),()=>{e.removeEventListener(`touchstart`,i),e.removeEventListener(`touchend`,a)}}var d=e({default:()=>C}),f=1e3,p=400,m={x:100,y:250},h={x:900,y:249.5},g={x1:875,y1:280,x2:925,y2:220},_=50,v=60,y=500,b=`
.g-archery-canvas {
    display: block;
    border-radius: 1rem;
    background: linear-gradient(#0f172a, #1e293b);
}
`,x=e=>{let t={x:m.x+250,y:m.y-400},n={x:m.x+550,y:m.y-400},r={x:m.x+800,y:m.y},i=1-e;return{x:i**3*m.x+3*i**2*e*t.x+3*i*e**2*n.x+e**3*r.x,y:i**3*m.y+3*i**2*e*t.y+3*i*e**2*n.y+e**3*r.y}},S=(e,t)=>{let n=e.x2-e.x1,r=e.y2-e.y1,i=t.x2-t.x1,a=t.y2-t.y1,o=a*n-i*r;if(o===0)return null;let s=e.x1-t.x1,c=e.y1-t.y1,l=(i*c-a*s)/o,u=(n*c-r*s)/o;return l>=0&&l<=1&&u>=0&&u<=1?{x:e.x1+l*n,y:e.y1+l*r}:null},C={id:`archery`,name:`射箭`,desc:`按住向后拉弓瞄准，松手放箭射向靶子。`,tags:[`手感`,`鼠标 / 触控`],how:[`按住（触屏按住拖动）后移动，弓会跟着你的方向和拉距变化，拉得越远弓张得越大`,`松手放箭，箭沿同一道弧线飞向靶子，命中白环算「命中」、命中靶心算「正中」`,`每次拉弓都会带一点随机抖动，所以瞄准要尽量稳；状态条会记录命中次数与最佳连续命中`],mount(e){c(`archery`,b);let t=s(e),n=a([[`hits`,`命中`,0],[`bullseye`,`正中靶心`,0],[`streak`,`当前连中`,0],[`best`,`最佳连中`,r(`archery`)]]);n.button(`重新开始`,()=>G(),{primary:!0}),t.append(n.element);let{canvas:u,ctx:d}=l(t,{width:f,height:p,className:`g-archery-canvas`}),C=document.createElement(`p`);C.className=`text-sm text-slate-500`,C.textContent=`按住拉弓，移动瞄准，松手放箭`,t.append(C);let w=o(t),T=!1,E=0,D=0,O=0,k=null,A=0,j=0,M=0,N=null,P=e=>{let t=u.getBoundingClientRect(),n=e.touches?.[0]?.clientX??e.clientX,r=e.touches?.[0]?.clientY??e.clientY;return{x:(n-t.left)/t.width*f,y:(r-t.top)/t.height*p}},F=e=>{let t=Math.min(e.x,m.x-7),n=Math.max(e.y,m.y+7),r=t-m.x,i=n-m.y;O=Math.atan2(i,r)+E,D=Math.min(Math.sqrt(r*r+i*i),_)},I=()=>{[{r:34,color:`#f8fafc`},{r:26,color:`#f4531c`},{r:18,color:`#f8fafc`},{r:10,color:`#f4531c`},{r:4,color:`#fde68a`}].forEach(e=>{d.beginPath(),d.arc(h.x,h.y,e.r,0,Math.PI*2),d.fillStyle=e.color,d.fill()})},L=()=>{let e=Math.min(Math.max(D/30,1),2),t=Math.min(m.x-1/e*D,88);d.save(),d.translate(m.x,m.y),d.rotate(O+Math.PI),d.strokeStyle=`#88ce02`,d.lineWidth=3,d.beginPath(),d.moveTo(-12,-50),d.quadraticCurveTo(0,0,-12,50),d.stroke(),d.strokeStyle=`#e2e8f0`,d.lineWidth=1.5,d.beginPath(),d.moveTo(-12,-50),d.lineTo(12-(m.x-t),0),d.lineTo(-12,50),d.stroke(),d.restore(),T&&(d.save(),d.translate(m.x-D,m.y),d.rotate(O),R(),d.restore())},R=()=>{d.strokeStyle=`#94a3b8`,d.lineWidth=2,d.beginPath(),d.moveTo(0,0),d.lineTo(v,0),d.stroke(),d.fillStyle=`#94a3b8`,d.beginPath(),d.moveTo(64,0),d.lineTo(58,2.5),d.lineTo(58,-2.5),d.closePath(),d.fill(),d.fillStyle=`#88ce02`,d.beginPath(),d.moveTo(-6,-3),d.lineTo(4,-3),d.lineTo(0,0),d.lineTo(4,3),d.lineTo(-6,3),d.closePath(),d.fill()},z=()=>{d.clearRect(0,0,f,p),d.strokeStyle=`rgb(226 232 240 / 0.18)`,d.lineWidth=3,d.beginPath(),d.moveTo(m.x,m.y),d.bezierCurveTo(m.x+250,m.y-400,m.x+550,m.y-400,m.x+800,m.y),d.stroke(),I(),L(),k&&(d.save(),d.translate(k.position.x,k.position.y),d.rotate(k.angle),R(),d.restore())},B=e=>{e===`bullseye`?(j+=1,A+=1,M+=1,C.textContent=`正中靶心！`):e===`hit`?(A+=1,M+=1,C.textContent=`命中目标！`):(M=0,C.textContent=`脱靶了，再试一次`),e!==`miss`&&(n.set(`hits`,A),n.set(`bullseye`,j)),n.set(`streak`,M),n.set(`best`,i(`archery`,M))},V=()=>{let e=performance.now(),t=E*260;k={t:0,position:x(0),angle:O};let n=r=>{let i=Math.min(1,(r-e)/y),a=i,o=x(a),s=x(Math.min(1,a+.01)),c=Math.atan2(s.y-o.y,s.x-o.x),l=t*a,u={x:o.x,y:o.y+l};k={t:a,position:u,angle:c};let d=S({x1:u.x,y1:u.y,x2:u.x+Math.cos(c)*v,y2:u.y+Math.sin(c)*v},g);if(d){k={t:a,position:u,angle:c},z();let e=d.x-h.x,t=d.y-h.y,n=Math.sqrt(e*e+t*t);B(n<7?`bullseye`:`hit`),k=null;return}if(i>=1){k=null,z(),B(`miss`);return}z(),N=window.requestAnimationFrame(n)};N=window.requestAnimationFrame(n)},H=e=>{k||(T=!0,E=Math.random()*Math.PI*.03-.015,F(P(e)),C.textContent=`移动鼠标调整方向与拉距，松手放箭`,z())},U=e=>{T&&(e.preventDefault(),F(P(e)),z())},W=()=>{T&&(T=!1,V())};u.addEventListener(`mousedown`,H),window.addEventListener(`mousemove`,U),window.addEventListener(`mouseup`,W),u.addEventListener(`touchstart`,H,{passive:!0}),window.addEventListener(`touchmove`,U,{passive:!1}),window.addEventListener(`touchend`,W);let G=()=>{window.cancelAnimationFrame(N),k=null,T=!1,A=0,j=0,M=0,E=0,D=0,n.set(`hits`,0),n.set(`bullseye`,0),n.set(`streak`,0),n.set(`best`,r(`archery`)),C.textContent=`按住拉弓，移动瞄准，松手放箭`,w.hide(),z()};return F({x:320,y:300}),G(),()=>{window.cancelAnimationFrame(N),window.removeEventListener(`mousemove`,U),window.removeEventListener(`mouseup`,W),window.removeEventListener(`touchmove`,U),window.removeEventListener(`touchend`,W)}}},w=e({default:()=>z}),T=700,E=520,D={easy:{label:`简单`,lives:5,startRocks:3,wavesToWin:3,speed:.8,fireCd:220,ufoFromWave:0,hyperspace:3,ufoFireMs:1400},medium:{label:`中等`,lives:3,startRocks:4,wavesToWin:5,speed:1,fireCd:180,ufoFromWave:3,hyperspace:1,ufoFireMs:1100},hard:{label:`困难`,lives:2,startRocks:5,wavesToWin:7,speed:1.35,fireCd:140,ufoFromWave:2,hyperspace:0,ufoFireMs:700}},O={large:40,medium:24,small:12},k={large:20,medium:50,small:100},A=1.15,j=420,M=12,N=2e3,P=3.6,F=260,I=.985,L=320,R=`
.g-asteroids-canvas {
    display: block;
    border-radius: 1rem;
    background: #0b1224;
}
`,z={id:`asteroids`,name:`小行星`,desc:`驾驶飞船击碎陨石，躲开飞碟，通关指定波数。`,tags:[`街机`,`键盘 / 触控`],how:[`← → 旋转飞船，↑ 或 W 推进（有惯性，松手会慢慢滑行），空格开火`,`陨石被击中会裂成两块更小的，大 / 中 / 小分别得 20 / 50 / 100 分；飞碟得 200 分`,`飞船撞击陨石、飞碟或被飞碟子弹击中都会掉一条命（出生有 2 秒无敌）；H 键可用「超空间」随机传送`],mount(e){c(`asteroids`,R);let t=s(e),n=a([[`score`,`得分`,0],[`lives`,`生命`,D.easy.lives],[`wave`,`波数`,1],[`hyper`,`超空间`,D.easy.hyperspace],[`best`,`最高分`,r(`asteroids`)]]),u=document.createElement(`select`);u.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(D).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=`${t.label}（${t.wavesToWin} 波）`,u.append(n)}),u.value=`medium`,n.actions.append(u);let d=n.button(`暂停`,()=>de());n.button(`重新开始`,()=>fe(),{primary:!0}),t.append(n.element);let{canvas:f,ctx:p}=l(t,{width:T,height:E,className:`g-asteroids-canvas`}),m=document.createElement(`div`);m.className=`grid w-full max-w-md grid-cols-4 gap-2`;let h=(e,t,n)=>{let r=document.createElement(`button`);return r.type=`button`,r.className=`tool-chip h-11 justify-center`,r.style.gridArea=n,r.textContent=e,m.append(r),r},g=h(`↺`,`left`),_=h(`↑`,`thrust`),v=h(`开火`,`fire`),y=h(`↻`,`right`);t.append(m);let b=document.createElement(`button`);b.type=`button`,b.className=`tool-chip`,b.textContent=`超空间传送`,t.append(b);let x=document.createElement(`p`);x.className=`text-sm text-slate-500`,x.textContent=`← → 旋转，↑ 推进，空格开火`,t.append(x);let S=o(t),C={level:`medium`,score:0,lives:3,wave:1,hyperspaceLeft:1,running:!1,paused:!1,ship:null,rocks:[],bullets:[],ufo:null,ufoBullets:[],fireCooldown:0,keys:{left:!1,right:!1,thrust:!1,fire:!1}},w=null,z=0,B=()=>D[C.level],V=(e,t)=>e<0?e+t:e>=t?e-t:e,H=(e,t,n,r)=>Math.hypot(e-n,t-r),U=(e,t,n,r,i,a)=>H(e,t,r,i)<n+a,W=()=>({x:T/2,y:E/2,vx:0,vy:0,angle:-Math.PI/2,invulnUntil:performance.now()+N,alive:!0}),G=e=>{let t=[],n=8+Math.floor(Math.random()*4);for(let r=0;r<n;r++){let i=r/n*Math.PI*2,a=e*(.75+Math.random()*.35);t.push({x:Math.cos(i)*a,y:Math.sin(i)*a})}return t},K=(e,t,n,r)=>{let i=O[e],a=Math.random()*Math.PI*2,o=(20+Math.random()*50)*r;return{size:e,x:t,y:n,vx:Math.cos(a)*o,vy:Math.sin(a)*o,radius:i,rot:Math.random()*Math.PI*2,rotSpeed:(Math.random()-.5)*1.5,verts:G(i)}},q=e=>{let t=[],n=B().speed*(1+(C.wave-1)*.08),r=C.ship,i=0;for(;t.length<e&&i<e*40;){i+=1;let e=Math.random()*T,a=Math.random()*E;r&&H(e,a,r.x,r.y)<120||t.push(K(`large`,e,a,n))}for(;t.length<e;){let e=Math.floor(Math.random()*4),r=20,i=20;e===0?(r=Math.random()*T,i=20):e===1?(r=680,i=Math.random()*E):e===2?(r=Math.random()*T,i=500):(r=20,i=Math.random()*E),t.push(K(`large`,r,i,n))}return t},ee=e=>{let t=e.size===`large`?`medium`:e.size===`medium`?`small`:null;if(!t)return[];let n=B().speed*(1+(C.wave-1)*.08)*1.15;return[K(t,e.x,e.y,n),K(t,e.x,e.y,n)]},J=()=>{n.set(`score`,C.score),n.set(`lives`,Math.max(0,C.lives)),n.set(`wave`,C.wave),n.set(`hyper`,C.hyperspaceLeft),n.set(`best`,Math.max(r(`asteroids`),C.score)),b.classList.toggle(`hidden`,B().hyperspace<=0),b.disabled=C.hyperspaceLeft<=0,b.classList.toggle(`opacity-50`,b.disabled)},te=()=>{if(!C.running||!C.ship?.alive||C.fireCooldown>0)return;let e=C.ship;C.bullets.push({x:e.x+Math.cos(e.angle)*16,y:e.y+Math.sin(e.angle)*16,vx:Math.cos(e.angle)*j+e.vx*.2,vy:Math.sin(e.angle)*j+e.vy*.2,life:A}),C.fireCooldown=B().fireCd/1e3},ne=()=>{if(!C.running||!C.ship?.alive||C.hyperspaceLeft<=0)return;let e=C.ship;for(let t=0;t<12;t++){let t=30+Math.random()*640,n=30+Math.random()*460;if(!C.rocks.some(e=>U(t,n,20,e.x,e.y,e.radius))){e.x=t,e.y=n,e.vx=0,e.vy=0,e.invulnUntil=performance.now()+N*.5;break}}--C.hyperspaceLeft,J()},re=()=>{let e=B();if(!e.ufoFromWave||C.wave<e.ufoFromWave||C.ufo||Math.random()>.008)return;let t=Math.random()<.5;C.ufo={x:t?-20:720,y:60+E*.5*Math.random(),vx:(t?1:-1)*(70+Math.random()*40)*e.speed,vy:(Math.random()-.5)*30,r:14,fireTimer:.6}},Y=()=>{if(!(performance.now()<C.ship.invulnUntil)){if(--C.lives,J(),C.bullets=[],C.ufoBullets=[],C.lives<=0){ue(!1);return}C.ship=W(),x.textContent=`被击毁，还剩 ${C.lives} 条命`}},ie=e=>{if(!C.running||C.paused)return;let t=C.ship,n=B().speed;if(C.fireCooldown>0&&(C.fireCooldown-=e),C.keys.fire&&te(),t?.alive){C.keys.left&&(t.angle-=P*e),C.keys.right&&(t.angle+=P*e),C.keys.thrust&&(t.vx+=Math.cos(t.angle)*F*n*e,t.vy+=Math.sin(t.angle)*F*n*e);let r=Math.hypot(t.vx,t.vy),i=L*n;r>i&&(t.vx=t.vx/r*i,t.vy=t.vy/r*i);let a=I**(e*60);t.vx*=a,t.vy*=a,t.x=V(t.x+t.vx*e,T),t.y=V(t.y+t.vy*e,E)}if(C.bullets=C.bullets.filter(t=>(t.life-=e,t.x=V(t.x+t.vx*e,T),t.y=V(t.y+t.vy*e,E),t.life>0)),C.rocks.forEach(t=>{t.x=V(t.x+t.vx*e,T),t.y=V(t.y+t.vy*e,E),t.rot+=t.rotSpeed*e}),re(),C.ufo){let r=C.ufo;if(r.x+=r.vx*e,r.y+=r.vy*e,(r.y<40||r.y>E*.7)&&(r.vy*=-1),r.fireTimer-=e,r.fireTimer<=0&&t){let e=Math.atan2(t.y-r.y,t.x-r.x),i=180*n;C.ufoBullets.push({x:r.x,y:r.y,vx:Math.cos(e)*i,vy:Math.sin(e)*i,life:2.2}),r.fireTimer=B().ufoFireMs/1e3}(r.x<-40||r.x>740)&&(C.ufo=null)}C.ufoBullets=C.ufoBullets.filter(t=>(t.life-=e,t.x+=t.vx*e,t.y+=t.vy*e,t.life>0&&t.x>-20&&t.x<720&&t.y>-20&&t.y<540));for(let e=C.bullets.length-1;e>=0;e--){let t=C.bullets[e],n=!1;for(let r=C.rocks.length-1;r>=0;r--){let i=C.rocks[r];if(!U(t.x,t.y,2,i.x,i.y,i.radius))continue;C.score+=k[i.size];let a=ee(i);C.rocks.splice(r,1),a.forEach(e=>C.rocks.push(e)),C.bullets.splice(e,1),n=!0,J();break}n||C.ufo&&U(t.x,t.y,2,C.ufo.x,C.ufo.y,C.ufo.r)&&(C.score+=200,C.ufo=null,C.bullets.splice(e,1),J())}if(t?.alive){for(let e of C.rocks)if(U(t.x,t.y,M,e.x,e.y,e.radius)){Y();break}if(C.running&&C.ufo&&U(t.x,t.y,M,C.ufo.x,C.ufo.y,C.ufo.r)&&Y(),C.running){for(let e of C.ufoBullets)if(U(t.x,t.y,M,e.x,e.y,3)){Y();break}}}C.running&&C.rocks.length===0&&(C.wave>=B().wavesToWin?ue(!0):(C.wave+=1,C.rocks=q(B().startRocks+(C.wave-1)),C.bullets=[],C.ufoBullets=[],C.ufo=null,C.ship.invulnUntil=performance.now()+N,J(),x.textContent=`第 ${C.wave} 波开始`))},ae=(e,t)=>{t<e.invulnUntil&&Math.floor(t/100)%2==0||(p.save(),p.translate(e.x,e.y),p.rotate(e.angle),p.strokeStyle=`#f8fafc`,p.fillStyle=`rgb(56 189 248 / 0.25)`,p.lineWidth=2,p.beginPath(),p.moveTo(16,0),p.lineTo(-12,10),p.lineTo(-8,0),p.lineTo(-12,-10),p.closePath(),p.fill(),p.stroke(),C.keys.thrust&&(p.strokeStyle=`#fbbf24`,p.beginPath(),p.moveTo(-8,0),p.lineTo(-18-Math.random()*6,0),p.stroke()),p.restore())},oe=e=>{p.save(),p.translate(e.x,e.y),p.rotate(e.rot),p.strokeStyle=`#cbd5e1`,p.lineWidth=2,p.beginPath(),e.verts.forEach((e,t)=>{t===0?p.moveTo(e.x,e.y):p.lineTo(e.x,e.y)}),p.closePath(),p.stroke(),p.restore()},se=e=>{p.save(),p.translate(e.x,e.y),p.strokeStyle=`#f472b6`,p.lineWidth=2,p.beginPath(),p.ellipse(0,0,e.r,e.r*.45,0,0,Math.PI*2),p.stroke(),p.beginPath(),p.arc(0,-e.r*.4,e.r*.55,Math.PI,0),p.stroke(),p.restore()},ce=()=>{p.clearRect(0,0,T,E),p.fillStyle=`#0b1224`,p.fillRect(0,0,T,E),p.fillStyle=`rgb(255 255 255 / 0.35)`;for(let e=0;e<40;e++)p.fillRect(e*97%T,e*53%E,1.5,1.5);let e=performance.now();C.rocks.forEach(oe),C.ufo&&se(C.ufo),p.fillStyle=`#f8fafc`,C.bullets.forEach(e=>{p.beginPath(),p.arc(e.x,e.y,2,0,Math.PI*2),p.fill()}),p.fillStyle=`#fb7185`,C.ufoBullets.forEach(e=>{p.beginPath(),p.arc(e.x,e.y,3,0,Math.PI*2),p.fill()}),C.ship?.alive&&ae(C.ship,e),C.paused&&(p.font=`700 24px system-ui, sans-serif`,p.fillStyle=`rgb(248 250 252 / 0.75)`,p.textAlign=`center`,p.fillText(`已暂停`,T/2,E/2),p.textAlign=`left`)},le=e=>{z||=e;let t=Math.min(.05,(e-z)/1e3);z=e,ie(t),ce(),w=window.requestAnimationFrame(le)},ue=e=>{C.running=!1;let t=i(`asteroids`,C.score);J(),x.textContent=e?`通关！`:`游戏结束`,S.show({heading:e?`通关 ${B().wavesToWin} 波 🎉`:`游戏结束`,message:`得分 ${C.score}，最高分 ${t}。`,label:`再来一局`,onAction:()=>fe()}),ce()},de=()=>{C.running&&(C.paused=!C.paused,d.textContent=C.paused?`继续`:`暂停`)},fe=()=>{C.level=D[u.value]?u.value:`medium`,C.score=0,C.lives=B().lives,C.wave=1,C.hyperspaceLeft=B().hyperspace,C.running=!0,C.paused=!1,C.ship=W(),C.rocks=q(B().startRocks),C.bullets=[],C.ufo=null,C.ufoBullets=[],C.fireCooldown=0,pe(),z=performance.now()};function pe(){d.textContent=`暂停`,S.hide(),J(),x.textContent=`← → 旋转，↑ 推进，空格开火`}let me=e=>{let t={ArrowLeft:`left`,ArrowRight:`right`,a:`left`,d:`right`,A:`left`,D:`right`,ArrowUp:`thrust`,w:`thrust`,W:`thrust`};if(e.key===` `||e.code===`Space`){e.preventDefault(),C.keys.fire=!0;return}if(e.key===`h`||e.key===`H`){e.preventDefault(),ne();return}if(e.key===`p`||e.key===`P`){e.preventDefault(),de();return}let n=t[e.key];n&&(e.preventDefault(),C.keys[n]=!0)},he=e=>{let t={ArrowLeft:`left`,ArrowRight:`right`,a:`left`,d:`right`,A:`left`,D:`right`,ArrowUp:`thrust`,w:`thrust`,W:`thrust`};if(e.key===` `||e.code===`Space`){C.keys.fire=!1;return}let n=t[e.key];n&&(C.keys[n]=!1)},X=(e,t)=>{[`pointerdown`,`touchstart`].forEach(n=>e.addEventListener(n,e=>{e.preventDefault(),t===`fire`?C.keys.fire=!0:C.keys[t]=!0},{passive:!1})),[`pointerup`,`pointerleave`,`touchend`,`touchcancel`].forEach(n=>e.addEventListener(n,()=>{C.keys[t]=!1}))};return X(g,`left`),X(y,`right`),X(_,`thrust`),X(v,`fire`),b.addEventListener(`click`,()=>ne()),u.addEventListener(`change`,()=>fe()),window.addEventListener(`keydown`,me),window.addEventListener(`keyup`,he),fe(),w=window.requestAnimationFrame(le),()=>{C.running=!1,window.cancelAnimationFrame(w),window.removeEventListener(`keydown`,me),window.removeEventListener(`keyup`,he)}}},B=e({default:()=>G}),V=10,H=[{id:`carrier`,name:`航母`,length:5},{id:`battleship`,name:`战列舰`,length:4},{id:`cruiser`,name:`巡洋舰`,length:3},{id:`submarine`,name:`潜艇`,length:3},{id:`destroyer`,name:`驱逐舰`,length:2}],U={easy:{label:`简单（随机射击）`},medium:{label:`中等（命中后追打四周）`},hard:{label:`困难（轴线补射 + 奇偶搜索）`}},W=`
.g-battleship-boards {
    display: grid;
    gap: 1rem;
    width: 100%;
}
@media (min-width: 640px) {
    .g-battleship-boards {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
.g-battleship-board {
    display: grid;
    grid-template-columns: repeat(10, minmax(0, 1fr));
    gap: 2px;
    width: 100%;
    border-radius: 0.75rem;
    background: var(--color-slate-300);
    padding: 3px;
}
.g-battleship-cell {
    aspect-ratio: 1 / 1;
    border: 0;
    border-radius: 3px;
    background: #0ea5e9;
    cursor: pointer;
    font-size: 0.55rem;
    line-height: 1;
    color: #fff;
    transition: background-color 0.12s ease;
}
.g-battleship-cell.is-ship {
    background: #334155;
}
.g-battleship-cell.is-miss {
    background: #7dd3fc;
}
.g-battleship-cell.is-hit {
    background: #f97316;
}
.g-battleship-cell.is-sunk {
    background: #b91c1c;
}
.g-battleship-cell.is-preview-valid {
    background: #22c55e;
}
.g-battleship-cell.is-preview-invalid {
    background: #ef4444;
}
.g-battleship-ship-chip {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    border-radius: 9999px;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    padding: 0.3rem 0.7rem;
    font-size: 0.75rem;
    color: var(--color-slate-600);
    cursor: pointer;
}
.g-battleship-ship-chip.is-placed {
    opacity: 0.45;
    cursor: default;
}
.g-battleship-ship-chip.is-selected {
    border-color: #6366f1;
    background: var(--color-indigo-50);
    color: #4338ca;
}
.g-battleship-ship-chip i {
    display: inline-block;
    width: 0.55rem;
    height: 0.55rem;
    border-radius: 2px;
    background: #334155;
}
`,G={id:`battleship`,name:`海战棋`,desc:`布阵后轮流开炮，先击沉对方全部舰船者获胜。`,tags:[`策略`,`鼠标 / 触控`],how:[`布阵阶段：点下方的舰船选中它，再点左边自己的海域放置；按 R 或点「旋转」切换横竖，双击已放的船可以拿回来`,`放好五艘船后点「开战」，然后点右侧敌方海域开炮：橙色是命中、红色是击沉、浅蓝是落空`,`先击沉对方全部舰船即获胜；三档难度对应 AI 的随机射击 / 命中后追打四周 / 轴线补射加奇偶搜索`],mount(e){c(`battleship`,W);let t=s(e),n=a([[`phase`,`阶段`,`布阵`],[`ships`,`我方存活`,H.length],[`enemy`,`敌方存活`,H.length],[`shots`,`我方开炮`,0]]),r=document.createElement(`select`);r.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(U).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,r.append(n)}),n.actions.append(r);let i=n.button(`旋转`,()=>xe()),l=n.button(`开战`,()=>Se(),{primary:!0});n.button(`重新布阵`,()=>Ce(),{primary:!0}),t.append(n.element);let u=document.createElement(`div`);u.className=`flex w-full flex-wrap gap-2`,t.append(u);let d=document.createElement(`div`);d.className=`g-battleship-boards`;let f=document.createElement(`div`);f.className=`space-y-1.5`;let p=document.createElement(`p`);p.className=`text-xs font-medium text-slate-400`,p.textContent=`我方海域（布阵时点这里放船，双击拿回）`;let m=document.createElement(`div`);m.className=`g-battleship-board`,f.append(p,m);let h=document.createElement(`div`);h.className=`space-y-1.5`;let g=document.createElement(`p`);g.className=`text-xs font-medium text-slate-400`,g.textContent=`敌方海域（点格子开炮）`;let _=document.createElement(`div`);_.className=`g-battleship-board`,h.append(g,_),d.append(f,h),t.append(d);let v=document.createElement(`p`);v.className=`text-sm text-slate-500`,v.textContent=`点下方舰船，再点自己的海域放置`,t.append(v);let y=o(t),b=`easy`,x=`placement`,S=!0,C=H[0].id,w=!0,T=!1,E=null,D=0,O=[],k=[],A=[],j=[],M=[],N=[],P=[],F=[],I=0,L=[],R=[],z=()=>Array.from({length:V},()=>Array(V).fill(null)),B=(e,t)=>e>=0&&e<V&&t>=0&&t<V,G=e=>{let t=e.slice();for(let e=t.length-1;e>0;e--){let n=Math.floor(Math.random()*(e+1));[t[e],t[n]]=[t[n],t[e]]}return t},K=(e,t,n,r)=>Array.from({length:n},(n,i)=>({row:r?e:e+i,column:r?t+i:t})),q=(e,t,n,r,i)=>K(t,n,r,i).every(t=>B(t.row,t.column)&&e[t.row][t.column]===null),ee=(e,t)=>e.find(e=>e.id===t),J=(e,t,n,r,i,a)=>{if(!q(e,r,i,n.length,a))return!1;let o=K(r,i,n.length,a);return o.forEach(t=>{e[t.row][t.column]=n.id}),t.push({...n,cells:o,hits:0,sunk:!1}),!0},te=(e,t,n)=>{let r=t.findIndex(e=>e.id===n);r<0||(t[r].cells.forEach(t=>{e[t.row][t.column]=null}),t.splice(r,1))},ne=(e,t)=>{for(let t=0;t<V;t++)for(let n=0;n<V;n++)e[t][n]=null;t.length=0;for(let n of H){let r=!1;for(let i=0;i<400&&!r;i++)r=J(e,t,n,Math.floor(Math.random()*V),Math.floor(Math.random()*V),Math.random()<.5);if(!r)return!1}return!0},re=e=>e.length>0&&e.every(e=>e.sunk),Y=(e,t,n,r,i)=>{if(n[r][i]!==null)return null;let a=e[r][i];if(!a)return n[r][i]=`miss`,{result:`miss`,ship:null};n[r][i]=`hit`;let o=ee(t,a);return o.hits+=1,o.hits>=o.length?(o.sunk=!0,o.cells.forEach(e=>{n[e.row][e.column]=`sunk`}),{result:`sunk`,ship:o}):{result:`hit`,ship:o}},ie=()=>{P=[],F=[],I=Math.random()<.5?0:1},ae=(e,t)=>[{row:e-1,column:t},{row:e+1,column:t},{row:e,column:t-1},{row:e,column:t+1}].filter(e=>B(e.row,e.column)),oe=()=>{let e=[];for(let t=0;t<V;t++)for(let n=0;n<V;n++)N[t][n]===null&&e.push({row:t,column:n});return e},se=(e,t)=>{G(ae(e,t)).forEach(e=>{N[e.row][e.column]===null&&(P.some(t=>t.row===e.row&&t.column===e.column)||P.push(e))})},ce=()=>{if(F.length<2)return null;let e=F.map(e=>e.row),t=F.map(e=>e.column),n=e.every(t=>t===e[0]),r=t.every(e=>e===t[0]);if(!n&&!r)return null;let i=[];if(n){let n=[...t].sort((e,t)=>e-t),r=n[0]-1,a=n[n.length-1]+1;B(e[0],r)&&N[e[0]][r]===null&&i.push({row:e[0],column:r}),B(e[0],a)&&N[e[0]][a]===null&&i.push({row:e[0],column:a})}else{let n=[...e].sort((e,t)=>e-t),r=n[0]-1,a=n[n.length-1]+1;B(r,t[0])&&N[r][t[0]]===null&&i.push({row:r,column:t[0]}),B(a,t[0])&&N[a][t[0]]===null&&i.push({row:a,column:t[0]})}return i.length>0?i[Math.floor(Math.random()*i.length)]:null},le=()=>{let e=oe(),t=e.filter(e=>(e.row+e.column)%2===I),n=t.length>0?t:e;return n.length>0?n[Math.floor(Math.random()*n.length)]:null},ue=()=>{let e=oe();return e.length>0?e[Math.floor(Math.random()*e.length)]:null},de=()=>{if(b===`easy`)return ue();if(P=P.filter(e=>N[e.row][e.column]===null),b===`hard`){let e=ce();if(e)return e}for(;P.length>0;){let e=P.shift();if(N[e.row][e.column]===null)return e}return b===`hard`?le():ue()},fe=(e,t,n)=>{b!==`easy`&&(n.result===`hit`?(F.push({row:e,column:t}),se(e,t)):n.result===`sunk`&&(F=[],P=[]))},pe=()=>{let e=A.filter(e=>!e.sunk).length,t=j.filter(e=>!e.sunk).length;n.set(`phase`,x===`placement`?`布阵`:x===`combat`?w?`轮到你开炮`:`敌方回合`:`已结束`),n.set(`ships`,e),n.set(`enemy`,t),n.set(`shots`,D),l.disabled=x!==`placement`||A.length!==H.length,l.classList.toggle(`opacity-50`,l.disabled),i.disabled=x!==`placement`,i.classList.toggle(`opacity-50`,i.disabled)},me=()=>{u.replaceChildren(...H.map(e=>{let t=!!ee(A,e.id),n=document.createElement(`button`);n.type=`button`,n.className=`g-battleship-ship-chip${t?` is-placed`:``}${C===e.id?` is-selected`:``}`,n.disabled=t,n.dataset.shipId=e.id;let r=document.createElement(`span`);r.textContent=`${e.name}（${e.length}）`;let i=document.createElement(`span`);i.className=`flex gap-0.5`;for(let t=0;t<e.length;t++)i.append(document.createElement(`i`));return n.append(r,i),t||n.addEventListener(`click`,()=>{C=e.id,me(),X(),v.textContent=`已选${e.name}，点自己的海域放置（R 或「旋转」切换方向）`}),n}))},he=()=>{if(x!==`placement`||!C||!E)return null;let e=H.find(e=>e.id===C);return e?{cells:K(E.row,E.column,e.length,S),valid:q(O,E.row,E.column,e.length,S)}:null},X=()=>{let e=he(),t=new Set((e?.cells??[]).filter(e=>B(e.row,e.column)).map(e=>`${e.row},${e.column}`));for(let n=0;n<V;n++)for(let r=0;r<V;r++){let i=L[n][r];i.className=`g-battleship-cell`;let a=N[n][r],o=O[n][r];a===`sunk`?i.classList.add(`is-sunk`):a===`hit`?i.classList.add(`is-hit`):a===`miss`?i.classList.add(`is-miss`):o&&i.classList.add(`is-ship`),t.has(`${n},${r}`)&&i.classList.add(e.valid?`is-preview-valid`:`is-preview-invalid`);let s=R[n][r];s.className=`g-battleship-cell`;let c=M[n][r];c===`sunk`?s.classList.add(`is-sunk`):c===`hit`?s.classList.add(`is-hit`):c===`miss`&&s.classList.add(`is-miss`)}pe()},ge=e=>{x=`result`,w=!1,T=!1,X(),y.show({heading:e?`全歼敌舰队 🎉`:`我方舰队被击沉`,message:`${e?`你把对方五艘舰船全部击沉`:`对方击沉了你全部舰船`}（开炮 ${D} 次），再来一局？`,label:`重新布阵`,onAction:()=>Ce()})},_e=()=>re(j)?(ge(!0),!0):re(A)?(ge(!1),!0):!1,ve=()=>{T=!0,v.textContent=`敌方瞄准中…`,pe(),window.setTimeout(()=>{if(x!==`combat`)return;let e=de();if(!e){T=!1,w=!0,v.textContent=`轮到你开炮`,X();return}let t=Y(O,A,N,e.row,e.column);fe(e.row,e.column,t),t.result===`miss`?v.textContent=`敌方落空`:t.result===`hit`?v.textContent=`敌方命中了你的${t.ship.name}！`:v.textContent=`敌方击沉了你的${t.ship.name}！`,T=!1,X(),!_e()&&(w=!0,v.textContent=`轮到你开炮`,X())},400+Math.floor(Math.random()*201))},ye=(e,t)=>{if(x!==`combat`||!w||T||M[e][t]!==null)return;let n=Y(k,j,M,e,t);n&&(D+=1,n.result===`miss`?v.textContent=`落空`:n.result===`hit`?v.textContent=`命中${n.ship.name}！`:v.textContent=`击沉对方${n.ship.name}！`,X(),!_e()&&(w=!1,ve()))},be=(e,t)=>{if(x!==`placement`||!C)return;let n=H.find(e=>e.id===C);if(!n||ee(A,n.id))return;if(!q(O,e,t,n.length,S)){v.textContent=`这里放不下，换个位置或旋转方向`;return}J(O,A,n,e,t,S);let r=H.find(e=>!ee(A,e.id));C=r?r.id:null,E=null,me(),X(),A.length===H.length?v.textContent=`五艘船就位，点「开战」开始对轰`:r&&(v.textContent=`接着放${r.name}（R 或「旋转」切方向）`)},xe=()=>{x===`placement`&&(S=!S,X(),v.textContent=S?`方向：横向`:`方向：纵向`)},Se=()=>{if(A.length!==H.length)return;let e=!1;for(let t=0;t<50&&!e;t++)e=ne(k,j);if(!e){v.textContent=`敌方布阵失败，请再点一次「开战」`;return}x=`combat`,w=!0,T=!1,C=null,E=null,D=0,v.textContent=`轮到你开炮：点右侧敌方海域`,X()},Ce=()=>{b=U[r.value]?r.value:`easy`,x=`placement`,S=!0,C=H[0].id,w=!0,T=!1,E=null,D=0,O=z(),k=z(),A=[],j=[],M=z(),N=z(),ie(),y.hide(),v.textContent=`点下方舰船，再点自己的海域放置`,me(),X()};for(let e=0;e<V;e++){let t=[],n=[];for(let r=0;r<V;r++){let i=document.createElement(`button`);i.type=`button`,i.className=`g-battleship-cell`,i.addEventListener(`click`,()=>be(e,r)),i.addEventListener(`mouseenter`,()=>{x===`placement`&&C&&(E={row:e,column:r},X())}),i.addEventListener(`dblclick`,()=>{if(x!==`placement`)return;let t=O[e][r];t&&(te(O,A,t),C=t,me(),X(),v.textContent=`把拿回的船重新放好`)}),m.append(i),t.push(i);let a=document.createElement(`button`);a.type=`button`,a.className=`g-battleship-cell`,a.addEventListener(`click`,()=>ye(e,r)),_.append(a),n.push(a)}L.push(t),R.push(n)}m.addEventListener(`mouseleave`,()=>{x===`placement`&&E&&(E=null,X())});let we=e=>{x===`placement`&&(e.key===`r`||e.key===`R`)&&(e.preventDefault(),xe())};return window.addEventListener(`keydown`,we),r.addEventListener(`change`,()=>Ce()),Ce(),()=>{window.removeEventListener(`keydown`,we)}}},K=e({default:()=>ne}),q=[`♠`,`♥`,`♦`,`♣`],ee=[`A`,`2`,`3`,`4`,`5`,`6`,`7`,`8`,`9`,`10`,`J`,`Q`,`K`],J={easy:{label:`简单（1000 筹码 / 最低 10）`,chips:1e3,minBet:10,hints:!0},medium:{label:`中等（500 筹码 / 最低 25）`,chips:500,minBet:25,hints:!1},hard:{label:`困难（200 筹码 / 最低 50）`,chips:200,minBet:50,hints:!1}},te=`
.g-blackjack-hand {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    min-height: 5rem;
}
.g-blackjack-card {
    display: grid;
    place-items: center;
    width: 3.1rem;
    height: 4.4rem;
    border-radius: 0.6rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    font-weight: 700;
    box-shadow: 0 3px 8px rgb(15 23 42 / 0.12);
}
.g-blackjack-card span.rank {
    font-size: 1.05rem;
}
.g-blackjack-card span.suit {
    font-size: 1.25rem;
}
.g-blackjack-card.is-red {
    color: #dc2626;
}
.g-blackjack-card.is-black {
    color: #0f172a;
}
.g-blackjack-card.is-back {
    background: repeating-linear-gradient(45deg, #4f46e5, #4f46e5 6px, #6366f1 6px, #6366f1 12px);
}
`,ne={id:`blackjack`,name:`21 点`,desc:`经典的 21 点牌局：要牌、停牌或加倍，比谁更接近 21。`,tags:[`牌类`,`鼠标 / 触控`],how:[`先选难度并用「加注 / 减注」调整下注额，再点「发牌」开始`,`手牌点数尽量接近 21 但不超过：点「要牌」补牌、「停牌」交给庄家、「加倍」再压一倍只能再补一张`,`A 可算 11 或 1 点，两张牌凑成 21 即 Blackjack（按 3:2 赔付）；庄家未满 17 点必须继续补牌。全部是虚拟筹码，不涉及真钱`],mount(e){c(`blackjack`,te);let t=s(e),n=a([[`chips`,`筹码`,J.easy.chips],[`bet`,`当前下注`,J.easy.minBet],[`rounds`,`已玩局数`,0]]),r=document.createElement(`select`);r.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(J).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,r.append(n)}),n.actions.append(r),t.append(n.element);let i=document.createElement(`div`);i.className=`w-full max-w-xl space-y-2`;let l=document.createElement(`p`);l.className=`text-xs font-medium text-slate-400`,l.textContent=`庄家`;let u=document.createElement(`div`);u.className=`g-blackjack-hand`,i.append(l,u);let d=document.createElement(`div`);d.className=`w-full max-w-xl space-y-2`;let f=document.createElement(`p`);f.className=`text-xs font-medium text-slate-400`,f.textContent=`你的手牌`;let p=document.createElement(`div`);p.className=`g-blackjack-hand`,d.append(f,p),t.append(i,d);let m=document.createElement(`div`);m.className=`flex w-full max-w-xl flex-wrap items-center gap-2`;let h=(e,t=`tool-chip`)=>{let n=document.createElement(`button`);return n.type=`button`,n.className=t,n.textContent=e,m.append(n),n},g=h(`减注`),_=h(`加注`),v=h(`发牌`,`tool-btn`),y=h(`要牌`),b=h(`停牌`),x=h(`加倍`),S=h(`策略提示`);t.append(m);let C=document.createElement(`p`);C.className=`text-sm text-slate-500`,C.textContent=`调整下注后点「发牌」`,t.append(C);let w=o(t),T=`easy`,E=J.easy.chips,D=J.easy.minBet,O=[],k=[],A=[],j=`betting`,M=!0,N=0,P=()=>J[T],F=()=>{let e=[];q.forEach(t=>ee.forEach(n=>e.push({suit:t,rank:n})));for(let t=e.length-1;t>0;t--){let n=Math.floor(Math.random()*(t+1));[e[t],e[n]]=[e[n],e[t]]}return e},I=()=>(O.length<20&&(O=F()),O.pop()),L=e=>e===`A`?11:[`K`,`Q`,`J`].includes(e)?10:parseInt(e,10),R=e=>{let t=e.reduce((e,t)=>e+L(t.rank),0),n=e.filter(e=>e.rank===`A`).length;for(;t>21&&n>0;)t-=10,--n;return t},z=e=>e.length===2&&R(e)===21,B=()=>{n.set(`chips`,E),n.set(`bet`,Math.min(D,Math.max(E,P().minBet))),n.set(`rounds`,N)},V=(e,t)=>{let n=document.createElement(`div`);if(n.className=`g-blackjack-card`,t)return n.classList.add(`is-back`),n;n.classList.add([`♥`,`♦`].includes(e.suit)?`is-red`:`is-black`);let r=document.createElement(`span`);r.className=`rank`,r.textContent=e.rank;let i=document.createElement(`span`);return i.className=`suit`,i.textContent=e.suit,n.append(r,i),n},H=()=>{u.replaceChildren(...A.map((e,t)=>V(e,M&&t===0))),p.replaceChildren(...k.map(e=>V(e,!1)));let e=M&&A.length>0?`(?)`:A.length>0?`(${R(A)})`:``;l.textContent=`庄家 ${e}`,f.textContent=k.length>0?`你的手牌 (${R(k)})`:`你的手牌`},U=e=>{j=e,g.disabled=j!==`betting`,_.disabled=j!==`betting`,v.disabled=j!==`betting`,y.disabled=j!==`playing`,b.disabled=j!==`playing`,x.disabled=!(j===`playing`&&k.length===2&&E>=D),S.disabled=!(P().hints&&j===`playing`),S.classList.toggle(`hidden`,!P().hints),[g,_,v,y,b,x].forEach(e=>{e.classList.toggle(`opacity-50`,e.disabled)})},W=()=>{let e=R(k),t=M?L(A[1]?.rank??`2`):R(A);return e>=17?`停牌`:e<=11||e>=12&&e<=16&&t>=7?`要牌`:e>=12&&e<=16&&t<=6?`停牌`:e<17?`要牌`:`停牌`},G=e=>{M=!1,H(),U(`settled`),N+=1;let t=R(k),n=R(A),r=z(k),i=z(A),a=``,o=``,s=0;e?r&&i?(a=`平局`,o=`双方都是 Blackjack。`,s=D):r?(a=`Blackjack！`,o=`按 3:2 赔付。`,s=D+Math.floor(D*1.5)):(a=`庄家 Blackjack`,o=`这局你输了。`,s=0):t>21?(a=`爆点`,o=`你的点数超过 21。`):n>21?(a=`你赢了！`,o=`庄家爆点。`,s=D*2):t>n?(a=`你赢了！`,o=`${t} 比 ${n}。`,s=D*2):t<n?(a=`庄家胜`,o=`${n} 比 ${t}。`):(a=`平局`,o=`双方都是 ${t} 点，退还下注。`,s=D),E+=s,B();let c=E<P().minBet;w.show({heading:a,message:`${o}${c?` 筹码不够了，将开始新的一局。`:``}`,label:c?`重新开始`:`下一局`,onAction:()=>c?ae():ie()}),C.textContent=`${a}　筹码 ${E}`},K=()=>{if(E<D){C.textContent=`筹码不足，先减少下注额。`;return}if(E-=D,k=[I(),I()],A=[I(),I()],M=!0,B(),H(),w.hide(),z(k)||z(A)){G(!0);return}U(`playing`),C.textContent=`要牌、停牌或加倍`},ne=()=>{j===`playing`&&(k.push(I()),H(),x.disabled=!0,R(k)>21&&G(!1))},re=()=>{if(j===`playing`){for(M=!1;R(A)<17;)A.push(I());H(),G(!1)}},Y=()=>{if(!(j!==`playing`||k.length!==2||E<D)){if(E-=D,D*=2,B(),k.push(I()),H(),R(k)>21){G(!1);return}for(M=!1;R(A)<17;)A.push(I());H(),G(!1)}},ie=()=>{let e=P();E<e.minBet&&(E=e.chips),D=Math.min(Math.max(e.minBet,Math.min(D,E)),E),k=[],A=[],M=!0,w.hide(),B(),H(),U(`betting`),C.textContent=`调整下注后点「发牌」`},ae=()=>{T=J[r.value]?r.value:`easy`,E=P().chips,D=P().minBet,N=0,O=F(),ie()};return _.addEventListener(`click`,()=>{D=Math.min(D+P().minBet,E),B()}),g.addEventListener(`click`,()=>{D=Math.max(D-P().minBet,P().minBet),B()}),v.addEventListener(`click`,()=>K()),y.addEventListener(`click`,()=>ne()),b.addEventListener(`click`,()=>re()),x.addEventListener(`click`,()=>Y()),S.addEventListener(`click`,()=>{C.textContent=`策略建议：${W()}（基于基本策略表）`}),r.addEventListener(`change`,()=>ae()),ae(),()=>{}}},re=e({default:()=>ce}),Y=800,ie=600,ae=9,oe=5,se=`
.g-breakout-canvas {
    display: block;
    border-radius: 1rem;
    background: #0f172a;
}
`,ce={id:`breakout`,name:`打砖块`,desc:`控制挡板反弹小球，把 45 块砖全部打掉。`,tags:[`街机`,`键盘 / 触控`],how:[`← → 或 A D 移动挡板，也可以用鼠标 / 手指在画布上拖动挡板`,`球打到砖块即消掉该砖并加 1 分，45 块砖全部打完会重新铺满继续挑战`,`球掉出底部会清空得分并复原全部砖块；空格键可以暂停`],mount(e){c(`breakout`,se);let t=s(e),n=a([[`score`,`得分`,0],[`best`,`最高分`,r(`breakout`)]]),o=n.button(`暂停`,()=>N());n.button(`重新开始`,()=>P(),{primary:!0}),t.append(n.element);let{canvas:u,ctx:d}=l(t,{width:Y,height:ie,className:`g-breakout-canvas`}),f=document.createElement(`p`);f.className=`text-sm text-slate-500`,f.textContent=`← → 移动挡板，空格暂停`,t.append(f);let p={x:Y/2,y:ie/2,size:10,speed:4,dx:4,dy:-4},m={x:Y/2-40,y:580,w:80,h:10,speed:8,dx:0},h={w:70,h:20,padding:10,offsetX:45,offsetY:60},g=[];for(let e=0;e<ae;e++){g[e]=[];for(let t=0;t<oe;t++)g[e][t]={x:e*(h.w+h.padding)+h.offsetX,y:t*(h.h+h.padding)+h.offsetY,...h,visible:!0}}let _=0,v=!1,y=null,b=()=>g.forEach(e=>e.forEach(e=>{e.visible=!0})),x=()=>{d.beginPath(),d.arc(p.x,p.y,p.size,0,Math.PI*2),d.fillStyle=`#e2e8f0`,d.fill(),d.closePath()},S=()=>{d.beginPath(),d.rect(m.x,m.y,m.w,m.h),d.fillStyle=`#6366f1`,d.fill(),d.closePath()},C=()=>{g.forEach(e=>e.forEach(e=>{e.visible&&(d.beginPath(),d.rect(e.x,e.y,e.w,e.h),d.fillStyle=`#22d3ee`,d.fill(),d.closePath())}))},w=()=>{d.font=`20px system-ui, sans-serif`,d.fillStyle=`#94a3b8`,d.textAlign=`right`,d.fillText(`得分 ${_}`,780,32),d.textAlign=`left`},T=()=>{d.clearRect(0,0,Y,ie),C(),x(),S(),w()},E=()=>{m.x+=m.dx,m.x+m.w>Y&&(m.x=Y-m.w),m.x<0&&(m.x=0)},D=()=>{p.x+=p.dx,p.y+=p.dy,(p.x+p.size>Y||p.x-p.size<0)&&(p.dx*=-1),p.y-p.size<0&&(p.dy*=-1),p.y+p.size>m.y&&p.x-p.size>m.x&&p.x+p.size<m.x+m.w&&(p.dy=-p.speed),g.forEach(e=>e.forEach(e=>{e.visible&&p.x-p.size>e.x&&p.x+p.size<e.x+e.w&&p.y+p.size>e.y&&p.y-p.size<e.y+e.h&&(p.dy*=-1,e.visible=!1,_+=1,n.set(`score`,_),n.set(`best`,i(`breakout`,_)),_%45==0&&(b(),f.textContent=`打完一轮啦（${_} 分），砖块已重新铺满`))})),p.y+p.size>ie&&(b(),_=0,n.set(`score`,0),p.x=Y/2,p.y=ie/2,p.dy=-Math.abs(p.speed),f.textContent=`球掉出去了，砖块已复原，再来一次`)},O=()=>{v||(E(),D(),T()),y=window.requestAnimationFrame(O)},k={ArrowRight:1,ArrowLeft:-1,d:1,a:-1,D:1,A:-1},A=e=>{if(e.key===` `||e.code===`Space`){e.preventDefault(),N();return}let t=k[e.key];t&&(e.preventDefault(),m.dx=t*m.speed)},j=e=>{k[e.key]&&(m.dx=0)},M=e=>{let t=u.getBoundingClientRect(),n=e.touches?.[0]?.clientX??e.clientX;if(n===void 0)return;let r=Y/t.width,i=(n-t.left)*r;m.x=Math.min(Math.max(i-m.w/2,0),Y-m.w)};u.addEventListener(`mousemove`,M),u.addEventListener(`touchstart`,e=>{e.preventDefault(),M(e)},{passive:!1}),u.addEventListener(`touchmove`,e=>{e.preventDefault(),M(e)},{passive:!1});let N=()=>{v=!v,o.textContent=v?`继续`:`暂停`,f.textContent=v?`已暂停，点「继续」或按空格恢复`:`← → 移动挡板，空格暂停`},P=()=>{b(),_=0,v=!1,o.textContent=`暂停`,p.x=Y/2,p.y=ie/2,p.dx=p.speed,p.dy=-p.speed,m.x=Y/2-m.w/2,m.dx=0,n.set(`score`,0),n.set(`best`,r(`breakout`)),f.textContent=`← → 移动挡板，空格暂停`,T()};return window.addEventListener(`keydown`,A),window.addEventListener(`keyup`,j),P(),O(),()=>{window.removeEventListener(`keydown`,A),window.removeEventListener(`keyup`,j),window.cancelAnimationFrame(y)}}},le=e({default:()=>ve}),ue=8,de=18,fe=de*1.75,pe=304,me=460,he=380,X=[`#ef4444`,`#3b82f6`,`#22c55e`,`#eab308`,`#a855f7`,`#f97316`],ge={easy:{label:`简单（4 色 4 行）`,colors:4,rows:4,speed:6},medium:{label:`中等（5 色 5 行）`,colors:5,rows:5,speed:8},hard:{label:`困难（6 色 6 行）`,colors:6,rows:6,speed:10}},_e=`
.g-bubble-shooter-canvas {
    display: block;
    border-radius: 1rem;
    background: #1e293b;
}
`,ve={id:`bubble-shooter`,name:`泡泡龙`,desc:`瞄准并发射泡泡，三个同色相连即可消除。`,tags:[`消除`,`鼠标 / 触控`],how:[`移动鼠标（或按住拖动）瞄准，点画布（或点「发射」）把当前泡泡射出去`,`三个以上同色泡泡相连会一起消除，每颗 10 分；因此掉落的悬空泡泡每颗再加 15 分`,`泡泡越过底部红色虚线即失败，全部清空则通关；左下角预览下一个泡泡的颜色`],mount(e){c(`bubble-shooter`,_e);let t=s(e),n=a([[`score`,`得分`,0],[`rows`,`剩余行数`,0],[`best`,`最高分`,r(`bubble-shooter`)]]),u=document.createElement(`select`);u.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(ge).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,u.append(n)}),u.value=`medium`,n.actions.append(u);let d=n.button(`发射`,()=>R(),{primary:!0});n.button(`重新开始`,()=>W(),{primary:!0}),t.append(n.element);let{canvas:f,ctx:p}=l(t,{width:pe,height:me,className:`g-bubble-shooter-canvas max-w-[20rem]`}),m=document.createElement(`p`);m.className=`text-sm text-slate-500`,m.textContent=`移动鼠标瞄准，点画布发射`,t.append(m);let h=o(t),g=`medium`,_=[],v=0,y=-Math.PI/2,b=0,x=0,S=null,C=!1,w=null,T=()=>ge[g],E=e=>e%2==0?ue:7,D=(e,t)=>({x:de+t*36+(e%2==1?de:0)+8,y:de+e*fe+8}),O=()=>Math.floor(Math.random()*T().colors),k=()=>{_=[];for(let e=0;e<T().rows;e++){let t=[];for(let n=0;n<E(e);n++)t.push(O());_.push(t)}},A=(e,t)=>(e%2==1?[[0,-1],[0,1],[-1,0],[-1,1],[1,0],[1,1]]:[[0,-1],[0,1],[-1,-1],[-1,0],[1,-1],[1,0]]).map(([n,r])=>[e+n,t+r]).filter(([e,t])=>e>=0&&e<_.length&&_[e]&&t>=0&&t<_[e].length&&_[e][t]!==null),j=(e,t)=>{let n=_[e][t];if(n===null)return[];let r=new Set,i=[[e,t]],a=[];for(;i.length>0;){let[e,t]=i.pop(),o=`${e},${t}`;r.has(o)||(r.add(o),_[e][t]===n&&(a.push([e,t]),A(e,t).forEach(e=>i.push(e))))}return a},M=()=>{let e=new Set;if(_.length===0)return e;let t=[];for(let e=0;e<_[0].length;e++)_[0][e]!==null&&t.push([0,e]);for(;t.length>0;){let[n,r]=t.pop(),i=`${n},${r}`;e.has(i)||(e.add(i),A(n,r).forEach(e=>t.push(e)))}return e},N=()=>{let e=M(),t=0;for(_.forEach((n,r)=>n.forEach((n,i)=>{n!==null&&!e.has(`${r},${i}`)&&(_[r][i]=null,t+=1)}));_.length>0&&_[_.length-1].every(e=>e===null);)_.pop();return t},P=()=>{n.set(`score`,v),n.set(`rows`,_.length),n.set(`best`,Math.max(r(`bubble-shooter`),v))},F=(e,t,n)=>{let r=null,i=1/0,a=Math.max(_.length+1,T().rows+2);for(let n=0;n<a;n++){let a=E(n);for(_[n]||(_[n]=Array(a).fill(null));_[n].length<a;)_[n].push(null);for(let o=0;o<a;o++){if(_[n][o]!==null)continue;let a=D(n,o),s=Math.hypot(a.x-e,a.y-t);s<i&&(i=s,r={row:n,column:o})}}if(!r)return;_[r.row][r.column]=n;let o=j(r.row,r.column);if(o.length>=3){o.forEach(([e,t])=>{_[e][t]=null}),v+=o.length*10;let e=N();v+=e*15,m.textContent=e>0?`消除 ${o.length} 个，掉落 ${e} 个悬空泡泡`:`消除 ${o.length} 个泡泡`}P(),I()},I=()=>{let e=!1,t=!1;_.forEach((n,r)=>n.forEach((n,i)=>{n!==null&&(e=!0,D(r,i).y+de>he&&(t=!0))})),e?t&&L(!1):L(!0)},L=e=>{C=!1,S=null,window.cancelAnimationFrame(w);let t=i(`bubble-shooter`,v);P(),d.disabled=!1,d.classList.remove(`opacity-50`),m.textContent=e?`全部清空，通关！`:`泡泡越过红线，游戏结束`,h.show({heading:e?`全部清空 🎉`:`游戏结束`,message:`得分 ${v}，最高分 ${t}。`,label:`再来一局`,onAction:()=>W()})},R=()=>{if(!C||S)return;let e=T().speed;S={x:pe/2,y:420,vx:Math.cos(y)*e,vy:Math.sin(y)*e,color:b},b=x,x=O()},z=()=>{if(S){if(S.x+=S.vx,S.y+=S.vy,S.x-de<0&&(S.x=de,S.vx*=-1),S.x+de>pe&&(S.x=286,S.vx*=-1),S.y-de<=0){F(S.x,de,S.color),S=null;return}for(let e=0;e<_.length;e++)for(let t=0;t<_[e].length;t++){if(_[e][t]===null)continue;let n=D(e,t);if(Math.hypot(n.x-S.x,n.y-S.y)<de*1.85){F(S.x,S.y,S.color),S=null;return}}}},B=(e,t,n)=>{p.beginPath(),p.arc(e,t,17,0,Math.PI*2),p.fillStyle=X[n],p.fill(),p.strokeStyle=`rgb(255 255 255 / 0.35)`,p.lineWidth=2,p.stroke()},V=()=>{if(p.clearRect(0,0,pe,me),p.fillStyle=`#1e293b`,p.fillRect(0,0,pe,me),p.strokeStyle=`rgb(239 68 68 / 0.5)`,p.setLineDash([6,6]),p.beginPath(),p.moveTo(0,he),p.lineTo(pe,he),p.stroke(),p.setLineDash([]),_.forEach((e,t)=>e.forEach((e,n)=>{if(e!==null){let r=D(t,n);B(r.x,r.y,e)}})),!S&&C){let e=pe/2;p.strokeStyle=`rgb(255 255 255 / 0.35)`,p.beginPath(),p.moveTo(e,420);let t=e,n=420,r=Math.cos(y),i=Math.sin(y);for(let e=0;e<80&&(t+=r*8,n+=i*8,(t<de||t>286)&&(r*=-1),!(n<0));e++)p.lineTo(t,n);p.stroke()}S?B(S.x,S.y,S.color):C&&B(pe/2,420,b),p.fillStyle=`#94a3b8`,p.font=`12px system-ui, sans-serif`,p.fillText(`下一个`,12,448),B(66,432,x)},H=()=>{z(),V(),w=window.requestAnimationFrame(H)},U=e=>{let t=f.getBoundingClientRect(),n=e.touches?.[0]?.clientX??e.clientX,r=e.touches?.[0]?.clientY??e.clientY,i=(n-t.left)/t.width*pe,a=(r-t.top)/t.height*me,o=pe/2,s=Math.atan2(a-420,i-o);s>0&&(s=-.2),y=Math.max(-Math.PI+.2,Math.min(-.2,s))},W=()=>{window.cancelAnimationFrame(w),g=ge[u.value]?u.value:`medium`,k(),v=0,b=O(),x=O(),S=null,y=-Math.PI/2,C=!0,h.hide(),d.disabled=!1,d.classList.remove(`opacity-50`),P(),m.textContent=`移动鼠标瞄准，点画布发射`,V(),w=window.requestAnimationFrame(H)};return f.addEventListener(`mousemove`,U),f.addEventListener(`touchmove`,e=>{e.preventDefault(),U(e)},{passive:!1}),f.addEventListener(`click`,()=>R()),f.addEventListener(`touchend`,e=>{e.preventDefault(),U(e),R()},{passive:!1}),u.addEventListener(`change`,()=>W()),W(),()=>{C=!1,window.cancelAnimationFrame(w)}}},ye=e({default:()=>Te}),be=8,xe=100,Se=120,Ce=[{color:`#ef4444`,face:`🍓`},{color:`#3b82f6`,face:`🫐`},{color:`#22c55e`,face:`🍏`},{color:`#eab308`,face:`🍋`},{color:`#f97316`,face:`🍊`},{color:`#a855f7`,face:`🍇`}],we=`
.g-candy-crush-board {
    display: grid;
    width: 100%;
    max-width: 26rem;
    aspect-ratio: 1 / 1;
    grid-template-columns: repeat(8, minmax(0, 1fr));
    gap: 3px;
    border-radius: 1rem;
    background: var(--color-slate-200);
    padding: 4px;
    touch-action: manipulation;
}
.g-candy-crush-cell {
    display: grid;
    place-items: center;
    border: 0;
    border-radius: 0.5rem;
    font-size: clamp(0.8rem, 3.4vw, 1.15rem);
    cursor: pointer;
    transition: transform 0.1s ease, box-shadow 0.15s ease;
}
.g-candy-crush-cell.is-picked {
    box-shadow: 0 0 0 3px #6366f1;
    transform: scale(0.94);
}
.g-candy-crush-cell.is-empty {
    background: var(--color-slate-100);
    cursor: default;
}
`,Te={id:`candy-crush`,name:`消消乐`,desc:`交换相邻糖果组成三连或四连来消除得分。`,tags:[`消除`,`鼠标 / 触控`],how:[`点一个糖果再点它上下左右相邻的糖果即可交换，只有相邻两格能换`,`连成三个一线得 3 分、四个一线得 4 分，消除后上方糖果会掉落补充`,`可选无尽模式或 120 秒限时模式，限时结束会结算得分并记录最高分`],mount(e){c(`candy-crush`,we);let t=s(e),n=a([[`score`,`得分`,0],[`time`,`剩余时间`,`无尽模式`],[`best`,`最高分`,r(`candy-crush`)]]),l=document.createElement(`select`);l.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,[[`endless`,`无尽模式`],[`timed`,`限时 120 秒`]].forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t,l.append(n)}),n.actions.append(l),n.button(`重新开始`,()=>M(),{primary:!0}),t.append(n.element);let u=document.createElement(`div`);u.className=`g-candy-crush-board`,t.append(u);let d=document.createElement(`p`);d.className=`text-sm text-slate-500`,d.textContent=`点两个相邻的糖果交换位置`,t.append(d);let f=o(t),p=[],m=[],h=null,g=0,_=0,v=null,y=null,b=!1,x=`endless`,S=()=>Math.floor(Math.random()*Ce.length),C=e=>{let t=p[e],n=m[e];if(n==null){t.textContent=``,t.classList.add(`is-empty`),t.style.backgroundColor=``;return}t.classList.remove(`is-empty`),t.style.backgroundColor=Ce[n].color,t.textContent=Ce[n].face},w=()=>{u.replaceChildren(),p.length=0,m=Array(64).fill(0).map(()=>S());for(let e=0;e<64;e++){let t=document.createElement(`button`);t.type=`button`,t.className=`g-candy-crush-cell`,t.addEventListener(`click`,()=>E(e)),u.append(t),p.push(t),C(e)}},T=()=>{n.set(`score`,g),n.set(`best`,Math.max(r(`candy-crush`),g)),n.set(`time`,x===`timed`?`${_} 秒`:`无尽模式`)},E=e=>{if(!b)return;if(h===null){h=e,p[e].classList.add(`is-picked`);return}if(h===e){p[e].classList.remove(`is-picked`),h=null;return}let t=Math.floor(h/be),n=h%be,r=Math.floor(e/be),i=e%be,a=Math.abs(t-r)+Math.abs(n-i)===1;if(p[h].classList.remove(`is-picked`),!a){h=e,p[e].classList.add(`is-picked`);return}let o=h;h=null,[m[o],m[e]]=[m[e],m[o]],C(o),C(e),d.textContent=`已交换，等待消除结算…`},D=e=>{e.forEach(e=>{m[e]=null,C(e)})},O=()=>{let e=!1;for(let t=0;t<61;t++){if(t%be>=5)continue;let n=[t,t+1,t+2,t+3],r=m[n[0]];r!==null&&n.every(e=>m[e]===r)&&(g+=4,D(n),e=!0)}for(let t=0;t<40;t++){let n=[t,t+be,t+16,t+24],r=m[n[0]];r!==null&&n.every(e=>m[e]===r)&&(g+=4,D(n),e=!0)}for(let t=0;t<62;t++){if(t%be>=6)continue;let n=[t,t+1,t+2],r=m[n[0]];r!==null&&n.every(e=>m[e]===r)&&(g+=3,D(n),e=!0)}for(let t=0;t<48;t++){let n=[t,t+be,t+16],r=m[n[0]];r!==null&&n.every(e=>m[e]===r)&&(g+=3,D(n),e=!0)}return e},k=()=>{for(let e=0;e<be;e++)m[e]===null&&(m[e]=S(),C(e));for(let e=0;e<56;e++)m[e+be]===null&&m[e]!==null&&(m[e+be]=m[e],m[e]=null,C(e+be),C(e))},A=()=>{b&&(O()&&(T(),d.textContent=`消除成功！`),k())},j=e=>{b=!1,window.clearInterval(v),window.clearInterval(y),v=null,y=null,h=null;let t=i(`candy-crush`,g);T(),f.show({heading:e===`time`?`时间到`:`本局结束`,message:`得分 ${g}，最高分 ${t}。`,label:`再来一局`,onAction:()=>M()})},M=()=>{window.clearInterval(v),window.clearInterval(y),x=l.value,g=0,h=null,b=!0,_=x===`timed`?Se:0,f.hide(),w(),T(),d.textContent=x===`timed`?`限时 120 秒，尽量多消几组`:`点两个相邻的糖果交换位置`,v=window.setInterval(A,xe),x===`timed`&&(y=window.setInterval(()=>{--_,T(),_<=0&&j(`time`)},1e3))};return l.addEventListener(`change`,()=>M()),M(),()=>{b=!1,window.clearInterval(v),window.clearInterval(y)}}},Ee=e({default:()=>Ae}),De=8,Oe={easy:{label:`简单（随机）`,depth:0},medium:{label:`中等（深度 2）`,depth:2},hard:{label:`困难（深度 4）`,depth:4}},ke=`
.g-checkers-board {
    display: grid;
    width: 100%;
    max-width: 28rem;
    aspect-ratio: 1 / 1;
    grid-template-columns: repeat(8, minmax(0, 1fr));
    border-radius: 1rem;
    overflow: hidden;
    box-shadow: 0 6px 18px rgb(15 23 42 / 0.15);
}
.g-checkers-square {
    position: relative;
    display: grid;
    place-items: center;
    border: 0;
    cursor: pointer;
}
.g-checkers-square.is-light {
    background: #f1f5f9;
}
.g-checkers-square.is-dark {
    background: #64748b;
}
.g-checkers-square.is-selected {
    box-shadow: inset 0 0 0 3px #6366f1;
}
.g-checkers-square.is-target::after {
    content: '';
    position: absolute;
    width: 30%;
    height: 30%;
    border-radius: 9999px;
    background: rgb(250 250 250 / 0.55);
}
.g-checkers-square.is-capture-target::after {
    background: rgb(248 113 113 / 0.75);
}
.g-checkers-square.is-capture-origin::before {
    content: '';
    position: absolute;
    inset: 6%;
    border-radius: 0.4rem;
    border: 2px dashed #facc15;
}
.g-checkers-piece {
    width: 74%;
    height: 74%;
    border-radius: 9999px;
    box-shadow: 0 2px 6px rgb(15 23 42 / 0.35);
    transition: transform 0.15s ease;
}
.g-checkers-piece.is-red {
    background: radial-gradient(circle at 35% 30%, #fca5a5, #dc2626 70%);
}
.g-checkers-piece.is-black {
    background: radial-gradient(circle at 35% 30%, #64748b, #0f172a 70%);
}
.g-checkers-piece.is-king {
    display: grid;
    place-items: center;
    font-size: 0.9rem;
    color: #fde68a;
}
.g-checkers-piece.is-king::after {
    content: '♛';
}
`,Ae={id:`checkers`,name:`国际跳棋`,desc:`美式跳棋：斜走一格、跳吃对方棋子，走到对方底线升王。`,tags:[`棋类`,`鼠标 / 触控`],how:[`你是红方，点自己的棋子再点目标格落子；只能沿斜线走一格，跳吃时越过对方棋子落到它后面的空格`,`可以连吃多颗（原实现是可吃可不吃），走到对方底线即升王，王可以四个斜向移动与跳吃`,`吃光对方所有棋子或让对方无子可走即获胜；同一局面重复三次判和。三档难度对应随机 / 深度 2 / 深度 4 的 AI`],mount(e){c(`checkers`,ke);let t=s(e),n=a([[`red`,`红方（你）`,12],[`black`,`黑方（AI）`,12],[`turn`,`当前`,`你`]]),r=document.createElement(`select`);r.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(Oe).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,r.append(n)}),n.actions.append(r),n.button(`重新开局`,()=>W(),{primary:!0}),t.append(n.element);let i=document.createElement(`div`);i.className=`g-checkers-board`,t.append(i);let l=document.createElement(`p`);l.className=`text-sm text-slate-500`,l.textContent=`你是红方，点自己的棋子开始`,t.append(l);let u=o(t),d=[],f=`easy`,p=1,m=null,h=[],g=[],_=!1,v=!1,y=[],b=[],x=()=>Oe[f],S=(e,t)=>(e+t)%2==1,C=(e,t)=>e>=0&&e<De&&t>=0&&t<De,w=e=>e.map(e=>e.slice()),T=e=>e>0?1:e<0?-1:0,E=e=>Math.abs(e)===2,D=(e,t)=>`${t}|${e.map(e=>e.join(`,`)).join(`;`)}`,O=()=>{let e=Array.from({length:De},()=>Array(De).fill(0));for(let t=0;t<De;t++)for(let n=0;n<De;n++)S(t,n)&&(t<3?e[t][n]=-1:t>4&&(e[t][n]=1));return e},k=e=>E(e)?[[-1,-1],[-1,1],[1,-1],[1,1]]:e===1?[[-1,-1],[-1,1]]:[[1,-1],[1,1]],A=(e,t,n)=>{let r=e[t][n],i=[];return k(r).forEach(([r,a])=>{let o=t+r,s=n+a;C(o,s)&&S(o,s)&&e[o][s]===0&&i.push({from:{row:t,column:n},path:[{row:o,column:s}],captures:[]})}),i},j=(e,t,n)=>{let r=[],i=e[t][n],a=(e,i,o,s,c,l)=>{let u=!1;k(l).forEach(([t,n])=>{let r=i+t,d=o+n,f=i+2*t,p=o+2*n;if(!C(f,p)||!S(f,p)||e[f][p]!==0||T(e[r][d])!==-T(l)||c.some(e=>e.row===r&&e.column===d))return;u=!0;let m=w(e);m[i][o]=0,m[r][d]=0,m[f][p]=l,a(m,f,p,s.concat([{row:f,column:p}]),c.concat([{row:r,column:d}]),l)}),!u&&s.length>0&&r.push({from:{row:t,column:n},path:s.slice(),captures:c.slice()})};return a(e,t,n,[],[],i),r},M=(e,t)=>{let n=[];for(let r=0;r<De;r++)for(let i=0;i<De;i++)T(e[r][i])===t&&(n.push(...j(e,r,i)),n.push(...A(e,r,i)));return n},N=(e,t)=>{let n=w(e),r=n[t.from.row][t.from.column];n[t.from.row][t.from.column]=0,t.captures.forEach(e=>{n[e.row][e.column]=0});let i=t.path[t.path.length-1];return r===1&&i.row===0&&(r=2),r===-1&&i.row===7&&(r=-2),n[i.row][i.column]=r,n},P=(e,t)=>e.flat().filter(e=>T(e)===t).length,F=e=>{let t=0;for(let n=0;n<De;n++)for(let r=0;r<De;r++){let i=e[n][r];if(i===0)continue;let a=Math.abs(i)===2?175:100;i===1&&(a+=(7-n)*3),i===-1&&(a+=n*3),a+=(3-Math.abs(r-3.5))*2,t+=i>0?a:-a}return t},I=(e,t,n,r,i)=>{let a=M(e,n?1:-1);if(a.length===0)return n?-1e5+t:1e5-t;if(t===0)return F(e);if(n){let n=-1/0;return a.forEach(a=>{n=Math.max(n,I(N(e,a),t-1,!1,r,i)),r=Math.max(r,n)}),n}let o=1/0;return a.forEach(n=>{o=Math.min(o,I(N(e,n),t-1,!0,r,i)),i=Math.min(i,o)}),o},L=()=>{let e=M(d,-1);if(e.length===0)return null;if(f===`easy`){let t=e.filter(e=>e.captures.length>0),n=t.length>0?t:e;return n[Math.floor(Math.random()*n.length)]}let t=x().depth-1,n=1/0,r=[];return e.forEach(e=>{let i=I(N(d,e),t,!0,-1/0,1/0);i<n?(n=i,r=[e]):i===n&&r.push(e)}),r[Math.floor(Math.random()*r.length)]},R=()=>{let e=new Map;h.forEach(t=>{let n=t.path[t.path.length-1],r=`${n.row},${n.column}`;e.set(r,[...e.get(r)??[],t])});let t=new Set(g.filter(e=>e.captures.length>0).map(e=>`${e.from.row},${e.from.column}`));for(let n=0;n<De;n++)for(let r=0;r<De;r++){let i=b[n][r],a=`${n},${r}`;i.className=`g-checkers-square ${S(n,r)?`is-dark`:`is-light`}`,i.replaceChildren(),m&&m.row===n&&m.column===r&&i.classList.add(`is-selected`),e.has(a)&&(i.classList.add(`is-target`),e.get(a).some(e=>e.captures.length>0)&&i.classList.add(`is-capture-target`)),p===1&&!v&&!m&&t.has(a)&&i.classList.add(`is-capture-origin`);let o=d[n][r];if(o!==0){let e=document.createElement(`span`);e.className=`g-checkers-piece ${o>0?`is-red`:`is-black`}${E(o)?` is-king`:``}`,i.append(e)}}n.set(`red`,P(d,1)),n.set(`black`,P(d,-1)),n.set(`turn`,_?`本局结束`:p===1?`你（红）`:v?`AI 思考中…`:`AI（黑）`)},z=(e,t)=>{_=!0,v=!1,l.textContent=t,R();let n=e===`win`?`你赢了 🎉`:e===`lose`?`你输了`:`和棋`;u.show({heading:n,message:t,label:`再来一局`,onAction:()=>W()})},B=e=>{let t=-e;if(y.push(D(d,t)),P(d,t)===0){z(e===1?`win`:`lose`,e===1?`对方棋子全被吃光了。`:`你的棋子全被吃光了。`);return}if(M(d,t).length===0){z(e===1?`win`:`lose`,e===1?`对方无子可走。`:`你无子可走。`);return}let n=D(d,t);if(y.filter(e=>e===n).length>=3){z(`draw`,`同一局面重复三次，判和。`);return}p=t,p===-1?H():V()},V=()=>{p=1,v=!1,m=null,h=[],g=M(d,1),l.textContent=`轮到你了，点棋子再点目标格`,R();let e=new Set(g.map(e=>`${e.from.row},${e.from.column}`));if(e.size===1){let[t]=[...e],[n,r]=t.split(`,`).map(Number);m={row:n,column:r},h=g.filter(e=>e.from.row===n&&e.from.column===r),R()}},H=()=>{p=-1,v=!0,m=null,h=[],g=[],l.textContent=f===`hard`?`AI 思考中（深度 4 可能需要一两秒）…`:`AI 思考中…`,R(),window.setTimeout(()=>{if(_)return;let e=L();if(!e){z(`win`,`对方无子可走。`);return}d=N(d,e),v=!1,B(-1)},f===`hard`?300:200)},U=(e,t)=>{if(_||v||p!==1)return;let n=h.filter(n=>{let r=n.path[n.path.length-1];return r.row===e&&r.column===t});if(n.length>0&&m){n.sort((e,t)=>t.captures.length-e.captures.length),d=N(d,n[0]),m=null,h=[],g=[],B(1);return}if(T(d[e][t])===1){let n=g.filter(n=>n.from.row===e&&n.from.column===t);if(n.length===0){m=null,h=[],R();return}m={row:e,column:t},h=n,R();return}m=null,h=[],R()};for(let e=0;e<De;e++){let t=[];for(let n=0;n<De;n++){let r=document.createElement(`button`);r.type=`button`,r.className=`g-checkers-square`,r.addEventListener(`click`,()=>U(e,n)),i.append(r),t.push(r)}b.push(t)}let W=()=>{f=Oe[r.value]?r.value:`easy`,d=O(),_=!1,v=!1,m=null,h=[],g=[],y=[D(d,1)],u.hide(),V()};return r.addEventListener(`change`,()=>W()),W(),()=>{}}},je=e({default:()=>Le}),Me={K:`♚`,Q:`♛`,R:`♜`,B:`♝`,N:`♞`,P:`♟`},Ne=[`a`,`b`,`c`,`d`,`e`,`f`,`g`,`h`],Pe={P:1,N:3,B:3,R:5,Q:9,K:0},Fe={K:`王`,Q:`后`,R:`车`,B:`象`,N:`马`,P:`兵`},Ie=`
.g-chess-board {
    display: grid;
    width: 100%;
    max-width: 30rem;
    aspect-ratio: 1 / 1;
    /* 行列都强制均分：否则行高按内容自适应，有棋子的格子会被字形撑大 */
    grid-template-columns: repeat(8, minmax(0, 1fr));
    grid-template-rows: repeat(8, minmax(0, 1fr));
    border-radius: 0.6rem;
    overflow: hidden;
    border: 1px solid rgb(15 23 42 / 0.12);
    background: #a9b6c8;
    box-shadow: 0 8px 22px rgb(15 23 42 / 0.22);
    touch-action: manipulation;
    user-select: none;
    -webkit-user-select: none;
}
.g-chess-square {
    position: relative;
    display: grid;
    place-items: center;
    min-width: 0;
    min-height: 0;
    padding: 0;
    border: 0;
    background: none;
    font-family: "Segoe UI Symbol", "Noto Sans Symbols 2", "Apple Symbols", "DejaVu Sans", system-ui, sans-serif;
    font-size: clamp(1.5rem, 6.4vw, 2.25rem);
    line-height: 1;
    cursor: pointer;
    transition: filter 0.12s ease;
    -webkit-tap-highlight-color: transparent;
    overflow: hidden;
}
/* 深浅格拉开对比，棋子黑白都清楚 */
.g-chess-square.is-light {
    background: #eef2f7;
}
.g-chess-square.is-dark {
    background: #93a3ba;
}
.g-chess-square:hover {
    filter: brightness(1.06);
}
/* 棋子用独立元素承载：白子填白 + 深色描边，黑子填深色 + 浅色描边 */
.g-chess-piece {
    position: relative;
    z-index: 1;
    line-height: 1;
    pointer-events: none;
}
.g-chess-piece.is-white {
    color: #ffffff;
    -webkit-text-stroke: 1.2px #1f2937;
    text-shadow: 0 1px 2px rgb(15 23 42 / 0.45);
}
.g-chess-piece.is-black {
    color: #131c2b;
    -webkit-text-stroke: 1px rgb(248 250 252 / 0.5);
    text-shadow: 0 1px 2px rgb(248 250 252 / 0.35);
}
/* 坐标角标：底行 a-h、首列 1-8，淡淡的，不抢棋子 */
.g-chess-coord {
    position: absolute;
    z-index: 2;
    font-family: system-ui, sans-serif;
    font-size: 0.55rem;
    font-weight: 600;
    line-height: 1;
    pointer-events: none;
}
.g-chess-coord.is-file {
    right: 3px;
    bottom: 2px;
}
.g-chess-coord.is-rank {
    left: 3px;
    top: 2px;
}
.g-chess-square.is-light .g-chess-coord {
    color: rgb(100 116 139 / 0.7);
}
.g-chess-square.is-dark .g-chess-coord {
    color: rgb(241 245 249 / 0.85);
}
/* 上一步走的格子 */
.g-chess-square.is-last::before {
    content: '';
    position: absolute;
    inset: 0;
    background: rgb(99 102 241 / 0.24);
}
.g-chess-square.is-selected {
    box-shadow: inset 0 0 0 3px #4f46e5;
}
/* 可走格：空格显示圆点，可吃子的格显示圆环 */
.g-chess-square.is-target::after {
    content: '';
    position: absolute;
    width: 30%;
    height: 30%;
    border-radius: 9999px;
    background: rgb(79 70 229 / 0.45);
}
.g-chess-square.is-target-capture::after {
    content: '';
    position: absolute;
    width: 78%;
    height: 78%;
    border-radius: 9999px;
    box-shadow: inset 0 0 0 3px rgb(79 70 229 / 0.85);
}
/* 被将军：红框 + 红光 */
.g-chess-square.is-check::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(circle, rgb(239 68 68 / 0.55), rgb(239 68 68 / 0.08));
}
.g-chess-square.is-check {
    box-shadow: inset 0 0 0 3px #ef4444;
}
.g-chess-promo {
    display: grid;
    place-items: center;
    width: 3rem;
    height: 3rem;
    border-radius: 0.75rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    font-size: 1.9rem;
    font-family: "Segoe UI Symbol", "Noto Sans Symbols 2", "Apple Symbols", system-ui, sans-serif;
    cursor: pointer;
}
.g-chess-promo.is-white-piece {
    color: #ffffff;
    -webkit-text-stroke: 1.2px #1f2937;
}
.g-chess-promo.is-black-piece {
    color: #131c2b;
}
`,Le={id:`chess`,name:`国际象棋`,desc:`完整规则的象棋对局，可双人对战或挑战电脑。`,tags:[`棋类`,`鼠标 / 触控`],how:[`点自己的棋子，再点高亮的目标格落子；支持吃过路兵、王车易位与兵到底线升变`,`被将军时格子会红框提示，将杀或逼和会立即结算`,`默认人机对战（你执白，电脑用材料估值 + 深度 2 的极小极大），也可以切换成双人对战`],mount(e){c(`chess`,Ie);let t=s(e),n=a([[`turn`,`当前`,`白方走子`],[`white`,`白方战力`,39],[`black`,`黑方战力`,39],[`eaten`,`已吃子`,`—`]]),r=n.button(`双人对战`,()=>J());n.button(`重新开局`,()=>te(),{primary:!0}),t.append(n.element);let i=document.createElement(`div`);i.className=`g-chess-board`,t.append(i);let l=document.createElement(`p`);l.className=`text-sm text-slate-500`,l.textContent=`点自己的棋子选棋，再点目标格落子`,t.append(l);let u=o(t),d=[],f=[],p=[],m=`w`,h=null,g=[],_=`ai`,v={w:!1,b:!1},y={w:[!1,!1],b:[!1,!1]},b=null,x=!1,S=null,C=(e,t)=>e>=0&&e<8&&t>=0&&t<8,w=(e,t)=>C(e,t)?p[e][t]:null,T=()=>{p=[[{type:`R`,color:`b`},{type:`N`,color:`b`},{type:`B`,color:`b`},{type:`Q`,color:`b`},{type:`K`,color:`b`},{type:`B`,color:`b`},{type:`N`,color:`b`},{type:`R`,color:`b`}],Array.from({length:8},()=>({type:`P`,color:`b`})),...Array.from({length:4},()=>Array(8).fill(null)),Array.from({length:8},()=>({type:`P`,color:`w`})),[{type:`R`,color:`w`},{type:`N`,color:`w`},{type:`B`,color:`w`},{type:`Q`,color:`w`},{type:`K`,color:`w`},{type:`B`,color:`w`},{type:`N`,color:`w`},{type:`R`,color:`w`}]],m=`w`,h=null,g=[],v={w:!1,b:!1},y={w:[!1,!1],b:[!1,!1]},b=null,S=null,x=!1},E=e=>{for(let t=0;t<8;t++)for(let n=0;n<8;n++){let r=w(t,n);if(r&&r.type===`K`&&r.color===e)return[t,n]}return null},D=(e,t,n)=>{for(let r=0;r<8;r++)for(let i=0;i<8;i++){let a=w(r,i);if(a&&a.color===n&&O(r,i,!0).some(([n,r])=>n===e&&r===t))return!0}return!1},O=(e,t,n)=>{let r=w(e,t);if(!r)return[];let{type:i,color:a}=r,o=[],s=[[-1,0],[1,0],[0,-1],[0,1],[-1,-1],[-1,1],[1,-1],[1,1]],c=[[-2,-1],[-2,1],[-1,-2],[-1,2],[1,-2],[1,2],[2,-1],[2,1]],l=(e,t)=>{if(!C(e,t))return;let n=w(e,t);(!n||n.color!==a)&&o.push([e,t])},u=(n,r)=>{let i=e+n,s=t+r;for(;C(i,s);){let e=w(i,s);if(!e){o.push([i,s]),i+=n,s+=r;continue}e.color!==a&&o.push([i,s]);break}};if(i===`R`)[[-1,0],[1,0],[0,-1],[0,1]].forEach(([e,t])=>u(e,t));else if(i===`B`)[[-1,-1],[-1,1],[1,-1],[1,1]].forEach(([e,t])=>u(e,t));else if(i===`Q`)s.forEach(([e,t])=>u(e,t));else if(i===`N`)c.forEach(([n,r])=>l(e+n,t+r));else if(i===`K`){if(s.forEach(([n,r])=>l(e+n,t+r)),!n){let e=a===`w`?7:0,t=a===`w`?`b`:`w`,n=a===`w`?v.w:v.b,r=a===`w`?y.w:y.b;!n&&!r[0]&&!w(e,1)&&!w(e,2)&&!w(e,3)&&!D(e,4,t)&&!D(e,3,t)&&!D(e,2,t)&&o.push([e,2]),!n&&!r[1]&&!w(e,5)&&!w(e,6)&&!D(e,4,t)&&!D(e,5,t)&&!D(e,6,t)&&o.push([e,6])}}else if(i===`P`){let r=a===`w`?-1:1,i=a===`w`?6:1;n||w(e+r,t)||(o.push([e+r,t]),e===i&&!w(e+2*r,t)&&o.push([e+2*r,t])),[[e+r,t-1],[e+r,t+1]].forEach(([t,i])=>{if(!C(t,i))return;let s=w(t,i);s&&s.color!==a&&o.push([t,i]),!n&&b?.piece===`P`&&b.fromColumn===b.toColumn&&b.toRow===e&&b.fromRow===e+2*r&&b.toColumn===i&&o.push([t,i])})}return o},k=(e,t)=>{let n=w(e,t);if(!n||n.color!==m)return[];let r=O(e,t,!1),i=[],a=n.type===`K`?[e,t]:E(m);return r.forEach(([r,o])=>{let s=p[r][o],c=p[e][t];p[r][o]=c,p[e][t]=null;let l=null;n.type===`P`&&b?.piece===`P`&&b.fromColumn===b.toColumn&&b.toRow===e&&b.fromRow===e+(m===`w`?-2:2)&&b.toColumn===o&&(l=[b.toRow,b.toColumn],p[b.toRow][b.toColumn]=null);let u=null;if(n.type===`K`&&Math.abs(o-t)===2){let t=o===2?0:7,n=o===2?3:5;u={from:[e,t],to:[e,n],piece:p[e][t]},p[e][n]=p[e][t],p[e][t]=null}let d=n.type===`K`?r:a[0],f=n.type===`K`?o:a[1],h=D(d,f,m===`w`?`b`:`w`);p[e][t]=c,p[r][o]=s,l&&(p[l[0]][l[1]]={type:`P`,color:m===`w`?`b`:`w`}),u&&(p[u.from[0]][u.from[1]]=u.piece,p[u.to[0]][u.to[1]]=null),h||i.push([r,o])}),i},A=e=>{let t=[];for(let n=0;n<8;n++)for(let r=0;r<8;r++){let i=w(n,r);i&&i.color===e&&k(n,r).forEach(([e,i])=>t.push({from:[n,r],to:[e,i]}))}return t},j=e=>{let t=E(e);return!!t&&D(t[0],t[1],e===`w`?`b`:`w`)},M=e=>j(e)&&A(e).length===0,N=e=>!j(e)&&A(e).length===0,P=(e,t,n,r,i)=>{let a=p[e][t];if(!a||!k(e,t).some(([e,t])=>e===n&&t===r))return!1;if(b={piece:a.type,fromRow:e,fromColumn:t,toRow:n,toColumn:r},a.type===`K`&&(a.color===`w`?v.w=!0:v.b=!0,Math.abs(r-t)===2)){let t=r===2?0:7,n=r===2?3:5;p[e][n]=p[e][t],p[e][t]=null}if(a.type===`R`){let e=a.color===`w`?y.w:y.b;t===0&&(e[0]=!0),t===7&&(e[1]=!0)}a.type===`P`&&b.piece===`P`&&Math.abs(b.fromColumn-b.toColumn)===1&&b.toRow===e&&b.fromRow===e+(a.color===`w`?-2:2)&&b.toColumn===r&&(p[b.toRow][b.toColumn]=null);let o=i;return a.type===`P`&&(n===0||n===7)&&(o||=`Q`),p[n][r]=o?{type:o,color:a.color}:a,p[e][t]=null,m=m===`w`?`b`:`w`,!0},F=()=>p.map(e=>e.map(e=>e?{...e}:null)),I=()=>({kingMoved:{...v},rookMoved:{w:[...y.w],b:[...y.b]}}),L=(e,t,n,r)=>{p=e.map(e=>e.map(e=>e?{...e}:null)),v=t.kingMoved,y={w:[...t.rookMoved.w],b:[...t.rookMoved.b]},m=n,b=r},R=()=>{let e=0;for(let t=0;t<8;t++)for(let n=0;n<8;n++){let r=w(t,n);r&&(e+=r.color===`w`?Pe[r.type]:-Pe[r.type])}return e},z=(e,t,n,r)=>{if(e===0)return R();let i=r?`b`:`w`,a=A(i);if(a.length===0)return j(i)?r?-1e4:1e4:0;let o=F(),s=I(),c=m,l=b?{...b}:null;if(r){let r=-1/0;return a.forEach(i=>{P(i.from[0],i.from[1],i.to[0],i.to[1]);let a=z(e-1,t,n,!1);L(o,s,c,l),r=Math.max(r,a),t=Math.max(t,a)}),r}let u=1/0;return a.forEach(r=>{P(r.from[0],r.from[1],r.to[0],r.to[1]);let i=z(e-1,t,n,!0);L(o,s,c,l),u=Math.min(u,i),n=Math.min(n,i)}),u},B=e=>{let t=A(`b`);if(t.length===0)return null;let n=F(),r=I(),i=m,a=b?{...b}:null,o=-1/0,s=t[0];return t.forEach(t=>{P(t.from[0],t.from[1],t.to[0],t.to[1]);let c=-z(e-1,-1/0,1/0,!1);L(n,r,i,a),c>o&&(o=c,s=t)}),s},V=e=>p.flat().reduce((t,n)=>n&&n.color===e?t+Pe[n.type]:t,0),H=()=>{n.set(`turn`,x?`本局结束`:m===`w`?`白方走子`:_===`ai`?`电脑思考中…`:`黑方走子`),n.set(`white`,V(`w`)),n.set(`black`,V(`b`));let e=39-V(`w`)+39-V(`b`);n.set(`eaten`,e>0?`${e} 点`:`—`)},U=()=>{let e=E(m),t=e&&D(e[0],e[1],m===`w`?`b`:`w`),n=new Set(g.map(([e,t])=>`${e},${t}`));for(let r=0;r<8;r++)for(let i=0;i<8;i++){let a=d[r][i],o=f[r][i],s=w(r,i);a.className=`g-chess-square ${(r+i)%2==0?`is-light`:`is-dark`}`,o.className=`g-chess-piece${s?s.color===`w`?` is-white`:` is-black`:``}`,o.textContent=s?Me[s.type]:``,h&&h[0]===r&&h[1]===i&&a.classList.add(`is-selected`),n.has(`${r},${i}`)&&a.classList.add(s?`is-target-capture`:`is-target`),e&&r===e[0]&&i===e[1]&&t&&a.classList.add(`is-check`),b&&(r===b.fromRow&&i===b.fromColumn||r===b.toRow&&i===b.toColumn)&&a.classList.add(`is-last`)}H()},W=(e,t,n,r)=>{S={fromRow:e,fromColumn:t,toRow:n,toColumn:r};let i=p[e][t].color;u.show({heading:`选择升变的棋子`,message:`${i===`w`?`白`:`黑`}兵走到了底线，选一个棋子：`,label:`升变为后`,onAction:()=>G(`Q`)});let a=document.createElement(`div`);a.className=`mt-3 flex justify-center gap-2`,a.dataset.promotion=`1`,[`Q`,`R`,`B`,`N`].forEach(e=>{let t=document.createElement(`button`);t.type=`button`,t.className=`g-chess-promo ${i===`w`?`is-white-piece`:`is-black-piece`}`,t.textContent=Me[e],t.title=Fe[e],t.addEventListener(`click`,()=>G(e)),a.append(t)}),u.element.querySelector(`.max-w-xs`)?.append(a)},G=e=>{if(!S)return;let{fromRow:t,fromColumn:n,toRow:r,toColumn:i}=S;S=null,P(t,n,r,i,e),h=null,g=[],U(),q(`${K({type:e},[t,n],[r,i])}（升变）`)},K=(e,t,n,r=``)=>{let i=`${Ne[t[1]]}${8-t[0]}`,a=`${Ne[n[1]]}${8-n[0]}`;return`${r}${Fe[e.type]} ${i} → ${a}`},q=e=>{if(M(`w`)){x=!0,U(),u.show({heading:`将杀！黑方获胜`,message:`白方被将杀。`,label:`再来一局`,onAction:()=>te()});return}if(M(`b`)){x=!0,U(),u.show({heading:`将杀！白方获胜 🎉`,message:`黑方被将杀。`,label:`再来一局`,onAction:()=>te()});return}if(N(m)){x=!0,U(),u.show({heading:`逼和`,message:`当前一方无子可动但未被将军，判和。`,label:`再来一局`,onAction:()=>te()});return}j(m)?l.textContent=e?`${e}，将军！`:`${m===`w`?`白方`:`黑方`}被将军！`:l.textContent=e??(m===`w`?`轮到白方走子`:`轮到黑方走子`),U(),_===`ai`&&m===`b`&&(l.textContent=`电脑思考中…`,window.setTimeout(()=>{if(x)return;let e=B(2);if(!e)return;let t=p[e.from[0]][e.from[1]],n=t.type===`P`&&(e.to[0]===0||e.to[0]===7)?`Q`:void 0;P(e.from[0],e.from[1],e.to[0],e.to[1],n),U(),q(K(t,e.from,e.to,`电脑走了 `))},300))},ee=(e,t)=>{if(x||S||_===`ai`&&m===`b`)return;if(h&&h[0]===e&&h[1]===t){h=null,g=[],l.textContent=`已取消选择`,U();return}if(h){let[n,r]=h;if(g.some(([n,r])=>n===e&&r===t)){let i=p[n][r];if(i.type===`P`&&(e===0||e===7)){W(n,r,e,t);return}P(n,r,e,t),h=null,g=[],U(),q(K(i,[n,r],[e,t]));return}}let n=w(e,t);if(n&&n.color===m){h=[e,t],g=k(e,t);let r=`${Ne[t]}${8-e}`;l.textContent=g.length>0?`${Fe[n.type]}（${r}）可走 ${g.length} 步，点高亮格落子`:`${Fe[n.type]}（${r}）暂时没有可走的格子`,U();return}h=null,g=[],U()};for(let e=0;e<8;e++){let t=[],n=[];for(let r=0;r<8;r++){let a=document.createElement(`button`);if(a.type=`button`,a.className=`g-chess-square`,a.setAttribute(`aria-label`,`${Ne[r]}${8-e}`),a.addEventListener(`click`,()=>ee(e,r)),e===7){let e=document.createElement(`span`);e.className=`g-chess-coord is-file`,e.textContent=Ne[r],a.append(e)}if(r===0){let t=document.createElement(`span`);t.className=`g-chess-coord is-rank`,t.textContent=String(8-e),a.append(t)}let o=document.createElement(`span`);o.className=`g-chess-piece`,a.append(o),i.append(a),t.push(a),n.push(o)}d.push(t),f.push(n)}let J=()=>{_=_===`ai`?`friend`:`ai`,r.textContent=_===`ai`?`双人对战`:`人机对战`,te()},te=()=>{T(),u.hide(),u.element.querySelector(`[data-promotion]`)?.remove(),l.textContent=_===`ai`?`你执白，点棋子选棋`:`双人对战：白方先走`,U()};return te(),()=>{}}},Re=e({default:()=>He}),ze=6,Be=7,Ve=`
.g-connect-four-board {
    display: grid;
    gap: 0.35rem;
    width: 100%;
    max-width: 30rem;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    border-radius: 1rem;
    background: #4f46e5;
    padding: 0.6rem;
}
.g-connect-four-cell {
    aspect-ratio: 1 / 1;
    border-radius: 9999px;
    background: var(--color-slate-100);
    cursor: pointer;
    transition: background-color 0.15s ease, transform 0.1s ease;
}
.g-connect-four-cell:hover {
    transform: scale(1.05);
}
.g-connect-four-cell.is-p1 {
    background: #facc15;
    cursor: default;
}
.g-connect-four-cell.is-p2 {
    background: #ef4444;
    cursor: default;
}
.g-connect-four-cell.is-win {
    box-shadow: 0 0 0 3px #fff inset, 0 0 12px rgb(255 255 255 / 0.8);
    cursor: default;
}
`,He={id:`connect-four`,name:`四子棋`,desc:`双方轮流落子，最先在任意方向连成四子的一方获胜。`,tags:[`对弈`,`鼠标 / 触控`],how:[`棋盘 6×7，双方轮流点空格落子（与原实现一致，点任意空格都可以，不受重力限制）`,`横、竖、斜任意方向先连成 4 子即获胜，42 格填满仍未连成算平局`,`可以切换「人机对战」，电脑会优先补自己的连线并封堵你的四连`],mount(e){c(`connect-four`,Ve);let t=s(e),n=a([[`turn`,`当前落子`,`黄方（先手）`],[`steps`,`已落子`,0],[`score`,`比分（黄 : 红）`,`0 : 0`]]),r=n.button(`人机对战`,()=>w());n.button(`重新开始`,()=>T(),{primary:!0}),t.append(n.element);let i=document.createElement(`div`);i.className=`g-connect-four-board`,t.append(i);let l=document.createElement(`p`);l.className=`text-sm text-slate-500`,l.textContent=`黄方先手，点击任意一列落子（棋子会落到最底）`,t.append(l);let u=o(t),d=[],f=[],p=1,m=0,h=!1,g=!1,_={1:0,2:0};for(let e=0;e<ze;e++){let t=[];for(let n=0;n<Be;n++){let r=document.createElement(`button`);r.type=`button`,r.className=`g-connect-four-cell`,r.addEventListener(`click`,()=>S(e,n)),i.append(r),t.push(r)}d.push(t)}let v=(e,t)=>{let n=f[e][t],r=d[e][t];r.classList.toggle(`is-p1`,n===1),r.classList.toggle(`is-p2`,n===2)},y=(e,t,n)=>{for(let[r,i]of[[0,1],[1,0],[1,1],[1,-1]]){let a=[[e,t]];if([[r,i],[-r,-i]].forEach(([r,i])=>{let o=e+r,s=t+i;for(;o>=0&&o<ze&&s>=0&&s<Be&&f[o][s]===n;)a.push([o,s]),o+=r,s+=i}),a.length>=4)return a}return null},b=(e,t)=>{h=!0,t&&t.forEach(([e,t])=>d[e][t].classList.add(`is-win`));let r=e===1?`黄方`:`红方`;(e===1||e===2)&&(_[e]+=1),n.set(`score`,`${_[1]} : ${_[2]}`),n.set(`turn`,`本局结束`),l.textContent=t?`${r}连成四子获胜！`:`棋盘填满，平局`,u.show({heading:t?`${r}获胜 🎉`:`平局`,message:t?`${r}先连成了四个，比分 ${_[1]} : ${_[2]}。`:`棋盘已满，比分 ${_[1]} : ${_[2]}。`,label:`再来一局`,onAction:()=>T()})},x=e=>{for(let t=5;t>=0;t--)if(f[t][e]===-1)return t;return-1},S=(e,t)=>{if(h)return;let r=x(t);if(r===-1){l.textContent=`这一列已经满了，换一列试试`;return}f[r][t]=p,m+=1,v(r,t),n.set(`steps`,m);let i=y(r,t,p);if(i){b(p,i);return}if(m===42){b(0,null);return}p=p===1?2:1,n.set(`turn`,p===1?`黄方`:`红方`),g&&p===2?(l.textContent=`电脑思考中…`,window.setTimeout(()=>{if(!h){let e=C();e&&S(e.row,e.column)}},320)):l.textContent=`轮到${p===1?`黄方`:`红方`}落子`},C=()=>{let e=[];for(let t=0;t<Be;t++){let n=x(t);n!==-1&&e.push({row:n,column:t})}if(e.length===0)return null;let t=t=>e.find(({row:e,column:n})=>{f[e][n]=t;let r=y(e,n,t);return f[e][n]=-1,!!r}),n=t(2);if(n)return n;let r=t(1);if(r)return r;let i=e=>Math.abs(e.column-3);return e.sort((e,t)=>i(e)-i(t))[0]},w=()=>{g=!g,r.textContent=g?`双人对战`:`人机对战`,T()},T=()=>{f=Array.from({length:ze},()=>Array(Be).fill(-1)),p=1,m=0,h=!1,u.hide(),d.flat().forEach(e=>e.classList.remove(`is-p1`,`is-p2`,`is-win`)),n.set(`turn`,`黄方（先手）`),n.set(`steps`,0),n.set(`score`,`${_[1]} : ${_[2]}`),l.textContent=g?`你执黄方先手`:`黄方先手，点击任意一列落子（棋子会落到最底）`};return T(),()=>{}}},Ue=e({default:()=>et}),We=600,Ge=520,Ke=17,qe=34,Je=22,Ye=200,Xe=[`car`,`truck`,`forest`],Ze=[2,2.5,3],Qe=[`#a52523`,`#bdb638`,`#78b14b`],$e=`
.g-crossy-road-canvas {
    display: block;
    border-radius: 1rem;
    background: #365314;
    touch-action: none;
}
`,et={id:`crossy-road`,name:`过马路`,desc:`跳着往前穿车流，别被车撞到，也别撞上树。`,tags:[`街机`,`键盘 / 触控`],how:[`↑ ↓ ← → 或 W A S D 让鸡向前、向后、向左、向右跳一格，每次跳跃固定 200 毫秒`,`往前每跳一条通道加 1 分；被车撞到或被树挡住即结束（卡车更长更快，森林通道要绕开树）`,`车辆会在通道里横向移动并穿屏，通道速度分 2 / 2.5 / 3 三档随机；最高分记录在浏览器里`],mount(e){c(`crossy-road`,$e);let t=s(e),n=a([[`score`,`当前行`,0],[`best`,`最高分`,r(`crossy-road`)]]);n.button(`重新开始`,()=>H(),{primary:!0}),t.append(n.element);let{canvas:u,ctx:d}=l(t,{width:We,height:Ge,className:`g-crossy-road-canvas`}),f=document.createElement(`p`);f.className=`text-sm text-slate-500`,f.textContent=`↑ ↓ ← → 跳跃，注意车流`,t.append(f);let p=o(t),m=[],h=Math.floor(Ke/2),g=0,_=0,v=0,y=!1,b=null,x=0,S=0,C=0,w=0,T=!1,E=h,D=e=>Xe[e%Xe.length],O=e=>{let t=D(e),n=Ze[e%Ze.length],r=[];if(t===`forest`)r.push({x:e*137%We,w:34,color:`#166534`,tree:!0}),r.push({x:(e*311+160)%We,w:34,color:`#166534`,tree:!0});else{let n=t===`truck`?2:3;for(let i=0;i<n;i++)r.push({x:(We/n*i+e*53)%We,w:t===`truck`?96:62,color:Qe[(e+i)%Qe.length],tree:!1})}return{index:e,type:t,speed:e%2==0?n:-n,objects:r}},k=()=>{for(;m.length<g+8;)m.push(O(m.length))},A=()=>{n.set(`score`,v),n.set(`best`,Math.max(r(`crossy-road`),v))},j=()=>{let e=1;return T&&(e=Math.min(1,(performance.now()-w)/Ye)),{row:S+(C-S)*e,column:h+(E-h)*0}},M=e=>430-(e-_)*qe,N=e=>{let t=M(e.index)-qe/2;t<-68||t>554||(e.type===`forest`?d.fillStyle=`#3f6212`:d.fillStyle=`#334155`,d.fillRect(0,t,We,32),e.objects.forEach(e=>{let n=t+4;if(e.tree){d.fillStyle=`#78350f`,d.fillRect(e.x+12,n+12,8,12),d.fillStyle=`#15803d`,d.beginPath(),d.arc(e.x+16,n+10,11,0,Math.PI*2),d.fill();return}d.fillStyle=e.color,d.fillRect(e.x,n+3,e.w,24),d.fillStyle=`#e2e8f0`,d.fillRect(e.x+10,n+6,e.w*.28,18)}))},P=()=>{let{row:e,column:t}=j(),n=We/2+(t-8)*qe,r=M(e)-Je/2;d.fillStyle=`#f8fafc`,d.beginPath(),d.ellipse(n,r,Je/2,Je/2.4,0,0,Math.PI*2),d.fill(),d.fillStyle=`#f59e0b`,d.beginPath(),d.arc(n+Je/2-2,r-2,2.5,0,Math.PI*2),d.fill(),d.fillStyle=`#0f172a`,d.beginPath(),d.arc(n+3,r-3,1.6,0,Math.PI*2),d.fill()},F=()=>{d.fillStyle=`#365314`,d.fillRect(0,0,We,Ge),m.forEach(N),P(),T&&A()},I=e=>{if(e.index!==Math.round(C))return!1;let t=We/2+(E-8)*qe,n=t-Je/2,r=t+Je/2;return e.objects.some(e=>r>e.x+2&&n<e.x+e.w-2)},L=()=>{y=!0;let e=i(`crossy-road`,v);A(),f.textContent=`撞上了，本次前进 ${v} 行`,p.show({heading:v>=e&&v>0?`刷新最高分 🎉`:`游戏结束`,message:`前进 ${v} 行，最高分 ${e}。`,label:`再来一局`,onAction:()=>H()})},R=e=>{let t=Math.min(32,e-x);x=e,y||(m.forEach(e=>{e.type!==`forest`&&e.objects.forEach(n=>{n.x+=e.speed*(t/16.67),n.x>640&&(n.x=-n.w-20),n.x<-n.w-40&&(n.x=620)})}),T?(e-w)/Ye>=1&&(T=!1,g=C,h=E,v=Math.max(v,g),A(),m.some(I)&&L()):m.some(e=>e.index===g&&e.type!==`forest`&&e.objects.some(e=>{let t=We/2+(h-8)*qe;return t+Je/2>e.x+2&&t-Je/2<e.x+e.w-2}))&&L(),g>_+2&&(_=g-2),g<_-2&&(_=g+2)),F(),b=window.requestAnimationFrame(R)},z=(e,t)=>{if(y||T)return;let n=Math.min(16,Math.max(0,h+e)),r=Math.max(0,g+t);(n!==h||r!==g)&&(S=g,C=r,E=n,w=performance.now(),T=!0,k())},B=e=>{let t={ArrowUp:[0,1],w:[0,1],W:[0,1],ArrowDown:[0,-1],s:[0,-1],S:[0,-1],ArrowLeft:[-1,0],a:[-1,0],A:[-1,0],ArrowRight:[1,0],d:[1,0],D:[1,0]}[e.key];t&&(e.preventDefault(),z(t[0],t[1]))},V=()=>{let e=null;u.addEventListener(`pointerdown`,t=>{e={x:t.clientX,y:t.clientY}}),u.addEventListener(`pointerup`,t=>{if(!e)return;let n=t.clientX-e.x,r=t.clientY-e.y;e=null,!(Math.max(Math.abs(n),Math.abs(r))<24)&&(Math.abs(n)>Math.abs(r)?z(n>0?1:-1,0):z(0,r>0?-1:1))})},H=()=>{window.cancelAnimationFrame(b),m=[],h=Math.floor(Ke/2),E=h,g=0,_=0,v=0,y=!1,T=!1,S=0,C=0;for(let e=0;e<12;e++)m.push(O(e));p.hide(),A(),f.textContent=`↑ ↓ ← → 跳跃，注意车流`,x=performance.now(),b=window.requestAnimationFrame(R)};return window.addEventListener(`keydown`,B),V(),H(),()=>{y=!0,window.cancelAnimationFrame(b),window.removeEventListener(`keydown`,B)}}},tt=e({default:()=>ot}),nt=[`⚀`,`⚁`,`⚂`,`⚃`,`⚄`,`⚅`],rt=1e3,it=24,at=`
.g-dice-roll-face {
    line-height: 1;
    font-size: clamp(4.5rem, 26vw, 8rem);
    color: #4f46e5;
    transition: transform 0.15s ease, color 0.15s ease;
}
.g-dice-roll-face.is-rolling {
    animation: g-dice-roll-shake 0.35s linear infinite;
    color: #94a3b8;
}
@keyframes g-dice-roll-shake {
    0% { transform: translateY(0) rotate(-8deg); }
    50% { transform: translateY(-10px) rotate(8deg); }
    100% { transform: translateY(0) rotate(-8deg); }
}
.g-dice-roll-count {
    display: flex;
    flex: 1 1 auto;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.75rem;
    color: var(--color-slate-500);
}
.g-dice-roll-track {
    position: relative;
    flex: 1 1 auto;
    height: 0.45rem;
    overflow: hidden;
    border-radius: 9999px;
    background: var(--color-slate-200);
}
.g-dice-roll-fill {
    position: absolute;
    inset: 0 auto 0 0;
    border-radius: 9999px;
    background: #6366f1;
    transition: width 0.2s ease;
}
.g-dice-roll-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    border-radius: 0.75rem;
    background: var(--color-slate-50);
    padding: 0.35rem 0.7rem;
    font-size: 0.8rem;
    color: var(--color-slate-500);
}
`,ot={id:`dice-roll`,name:`掷骰子`,desc:`点一下掷出 1-6 点，自动统计各点数出现次数与平均点。`,tags:[`概率`,`鼠标 / 触控`],how:[`点「掷骰子」，骰子会摇晃约 1 秒后落点，结果取 1-6 均匀随机`,`下方实时统计每个点数出现的次数、累计总和与平均点`,`历史记录保留最近 24 次，可点「清空记录」重新开始统计`],mount(e){c(`dice-roll`,at);let t=s(e),n=a([[`rolls`,`掷出次数`,0],[`total`,`点数总和`,0],[`avg`,`平均点`,`—`]]),r=n.button(`掷骰子`,()=>S(),{primary:!0});n.button(`清空记录`,()=>C()),t.append(n.element);let i=document.createElement(`div`);i.className=`g-dice-roll-face grid w-full place-items-center rounded-2xl bg-slate-100 py-8`,i.textContent=nt[0],t.append(i);let o=document.createElement(`div`);o.className=`grid w-full gap-3 sm:grid-cols-2`,t.append(o);let l=document.createElement(`div`);l.className=`space-y-1.5 rounded-2xl bg-slate-50 p-3`,o.append(l);let u=[0,0,0,0,0,0,0],d=[];for(let e=1;e<=6;e++){let t=document.createElement(`div`);t.className=`g-dice-roll-count`;let n=document.createElement(`span`);n.className=`w-10 shrink-0 font-mono`,n.textContent=`${e} 点`;let r=document.createElement(`span`);r.className=`g-dice-roll-track`;let i=document.createElement(`span`);i.className=`g-dice-roll-fill`,i.style.width=`0%`,r.append(i);let a=document.createElement(`span`);a.className=`w-8 shrink-0 text-right font-mono`,a.textContent=`0`,t.append(n,r,a),l.append(t),d.push({fill:i,value:a})}let f=document.createElement(`div`);f.className=`space-y-1.5 rounded-2xl bg-slate-50 p-3`;let p=document.createElement(`p`);p.className=`text-xs text-slate-400`,p.textContent=`还没有掷过，试试手气。`;let m=document.createElement(`div`);m.className=`space-y-1.5`,f.append(p,m),o.append(f);let h=0,g=0,_=!1,v=null,y=[],b=()=>{let e=Math.max(1,...u);d.forEach((t,n)=>{t.fill.style.width=`${Math.round(u[n+1]/e*100)}%`,t.value.textContent=String(u[n+1])}),n.set(`rolls`,h),n.set(`total`,g),n.set(`avg`,h===0?`—`:(g/h).toFixed(2))},x=e=>{let t=document.createElement(`div`);t.className=`g-dice-roll-item`;let n=document.createElement(`span`);n.textContent=`第 ${h} 次`;let r=document.createElement(`span`);for(r.className=`font-mono text-base text-indigo-600`,r.textContent=nt[e-1],t.append(n,r),m.prepend(t),y.unshift(t),p.classList.toggle(`hidden`,y.length>0);y.length>it;)y.pop()?.remove()},S=()=>{_||(_=!0,r.disabled=!0,r.classList.add(`opacity-50`),i.classList.add(`is-rolling`),v=window.setTimeout(()=>{_=!1,v=null,r.disabled=!1,r.classList.remove(`opacity-50`),i.classList.remove(`is-rolling`);let e=Math.floor(Math.random()*6)+1;i.textContent=nt[e-1],h+=1,g+=e,u[e]+=1,b(),x(e)},rt))},C=()=>{window.clearTimeout(v),v=null,_=!1,r.disabled=!1,r.classList.remove(`opacity-50`),i.classList.remove(`is-rolling`),i.textContent=nt[0],h=0,g=0;for(let e=1;e<=6;e++)u[e]=0;y.splice(0).forEach(e=>e.remove()),p.classList.remove(`hidden`),b()};return b(),()=>{window.clearTimeout(v)}}},st=e({default:()=>bt}),ct=480,lt=600,ut=.45,dt=-12,ft=5,pt=60,mt=14,ht=50,gt=36,_t=40,vt=.4,yt=`
.g-doodle-jump-canvas {
    display: block;
    border-radius: 1rem;
    background: linear-gradient(#e0f2fe, #f8fafc);
}
`,bt={id:`doodle-jump`,name:`跳跳跳`,desc:`踩着平台不断往上跳，注意易碎和会移动的平台。`,tags:[`跳跃`,`键盘 / 触控`],how:[`← → 或 A D 左右移动，也可以按住屏幕下方的左右按钮`,`跳上普通平台会继续弹起，棕色易碎平台踩过就碎，蓝色平台会左右移动`,`只算最高处的成绩，掉出屏幕底部即结束；最高分会记在浏览器里`],mount(e){c(`doodle-jump`,yt);let t=s(e),n=a([[`score`,`得分`,0],[`best`,`最高分`,r(`doodle-jump`)]]),u=n.button(`开始`,()=>F(),{primary:!0});t.append(n.element);let{canvas:d,ctx:f}=l(t,{width:ct,height:lt,className:`g-doodle-jump-canvas`}),p=document.createElement(`div`);p.className=`flex w-full max-w-xs items-center justify-between gap-3`;let m=document.createElement(`button`);m.type=`button`,m.className=`tool-chip h-12 flex-1 justify-center text-lg`,m.textContent=`←`;let h=document.createElement(`button`);h.type=`button`,h.className=`tool-chip h-12 flex-1 justify-center text-lg`,h.textContent=`→`,p.append(m,h),t.append(p);let g=document.createElement(`p`);g.className=`text-sm text-slate-500`,g.textContent=`点「开始」出发，← → 左右移动`,t.append(g);let _=o(t),v={x:0,y:0,vx:0,vy:0},y=[],b=0,x=0,S=0,C=0,w=!1,T=null,E={left:!1,right:!1},D=(e,t,n,r,i)=>{let a=Math.min(i,n/2,r/2);f.beginPath(),f.moveTo(e+a,t),f.lineTo(e+n-a,t),f.quadraticCurveTo(e+n,t,e+n,t+a),f.lineTo(e+n,t+r-a),f.quadraticCurveTo(e+n,t+r,e+n-a,t+r),f.lineTo(e+a,t+r),f.quadraticCurveTo(e,t+r,e,t+r-a),f.lineTo(e,t+a),f.quadraticCurveTo(e,t,e+a,t),f.closePath()},O=(e,t,n,r=`normal`)=>({x:e,y:t,width:n,height:mt,type:r,moveDir:r===`moving`?Math.random()>.5?1:-1:0,moveRange:r===`moving`?40+Math.random()*40:0,startX:e}),k=()=>{y=[];let e=520;for(let t=0;t<10;t++){let n=pt+Math.random()*60,r=Math.random()*(ct-n),i=`normal`;if(t===0)r=(ct-n)/2;else{let e=Math.random();e<.15?i=`break`:e<.35&&(i=`moving`)}y.push(O(r,e,n,i)),e-=ht+Math.random()*70}},A=e=>{let t=y.length>0?Math.min(...y.map(e=>e.y)):e;for(;t>e-lt-200;){t-=ht+Math.random()*70;let e=pt+Math.random()*60,n=Math.random()*(ct-e),r=Math.random(),i=`normal`;r<.12?i=`break`:r<.32&&(i=`moving`),y.push(O(n,t,e,i))}},j=()=>{let e=v.x,t=v.y-b;t<-60||t>620||(f.save(),E.left&&(f.translate(e+gt/2,t+_t/2),f.scale(-1,1),f.translate(-(e+gt/2),-(t+_t/2))),f.fillStyle=`#2d3436`,f.beginPath(),D(e,t,gt,_t,8),f.fill(),f.fillStyle=`#fff`,f.beginPath(),f.arc(e+12,t+14,6,0,Math.PI*2),f.arc(e+gt-12,t+14,6,0,Math.PI*2),f.fill(),f.fillStyle=`#2d3436`,f.beginPath(),f.arc(e+12,t+14,3,0,Math.PI*2),f.arc(e+gt-12,t+14,3,0,Math.PI*2),f.fill(),f.restore())},M=e=>{let t=e.y-b;t<-34||t>650||(e.type===`normal`?(f.fillStyle=`#6bcb77`,f.strokeStyle=`#4ade80`):e.type===`break`?(f.fillStyle=`#c9a959`,f.strokeStyle=`#b8860b`):(f.fillStyle=`#4d96ff`,f.strokeStyle=`#6eb5ff`),f.lineWidth=2,f.beginPath(),D(e.x,t,e.width,e.height,6),f.fill(),f.stroke())},N=()=>{w=!1,window.cancelAnimationFrame(T);let e=i(`doodle-jump`,S);n.set(`best`,e),g.textContent=`掉下去了，本局 ${S} 分`,u.disabled=!1,u.classList.remove(`opacity-50`),_.show({heading:`掉下去了`,message:`本局得分 ${S}，最高分 ${e}。`,label:`再来一局`,onAction:()=>F()})},P=()=>{if(!w)return;C+=1,E.left?v.vx=-5:E.right?v.vx=ft:v.vx*=.85,v.x=Math.max(0,Math.min(444,v.x+v.vx)),v.vy+=ut,v.y+=v.vy;for(let e=y.length-1;e>=0;e--){let t=y[e];if(t.type===`moving`&&(t.x=t.startX+Math.sin((C+t.startX)*.03)*t.moveRange*t.moveDir,t.x=Math.max(0,Math.min(ct-t.width,t.x))),t.y-b>700){y.splice(e,1);continue}let n=v.y+_t;v.x+gt>t.x&&v.x<t.x+t.width&&n>=t.y-2&&n<=t.y+12&&v.vy>=0&&(v.vy=dt,v.y=t.y-_t-1,t.type===`break`&&y.splice(e,1))}let e=v.y-lt*vt;if(e<b){b=e;let t=Math.max(0,Math.floor((x-b)/8));t>S&&(S=t,n.set(`score`,S),n.set(`best`,i(`doodle-jump`,S))),A(b)}if(v.y-b>650){N();return}f.clearRect(0,0,ct,lt),y.forEach(M),j(),T=window.requestAnimationFrame(P)},F=()=>{_.hide(),window.cancelAnimationFrame(T),b=0,S=0,C=0,E.left=!1,E.right=!1,k(),v={x:222,y:y[0].y-_t-2,vx:0,vy:0},x=v.y-lt*vt,w=!0,u.disabled=!0,u.classList.add(`opacity-50`),n.set(`score`,0),n.set(`best`,r(`doodle-jump`)),g.textContent=`← → 左右移动，别掉下去`,T=window.requestAnimationFrame(P)},I=e=>{[`ArrowLeft`,`a`,`A`].includes(e.key)&&(e.preventDefault(),E.left=!0),[`ArrowRight`,`d`,`D`].includes(e.key)&&(e.preventDefault(),E.right=!0)},L=e=>{[`ArrowLeft`,`a`,`A`].includes(e.key)&&(E.left=!1),[`ArrowRight`,`d`,`D`].includes(e.key)&&(E.right=!1)},R=(e,t)=>{e.addEventListener(`pointerdown`,e=>{e.preventDefault(),E[t]=!0}),[`pointerup`,`pointerleave`,`pointercancel`].forEach(n=>e.addEventListener(n,()=>{E[t]=!1}))};return R(m,`left`),R(h,`right`),window.addEventListener(`keydown`,I),window.addEventListener(`keyup`,L),()=>{w=!1,window.cancelAnimationFrame(T),window.removeEventListener(`keydown`,I),window.removeEventListener(`keyup`,L)}}},xt=e({default:()=>Et}),St=10,Ct=6e4,wt=[`🐹`,`🐰`,`🐻`,`🐼`,`🦊`,`🐨`,`🐸`,`🐵`,`🦄`,`🐷`],Tt=`
.g-emoji-catcher-grid {
    display: grid;
    width: 100%;
    max-width: 26rem;
    grid-template-columns: repeat(5, 1fr);
    gap: 0.5rem;
}
.g-emoji-catcher-square {
    display: grid;
    place-items: center;
    aspect-ratio: 1 / 1;
    border: 1px solid var(--color-slate-200);
    border-radius: 0.85rem;
    background: var(--color-white);
    font-size: clamp(1.25rem, 6vw, 1.75rem);
    cursor: pointer;
    transition: background-color 0.1s ease, transform 0.1s ease;
}
.g-emoji-catcher-square:hover {
    background: var(--color-slate-50);
}
.g-emoji-catcher-square.is-target {
    background: var(--color-indigo-50);
    box-shadow: inset 0 0 0 2px #6366f1;
}
.g-emoji-catcher-square.is-miss {
    background: var(--color-rose-50);
}
`,Et={id:`emoji-catcher`,name:`接住表情`,desc:`60 秒内在 10 个格子里点中随机出现的表情。`,tags:[`反应`,`鼠标 / 触控`],how:[`开始后表情会每 0.5 秒在 10 个格子里随机亮起一个`,`点中亮起的格子得 1 分，点空不扣分但会记录失误`,`限时 60 秒，结束后显示命中率并记录最高分`],mount(e){c(`emoji-catcher`,Tt);let t=s(e),n=a([[`score`,`得分`,0],[`left`,`剩余`,`${Ct/1e3} 秒`],[`best`,`最高分`,r(`emoji-catcher`)]]),l=n.button(`开始`,()=>T(),{primary:!0});t.append(n.element);let u=document.createElement(`div`);u.className=`g-emoji-catcher-grid`,t.append(u);let d=document.createElement(`p`);d.className=`text-sm text-slate-500`,d.textContent=`点「开始」，看到表情就点它所在的格子`,t.append(d);let f=o(t),p=[];for(let e=0;e<St;e++){let t=document.createElement(`button`);t.type=`button`,t.className=`g-emoji-catcher-square`,t.dataset.index=String(e),t.addEventListener(`pointerdown`,()=>w(t)),u.append(t),p.push(t)}let m=!1,h=0,g=0,_=0,v=null,y=null,b=null,x=0,S=()=>{p.forEach(e=>{e.classList.remove(`is-target`,`is-miss`),e.textContent=``}),v=null},C=()=>{if(!m)return;S();let e=Math.floor(Math.random()*St),t=p[e];t.textContent=wt[Math.floor(Math.random()*wt.length)],t.classList.add(`is-target`),v=e},w=e=>{m&&(Number(e.dataset.index)===v?(h+=1,g+=1,n.set(`score`,h),n.set(`best`,i(`emoji-catcher`,h)),S()):(_+=1,e.classList.add(`is-miss`),window.setTimeout(()=>e.classList.remove(`is-miss`),160)))},T=()=>{window.clearInterval(y),window.clearInterval(b),f.hide(),S(),m=!0,h=0,g=0,_=0,x=Date.now()+Ct,n.set(`score`,0),n.set(`left`,`${Ct/1e3} 秒`),d.textContent=`开始了！点中亮起的表情`,l.disabled=!0,l.classList.add(`opacity-50`),l.textContent=`进行中…`,y=window.setInterval(C,500),b=window.setInterval(()=>{let e=Math.max(0,Math.ceil((x-Date.now())/1e3));n.set(`left`,`${e} 秒`),Date.now()>=x&&E()},250)},E=()=>{m=!1,window.clearInterval(y),window.clearInterval(b),S();let e=g+_,t=e===0?0:Math.round(g/e*100),r=i(`emoji-catcher`,h);n.set(`left`,`0 秒`),n.set(`best`,r),l.disabled=!1,l.classList.remove(`opacity-50`),l.textContent=`再来一局`,d.textContent=`本局 ${h} 分，命中率 ${t}%`,f.show({heading:h>=r&&h>0?`刷新最高分 🎉`:`时间到`,message:`得分 ${h}，命中率 ${t}%（失误 ${_} 次），最高分 ${r}。`,label:`再来一局`,onAction:()=>T()})};return()=>{m=!1,window.clearInterval(y),window.clearInterval(b)}}},Dt=e({default:()=>Vt}),Ot=800,kt=500,At=40,jt=-10,Mt=10,Nt=1,Pt=-2,Ft=70,It=34,Lt=26,Rt=[[500,100,140],[800,50,140],[1e3,250,140],[1200,150,120],[1600,100,120],[1800,150,120],[2e3,200,120],[2200,250,120],[2400,30,100],[2700,300,100],[3e3,100,80],[3300,250,80],[3600,50,60]],zt=60,Bt=`
.g-flappy-bird-canvas {
    display: block;
    border-radius: 1rem;
    background: linear-gradient(#38bdf8, #bae6fd);
}
`,Vt={id:`flappy-bird`,name:`像素鸟`,desc:`点击 / 空格让小鸟上升，穿过水管缝隙别撞上去。`,tags:[`街机`,`键盘 / 触控`],how:[`点画布、按空格或点「起跳」按钮让小鸟向上飞，松手后会持续下落`,`穿过一对水管得 1 分（原文按每根管子 0.5 分累计），撞到水管或落地即结束`,`结束 1 秒后可以再点一下立刻重开，也可以按「重新开始」按钮`],mount(e){c(`flappy-bird`,Bt);let t=s(e),n=a([[`score`,`得分`,0],[`best`,`最高分`,r(`flappy-bird`)]]),u=n.button(`暂停`,()=>I());n.button(`重新开始`,()=>N(),{primary:!0}),t.append(n.element);let{canvas:d,ctx:f}=l(t,{width:Ot,height:kt,className:`g-flappy-bird-canvas`}),p=document.createElement(`button`);p.type=`button`,p.className=`tool-btn w-full max-w-xs justify-center`,p.textContent=`起跳`,t.append(p);let m=document.createElement(`p`);m.className=`text-sm text-slate-500`,m.textContent=`点画布、按空格或点「起跳」开始`,t.append(m);let h=o(t),g={x:Ot/3,y:kt/2,velocityY:0,angle:0},_=[],v=`prestart`,y=!1,b=0,x=0,S=null,C=()=>{_=[],Rt.forEach(([e,t,n])=>{_.push({x:e,y:t-400,w:Ft,h:400,passed:!1,pair:!1}),_.push({x:e,y:t+n,w:Ft,h:400,passed:!1,pair:!0})})},w=()=>{f.save(),f.translate(g.x+It/2,g.y+Lt/2),f.rotate(g.angle*Math.PI/180),f.fillStyle=`#facc15`,f.beginPath(),f.ellipse(0,0,It/2,Lt/2,0,0,Math.PI*2),f.fill(),f.fillStyle=`#fff`,f.beginPath(),f.arc(6,-5,4.5,0,Math.PI*2),f.fill(),f.fillStyle=`#1e293b`,f.beginPath(),f.arc(7,-5,2,0,Math.PI*2),f.fill(),f.fillStyle=`#f97316`,f.beginPath(),f.moveTo(It/2-2,0),f.lineTo(26,4),f.lineTo(It/2-2,7),f.closePath(),f.fill(),f.restore()},T=()=>{_.forEach(e=>{let t=f.createLinearGradient(e.x,0,e.x+e.w,0);t.addColorStop(0,`#16a34a`),t.addColorStop(.5,`#4ade80`),t.addColorStop(1,`#15803d`),f.fillStyle=t,f.fillRect(e.x,e.y,e.w,e.h)})},E=()=>{f.fillStyle=`#65a30d`,f.fillRect(0,440,Ot,zt),f.fillStyle=`#a3e635`;for(let e=x%40-40;e<Ot;e+=40)f.fillRect(e,440,20,8)},D=()=>Math.round(_.filter(e=>e.pair&&e.x<g.x).length),O=()=>{n.set(`score`,D()),n.set(`best`,Math.max(r(`flappy-bird`),D()))},k=e=>g.x<e.x+e.w&&g.x+It>e.x&&g.y<e.y+e.h&&g.y+Lt>e.y,A=()=>{v=`over`,b=Date.now();let e=i(`flappy-bird`,D());n.set(`best`,e),m.textContent=`撞到啦，本局 ${D()} 分，最高 ${e} 分`,h.show({heading:`游戏结束`,message:`穿过 ${D()} 对水管，最高分 ${e} 分。`,label:`再飞一次`,onAction:()=>N()})},j=()=>{f.clearRect(0,0,Ot,kt),!y&&v===`running`?(x+=Pt,x<-40&&(x=0),_.forEach(e=>{e.x+=Pt}),g.velocityY=Math.min(g.velocityY+Nt,Mt),g.y+=g.velocityY,g.velocityY<0?g.angle=-15:g.angle<70&&(g.angle+=4),(g.y>414||g.y<-26)&&(g.velocityY=0,A()),_.some(k)&&A(),O()):v===`over`&&(g.velocityY=Math.min(g.velocityY+Nt,Mt),g.y=Math.min(g.y+g.velocityY,414)),T(),E(),w(),v===`prestart`&&(f.font=`700 26px system-ui, sans-serif`,f.fillStyle=`#0f172a`,f.textAlign=`center`,f.fillText(`点一下 / 按空格开始`,Ot/2,kt/4),f.textAlign=`left`),y&&(f.font=`700 22px system-ui, sans-serif`,f.fillStyle=`rgb(15 23 42 / 0.6)`,f.textAlign=`center`,f.fillText(`已暂停`,Ot/2,kt/2),f.textAlign=`left`)},M=()=>{if(v===`prestart`){v=`running`,m.textContent=`保持节奏，别撞到水管`,g.velocityY=jt;return}v===`running`&&(g.velocityY=jt)},N=()=>{v=`prestart`,y=!1,u.textContent=`暂停`,g.y=kt/2,g.velocityY=0,g.angle=0,x=0,C(),n.set(`score`,0),n.set(`best`,r(`flappy-bird`)),m.textContent=`点画布、按空格或点「起跳」开始`,h.hide()},P=e=>{if(e.code===`Space`||e.key===` `){if(e.preventDefault(),v===`over`&&Date.now()-b>1e3){N(),v=`running`;return}M()}},F=()=>{if(v===`over`){Date.now()-b>1e3&&(N(),v=`running`);return}M()};d.addEventListener(`pointerdown`,F),p.addEventListener(`click`,F),window.addEventListener(`keydown`,P);let I=()=>{v===`running`&&(y=!y,u.textContent=y?`继续`:`暂停`)};return N(),S=window.setInterval(j,1e3/At),()=>{window.clearInterval(S),window.removeEventListener(`keydown`,P)}}},Ht=e({default:()=>tn}),Z=40,Ut=520,Wt=520,Gt=160,Kt=[1,2,3,4,5],qt=6,Jt=[7,8,9,10,11],Yt=12,Xt=[1,3,6,9,11],Zt=[2,4],Qt=3,$t={easy:{label:`简单（45 秒 · 乌龟不潜水）`,timer:45,speed:.85,diving:!1},medium:{label:`中等（35 秒 · 乌龟会潜水）`,timer:35,speed:1,diving:!0},hard:{label:`困难（28 秒 · 车更快）`,timer:28,speed:1.25,diving:!0}},en=`
.g-frogger-canvas {
    display: block;
    border-radius: 1rem;
    background: #1e293b;
}
`,tn={id:`frogger`,name:`青蛙过河`,desc:`穿过车流与河流，把青蛙送到 5 个终点洞里。`,tags:[`街机`,`键盘 / 触控`],how:[`↑ ↓ ← → 或 W A S D 让青蛙跳一格（每次 160 毫秒），点画布两侧的按钮或滑动也可以`,`公路上别被车撞到；河里要踩在原木或乌龟上跟着漂，掉进水里会淹死（第 2、4 行的乌龟会潜水）`,`安全岛上有蛇巡逻要绕开；填满 5 个终点洞进入下一轮并提速，三轮通关。三档难度倒计时不同`],mount(e){c(`frogger`,en);let t=s(e),n=a([[`lives`,`生命`,3],[`homes`,`已进洞`,`0 / 5`],[`round`,`轮数`,1],[`time`,`剩余时间`,45],[`best`,`最高分`,r(`frogger`)]]),u=document.createElement(`select`);u.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries($t).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,u.append(n)}),n.actions.append(u),n.button(`重新开始`,()=>ne(!0),{primary:!0}),t.append(n.element);let{canvas:d,ctx:f}=l(t,{width:Ut,height:Wt,className:`g-frogger-canvas max-w-[26rem]`}),p=document.createElement(`div`);p.className=`grid w-40 grid-cols-3 gap-1.5`;let m=(e,t,n,r)=>{let i=document.createElement(`button`);i.type=`button`,i.className=`tool-chip h-10 justify-center`,i.style.gridArea=t,i.textContent=e,i.addEventListener(`click`,()=>G(n,r)),p.append(i)};m(`↑`,`1 / 2`,0,-1),m(`←`,`2 / 1`,-1,0),m(`↓`,`2 / 2`,0,1),m(`→`,`2 / 3`,1,0),t.append(p);let h=document.createElement(`p`);h.className=`text-sm text-slate-500`,h.textContent=`↑ ↓ ← → 跳跃，送青蛙进洞`,t.append(h);let g=o(t),_=`easy`,v=0,y=3,b=1,x=[],S=[],C=[],w=null,T={col:6,row:Yt,x:240,y:480,riding:null},E=null,D=0,O=!1,k=!1,A=null,j=0,M=0,N=()=>$t[_],P=()=>N().speed*(b>1?1+(b-1)*.15:1),F=()=>{S=[],C=[];let e=[`#e74c3c`,`#f1c40f`,`#3498db`,`#9b59b6`,`#e67e22`,`#1abc9c`];[{row:7,dir:1,count:3,gap:220,base:1.5,kind:`car`},{row:8,dir:-1,count:3,gap:260,base:1.9,kind:`truck`},{row:9,dir:1,count:4,gap:200,base:1.7,kind:`car`},{row:10,dir:-1,count:3,gap:240,base:2.1,kind:`car`},{row:11,dir:1,count:3,gap:280,base:1.4,kind:`truck`}].forEach(t=>{for(let n=0;n<t.count;n++){let r=t.kind===`car`?Z*(1.45+n%3*.4):Z*(2.1+n%2*.55);S.push({row:t.row,x:(n*t.gap+t.row*37)%(Ut+t.gap)-Z,w:r,dir:t.dir,speed:t.base*P(),color:e[(t.row+n)%e.length],kind:t.kind})}}),[{row:1,kind:`log`,count:3,speed:1.1,width:120},{row:2,kind:`turtle`,count:4,speed:-.9,width:Z*1.6},{row:3,kind:`log`,count:3,speed:.8,width:Z*2.4},{row:4,kind:`turtle`,count:4,speed:1.2,width:Z*1.6},{row:5,kind:`log`,count:3,speed:-1.3,width:Z*3.2}].forEach(e=>{for(let t=0;t<e.count;t++)C.push({row:e.row,kind:e.kind,x:(t*(Ut/e.count)+e.row*29)%680-Z,w:e.width,speed:e.speed*P(),divePeriod:4+Math.random()*2,divePhase:Math.random()*4})}),w={row:qt,x:0,w:Z*1.4,speed:1.6*P()}},I=()=>{n.set(`lives`,Math.max(0,y)),n.set(`homes`,`${x.filter(Boolean).length} / ${x.length}`),n.set(`round`,b),n.set(`time`,Math.max(0,Math.ceil(D))),n.set(`best`,Math.max(r(`frogger`),v))},L=e=>{e&&(v=0,y=3,b=1),x=Xt.map(()=>!1),F(),R(),D=N().timer,O=!1,k=!1,g.hide(),I()},R=()=>{T={col:6,row:Yt,x:240,y:480,riding:null},E=null,D=N().timer,I()},z=(e,t)=>{O=!0,window.cancelAnimationFrame(A);let n=i(`frogger`,v);I(),g.show({heading:e?`通关 🎉`:`游戏结束`,message:`${t}　得分 ${v}，最高分 ${n}。`,label:`再来一局`,onAction:()=>{L(!0),j=performance.now(),A=window.requestAnimationFrame(J)}})},B=e=>{if(--y,h.textContent=e,I(),y<=0){z(!1,e);return}R()},V=e=>{x[e]=!0;let t=Math.floor(D)*10;if(v+=50+t,I(),h.textContent=`进洞得分 +${50+t}`,x.every(Boolean)){if(b>=Qt){z(!0,`三轮全部完成，共 ${v} 分。`);return}b+=1,x=Xt.map(()=>!1),F(),R(),h.textContent=`第 ${b} 轮开始，车速更快了`;return}R()},H=()=>{if(!E)return{x:T.x,y:T.y};let e=Math.min(1,E.elapsed/E.duration),t=1-(1-e)**3;return{x:E.fromX+(E.toX-E.fromX)*t,y:E.fromY+(E.toY-E.fromY)*t-Math.sin(e*Math.PI)*Z*.28}},U=()=>{let e=H();return{x:e.x+7,y:e.y+7,w:26,h:26}},W=(e,t)=>e.x<t.x+t.w&&e.x+e.w>t.x&&e.y<t.y+t.h&&e.y+e.h>t.y,G=(e,t)=>{if(O||E)return;let n=Math.max(0,Math.min(12,T.col+e)),r=Math.max(0,Math.min(Yt,T.row+t));if(r===0){let e=Xt.indexOf(n);if(e===-1||x[e]){h.textContent=`这里没有洞，换个列跳`;return}E={fromX:H().x,fromY:H().y,toX:n*Z,toY:0,elapsed:0,duration:Gt,targetCol:n,targetRow:0,homeIndex:e};return}E={fromX:H().x,fromY:H().y,toX:n*Z,toY:r*Z,elapsed:0,duration:Gt,targetCol:n,targetRow:r,homeIndex:null}},K=()=>{let e=E;if(E=null,T.col=e.targetCol,T.row=e.targetRow,T.x=e.toX,T.y=e.toY,e.homeIndex!==null){V(e.homeIndex);return}Jt.includes(T.row)&&S.some(e=>e.row===T.row&&W(U(),{x:e.x,y:e.row*Z+8,w:e.w,h:24}))&&B(`被车撞到了`)},q=e=>{if(M+=e,!(O||k)){if(E&&(E.elapsed+=e*1e3,E.elapsed>=E.duration&&K()),S.forEach(t=>{t.x+=t.speed*t.dir*e*60,t.x>560&&(t.x=-t.w-40),t.x<-t.w-40&&(t.x=560)}),C.forEach(t=>{t.x+=t.speed*e*60,t.x>680&&(t.x=-160),t.x<-200&&(t.x=560)}),w&&(w.x+=w.speed*e*60,w.x>Ut&&(w.x=-w.w)),D-=e,D<=0){B(`时间到了`);return}if(I(),Kt.includes(T.row)&&!E){let t=U(),n=(T.riding&&C.includes(T.riding)?T.riding:null)??C.find(e=>{let n=N().diving&&e.kind===`turtle`&&Zt.includes(e.row)&&(M+e.divePhase)%e.divePeriod>e.divePeriod-1.2;return e.row===T.row&&!n&&W(t,{x:e.x,y:e.row*Z+6,w:e.w,h:28})});if(!n){T.riding=null,B(`掉进水里了`);return}if(N().diving&&n.kind===`turtle`&&Zt.includes(n.row)&&(M+n.divePhase)%n.divePeriod>n.divePeriod-1.2){T.riding=null,B(`乌龟潜水了`);return}if(T.riding=n,T.x+=n.speed*e*60,T.col=Math.round(T.x/Z),T.x<-20||T.x>Ut-Z*.5){B(`被水流冲出了画面`);return}}else T.row!==Yt&&(T.riding=null);if(!E&&Jt.includes(T.row)){let e=U();if(S.some(t=>t.row===T.row&&W(e,{x:t.x,y:t.row*Z+8,w:t.w,h:24}))){B(`被车撞到了`);return}}!E&&T.row===qt&&w&&W(U(),{x:w.x,y:250,w:w.w,h:20})&&B(`被蛇咬到了`)}},ee=()=>{f.fillStyle=`#0f172a`,f.fillRect(0,0,Ut,Z),f.fillStyle=`#166534`,Xt.forEach((e,t)=>{f.fillStyle=x[t]?`#22c55e`:`#166534`,t===0||t===Xt.length-1?f.fillRect(e*Z-8,0,56,Z):f.fillRect(e*Z-4,0,48,Z)}),Kt.forEach(e=>{f.fillStyle=e%2==0?`#0c4a6e`:`#075985`,f.fillRect(0,e*Z,Ut,Z)}),f.fillStyle=`#334155`,f.fillRect(0,240,Ut,Z),Jt.forEach(e=>{f.fillStyle=e%2==0?`#1f2937`:`#111827`,f.fillRect(0,e*Z,Ut,Z),f.strokeStyle=`rgb(250 250 250 / 0.25)`,f.setLineDash([12,12]),f.beginPath(),f.moveTo(0,e*Z+Z-2),f.lineTo(Ut,e*Z+Z-2),f.stroke(),f.setLineDash([])}),f.fillStyle=`#3f6212`,f.fillRect(0,480,Ut,Z),C.forEach(e=>{let t=N().diving&&e.kind===`turtle`&&Zt.includes(e.row)&&(M+e.divePhase)%e.divePeriod>e.divePeriod-1.2;if(e.kind===`log`)f.fillStyle=`#78350f`,f.fillRect(e.x,e.row*Z+10,e.w,20),f.fillStyle=`#92400e`,f.fillRect(e.x+4,e.row*Z+14,e.w-8,4);else{f.fillStyle=t?`rgb(20 184 166 / 0.35)`:`#14b8a6`;let n=Math.max(1,Math.round(e.w/Z));for(let t=0;t<n;t++)f.beginPath(),f.arc(e.x+Z*.6+t*Z*.8,e.row*Z+Z/2,Z*.3,0,Math.PI*2),f.fill()}}),S.forEach(e=>{f.fillStyle=e.color,f.fillRect(e.x,e.row*Z+8,e.w,24),f.fillStyle=`#e2e8f0`,f.fillRect(e.x+8,e.row*Z+12,e.w*.3,16)}),w&&(f.fillStyle=`#84cc16`,f.fillRect(w.x,254,w.w,12),f.fillStyle=`#365314`,f.fillRect(w.x+w.w-8,258,6,6));let e=H();f.fillStyle=`#22c55e`,f.beginPath(),f.ellipse(e.x+Z/2,e.y+Z/2,Z*.32,Z*.28,0,0,Math.PI*2),f.fill(),f.fillStyle=`#f8fafc`,f.beginPath(),f.arc(e.x+Z*.38,e.y+Z*.38,3.2,0,Math.PI*2),f.arc(e.x+Z*.62,e.y+Z*.38,3.2,0,Math.PI*2),f.fill(),f.fillStyle=`rgb(248 250 252 / 0.85)`,f.font=`12px system-ui, sans-serif`,f.fillText(`第 ${b} 轮 · 剩余 ${Math.max(0,Math.ceil(D))} 秒`,10,512)},J=e=>{let t=Math.min(.05,(e-j)/1e3);j=e,q(t),ee(),O||(A=window.requestAnimationFrame(J))},te=e=>{let t={ArrowUp:[0,-1],w:[0,-1],W:[0,-1],ArrowDown:[0,1],s:[0,1],S:[0,1],ArrowLeft:[-1,0],a:[-1,0],A:[-1,0],ArrowRight:[1,0],d:[1,0],D:[1,0]}[e.key];t&&(e.preventDefault(),G(t[0],t[1]))},ne=e=>{window.cancelAnimationFrame(A),_=$t[u.value]?u.value:`easy`,L(e??!0),h.textContent=`↑ ↓ ← → 跳跃，送青蛙进洞`,j=performance.now(),A=window.requestAnimationFrame(J)};return u.addEventListener(`change`,()=>ne(!0)),window.addEventListener(`keydown`,te),ne(!0),()=>{O=!0,window.cancelAnimationFrame(A),window.removeEventListener(`keydown`,te)}}},nn=e({default:()=>dn}),rn=600,an=480,on=3,sn=10,cn=[`🍎`,`🍊`,`🍋`,`🍉`,`🍇`,`🍓`,`🍑`,`🥝`,`🍍`,`🍒`],ln=54,un=`
.g-fruit-slicer-canvas {
    display: block;
    border-radius: 1rem;
    background: linear-gradient(#1e293b, #0f172a);
}
`,dn={id:`fruit-slicer`,name:`切水果`,desc:`在水果掉出屏幕前把它切开，漏掉三次就结束。`,tags:[`反应`,`鼠标 / 触控`],how:[`按住鼠标在水果上划过（触屏按住拖动）即可切开，也可以直接点水果`,`每切中一个得 1 分，水果掉落的速度是随机的，越到后面越考验反应`,`漏掉一个水果扣一条命，共 3 条命，漏光即结束；最高分记录在浏览器里`],mount(e){c(`fruit-slicer`,un);let t=s(e),n=a([[`score`,`得分`,0],[`lives`,`剩余生命`,on],[`best`,`最高分`,r(`fruit-slicer`)]]),u=n.button(`开始`,()=>F(),{primary:!0});t.append(n.element);let{canvas:d,ctx:f}=l(t,{width:rn,height:an,className:`g-fruit-slicer-canvas`}),p=document.createElement(`p`);p.className=`text-sm text-slate-500`,p.textContent=`点「开始」后按住鼠标划过水果即可切开`,t.append(p);let m=o(t),h=null,g=!1,_=0,v=on,y=0,b=null,x=!1,S=[],C=()=>{h={emoji:cn[Math.floor(Math.random()*cn.length)],x:Math.round(546*Math.random()),y:-54,step:1+Math.round(5*Math.random())}},w=()=>{n.set(`score`,_),n.set(`lives`,Math.max(0,v)),n.set(`best`,Math.max(r(`fruit-slicer`),_))},T=()=>{f.clearRect(0,0,rn,an),f.fillStyle=`rgb(255 255 255 / 0.08)`;for(let e=0;e<30;e++)f.beginPath(),f.arc(e*137%rn,e*79%an,2,0,Math.PI*2),f.fill();h&&(f.font=`${ln}px system-ui, "Apple Color Emoji", "Segoe UI Emoji", sans-serif`,f.textAlign=`center`,f.fillText(h.emoji,h.x+ln/2,h.y+ln),f.textAlign=`left`),S.length>1&&(f.strokeStyle=`rgb(248 250 252 / 0.55)`,f.lineWidth=3,f.beginPath(),f.moveTo(S[0].x,S[0].y),S.slice(1).forEach(e=>f.lineTo(e.x,e.y)),f.stroke())},E=()=>{g&&h&&(_+=1,w(),p.textContent=`切中啦！`,C())},D=()=>{if(--v,w(),v<=0){O();return}p.textContent=`漏掉一个，还剩 ${v} 条命`,C()},O=()=>{g=!1,h=null,window.cancelAnimationFrame(b);let e=i(`fruit-slicer`,_);n.set(`best`,e),u.disabled=!1,u.classList.remove(`opacity-50`),p.textContent=`三次机会用完了，本局 ${_} 分`,m.show({heading:`游戏结束`,message:`切中 ${_} 个水果，最高分 ${e}。`,label:`再来一局`,onAction:()=>F()})},k=e=>{g&&(e-y>=sn&&(y=e,h&&(h.y+=h.step,h.y>430&&D())),T(),b=window.requestAnimationFrame(k))},A=e=>{let t=d.getBoundingClientRect(),n=e.touches?.[0]?.clientX??e.clientX,r=e.touches?.[0]?.clientY??e.clientY;return{x:(n-t.left)/t.width*rn,y:(r-t.top)/t.height*an}},j=e=>{if(!g||!h)return;let t=A(e);S.push(t),S.length>12&&S.shift(),t.x>=h.x-8&&t.x<=h.x+ln+8&&t.y>=h.y-8&&t.y<=h.y+ln+8&&E()},M=e=>{x=!0,S.length=0,j(e)},N=e=>{x&&(e.preventDefault(),j(e))},P=()=>{x=!1,S.length=0};d.addEventListener(`mousedown`,M),d.addEventListener(`mousemove`,N),window.addEventListener(`mouseup`,P),d.addEventListener(`touchstart`,e=>{e.preventDefault(),M(e)},{passive:!1}),d.addEventListener(`touchmove`,N,{passive:!1}),window.addEventListener(`touchend`,P);let F=()=>{window.cancelAnimationFrame(b),m.hide(),_=0,v=on,g=!0,y=performance.now(),S.length=0,u.disabled=!0,u.classList.add(`opacity-50`),w(),p.textContent=`按住鼠标划过水果即可切开`,C(),b=window.requestAnimationFrame(k)};return()=>{g=!1,window.cancelAnimationFrame(b),window.removeEventListener(`mouseup`,P),window.removeEventListener(`touchend`,P)}}},fn=e({default:()=>gn}),pn=4,mn=`2048`,hn={0:[`#cdc1b4`,`#776e65`],2:[`#eee4da`,`#776e65`],4:[`#ede0c8`,`#776e65`],8:[`#f2b179`,`#f9f6f2`],16:[`#ffcea4`,`#f9f6f2`],32:[`#e8c064`,`#f9f6f2`],64:[`#ffab6e`,`#f9f6f2`],128:[`#fd9982`,`#f9f6f2`],256:[`#ead79c`,`#f9f6f2`],512:[`#76daff`,`#f9f6f2`],1024:[`#beeaa5`,`#f9f6f2`],2048:[`#d7d4f0`,`#776e65`]},gn={id:`g2048`,name:`2048`,desc:`滑动合并相同的数字，凑出 2048 方块。`,tags:[`数字`,`键盘 / 触控`],how:[`↑ ↓ ← → 或 W A S D 移动方块，手机上可直接在棋盘上滑动`,`两个相同数字相撞会合并成两倍，每步之后会随机出现一个 2`,`凑出 2048 即获胜，也可以继续挑战更高分；「撤销一步」可回退最近一次移动`],mount(e){let t=s(e),n=a([[`score`,`得分`],[`best`,`最高`,r(mn)],[`moves`,`步数`]]),c=n.button(`撤销一步`,()=>O(),{});n.button(`重新开始`,()=>k(),{primary:!0}),c.disabled=!0,c.classList.add(`opacity-50`),t.append(n.element);let l=document.createElement(`div`);l.className=`grid w-full aspect-square max-w-md grid-cols-4 gap-2 rounded-2xl bg-slate-200 p-2 sm:gap-3 sm:p-3`,t.append(l);let d=[];for(let e=0;e<16;e++){let e=document.createElement(`div`);e.className=`grid place-items-center rounded-xl font-bold transition-colors duration-150`,e.style.fontSize=`clamp(1rem, 5vw, 1.75rem)`,l.append(e),d.push(e)}let f=o(t),p=Array(16).fill(0),m=0,h=0,g=[],_=!1,v=!1,y=()=>{d.forEach((e,t)=>{let n=p[t],[r,i]=hn[n]??[`#3c3a32`,`#f9f6f2`];e.textContent=n===0?``:String(n),e.style.backgroundColor=r,e.style.color=i,e.style.fontSize=n>=1024?`clamp(0.9rem, 4vw, 1.4rem)`:`clamp(1rem, 5vw, 1.75rem)`}),n.set(`score`,m),n.set(`best`,r(mn)),n.set(`moves`,h)},b=()=>{let e=p.map((e,t)=>e===0?t:-1).filter(e=>e>=0);return e.length!==0&&(p[e[Math.floor(Math.random()*e.length)]]=Math.random()<.9?2:4,!0)},x=e=>{let t=e.filter(e=>e!==0),n=[],r=0;for(let e=0;e<t.length;e++)if(t[e]===t[e+1]){let i=t[e]*2;n.push(i),r+=i,e++}else n.push(t[e]);for(;n.length<pn;)n.push(0);return{line:n,gained:r}},S=(e,t)=>Array.from({length:pn},(n,r)=>{let i=Array.from({length:pn},(t,n)=>e?r*pn+n:n*pn+r);return t?i.reverse():i}),C={left:S(!0,!1),right:S(!0,!0),up:S(!1,!1),down:S(!1,!0)},w=e=>{if(v)return;let t=p.slice(),n=t.slice(),r=0;if(C[e].forEach(e=>{let{line:i,gained:a}=x(e.map(e=>t[e]));r+=a,e.forEach((e,t)=>{n[e]=i[t]})}),n.every((e,n)=>e===t[n])){E();return}g.push({values:t,score:m}),g=g.slice(-20),c.disabled=!1,c.classList.remove(`opacity-50`),p=n,m+=r,h+=1,i(mn,m),b(),y(),E()},T=()=>Math.max(...p),E=()=>{if(!_&&T()>=2048){_=!0,i(mn,Math.max(m,r(mn))),y(),f.show({heading:`达成 2048！🎉`,message:`用了 ${h} 步，当前得分 ${m}。可以继续挑战更高分。`,label:`继续游戏`,onAction:()=>{}});return}D()||(v=!0,i(mn,m),y(),f.show({heading:`没有可以移动的方块了`,message:`本局得分 ${m}，最高分 ${r(mn)}。`,label:`重新开始`,onAction:()=>k()}))},D=()=>{if(p.includes(0))return!0;for(let e=0;e<pn;e++)for(let t=0;t<pn;t++){let n=p[e*pn+t];if(t+1<pn&&p[e*pn+t+1]===n||e+1<pn&&p[(e+1)*pn+t]===n)return!0}return!1},O=()=>{let e=g.pop();e&&(p=e.values,m=e.score,v=!1,f.hide(),y(),g.length===0&&(c.disabled=!0,c.classList.add(`opacity-50`)))},k=()=>{p=Array(16).fill(0),m=0,h=0,g=[],_=!1,v=!1,c.disabled=!0,c.classList.add(`opacity-50`),f.hide(),b(),b(),y()},A={ArrowLeft:`left`,ArrowRight:`right`,ArrowUp:`up`,ArrowDown:`down`,a:`left`,d:`right`,w:`up`,s:`down`,A:`left`,D:`right`,W:`up`,S:`down`},j=e=>{let t=A[e.key];!t||e.metaKey||e.ctrlKey||(e.preventDefault(),w(t))};window.addEventListener(`keydown`,j);let M=u(l,e=>w(e));return k(),()=>{window.removeEventListener(`keydown`,j),M()}}},_n=e({default:()=>Sn}),vn=[`application`,`programming`,`interface`,`wizard`,`element`,`prototype`,`callback`,`undefined`,`arguments`,`settings`,`selector`,`container`,`instance`,`response`,`console`,`constructor`,`token`,`function`,`return`,`length`,`type`,`node`,`variable`,`component`],yn=6,bn=`abcdefghijklmnopqrstuvwxyz`.split(``),xn=`
.g-hangman-word {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 0.4rem;
    font-size: clamp(1.25rem, 6vw, 1.75rem);
    font-weight: 700;
    letter-spacing: 0.05em;
    color: var(--color-slate-800);
}
.g-hangman-word span {
    display: grid;
    place-items: center;
    width: 2rem;
    height: 2.5rem;
    border-bottom: 2px solid var(--color-slate-300);
}
.g-hangman-wrong {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 0.35rem;
    min-height: 2rem;
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--color-rose-500);
}
.g-hangman-keys {
    display: grid;
    width: 100%;
    max-width: 26rem;
    grid-template-columns: repeat(9, minmax(0, 1fr));
    gap: 0.35rem;
}
.g-hangman-key {
    padding: 0.4rem 0;
    border: 1px solid var(--color-slate-200);
    border-radius: 0.5rem;
    background: var(--color-white);
    font-size: 0.85rem;
    font-weight: 600;
    text-transform: uppercase;
    color: var(--color-slate-600);
    cursor: pointer;
}
.g-hangman-key:disabled {
    opacity: 0.35;
    cursor: default;
}
.g-hangman-hearts {
    letter-spacing: 0.15em;
    font-size: 1.1rem;
}
`,Sn={id:`hangman`,name:`猜词吊人`,desc:`逐个字母猜出隐藏的英文单词，猜错 6 次就输。`,tags:[`单词`,`键盘 / 触控`],how:[`隐藏单词有几个字母就有几条下划线，用键盘或屏幕键盘猜字母`,`猜对会填进对应的位置，猜错累计一次，错 6 次即失败`,`同一个字母猜两次会提示「已经猜过了」，不会浪费机会`],mount(e){c(`hangman`,xn);let t=s(e),n=a([[`row`,`已经猜过的字母`,0],[`chances`,`剩余机会`,yn]]);n.button(`换一个词`,()=>w(),{primary:!0}),t.append(n.element);let r=document.createElement(`p`);r.className=`g-hangman-hearts text-slate-500`,t.append(r);let i=document.createElement(`div`);i.className=`g-hangman-word`,t.append(i);let l=document.createElement(`div`);l.className=`g-hangman-wrong`,t.append(l);let u=document.createElement(`div`);u.className=`g-hangman-keys`,t.append(u);let d=document.createElement(`p`);d.className=`text-sm text-slate-500`,d.textContent=`按键盘字母，或点下面的字母键`,t.append(d);let f=o(t),p=``,m=[],h=[],g=!0,_=bn.map(e=>{let t=document.createElement(`button`);return t.type=`button`,t.className=`g-hangman-key`,t.textContent=e,t.addEventListener(`click`,()=>S(e)),u.append(t),t}),v=()=>{i.replaceChildren(...p.split(``).map(e=>{let t=document.createElement(`span`);return t.textContent=m.includes(e)?e:``,t}))},y=()=>{if(l.replaceChildren(),h.length===0)return;let e=document.createElement(`span`);e.className=`text-xs font-normal text-slate-400`,e.textContent=`猜错的字母：`,l.append(e),h.forEach(e=>{let t=document.createElement(`span`);t.textContent=e.toUpperCase(),l.append(t)})},b=()=>{n.set(`row`,new Set([...m,...h]).size),n.set(`chances`,Math.max(0,yn-h.length)),r.textContent=`❤️`.repeat(Math.max(0,yn-h.length))+`🖤`.repeat(Math.min(yn,h.length))},x=e=>{g=!1,_.forEach(e=>{e.disabled=!0}),f.show({heading:e?`猜对了 🎉`:`机会用完了`,message:e?`答案就是 ${p}。`:`正确答案是 ${p}。`,label:`换一个词`,onAction:()=>w()})},S=e=>{if(!g)return;let t=String(e).toLowerCase();if(!(t<`a`||t>`z`)){if(m.includes(t)||h.includes(t)){d.textContent=`字母 ${t.toUpperCase()} 已经猜过了`,d.className=`text-sm text-amber-600`;return}if(d.className=`text-sm text-slate-500`,_.find(e=>e.textContent===t).disabled=!0,p.includes(t)){m.push(t),v(),d.textContent=`猜对了，单词里有 ${t.toUpperCase()}`,p.split(``).every(e=>m.includes(e))&&(b(),x(!0));return}h.push(t),y(),b(),d.textContent=`单词里没有 ${t.toUpperCase()}`,h.length>=yn&&x(!1)}},C=e=>{if(e.metaKey||e.ctrlKey||e.altKey||e.key.length!==1)return;let t=e.key.toLowerCase();t>=`a`&&t<=`z`&&S(t)},w=()=>{p=vn[Math.floor(Math.random()*vn.length)],m=[],h=[],g=!0,_.forEach(e=>{e.disabled=!1}),d.className=`text-sm text-slate-500`,d.textContent=`按键盘字母，或点下面的字母键`,f.hide(),v(),y(),b()};return window.addEventListener(`keydown`,C),w(),()=>{window.removeEventListener(`keydown`,C)}}},Cn=e({default:()=>Dn}),wn=[{emoji:`🐝`,name:`蜜蜂`},{emoji:`🐞`,name:`瓢虫`},{emoji:`🦋`,name:`蝴蝶`},{emoji:`🐜`,name:`蚂蚁`},{emoji:`🦗`,name:`蟋蟀`},{emoji:`🪰`,name:`苍蝇`}],Tn=19,En=`
.g-insect-catch-field {
    position: relative;
    width: 100%;
    height: 20rem;
    overflow: hidden;
    border-radius: 1rem;
    background: radial-gradient(circle at 30% 20%, #ecfccb, #dcfce7 45%, #e0f2fe);
}
.g-insect-catch-bug {
    position: absolute;
    display: grid;
    place-items: center;
    width: 2.5rem;
    height: 2.5rem;
    border: 0;
    background: none;
    font-size: 1.6rem;
    line-height: 1;
    cursor: pointer;
    transition: transform 0.15s ease;
}
.g-insect-catch-bug:hover {
    transform: scale(1.15);
}
.g-insect-catch-bug.is-caught {
    animation: g-insect-catch-pop 0.4s ease forwards;
}
@keyframes g-insect-catch-pop {
    to { transform: scale(1.9) rotate(30deg); opacity: 0; }
}
.g-insect-catch-pick {
    display: grid;
    place-items: center;
    gap: 0.15rem;
    border-radius: 0.9rem;
    background: var(--color-slate-100);
    padding: 0.5rem;
    font-size: 1.5rem;
    cursor: pointer;
}
.g-insect-catch-pick small {
    font-size: 0.65rem;
    color: var(--color-slate-500);
}
.g-insect-catch-pick.is-picked {
    background: var(--color-indigo-50);
    box-shadow: inset 0 0 0 2px #6366f1;
}
`,Dn={id:`insect-catch`,name:`捉虫子`,desc:`选一种虫子，在草地上点中它们，分数越高越好。`,tags:[`反应`,`鼠标 / 触控`],how:[`先从六种虫子里选一种，然后开始游戏`,`点中虫子得 1 分，同时会再补 2 只虫子（分别在 1 秒和 1.5 秒后出现）`,`计时器会一直累加，累计超过 19 分就通关，可随时暂停或重开`],mount(e){c(`insect-catch`,En);let t=s(e),n=a([[`score`,`得分`,0],[`time`,`用时`,`0 秒`],[`best`,`最高分`,r(`insect-catch`)]]),l=n.button(`暂停`,()=>k());n.button(`重新开始`,()=>D(`已重新开始，选一种虫子继续`),{primary:!0}),t.append(n.element);let u=document.createElement(`div`);u.className=`grid w-full max-w-md grid-cols-3 gap-2 sm:grid-cols-6`,t.append(u);let d=document.createElement(`div`);d.className=`g-insect-catch-field`,t.append(d);let f=document.createElement(`p`);f.className=`text-sm text-slate-500`,f.textContent=`选一种虫子开始`,t.append(f);let p=o(t),m=wn[0],h=0,g=0,_=!1,v=!1,y=null,b=[],x=new Set,S=wn.map(e=>{let t=document.createElement(`button`);t.type=`button`,t.className=`g-insect-catch-pick`,t.dataset.insect=e.name;let n=document.createElement(`span`);n.textContent=e.emoji;let r=document.createElement(`small`);return r.textContent=e.name,t.append(n,r),t.addEventListener(`click`,()=>O(e)),u.append(t),t}),C=()=>{let e=d.clientWidth||320,t=d.clientHeight||320;return{x:Math.random()*Math.max(1,e-80)+20,y:Math.random()*Math.max(1,t-80)+20}},w=()=>{if(!_||v||x.size>24)return;let{x:e,y:t}=C(),n=document.createElement(`button`);n.type=`button`,n.className=`g-insect-catch-bug`,n.textContent=m.emoji,n.style.left=`${e}px`,n.style.top=`${t}px`,n.style.transform=`rotate(${Math.round(Math.random()*60-30)}deg)`,n.addEventListener(`click`,()=>E(n)),d.append(n),x.add(n)},T=()=>{b.push(window.setTimeout(w,1e3)),b.push(window.setTimeout(w,1500))},E=e=>{if(!(!_||v||e.classList.contains(`is-caught`))){if(h+=1,n.set(`score`,h),n.set(`best`,i(`insect-catch`,h)),e.classList.add(`is-caught`),x.delete(e),window.setTimeout(()=>e.remove(),400),h>Tn){p.show({heading:`抓得够多了 🎉`,message:`你抓到 ${h} 只虫子，用时 ${g} 秒。`,label:`再玩一局`,onAction:()=>O(m)});return}f.textContent=`已抓到 ${h} 只${m.name}`,T()}},D=e=>{_=!1,v=!1,l.textContent=`暂停`,window.clearInterval(y),y=null,b.forEach(e=>window.clearTimeout(e)),b=[],x.forEach(e=>e.remove()),x.clear(),f.textContent=e},O=e=>{m=e,S.forEach(t=>{t.classList.toggle(`is-picked`,t.dataset.insect===e.name)}),D(``),h=0,g=0,_=!0,v=!1,l.textContent=`暂停`,n.set(`score`,0),n.set(`time`,`0 秒`),p.hide(),f.textContent=`开始抓${e.name}吧！`,b.push(window.setTimeout(w,1e3)),y=window.setInterval(()=>{v||(g+=1,n.set(`time`,`${g} 秒`))},1e3)},k=()=>{_&&(v=!v,l.textContent=v?`继续`:`暂停`,f.textContent=v?`已暂停，点「继续」恢复`:`继续抓${m.name}`)};return()=>{_=!1,window.clearInterval(y),b.forEach(e=>window.clearTimeout(e))}}},On=e({default:()=>Mn}),kn={3:{label:`简单 3×3`},5:{label:`中等 5×5`},7:{label:`困难 7×7`}},An=[[0,0],[-1,0],[1,0],[0,-1],[0,1]],jn=`
.g-lights-out-board {
    display: grid;
    gap: 0.4rem;
    width: 100%;
    max-width: 22rem;
}
.g-lights-out-cell {
    aspect-ratio: 1 / 1;
    border: 1px solid var(--color-slate-300);
    border-radius: 0.7rem;
    background: var(--color-slate-200);
    cursor: pointer;
    transition: background-color 0.15s ease, box-shadow 0.15s ease, transform 0.1s ease;
}
.g-lights-out-cell.is-on {
    background: #fbbf24;
    box-shadow: 0 0 12px rgb(251 191 36 / 0.6);
    border-color: #f59e0b;
}
.g-lights-out-cell:active {
    transform: scale(0.95);
}
`,Mn={id:`lights-out`,name:`关灯游戏`,desc:`点一格会翻转它和上下左右的灯，把所有灯关掉即获胜。`,tags:[`解谜`,`鼠标 / 触控`],how:[`棋盘上亮起的方块代表「开着的灯」，点一下会翻转它自己和上下左右相邻的灯`,`目标是把所有灯都熄灭，步数越少成绩越好`,`可选 3×3、5×5、7×7 三档难度，题目一定是可解的（由随机按亮反推得到）`],mount(e){c(`lights-out`,jn);let t=s(e),n=a([[`moves`,`步数`,0],[`best`,`最少步数`,r(`lights-out:5`)||`—`]]),l=document.createElement(`select`);l.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(kn).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,l.append(n)}),l.value=`5`,n.actions.append(l),n.button(`重新开局`,()=>S(),{primary:!0}),t.append(n.element);let u=document.createElement(`div`);u.className=`g-lights-out-board`,t.append(u);let d=document.createElement(`p`);d.className=`text-sm text-slate-500`,d.textContent=`点亮着的方块，把它们全部关掉`,t.append(d);let f=o(t),p=5,m=[],h=0,g=!1,_=e=>Array.from({length:e},()=>Array(e).fill(0)),v=(e,t,n)=>{An.forEach(([r,i])=>{let a=t+r,o=n+i;a>=0&&a<e.length&&o>=0&&o<e.length&&(e[a][o]^=1)})},y=e=>{let t=_(e),n=e*e+Math.floor(Math.random()*e*2);for(let r=0;r<n;r++)v(t,Math.floor(Math.random()*e),Math.floor(Math.random()*e));return t.every(e=>e.every(e=>e===0))&&v(t,0,0),t},b=()=>{n.set(`moves`,h),u.replaceChildren();for(let e=0;e<p;e++)for(let t=0;t<p;t++){let n=document.createElement(`button`);n.type=`button`,n.className=`g-lights-out-cell${m[e][t]?` is-on`:``}`,n.setAttribute(`aria-label`,`第 ${e+1} 行第 ${t+1} 列`),n.addEventListener(`click`,()=>x(e,t)),u.append(n)}},x=(e,t)=>{if(!g&&(v(m,e,t),h+=1,b(),m.every(e=>e.every(e=>e===0)))){g=!0;let e=i(`lights-out:${p}`,h);n.set(`best`,e),d.textContent=`全部关灯完成！`,f.show({heading:`全部关灯 🎉`,message:`用了 ${h} 步，${kn[p].label} 的最少步数记录是 ${e} 步。`,label:`再来一局`,onAction:()=>S()})}},S=()=>{p=Number(l.value)||5,m=y(p),h=0,g=!1,u.style.gridTemplateColumns=`repeat(${p}, minmax(0, 1fr))`,n.set(`best`,r(`lights-out:${p}`)||`—`),d.textContent=`${kn[p].label}：点亮着的方块，把它们全部关掉`,f.hide(),b()};return l.addEventListener(`change`,()=>S()),S(),()=>{}}},Nn=e({default:()=>Bn}),Pn=44,Fn=56,In=(()=>{let e=[];for(let t=1;t<=9;t++)e.push({id:`c${t}`,label:String(t),sub:`筒`,tone:`#0ea5e9`}),e.push({id:`b${t}`,label:String(t),sub:`竹`,tone:`#16a34a`}),e.push({id:`h${t}`,label:String(t),sub:`萬`,tone:`#dc2626`});return[[`we`,`E`],[`ws`,`S`],[`ww`,`W`],[`wn`,`N`]].forEach(([t,n])=>{e.push({id:t,label:n,sub:`風`,tone:`#4f46e5`})}),e.push({id:`dr`,label:`R`,sub:`龍`,tone:`#dc2626`}),e.push({id:`dg`,label:`G`,sub:`龍`,tone:`#16a34a`}),e.push({id:`dw`,label:`W`,sub:`龍`,tone:`#0f172a`}),e.push({id:`x1`,label:`★`,sub:`特`,tone:`#f59e0b`}),e.push({id:`x2`,label:`◆`,sub:`特`,tone:`#7c3aed`}),e})(),Ln=new Map(In.map(e=>[e.id,e])),Rn={easy:{label:`简单（72 张 · 无限提示悔棋）`,layout:`easy`,copies:2,hints:1/0,undos:1/0,reshuffles:2,timerSec:null},medium:{label:`中等（144 张 · 12 分钟）`,layout:`turtle`,copies:4,hints:3,undos:5,reshuffles:1,timerSec:720},hard:{label:`困难（144 张 · 8 分钟且超时判负）`,layout:`turtle`,copies:4,hints:0,undos:0,reshuffles:0,timerSec:480}},zn=`
.g-mahjong-board {
    position: relative;
    margin: 0 auto;
    touch-action: manipulation;
}
.g-mahjong-tile {
    position: absolute;
    display: grid;
    place-items: center;
    border-radius: 0.35rem;
    border: 1px solid #b45309;
    background: linear-gradient(160deg, #fef3c7, #fde68a);
    box-shadow: 0 2px 0 #b45309, 0 3px 6px rgb(15 23 42 / 0.25);
    cursor: pointer;
    transition: transform 0.1s ease, box-shadow 0.1s ease;
}
.g-mahjong-tile:hover {
    transform: translateY(-2px);
}
.g-mahjong-tile.is-blocked {
    filter: brightness(0.82);
}
.g-mahjong-tile.is-selected {
    outline: 3px solid #6366f1;
    transform: translateY(-4px);
}
.g-mahjong-tile.is-hint {
    outline: 3px solid #22c55e;
    animation: g-mahjong-pulse 0.6s ease-in-out infinite;
}
@keyframes g-mahjong-pulse {
    50% { transform: translateY(-5px); }
}
.g-mahjong-tile span.label {
    font-size: 1rem;
    font-weight: 700;
    line-height: 1;
}
.g-mahjong-tile span.sub {
    font-size: 0.62rem;
    line-height: 1;
}
`,Bn={id:`mahjong-solitaire`,name:`麻将连连看`,desc:`点两张相同的可点麻将牌消除，清空整副牌即获胜。`,tags:[`消除`,`鼠标 / 触控`],how:[`只有「左右没有被同层牌压住、上方没有更高层的牌」的牌才能点，被压住的牌会显示得暗一些`,`先点一张牌，再点另一张同花色的可点牌即可消除；提示会高亮一对可消的牌`,`清空所有牌即获胜；三档难度分别是 72 张不限时 / 144 张 12 分钟 / 144 张 8 分钟且超时判负，并限制提示、悔棋与重排次数`],mount(e){c(`mahjong-solitaire`,zn);let t=s(e),n=a([[`left`,`剩余张数`,0],[`pairs`,`已消对数`,0],[`time`,`剩余时间`,`不限时`],[`hint`,`提示`,`∞`]]),r=document.createElement(`select`);r.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(Rn).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,r.append(n)}),r.value=`easy`,n.actions.append(r);let i=n.button(`提示`,()=>B()),l=n.button(`悔棋`,()=>V()),u=n.button(`重排`,()=>H());n.button(`重新开局`,()=>U(),{primary:!0}),t.append(n.element);let d=document.createElement(`div`);d.className=`g-mahjong-board`,t.append(d);let f=document.createElement(`p`);f.className=`text-sm text-slate-500`,f.textContent=`点两张相同的可点牌消除`,t.append(f);let p=o(t),m=[],h=null,g=`easy`,_=0,v=1/0,y=1/0,b=2,x=0,S=!1,C=null,w=null,T=(e,t)=>Array.from({length:t-e+1},(t,n)=>e+n),E=(e,t,n,r)=>n.forEach(n=>{e.push({x:n,y:t,z:r})}),D=()=>{let e=[];E(e,0,T(2,9),0),E(e,1,T(1,10),0),E(e,2,T(1,10),0),E(e,3,T(1,10),0),E(e,4,T(2,9),0),e.push({x:0,y:2,z:0}),e.push({x:11,y:2,z:0});for(let t=1;t<=3;t++)for(let n=3;n<=7;n++)e.push({x:n,y:t,z:1});for(let t=1;t<=3;t++)for(let n=4;n<=6;n++)e.push({x:n,y:t,z:2});return e},O=()=>{let e=[];E(e,0,T(1,12),0),E(e,1,T(3,10),0),E(e,2,T(2,11),0),E(e,3,T(1,12),0),E(e,4,T(1,12),0),E(e,5,T(2,11),0),E(e,6,T(3,10),0),E(e,7,T(1,12),0),e.push({x:0,y:3.5,z:0}),e.push({x:13,y:3.5,z:0}),e.push({x:14,y:3.5,z:0});for(let t=1;t<=6;t++)for(let n=4;n<=9;n++)e.push({x:n,y:t,z:1});for(let t=2;t<=5;t++)for(let n=5;n<=8;n++)e.push({x:n,y:t,z:2});for(let t=3;t<=4;t++)for(let n=6;n<=7;n++)e.push({x:n,y:t,z:3});return e.push({x:6.5,y:3.5,z:4}),e},k=e=>{let t=e.slice();for(let e=t.length-1;e>0;e--){let n=Math.floor(Math.random()*(e+1));[t[e],t[n]]=[t[n],t[e]]}return t},A=e=>{let t=m.some(t=>t!==e&&!t.removed&&t.z===e.z&&Math.abs(t.y-e.y)<1&&t.x<e.x&&t.x+1>e.x),n=m.some(t=>t!==e&&!t.removed&&t.z===e.z&&Math.abs(t.y-e.y)<1&&t.x>e.x&&t.x<e.x+1),r=m.some(t=>t!==e&&!t.removed&&t.z===e.z+1&&Math.abs(t.x-e.x)<1.5&&Math.abs(t.y-e.y)<1.5);return!t&&!n&&!r},j=()=>m.filter(e=>!e.removed),M=e=>{let t=e.element;if(e.removed){t.style.display=`none`;return}t.style.display=`grid`,t.classList.toggle(`is-blocked`,!A(e)),t.classList.toggle(`is-selected`,h===e),t.classList.toggle(`is-hint`,!!e.hinted)},N=()=>{m.forEach(M);let e=j().length;n.set(`left`,e),n.set(`pairs`,_),n.set(`time`,Rn[g].timerSec===null?`不限时`:`${Math.floor(x/60)}:${String(x%60).padStart(2,`0`)}`),n.set(`hint`,v===1/0?`∞`:String(v)),l.disabled=Rn[g].undos===0||y<=0||P.length===0,l.classList.toggle(`opacity-50`,l.disabled),u.disabled=b<=0,u.classList.toggle(`opacity-50`,u.disabled),i.disabled=v<=0,i.classList.toggle(`opacity-50`,i.disabled),i.classList.toggle(`hidden`,Rn[g].hints===0)},P=[],F=()=>{let e=j().filter(A);for(let t=0;t<e.length;t++)for(let n=t+1;n<e.length;n++)if(e[t].face===e[n].face)return[e[t],e[n]];return null},I=(e,t)=>{S=!0,window.clearInterval(C),p.show({heading:e?`全部消完 🎉`:`没有可消的牌了`,message:t,label:e?`再来一局`:`重新开局`,onAction:()=>U()})},L=()=>j().length===0?(I(!0,`用了 ${_} 步消完，剩余提示 ${v===1/0?`∞`:v} 次。`),!0):!F()&&b<=0&&(I(!1,`还剩 ${j().length} 张牌，但已经找不到可消的一对了。`),!0),R=e=>{e.removed=!0,e.hinted=!1,M(e)},z=e=>{if(S||e.removed||!A(e))return;if(!h){h=e,N(),f.textContent=`再点一张相同的牌`;return}if(h===e){h=null,N();return}if(h.face!==e.face){h=e,N(),f.textContent=`两张牌不同，重新选了这一张`;return}let t=h;h=null,R(t),R(e),_+=1,P.push([t,e]),f.textContent=`消掉一对，还剩 ${j().length} 张`,N(),L()},B=()=>{if(S||v<=0)return;let e=F();if(!e){f.textContent=`没有可消的对子了，试试重排`;return}v=v===1/0?1/0:v-1,e.forEach(e=>{e.hinted=!0}),N(),f.textContent=`绿框是提示的一对`,window.clearTimeout(w),w=window.setTimeout(()=>{e.forEach(e=>{e.hinted=!1}),N()},1600)},V=()=>{S||Rn[g].undos===0||y<=0||P.length===0||(P.pop().forEach(e=>{e.removed=!1}),y=y===1/0?1/0:y-1,_=Math.max(0,_-1),f.textContent=`已撤销上一步`,N())},H=()=>{if(S||b<=0)return;let e=j(),t=k(e.map(e=>e.face));e.forEach((e,n)=>{e.face=t[n],e.element.querySelector(`.label`).textContent=Ln.get(e.face).label,e.element.querySelector(`.sub`).textContent=Ln.get(e.face).sub,e.element.querySelector(`.label`).style.color=Ln.get(e.face).tone}),--b,h=null,f.textContent=`已重新排布剩余的牌`,N(),!F()&&b<=0&&L()},U=()=>{window.clearInterval(C),window.clearTimeout(w),g=Rn[r.value]?r.value:`easy`;let e=Rn[g],t=e.layout===`easy`?D():O(),n=k(In.flatMap(t=>Array.from({length:e.copies},()=>t.id))),i=t.length,a=k(n.slice(0,i));m=[],h=null,_=0,P=[],S=!1,v=e.hints,y=e.undos,b=e.reshuffles,x=e.timerSec??0;let o=Math.min(...t.map(e=>e.x)),s=Math.max(...t.map(e=>e.x)),c=Math.max(...t.map(e=>e.y));d.replaceChildren(),d.style.width=`${(s-o+2)*Pn}px`,d.style.height=`${(c+1)*Fn}px`,d.style.maxWidth=`100%`,t.forEach((e,t)=>{let n=a[t%a.length],r=Ln.get(n),i=document.createElement(`button`);i.type=`button`,i.className=`g-mahjong-tile`,i.style.width=`42px`,i.style.height=`50px`,i.style.left=`${(e.x-o)*Pn}px`,i.style.top=`${e.y*Fn-e.z*6}px`,i.style.zIndex=String(10+e.z*10+Math.round(e.y));let s=document.createElement(`span`);s.className=`label`,s.textContent=r.label,s.style.color=r.tone;let c=document.createElement(`span`);c.className=`sub`,c.textContent=r.sub,i.append(s,c);let l={...e,face:n,element:i,removed:!1,hinted:!1};i.addEventListener(`click`,()=>z(l)),d.append(i),m.push(l)}),p.hide(),f.textContent=`点两张相同的可点牌消除`,N(),e.timerSec!==null&&(C=window.setInterval(()=>{--x,N(),x<=0&&I(!1,`时间到，未能清空牌局。`)},1e3))};return r.addEventListener(`change`,()=>U()),U(),()=>{window.clearInterval(C),window.clearTimeout(w)}}},Vn=e({default:()=>Gn}),Hn=[`#e74c3c`,`#3498db`,`#2ecc71`,`#f1c40f`,`#9b59b6`,`#e67e22`,`#1abc9c`,`#94a3b8`],Un={easy:{label:`简单 4 孔 4 色`,pegs:4,colors:4,guesses:12},medium:{label:`中等 4 孔 6 色`,pegs:4,colors:6,guesses:10},hard:{label:`困难 5 孔 8 色`,pegs:5,colors:8,guesses:8}},Wn=`
.g-mastermind-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.4rem;
}
.g-mastermind-peg {
    display: grid;
    place-items: center;
    width: 1.9rem;
    height: 1.9rem;
    border-radius: 9999px;
    border: 1px solid var(--color-slate-300);
    background: var(--color-white);
    cursor: pointer;
    transition: transform 0.1s ease;
}
.g-mastermind-peg.is-hidden {
    background: repeating-linear-gradient(45deg, var(--color-slate-200), var(--color-slate-200) 4px, var(--color-slate-300) 4px, var(--color-slate-300) 8px);
    cursor: default;
}
.g-mastermind-peg.is-empty {
    box-shadow: inset 0 0 0 2px var(--color-slate-100);
}
.g-mastermind-history {
    display: grid;
    gap: 0.4rem;
    max-height: 15rem;
    overflow-y: auto;
}
.g-mastermind-history-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    border-radius: 0.75rem;
    background: var(--color-slate-50);
    padding: 0.35rem 0.6rem;
}
.g-mastermind-feedback {
    display: flex;
    gap: 0.2rem;
}
.g-mastermind-fb {
    width: 0.7rem;
    height: 0.7rem;
    border-radius: 9999px;
    border: 1px solid var(--color-slate-300);
}
.g-mastermind-fb.is-black {
    background: #0f172a;
    border-color: #0f172a;
}
.g-mastermind-fb.is-white {
    background: var(--color-white);
}
`,Gn={id:`mastermind`,name:`猜颜色`,desc:`猜出隐藏的颜色组合，黑钉表示位置和颜色都对。`,tags:[`推理`,`鼠标 / 触控`],how:[`从下方调色板点颜色填入孔位，填满后点「提交」给出反馈`,`反馈里黑色表示颜色和位置都对，白色表示颜色对但位置不对（不含具体是哪一个）`,`在规定的猜测次数内猜中全部孔位即获胜；三档难度分别是 4 孔 4 色 12 次、4 孔 6 色 10 次、5 孔 8 色 8 次`],mount(e){c(`mastermind`,Wn);let t=s(e),n=a([[`left`,`剩余次数`,0],[`round`,`已猜次数`,0],[`best`,`最少次数`,`—`]]),l=document.createElement(`select`);l.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(Un).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,l.append(n)}),n.actions.append(l),n.button(`重新开局`,()=>N(),{primary:!0}),t.append(n.element);let u=document.createElement(`div`);u.className=`g-mastermind-row justify-center`,t.append(u);let d=document.createElement(`div`);d.className=`g-mastermind-row justify-center`,t.append(d);let f=document.createElement(`div`);f.className=`g-mastermind-row justify-center`,t.append(f);let p=document.createElement(`div`);p.className=`flex gap-2`;let m=document.createElement(`button`);m.type=`button`,m.className=`tool-chip`,m.textContent=`清空本行`;let h=document.createElement(`button`);h.type=`button`,h.className=`tool-btn`,h.textContent=`提交`,p.append(m,h),t.append(p);let g=document.createElement(`div`);g.className=`g-mastermind-history w-full max-w-md`,t.append(g);let _=document.createElement(`p`);_.className=`text-sm text-slate-500`,_.textContent=`点调色板填满本行后提交`,t.append(_);let v=o(t),y=`easy`,b=Un.easy,x=[],S=[],C=[],w=!1,T=(e,{hidden:t=!1}={})=>{let n=document.createElement(`span`);return n.className=`g-mastermind-peg${t?` is-hidden`:e===void 0?` is-empty`:``}`,!t&&e!==void 0&&(n.style.backgroundColor=Hn[e]),n},E=e=>{let t=0,n=[],r=[];e.forEach((e,i)=>{e===x[i]?t+=1:(n.push(x[i]),r.push(e))});let i=0,a=Array(n.length).fill(!1);return r.forEach(e=>{let t=n.findIndex((t,n)=>!a[n]&&t===e);t>=0&&(a[t]=!0,i+=1)}),{blacks:t,whites:i}},D=e=>{u.replaceChildren(...x.map((t,n)=>T(e?t:void 0,{hidden:!e})));let t=document.createElement(`span`);t.className=`text-xs text-slate-400`,t.textContent=`答案：`,u.prepend(t)},O=()=>{d.replaceChildren(...S.map((e,t)=>{let n=T(e);return n.addEventListener(`click`,()=>{w||(S[t]=void 0,O())}),n}));let e=S.filter(e=>e!==void 0).length;h.disabled=w||e!==b.pegs,h.classList.toggle(`opacity-50`,h.disabled)},k=()=>{f.replaceChildren(...Array.from({length:b.colors},(e,t)=>{let n=T(t);return n.style.width=`2.2rem`,n.style.height=`2.2rem`,n.addEventListener(`click`,()=>j(t)),n}))},A=()=>{g.replaceChildren(...C.map(e=>{let t=document.createElement(`div`);t.className=`g-mastermind-history-row`;let n=document.createElement(`div`);n.className=`flex gap-1.5`,e.guess.forEach(e=>n.append(T(e)));let r=document.createElement(`div`);return r.className=`g-mastermind-feedback`,Array.from({length:b.pegs},(t,n)=>{let r=document.createElement(`span`);return r.className=`g-mastermind-fb${n<e.blacks?` is-black`:n<e.blacks+e.whites?` is-white`:``}`,r}).forEach(e=>r.append(e)),t.append(n,r),t})),n.set(`round`,C.length),n.set(`left`,Math.max(0,b.guesses-C.length))},j=e=>{if(w)return;let t=S.findIndex(e=>e===void 0);t<0||(S[t]=e,O())},M=e=>{w=!0,D(!0),O();let t=r(`mastermind:${y}`),a=e&&(t===0||C.length<t);a&&i(`mastermind:${y}`,C.length),n.set(`best`,(a?C.length:t)||`—`),_.textContent=e?`猜中了，用了 ${C.length} 次`:`次数用完了，答案已公布`,v.show({heading:e?`猜中了 🎉`:`机会用完了`,message:e?`用了 ${C.length} 次猜出颜色组合${a?`，刷新了最少次数记录！`:`。`}`:`正确答案已经显示在上方，再来一局吧。`,label:`再来一局`,onAction:()=>N()})};h.addEventListener(`click`,()=>{if(w||S.filter(e=>e!==void 0).length!==b.pegs)return;let e=S.slice(),{blacks:t,whites:n}=E(e);if(C.push({guess:e,blacks:t,whites:n}),S=Array(b.pegs).fill(void 0),A(),O(),t===b.pegs){M(!0);return}if(C.length>=b.guesses){M(!1);return}_.textContent=`黑钉 ${t} 个（位置和颜色都对），白钉 ${n} 个（颜色对但位置不对）`}),m.addEventListener(`click`,()=>{w||(S=Array(b.pegs).fill(void 0),O())});let N=()=>{y=l.value,b=Un[y],x=Array.from({length:b.pegs},()=>Math.floor(Math.random()*b.colors)),S=Array(b.pegs).fill(void 0),C=[],w=!1,n.set(`best`,r(`mastermind:${y}`)||`—`),_.textContent=`共 ${b.guesses} 次机会，点调色板填满本行后提交`,v.hide(),D(!1),k(),O(),A()};return l.addEventListener(`change`,()=>N()),N(),()=>{}}},Kn=e({default:()=>Xn}),qn=8,Jn=[`🍎`,`🍇`,`🍉`,`🍋`,`🍑`,`🍒`,`🥝`,`🍍`],Yn=`memory`,Xn={id:`memory`,name:`记忆翻牌`,desc:`翻开两张牌，图案相同即配对成功。`,tags:[`记忆`,`鼠标 / 触控`],how:[`点开两张牌，图案相同就保持翻开并配对成功`,`图案不同会在 1.2 秒后自动翻回去`,`用最少的步数配对完 8 对，步数越少成绩越好`],mount(e){let t=s(e),n=a([[`matched`,`已配对`,`0 / ${qn}`],[`moves`,`步数`],[`best`,`最少步数`,r(Yn)||`—`]]);n.button(`重新开始`,()=>v(),{primary:!0}),t.append(n.element);let c=document.createElement(`div`);c.className=`grid w-full max-w-md grid-cols-4 gap-2 sm:gap-3`,t.append(c);let l=o(t),u=null,d=null,f=!1,p=0,m=0,h=[],g=()=>{let e=document.createElement(`button`);e.type=`button`,e.className=`game-memory-card aspect-square`,e.dataset.face=``;let t=document.createElement(`span`);t.className=`game-memory-inner`;let n=document.createElement(`span`);n.className=`game-memory-face game-memory-front`,n.textContent=`?`;let r=document.createElement(`span`);return r.className=`game-memory-face game-memory-back`,t.append(n,r),e.append(t),e.addEventListener(`click`,()=>_(e)),{card:e,back:r}};for(let e=0;e<16;e++){let e=g();c.append(e.card),h.push(e)}let _=e=>{if(!(f||e===u||e.dataset.done===`1`||e.classList.contains(`is-flipped`))){if(e.classList.add(`is-flipped`),!u){u=e;return}if(d=e,f=!0,m+=1,n.set(`moves`,m),u.dataset.face===d.dataset.face){if(p+=1,n.set(`matched`,`${p} / ${qn}`),u.dataset.done=`1`,d.dataset.done=`1`,u.classList.add(`is-matched`),d.classList.add(`is-matched`),u=null,d=null,f=!1,p===qn){let e=r(Yn),t=e===0||m<e;i(Yn,m),n.set(`best`,t?m:r(Yn)),window.setTimeout(()=>{l.show({heading:`全部配对完成 🎉`,message:t?`用了 ${m} 步，刷新了最少步数记录！`:`用了 ${m} 步，最少步数 ${r(Yn)}。`,label:`再来一局`,onAction:()=>v()})},600)}return}window.setTimeout(()=>{u?.classList.add(`is-shake`),d?.classList.add(`is-shake`)},400),window.setTimeout(()=>{[u,d].forEach(e=>e?.classList.remove(`is-shake`,`is-flipped`)),u=null,d=null,f=!1},1200)}},v=()=>{l.hide(),u=null,d=null,f=!1,p=0,m=0,n.set(`matched`,`0 / ${qn}`),n.set(`moves`,0),n.set(`best`,r(Yn)||`—`);let e=[...Jn,...Jn].sort(()=>Math.random()>.5?1:-1);h.forEach((t,n)=>{t.card.classList.remove(`is-flipped`,`is-shake`,`is-matched`),t.card.dataset.done=`0`,t.card.dataset.face=e[n],t.back.textContent=e[n]})};return v(),()=>{}}},Zn=e({default:()=>nr}),Qn=8,$n=8,er=10,tr={1:`#1d4ed8`,2:`#15803d`,3:`#dc2626`,4:`#6d28d9`,5:`#b45309`,6:`#0e7490`,7:`#334155`,8:`#831843`},nr={id:`minesweeper`,name:`扫雷`,desc:`8×8 棋盘藏着 10 颗雷，翻开所有安全格子即获胜。`,tags:[`推理`,`鼠标 / 触控`],how:[`左键翻开格子，翻到雷就结束；数字表示周围 8 格里的雷数`,`右键（触屏长按）插旗标记可疑的雷，再点一次取消`,`也可以先点「插旗模式」再点格子插旗；翻完所有非雷格子即获胜`],mount(e){let t=s(e),n=a([[`mines`,`剩余雷`,er],[`time`,`用时`,`0 秒`]]),r=n.button(`插旗模式`,()=>b());n.button(`重新开始`,()=>O(),{primary:!0}),t.append(n.element);let i=document.createElement(`div`);i.className=`game-mine-board w-full max-w-md`,t.append(i);let c=o(t),l=new Set,u=0,d=!1,f=!1,p=0,m=null,h=[],g=()=>{for(l=new Set,u=0,f=!1,d=!1,r.textContent=`插旗模式`,r.classList.remove(`tool-btn`),h.length=0;l.size<er;)l.add(`${Math.floor(Math.random()*Qn)}-${Math.floor(Math.random()*$n)}`);i.replaceChildren();for(let e=0;e<Qn;e++){let t=[];for(let n=0;n<$n;n++){let r=document.createElement(`button`);r.type=`button`,r.className=`game-mine-tile`,r.textContent=``,r.dataset.id=`${e}-${n}`,r.addEventListener(`click`,()=>S(e,n)),r.addEventListener(`contextmenu`,t=>{t.preventDefault(),x(e,n)}),i.append(r),t.push(r)}h.push(t)}n.set(`mines`,er),n.set(`time`,`0 秒`)},_=()=>h.flat().filter(e=>e.dataset.flag===`1`).length,v=()=>n.set(`mines`,Math.max(0,er-_())),y=()=>{m||=(p=Date.now(),window.setInterval(()=>{n.set(`time`,`${Math.floor((Date.now()-p)/1e3)} 秒`)},1e3))},b=()=>{d=!d,r.textContent=d?`插旗中…`:`插旗模式`,r.classList.toggle(`tool-btn`,d)},x=(e,t)=>{let n=h[e][t];if(f||n.dataset.open===`1`)return;let r=n.dataset.flag===`1`;n.dataset.flag=r?`0`:`1`,n.textContent=r?``:`🚩`,n.classList.toggle(`game-mine-flag`,!r),v()},S=(e,t)=>{let n=h[e][t];if(!(f||n.dataset.open===`1`)){if(d){x(e,t);return}if(y(),n.dataset.flag!==`1`){if(l.has(`${e}-${t}`)){D(!1),E();return}T(e,t),u===54&&D(!0)}}},C=(e,t)=>e<0||e>=Qn||t<0||t>=$n?0:+!!l.has(`${e}-${t}`),w=(e,t)=>{let n=0;for(let r=-1;r<=1;r++)for(let i=-1;i<=1;i++)(r!==0||i!==0)&&(n+=C(e+r,t+i));return n},T=(e,t)=>{if(e<0||e>=Qn||t<0||t>=$n)return;let n=h[e][t];if(n.dataset.open===`1`||n.dataset.flag===`1`)return;n.dataset.open=`1`,n.classList.add(`game-mine-open`),u+=1;let r=w(e,t);if(r>0){n.textContent=String(r),n.style.color=tr[r]??`#334155`;return}n.textContent=``;for(let n=-1;n<=1;n++)for(let r=-1;r<=1;r++)(n!==0||r!==0)&&T(e+n,t+r)},E=()=>{l.forEach(e=>{let[t,n]=e.split(`-`).map(Number),r=h[t][n];r.textContent=`💣`,r.classList.add(`game-mine-boom`)})},D=e=>{f=!0,window.clearInterval(m),m=null;let t=p===0?0:Math.floor((Date.now()-p)/1e3);e&&(l.forEach(e=>{let[t,n]=e.split(`-`).map(Number);h[t][n].textContent=`🚩`}),n.set(`mines`,0)),c.show({heading:e?`全部排雷完成 🎉`:`踩到雷了`,message:e?`用时 ${t} 秒。`:`换个思路再试一次吧。`,label:e?`再来一局`:`重新开始`,onAction:()=>O()})},O=()=>{window.clearInterval(m),m=null,c.hide(),g()};return O(),()=>{window.clearInterval(m)}}},rr=e({default:()=>ur}),ir=0,ar=1,or=2,sr={easy:{size:5,hint:!0,label:`简单 5×5`},medium:{size:10,hint:!1,label:`中等 10×10`},hard:{size:15,hint:!1,label:`困难 15×15`}},cr={easy:[[`01010`,`11111`,`11111`,`01110`,`00100`],[`00100`,`00100`,`11111`,`00100`,`00100`],[`11111`,`10001`,`10101`,`10001`,`11111`],[`00100`,`01110`,`11111`,`00100`,`00100`]],medium:[[`0000110000`,`0001111000`,`0011111100`,`0111111110`,`1111111111`,`1100110011`,`1100110011`,`1111111111`,`1111001111`,`1111001111`],[`0000110000`,`0001111000`,`0011111100`,`0001111000`,`0011111100`,`0111111110`,`0011111100`,`0000110000`,`0000110000`,`0001111000`],[`1000000001`,`1100000011`,`0111111110`,`0101111010`,`0111111110`,`0110110110`,`0111001110`,`0011111100`,`0001001000`,`0011001100`],[`0000110000`,`0001001000`,`0000110000`,`0000110000`,`0000110000`,`1000110001`,`1100110011`,`0110110110`,`0011111100`,`0001111000`]],hard:[[`000000010000000`,`000000110000000`,`000001110000000`,`000011110000000`,`000111110000000`,`001111110000000`,`011111110000000`,`111111110000000`,`000000010000000`,`000000010000000`,`011111111111110`,`111111111111111`,`011111111111110`,`001111111111100`,`000000000000000`],[`000000111000000`,`000001111100000`,`000011111110000`,`000111011111000`,`001111111111100`,`011111111111110`,`111111111111101`,`111111111111001`,`011111111111110`,`001111111111100`,`000111111111000`,`000011111110000`,`000001111100000`,`000000111000000`,`000000010000000`],[`101000000000101`,`111000000000111`,`111111111111111`,`111111111111111`,`100110010011001`,`100110010011001`,`111111111111111`,`111111111111111`,`110011111110011`,`110011111110011`,`111111111111111`,`111110000011111`,`111110000011111`,`111110000011111`,`111111111111111`],[`000011111110000`,`000111111111000`,`001111111111100`,`011100111001110`,`111100111001111`,`111111111111111`,`111111111111111`,`111111111111111`,`111000000000111`,`111100000001111`,`111110000011111`,`011111111111110`,`001111111111100`,`000111111111000`,`000011111110000`]]},lr=`
.g-nonogram-layout {
    display: grid;
    gap: 2px;
    width: 100%;
    max-width: 30rem;
    align-items: end;
}
.g-nonogram-clue {
    display: flex;
    gap: 0.3rem;
    align-items: center;
    justify-content: flex-end;
    font-size: 0.7rem;
    font-weight: 600;
    color: var(--color-slate-500);
}
.g-nonogram-clue.is-col {
    flex-direction: column;
    justify-content: flex-end;
    min-height: 3.5rem;
}
.g-nonogram-clue.is-done {
    color: var(--color-slate-300);
}
.g-nonogram-clue span.is-hit {
    color: #4f46e5;
}
.g-nonogram-cell {
    display: grid;
    place-items: center;
    aspect-ratio: 1 / 1;
    border: 0;
    border-radius: 2px;
    background: var(--color-slate-100);
    font-size: 0.75rem;
    color: var(--color-slate-400);
    cursor: pointer;
    user-select: none;
}
.g-nonogram-cell.is-fill {
    background: #4338ca;
}
.g-nonogram-cell.is-mark {
    background: var(--color-slate-200);
}
.g-nonogram-cell.is-hint {
    animation: g-nonogram-hint 0.6s ease;
}
@keyframes g-nonogram-hint {
    0% { box-shadow: 0 0 0 0 rgb(99 102 241 / 0.9); }
    100% { box-shadow: 0 0 0 12px rgb(99 102 241 / 0); }
}
`,ur={id:`nonogram`,name:`数织`,desc:`根据行列数字涂黑格子，最终拼出隐藏的图案。`,tags:[`解谜`,`鼠标 / 触控`],how:[`每行、每列左侧与上方的数字表示该行 / 列中连续涂黑块的长度，按顺序对应`,`左键（触屏点按）涂黑格子，右键（触屏长按）标记为 ✕ 表示确定不涂`,`涂黑数量与答案完全一致即通关；简单难度可以用「提示」自动补一格正确答案`],mount(e){c(`nonogram`,lr);let t=s(e),n=a([[`level`,`难度`,sr.easy.label],[`progress`,`涂黑进度`,`0 / 0`],[`time`,`用时`,`0:00`]]),r=document.createElement(`select`);r.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(sr).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,r.append(n)}),n.actions.append(r);let i=n.button(`提示`,()=>R());n.button(`换一题`,()=>V(),{primary:!0}),t.append(n.element);let l=document.createElement(`div`);l.className=`g-nonogram-layout`,t.append(l);let u=document.createElement(`p`);u.className=`text-sm text-slate-500`,u.textContent=`左键涂黑，右键 / 长按标 ✕`,t.append(u);let d=o(t),f=`easy`,p=sr.easy,m=5,h=[],g=[],_=[],v=[],y=!1,b=0,x=null,S=null,C=`0:00`,w={easy:[],medium:[],hard:[]},T=[],E=e=>{let t=[],n=0;return e.forEach(e=>{e===1?n+=1:n>0&&(t.push(n),n=0)}),n>0&&t.push(n),t.length===0?[0]:t},D=()=>{_=h.map(e=>E(e)),v=[];for(let e=0;e<m;e++)v.push(E(h.map(t=>t[e])))},O=()=>h.flat().filter(e=>e===1).length,k=()=>g.flat().filter(e=>e===ar).length,A=(e,t)=>E(t.map(e=>+(e===ar))).join(`,`)===e.join(`,`),j=()=>{l.querySelectorAll(`[data-clue]`).forEach(e=>{let t=e.dataset.clue,n=Number(e.dataset.index);if(t===`row`)e.classList.toggle(`is-done`,A(_[n],g[n]));else{let t=g.map(e=>e[n]);e.classList.toggle(`is-done`,A(v[n],t))}})},M=(e,t)=>{let n=g[e][t],r=T[e*m+t];r.textContent=n===or?`✕`:``,r.classList.toggle(`is-fill`,n===ar),r.classList.toggle(`is-mark`,n===or),r.setAttribute(`aria-label`,`${e+1} 行 ${t+1} 列`)},N=()=>{let e=O(),t=k();return n.set(`progress`,`${t} / ${e}`),{filled:t,target:e}},P=()=>{let{filled:e,target:t}=N();if(e===t){if(!h.every((e,t)=>e.every((e,n)=>e===1==(g[t][n]===ar)))){u.textContent=`涂黑数量和答案一样，但位置不对，再检查一下提示数字`,u.className=`text-sm text-amber-600`;return}y=!0,window.clearInterval(x),x=null,u.className=`text-sm text-emerald-600`,u.textContent=`图案完成！`,d.show({heading:`图案浮现 🎉`,message:`${p.label} 完成，用时 ${C}。`,label:`换一题`,onAction:()=>V()})}},F=(e,t,n)=>{y||(g[e][t]=n,M(e,t),j(),N())},I=(e,t)=>{let n=g[e][t];F(e,t,n===ar?ir:ar),P()},L=(e,t)=>{let n=g[e][t];F(e,t,n===or?ir:or)},R=()=>{if(y||!p.hint)return;let e=[];if(h.forEach((t,n)=>t.forEach((t,r)=>{t===1&&g[n][r]!==ar&&e.push([n,r])})),e.length===0){u.textContent=`已经没有需要补的格子了`;return}let[t,n]=e[Math.floor(Math.random()*e.length)],r=T[t*m+n];r.classList.add(`is-hint`),window.setTimeout(()=>r.classList.remove(`is-hint`),700),F(t,n,ar),P()},z=()=>{Math.max(..._.map(e=>e.length));let e=Math.max(...v.map(e=>e.length));l.style.gridTemplateColumns=`minmax(3rem, auto) repeat(${m}, minmax(0, 1fr))`,l.replaceChildren();let t=document.createElement(`div`);l.append(t),v.forEach((t,n)=>{let r=document.createElement(`div`);r.className=`g-nonogram-clue is-col`,r.dataset.clue=`col`,r.dataset.index=String(n);for(let n=0;n<e-t.length;n++){let e=document.createElement(`span`);e.textContent=``,r.append(e)}t.forEach(e=>{let t=document.createElement(`span`);t.textContent=String(e),r.append(t)}),l.append(r)});for(let e=0;e<m;e++){let t=document.createElement(`div`);t.className=`g-nonogram-clue`,t.dataset.clue=`row`,t.dataset.index=String(e),t.textContent=_[e].join(`  `),l.append(t);for(let t=0;t<m;t++){let n=document.createElement(`button`);n.type=`button`,n.className=`g-nonogram-cell`,n.addEventListener(`click`,()=>I(e,t)),n.addEventListener(`contextmenu`,n=>{n.preventDefault(),L(e,t)}),n.addEventListener(`touchstart`,()=>{S=window.setTimeout(()=>L(e,t),400)},{passive:!0}),[`touchend`,`touchmove`,`touchcancel`].forEach(e=>{n.addEventListener(e,()=>window.clearTimeout(S),{passive:!0})}),l.append(n),T[e*m+t]=n}}},B=()=>{let e=cr[f];w[f].length>=e.length&&(w[f]=[]);let t=e.map((e,t)=>t).filter(e=>!w[f].includes(e)),n=t[Math.floor(Math.random()*t.length)];return w[f].push(n),e[n]},V=()=>{window.clearInterval(x),f=r.value,p=sr[f],m=p.size,h=B().map(e=>e.split(``).map(Number)),g=Array.from({length:m},()=>Array(m).fill(ir)),y=!1,T.length=0,D(),z(),j(),N(),d.hide(),i.disabled=!p.hint,i.classList.toggle(`opacity-50`,!p.hint),n.set(`level`,p.label),n.set(`time`,`0:00`),u.className=`text-sm text-slate-500`,u.textContent=p.hint?`左键涂黑，右键 / 长按标 ✕，卡住了可以用「提示」`:`左键涂黑，右键 / 长按标 ✕`,b=Date.now(),C=`0:00`,x=window.setInterval(()=>{let e=Math.floor((Date.now()-b)/1e3);C=`${Math.floor(e/60)}:${String(e%60).padStart(2,`0`)}`,n.set(`time`,C)},1e3)};return r.addEventListener(`change`,()=>V()),V(),()=>{window.clearInterval(x),window.clearTimeout(S)}}},dr=e({default:()=>hr}),fr=10,pr=100,mr=`
.g-number-guessing-field {
    width: 100%;
    border-radius: 0.75rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    padding: 0.7rem 0.9rem;
    font-size: 1rem;
    text-align: center;
    outline: none;
}
.g-number-guessing-field:focus {
    border-color: #a5b4fc;
    box-shadow: 0 0 0 3px rgb(99 102 241 / 0.15);
}
.g-number-guessing-hint {
    min-height: 1.5rem;
    font-size: 0.9rem;
    font-weight: 500;
}
`,hr={id:`number-guessing`,name:`猜数字`,desc:`10 次机会猜出 0-99 之间的随机数字。`,tags:[`推理`,`键盘 / 触控`],how:[`目标数字是 0 到 99 之间的随机整数，你有 10 次机会`,`每次猜完会提示「高了」还是「低了」，输入框按回车也能提交`,`用完 10 次机会即失败，猜中或失败都可以直接点遮罩里的按钮重开`],mount(e){c(`number-guessing`,mr);let t=s(e),n=a([[`chances`,`剩余机会`,fr],[`tries`,`已猜次数`,0]]);n.button(`重新开始`,()=>y(),{primary:!0}),t.append(n.element);let r=document.createElement(`form`);r.className=`g-number-guessing-form w-full max-w-sm space-y-3`,t.append(r);let i=document.createElement(`input`);i.className=`g-number-guessing-field`,i.type=`number`,i.inputMode=`numeric`,i.min=`0`,i.max=`99`,i.placeholder=`输入 0-99 的数字`,i.autocomplete=`off`;let l=document.createElement(`p`);l.className=`g-number-guessing-hint text-center text-slate-500`,l.textContent=`输入数字后点「猜！」或直接回车`;let u=document.createElement(`button`);u.type=`submit`,u.className=`tool-btn w-full justify-center`,u.textContent=`猜！`,r.append(i,u,l);let d=document.createElement(`div`);d.className=`w-full max-w-sm rounded-2xl bg-slate-50 p-3 text-center text-xs text-slate-400`,d.textContent=`有效范围：0 - 99`,t.append(d);let f=o(t),p=0,m=fr,h=0,g=!1,_=(e,t=`text-slate-500`)=>{l.className=`g-number-guessing-hint text-center ${t}`,l.textContent=e},v=e=>{g=!0,i.disabled=!0,u.disabled=!0,f.show({heading:e?`猜中了 🎉`:`机会用完了`,message:e?`答案就是 ${p}，你用了 ${h} 次机会。`:`答案其实是 ${p}，下次试试二分法。`,label:`再来一局`,onAction:()=>y()})};r.addEventListener(`submit`,e=>{if(e.preventDefault(),g)return;let t=i.value.trim(),r=Number(t);if(--m,h+=1,n.set(`chances`,Math.max(0,m)),n.set(`tries`,h),i.value=``,t===``||Number.isNaN(r)||r<0||r>=pr)_(`这不是一个有效的数字（需要 0-99）。`,`text-rose-500`);else if(r===p){_(`恭喜，猜对了！`,`text-emerald-600`),v(!0);return}else _(r>p?`猜高了，往小一点试。`:`猜低了，往大一点试。`,`text-indigo-600`);m<=0?(_(`机会用完了，答案是 ${p}。`,`text-rose-500`),v(!1)):g||i.focus()});let y=()=>{p=Math.floor(Math.random()*pr),m=fr,h=0,g=!1,i.disabled=!1,u.disabled=!1,i.value=``,_(`输入数字后点「猜！」或直接回车`),n.set(`chances`,fr),n.set(`tries`,0),f.hide(),i.focus()};return y(),()=>{}}},gr=e({default:()=>Sr}),_r=16,Q=20,vr=28,yr=31,br=`1111111111111111111111111111.1222222222112222222222222221.1211112112112112112111112121.1311112112112112112111112131.1222222222222222222222222221.1211112111112111112111112121.1222222112222222211222222221.1111112112111112112111111111.0000012112110002112110000000.1111112112111112112111111111.1222222222222112222222222221.1211112111112111112111112121.1222212222222222222222122221.1111212111110001111122111111.0000212110000000000122110000.1111212110111111101122111111.1222222220222222202222222221.1211112112111112112111112121.1222222112222222211222222221.1111112112111112112111111111.0000012112110002112110000000.1111112112111112112111111111.1222222222222222222222222221.1211112111112111112111112121.1311112222222112222222112131.1222222111112111111122222221.1111112112222222212111111111.1222222222112222112222222221.1211111112112112111111112121.1222222222222222222222222221.1111111111111111111111111111`.split(`.`),xr=`
.g-pac-man-canvas {
    display: block;
    border-radius: 1rem;
    background: #000016;
}
`,Sr={id:`pac-man`,name:`吃豆人`,desc:`吃光迷宫里的豆子，别被两只幽灵抓到。`,tags:[`街机`,`键盘 / 触控`],how:[`↑ ↓ ← → 或 W A S D 控制方向，也可以在下方十字方向键上点按`,`吃掉一颗豆子 10 分、能量豆 50 分，清空整个迷宫即通关；左右两侧可以穿墙绕行`,`被幽灵碰到就掉一条命并回到起点，共 3 条命；空格可以暂停`],mount(e){c(`pac-man`,xr);let t=s(e),n=a([[`score`,`得分`,0],[`lives`,`生命`,3],[`left`,`剩余豆子`,0],[`best`,`最高分`,r(`pac-man`)]]),u=n.button(`暂停`,()=>U());n.button(`重新开始`,()=>W(),{primary:!0}),t.append(n.element);let{canvas:d,ctx:f}=l(t,{width:560,height:620,className:`g-pac-man-canvas max-w-[24rem]`}),p=document.createElement(`div`);p.className=`grid w-40 grid-cols-3 gap-1.5`;let m=(e,t,n,r)=>{let i=document.createElement(`button`);i.type=`button`,i.className=`tool-chip h-10 justify-center`,i.style.gridArea=t,i.textContent=e,i.addEventListener(`click`,()=>M(n,r)),p.append(i)};m(`↑`,`1 / 2`,0,-1),m(`←`,`2 / 1`,-1,0),m(`↓`,`2 / 2`,0,1),m(`→`,`2 / 3`,1,0),t.append(p);let h=document.createElement(`p`);h.className=`text-sm text-slate-500`,h.textContent=`↑ ↓ ← → 或 W A S D 控制方向，空格暂停`,t.append(h);let g=o(t),_={x:1,y:29,dirX:0,dirY:0,nextDirX:0,nextDirY:0,speed:8},v=[{x:13,y:14,dirX:1,dirY:0,color:`#ff4b4b`},{x:14,y:14,dirX:-1,dirY:0,color:`#4bc6ff`}],y=[],b=0,x=0,S=3,C=!1,w=!1,T=0,E=0,D=null,O=()=>{y=[],b=0;for(let e=0;e<yr;e++){let t=[];for(let n=0;n<vr;n++){let r=Number(br[e][n]);(r===2||r===3)&&(b+=1),t.push(r)}y.push(t)}},k=()=>{_.x=1,_.y=29,_.dirX=0,_.dirY=0,_.nextDirX=0,_.nextDirY=0,v[0].x=13,v[0].y=14,v[0].dirX=1,v[0].dirY=0,v[1].x=14,v[1].y=14,v[1].dirX=-1,v[1].dirY=0},A=()=>{n.set(`score`,x),n.set(`lives`,Math.max(0,S)),n.set(`left`,b),n.set(`best`,Math.max(r(`pac-man`),x))},j=(e,t)=>t<0||t>=yr||e<0||e>=vr||y[t][e]===1,M=(e,t)=>{_.nextDirX=e,_.nextDirY=t},N=()=>{let e=Math.round(_.x),t=Math.round(_.y),n=Math.abs(_.x-e),r=Math.abs(_.y-t),i=n<.35&&r<.35,a=_.dirX===0&&_.dirY===0;if(!i&&!a)return;let o=e+_.nextDirX,s=t+_.nextDirY;j(o,s)||(_.dirX=_.nextDirX,_.dirY=_.nextDirY)},P=e=>{N();let t=_.speed*e,n=_.x+_.dirX*t,r=_.y+_.dirY*t;n<0&&(n=27),n>27&&(n=0);let i=Math.round(n),a=Math.round(r);if(j(i,a)){_.x=i-_.dirX,_.y=a-_.dirY,_.dirX=0,_.dirY=0;return}_.x=n,_.y=r;let o=Math.round(_.x),s=Math.round(_.y),c=y[s]?.[o];(c===2||c===3)&&(x+=c===2?10:50,y[s][o]=0,--b,A(),b<=0&&H(!0))},F=(e,t)=>{let n=6*t,r=e.x+e.dirX*n,i=e.y+e.dirY*n;if(j(Math.round(r),Math.round(i))){let t=[{x:1,y:0},{x:-1,y:0},{x:0,y:1},{x:0,y:-1}].filter(t=>t.x!==-e.dirX||t.y!==-e.dirY),n=t[Math.floor(Math.random()*t.length)];e.dirX=n.x,e.dirY=n.y;return}e.x=r,e.y=i,e.x<0&&(e.x=27),e.x>27&&(e.x=0)},I=()=>{v.forEach(e=>{let t=e.x-_.x,n=e.y-_.y;if(!(Math.sqrt(t*t+n*n)>=.7)){if(--S,A(),h.textContent=`被抓住了，还剩 ${Math.max(0,S)} 条命`,S<=0){H(!1);return}k()}})},L=()=>{for(let e=0;e<yr;e++)for(let t=0;t<vr;t++){let n=y[e][t],r=t*Q,i=e*Q;if(n===1){let e=r+2,t=i+2;f.fillStyle=`#001b4d`,f.fillRect(e,t,_r,_r),f.strokeStyle=`#0ff`,f.lineWidth=2,f.strokeRect(e+2,t+2,12,12);continue}f.fillStyle=`#000016`,f.fillRect(r,i,Q,Q),(n===2||n===3)&&(f.fillStyle=`#ffd966`,f.beginPath(),f.arc(r+Q/2,i+Q/2,n===2?2:4,0,Math.PI*2),f.fill())}},R=()=>{let e=_.x*Q+Q/2,t=_.y*Q+Q/2,n=_.dirX===1?0:_.dirX===-1?Math.PI:_.dirY===-1?-Math.PI/2:_.dirY===1?Math.PI/2:0,r=.08+.28*(.5+.5*Math.sin(E*18));f.fillStyle=`#ffd966`,f.beginPath(),f.moveTo(e,t),f.arc(e,t,Q*.6,n+r,n+Math.PI*2-r),f.closePath(),f.fill()},z=e=>{let t=Math.round(e.x)*Q+Q/2,n=Math.round(e.y)*Q+Q/2,r=Q*.6;f.fillStyle=e.color,f.beginPath(),f.arc(t,n,r,Math.PI,0),f.lineTo(t+r,n+r),f.lineTo(t-r,n+r),f.closePath(),f.fill(),f.fillStyle=`#fff`,f.beginPath(),f.arc(t-r/3,n-r/4,r/4,0,Math.PI*2),f.arc(t+r/3,n-r/4,r/4,0,Math.PI*2),f.fill(),f.fillStyle=`#000`,f.beginPath(),f.arc(t-r/3,n-r/4,r/8,0,Math.PI*2),f.arc(t+r/3,n-r/4,r/8,0,Math.PI*2),f.fill()},B=()=>{f.clearRect(0,0,d.width,d.height),L(),R(),v.forEach(z),w&&(f.font=`700 24px system-ui, sans-serif`,f.fillStyle=`rgb(248 250 252 / 0.75)`,f.textAlign=`center`,f.fillText(`已暂停`,d.width/2,d.height/2),f.textAlign=`left`)},V=e=>{T||=e;let t=Math.min(.05,(e-T)/1e3);T=e,E=e/1e3,!C&&!w&&(P(t),v.forEach(e=>F(e,t)),I()),B(),D=window.requestAnimationFrame(V)},H=e=>{C=!0;let t=i(`pac-man`,x);A(),h.textContent=e?`迷宫清空，通关！`:`游戏结束`,g.show({heading:e?`全部吃光 🎉`:`游戏结束`,message:`得分 ${x}，最高分 ${t}。`,label:`再来一局`,onAction:()=>W()})},U=()=>{C||(w=!w,u.textContent=w?`继续`:`暂停`)},W=()=>{x=0,S=3,C=!1,w=!1,u.textContent=`暂停`,O(),k(),A(),g.hide(),h.textContent=`↑ ↓ ← → 或 W A S D 控制方向，空格暂停`},G=e=>{if(e.key===` `||e.code===`Space`){e.preventDefault(),U();return}let t={ArrowUp:[0,-1],w:[0,-1],W:[0,-1],ArrowDown:[0,1],s:[0,1],S:[0,1],ArrowLeft:[-1,0],a:[-1,0],A:[-1,0],ArrowRight:[1,0],d:[1,0],D:[1,0]}[e.key];t&&(e.preventDefault(),M(t[0],t[1]))};return window.addEventListener(`keydown`,G),W(),D=window.requestAnimationFrame(V),()=>{C=!0,window.cancelAnimationFrame(D),window.removeEventListener(`keydown`,G)}}},Cr=e({default:()=>Mr}),wr=800,Tr=500,Er=10,Dr=10,Or=80,kr=10,Ar=10,jr=`
.g-ping-pong-canvas {
    display: block;
    border-radius: 1rem;
    background: #0f172a;
}
`,Mr={id:`ping-pong`,name:`乒乓球`,desc:`左右两块挡板对打，先拿到 10 分的一方获胜。`,tags:[`街机`,`键盘 / 触控`],how:[`左挡板用 W / S 控制，右挡板用 ↑ / ↓ 控制，先拿到 10 分者获胜`,`也可以打开「人机对战」，让电脑控制右挡板（跟随球的位置移动）`,`点「开始」发球，空格暂停；触屏可以用两侧的上下按钮控制挡板`],mount(e){c(`ping-pong`,jr);let t=s(e),n=a([[`left`,`左方`,0],[`right`,`右方`,0],[`max`,`获胜分`,Ar]]),r=n.button(`开始`,()=>M(),{primary:!0}),i=n.button(`暂停`,()=>N()),u=n.button(`人机对战`,()=>P());t.append(n.element);let{canvas:d,ctx:f}=l(t,{width:wr,height:Tr,className:`g-ping-pong-canvas`}),p=document.createElement(`p`);p.className=`text-sm text-slate-500`,p.textContent=`点「开始」发球：左 W / S，右 ↑ / ↓`,t.append(p);let m=o(t),h=wr/2,g=Tr/2,_=5,v=5,y=Tr/2-Or/2,b=Tr/2-Or/2,x=0,S=0,C=!1,w=!1,T=null,E=!1,D={up:!1,down:!1,w:!1,s:!1},O=()=>{f.clearRect(0,0,wr,Tr),f.strokeStyle=`rgb(148 163 184 / 0.35)`,f.beginPath(),f.moveTo(wr/2,0),f.lineTo(wr/2,Tr),f.stroke(),f.fillStyle=`#e2e8f0`,f.beginPath(),f.arc(h,g,Er,0,Math.PI*2),f.fill(),f.fillStyle=`#6366f1`,f.fillRect(0,y,Dr,Or),f.fillStyle=`#f97316`,f.fillRect(790,b,Dr,Or),f.font=`22px system-ui, sans-serif`,f.fillStyle=`#94a3b8`,f.fillText(String(x),wr/2-40,34),f.fillText(String(S),424,34)},k=()=>{h=wr/2,g=Tr/2,_=-_,v=Math.random()*10-5},A=()=>{if(!C||w){T=window.requestAnimationFrame(A);return}if(D.up&&b>0&&(b-=kr),D.down&&b+Or<Tr&&(b+=kr),D.w&&y>0&&(y-=kr),D.s&&y+Or<Tr&&(y+=kr),E){let e=g-Or/2-b;Math.abs(e)>kr/2&&(b+=Math.sign(e)*Math.min(kr,Math.abs(e))),b=Math.min(Math.max(b,0),420)}h+=_,g+=v,(g-Er<0||g+Er>Tr)&&(v=-v),h-Er<Dr&&g>y&&g<y+Or&&(_=-_),h+Er>790&&g>b&&g<b+Or&&(_=-_),h<0?(S+=1,n.set(`right`,S),k()):h>wr&&(x+=1,n.set(`left`,x),k()),(x===Ar||S===Ar)&&j(x===Ar?`左方（W / S）`:E?`电脑`:`右方（↑ / ↓）`),O(),T=window.requestAnimationFrame(A)},j=e=>{C=!1,p.textContent=`${e}获胜`,m.show({heading:`${e}获胜 🎉`,message:`本局比分 ${x} : ${S}，先到 ${Ar} 分者胜。`,label:`再来一局`,onAction:()=>F(!1)})},M=()=>{m.hide(),C=!0,w=!1,i.textContent=`暂停`,r.disabled=!0,r.classList.add(`opacity-50`),p.textContent=E?`你控制左挡板（W / S），电脑控制右挡板`:`左 W / S，右 ↑ / ↓`},N=()=>{C&&(w=!w,i.textContent=w?`继续`:`暂停`,p.textContent=w?`已暂停`:`继续比赛`)},P=()=>{E=!E,u.textContent=E?`双人对战`:`人机对战`,F(!1)},F=e=>{e||(x=0,S=0),C=!1,w=!1,r.disabled=!1,r.classList.remove(`opacity-50`),r.textContent=`开始`,i.textContent=`暂停`,y=Tr/2-Or/2,b=Tr/2-Or/2,h=wr/2,g=Tr/2,_=5,v=5,n.set(`left`,x),n.set(`right`,S),p.textContent=`点「开始」发球：左 W / S，右 ↑ / ↓`,m.hide(),O()},I=e=>{if(e.key===` `||e.code===`Space`){e.preventDefault(),N();return}let t={ArrowUp:`up`,ArrowDown:`down`,w:`w`,s:`s`,W:`w`,S:`s`}[e.key];t&&(e.preventDefault(),D[t]=!0)},L=e=>{let t={ArrowUp:`up`,ArrowDown:`down`,w:`w`,s:`s`,W:`w`,S:`s`}[e.key];t&&(D[t]=!1)},R=(e,n)=>{let r=t.querySelector(e);r&&([`pointerdown`,`touchstart`].forEach(e=>r.addEventListener(e,e=>{e.preventDefault(),D[n]=!0},{passive:!1})),[`pointerup`,`pointerleave`,`touchend`,`touchcancel`].forEach(e=>r.addEventListener(e,()=>{D[n]=!1})))},z=document.createElement(`div`);z.className=`flex w-full max-w-md items-center justify-between gap-3`;let B=(e,t)=>{let n=document.createElement(`button`);n.type=`button`,n.className=`tool-chip h-11 flex-1 justify-center`,n.dataset.pad=t,n.textContent=e,z.append(n)};return B(`左 ↑`,`w`),B(`左 ↓`,`s`),B(`右 ↑`,`up`),B(`右 ↓`,`down`),t.append(z),R(`[data-pad="w"]`,`w`),R(`[data-pad="s"]`,`s`),R(`[data-pad="up"]`,`up`),R(`[data-pad="down"]`,`down`),window.addEventListener(`keydown`,I),window.addEventListener(`keyup`,L),F(!1),A(),()=>{C=!1,window.removeEventListener(`keydown`,I),window.removeEventListener(`keyup`,L),window.cancelAnimationFrame(T)}}},Nr=e({default:()=>Lr}),Pr=900,Fr=600,Ir=`
.g-pvz-frame-wrap {
    width: 100%;
    max-width: 900px;
    margin: 0 auto;
}
.g-pvz-frame {
    display: block;
    width: 100%;
    border: 0;
    border-radius: 0.5rem;
    background: #f5f5d8;
    box-shadow: 0 10px 26px rgb(15 23 42 / 0.2);
}
`,Lr={id:`plants-vs-zombies`,name:`植物大战僵尸`,desc:`原版 1:1 移植：收集阳光、种植植物，抵挡一波波僵尸，除草车是每行最后的防线。`,tags:[`塔防`,`鼠标 / 触控`],how:[`先点画面中的「点击开始游戏」；然后从左侧卡片选植物，再点草坪对应格子放置`,`阳光靠天上掉落与向日葵产出积累，点一下阳光即可收集`,`豌豆射手 / 双发豌豆 / 加特林负责输出，坚果墙挡路，食人花吞僵尸，樱桃炸弹清掉一片`,`每行有一辆除草车，僵尸突破最左侧时会自动清掉整行；该行除草车用完后被突破就结束了`],mount(e){c(`plants-vs-zombies`,Ir);let t=s(e);t.classList.replace(`max-w-xl`,`max-w-5xl`);let n=document.createElement(`div`);n.className=`g-pvz-frame-wrap`;let r=document.createElement(`iframe`);r.className=`g-pvz-frame`,r.title=`植物大战僵尸`,r.src=`/games/plants-vs-zombies/index.html`,r.setAttribute(`allowfullscreen`,`true`),r.style.height=`${Fr}px`,n.append(r),t.append(n);let i=document.createElement(`p`);i.className=`text-xs leading-relaxed text-slate-400`,i.textContent=`原版素材与逻辑来自开源项目 yangyunhe369/h5-game-plantsVSzombies（MIT 许可），游戏美术版权归原作者及原版权方所有，仅作学习交流。`,t.append(i);let a=()=>{let e=n.clientWidth||Pr,t=Math.min(1.6,e/Pr);r.style.height=`${Math.round(Fr*t)}px`;try{let e=r.contentDocument;e?.documentElement&&(e.documentElement.style.zoom=String(t),e.documentElement.style.overflow=`hidden`)}catch{}},o=()=>a();r.addEventListener(`load`,o);let l=typeof ResizeObserver==`function`?new ResizeObserver(a):null;return l?.observe(n),window.addEventListener(`resize`,a),a(),()=>{l?.disconnect(),window.removeEventListener(`resize`,a),r.removeEventListener(`load`,o),r.remove()}}},Rr=e({default:()=>Gr}),zr=[`♠`,`♥`,`♦`,`♣`],Br=[`2`,`3`,`4`,`5`,`6`,`7`,`8`,`9`,`10`,`J`,`Q`,`K`,`A`],Vr={};Br.forEach((e,t)=>{Vr[e]=t+2});var Hr=[`高牌`,`一对`,`两对`,`三条`,`顺子`,`同花`,`葫芦`,`四条`,`同花顺`,`皇家同花顺`],Ur={easy:{label:`简单（1000 / 底注 10，有提示）`,chips:1e3,ante:10,hints:!0,ai:`weak`,showAiDiscard:!0},medium:{label:`中等（500 / 底注 25）`,chips:500,ante:25,hints:!1,ai:`solid`,showAiDiscard:!1},hard:{label:`困难（250 / 底注 50，AI 更强）`,chips:250,ante:50,hints:!1,ai:`solid+`,showAiDiscard:!1}},Wr=`
.g-poker-hand {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    min-height: 4.4rem;
}
.g-poker-card {
    display: grid;
    place-items: center;
    width: 2.9rem;
    height: 4.1rem;
    border-radius: 0.55rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    font-weight: 700;
    box-shadow: 0 3px 8px rgb(15 23 42 / 0.12);
}
.g-poker-card.is-selectable {
    cursor: pointer;
}
.g-poker-card.is-selectable:hover {
    transform: translateY(-3px);
}
.g-poker-card.is-marked {
    outline: 3px solid #6366f1;
    transform: translateY(-6px);
}
.g-poker-card.is-red {
    color: #dc2626;
}
.g-poker-card.is-black {
    color: #0f172a;
}
.g-poker-card.is-back {
    background: repeating-linear-gradient(45deg, #4f46e5, #4f46e5 6px, #6366f1 6px, #6366f1 12px);
}
`,Gr={id:`poker`,name:`视频扑克`,desc:`五张抽牌比大小，最多换三张，赢下底池。`,tags:[`牌类`,`鼠标 / 触控`],how:[`点「下注并发牌」双方各压一份底注，你会拿到 5 张牌，点想换掉的牌（最多 3 张）再点「换牌」`,`然后与 AI 比牌型大小：高牌 < 一对 < 两对 < 三条 < 顺子 < 同花 < 葫芦 < 四条 < 同花顺 < 皇家同花顺`,`赢者通吃底池，平局退还底注；筹码不够底注时需要重新开局。全部是虚拟筹码，不涉及真钱`],mount(e){c(`poker`,Wr);let t=s(e),n=a([[`chips`,`筹码`,Ur.easy.chips],[`pot`,`底池`,0],[`hands`,`已玩局数`,0]]),r=document.createElement(`select`);r.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(Ur).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,r.append(n)}),n.actions.append(r),t.append(n.element);let i=document.createElement(`div`);i.className=`w-full max-w-xl space-y-2`;let l=document.createElement(`p`);l.className=`text-xs font-medium text-slate-400`,l.textContent=`AI 手牌`;let u=document.createElement(`div`);u.className=`g-poker-hand`,i.append(l,u);let d=document.createElement(`div`);d.className=`w-full max-w-xl space-y-2`;let f=document.createElement(`p`);f.className=`text-xs font-medium text-slate-400`,f.textContent=`你的手牌`;let p=document.createElement(`div`);p.className=`g-poker-hand`,d.append(f,p),t.append(i,d);let m=document.createElement(`div`);m.className=`flex w-full max-w-xl flex-wrap items-center gap-2`;let h=(e,t=`tool-chip`)=>{let n=document.createElement(`button`);return n.type=`button`,n.className=t,n.textContent=e,m.append(n),n},g=h(`下注并发牌`,`tool-btn`),_=h(`换牌`),v=h(`换牌提示`);t.append(m);let y=document.createElement(`p`);y.className=`text-sm text-slate-500`,y.textContent=`点「下注并发牌」开始一手`,t.append(y);let b=o(t),x=`easy`,S=Ur.easy.chips,C=0,w=[],T=[],E=[],D=[],O=[],k=`betting`,A=!0,j=0,M=()=>Ur[x],N=()=>{let e=[];zr.forEach(t=>Br.forEach(n=>e.push({suit:t,rank:n})));for(let t=e.length-1;t>0;t--){let n=Math.floor(Math.random()*(t+1));[e[t],e[n]]=[e[n],e[t]]}return e},P=()=>(w.length<1&&(w=N()),w.pop()),F=e=>{let t=e.map(e=>Vr[e.rank]).sort((e,t)=>t-e),n=e.map(e=>e.suit),r={};t.forEach(e=>{r[e]=(r[e]??0)+1});let i=Object.keys(r).map(Number).sort((e,t)=>r[t]-r[e]||t-e),a=n.every(e=>e===n[0]),o=!1,s=0,c=[...new Set(t)].sort((e,t)=>t-e);c.length===5&&(c[0]-c[4]===4?(o=!0,s=c[0]):c[0]===14&&c[1]===5&&c[2]===4&&c[3]===3&&c[4]===2&&(o=!0,s=5));let l=r[i[0]],u=r[i[1]]??0;if(o&&a){let e=s===14?9:8;return{category:e,kickers:[s],name:Hr[e]}}if(l===4)return{category:7,kickers:[i[0],i[1]],name:Hr[7]};if(l===3&&u===2)return{category:6,kickers:[i[0],i[1]],name:Hr[6]};if(a)return{category:5,kickers:t.slice(),name:Hr[5]};if(o)return{category:4,kickers:[s],name:Hr[4]};if(l===3){let e=i.filter(e=>e!==i[0]).sort((e,t)=>t-e);return{category:3,kickers:[i[0],...e],name:Hr[3]}}if(l===2&&u===2){let e=i.filter(e=>r[e]===2).sort((e,t)=>t-e),t=i.find(e=>r[e]===1);return{category:2,kickers:[e[0],e[1],t],name:Hr[2]}}if(l===2){let e=i.filter(e=>e!==i[0]).sort((e,t)=>t-e);return{category:1,kickers:[i[0],...e],name:Hr[1]}}return{category:0,kickers:t.slice(),name:Hr[0]}},I=(e,t)=>{if(e.category!==t.category)return e.category-t.category;for(let n=0;n<Math.max(e.kickers.length,t.kickers.length);n++){let r=e.kickers[n]??0,i=t.kickers[n]??0;if(r!==i)return r-i}return 0},L=(e,{faceDown:t=!1,selectable:n=!1,marked:r=!1,onClick:i}={})=>{let a=document.createElement(`div`);if(a.className=`g-poker-card`,t)return a.classList.add(`is-back`),a;a.classList.add([`♥`,`♦`].includes(e.suit)?`is-red`:`is-black`),n&&a.classList.add(`is-selectable`),r&&a.classList.add(`is-marked`);let o=document.createElement(`span`);o.textContent=e.rank;let s=document.createElement(`span`);return s.textContent=e.suit,a.append(o,s),i&&a.addEventListener(`click`,i),a},R=()=>{u.replaceChildren(...E.map((e,t)=>{let n=A||k===`discard`&&!M().showAiDiscard&&O.includes(t),r=M().showAiDiscard&&k===`discard`&&O.includes(t);return L(e,{faceDown:n&&!r,marked:r})})),p.replaceChildren(...T.map((e,t)=>L(e,{selectable:k===`discard`,marked:D.includes(t),onClick:k===`discard`?()=>V(t):null}))),k===`showdown`||k===`handOver`?(f.textContent=`你的手牌（${F(T).name}）`,l.textContent=`AI 手牌（${F(E).name}）`):(f.textContent=`你的手牌`,l.textContent=`AI 手牌`)},z=()=>{n.set(`chips`,S),n.set(`pot`,C),n.set(`hands`,j)},B=e=>{k=e,g.disabled=k!==`betting`,_.disabled=k!==`discard`,v.disabled=k!==`discard`,v.classList.toggle(`hidden`,!M().hints),[g,_].forEach(e=>{e.classList.toggle(`opacity-50`,e.disabled)})},V=e=>{let t=D.indexOf(e);if(t>=0)D.splice(t,1);else{if(D.length>=3){y.textContent=`最多只能换 3 张牌。`;return}D.push(e)}y.textContent=``,R()},H=e=>{let t=F(e);if(t.category>=4)return[];let n=e.map(e=>Vr[e.rank]),r={};n.forEach(e=>{r[e]=(r[e]??0)+1});let i=new Set;t.category>=1&&Object.keys(r).forEach(e=>{r[e]>=2&&i.add(Number(e))});let a=[];return e.forEach((e,t)=>{let n=Vr[e.rank];(i.size>0&&!i.has(n)||i.size===0&&n<11)&&a.push(t)}),a.slice(0,3)},U=(e,t)=>{let n=F(e);if(t===`solid+`&&n.category>=3||n.category>=4)return[];if(t===`weak`){let t={};return e.forEach(e=>{let n=Vr[e.rank];t[n]=(t[n]??0)+1}),Object.values(t).some(e=>e>=2)?e.map((e,t)=>t).filter(n=>t[Vr[e[n].rank]]===1).slice(0,3):e.map((e,t)=>({index:t,value:Vr[e.rank]})).sort((e,t)=>e.value-t.value).slice(0,3).map(e=>e.index)}return H(e)},W=()=>{let e=M().ante;if(S<e){B(`betting`),b.show({heading:`筹码不足`,message:`底注需要 ${e}，当前只有 ${S}。可以换个难度或重新开局。`,label:`重新开局`,onAction:()=>ee()});return}S-=e,C=e*2,w=N(),T=[P(),P(),P(),P(),P()],E=[P(),P(),P(),P(),P()],D=[],O=U(E,M().ai),A=!0,z(),B(`discard`),R(),b.hide(),y.textContent=`点你想换掉的牌（最多 3 张），然后点「换牌」`},G=()=>{if(k!==`discard`)return;let e=T.filter((e,t)=>!D.includes(t));for(;e.length<5;)e.push(P());T=e,D=[];let t=E.filter((e,t)=>!O.includes(t));for(;t.length<5;)t.push(P());E=t,O=[],A=!1,B(`showdown`),R(),K()},K=()=>{let e=F(T),t=F(E),n=I(e,t);j+=1;let r,i;n>0?(S+=C,r=`你赢了！`,i=`${e.name} 胜过 ${t.name}，赢得 ${C} 筹码。`):n<0?(r=`AI 获胜`,i=`${t.name} 胜过 ${e.name}，底池 ${C} 筹码归 AI。`):(S+=Math.floor(C/2),r=`平局`,i=`双方都是${e.name}，退还底注。`),C=0,z(),k=`handOver`,R(),y.textContent=i;let a=S<M().ante;b.show({heading:r,message:`${i}${a?` 筹码不够底注了，将重新开局。`:``}`,label:a?`重新开局`:`再来一手`,onAction:()=>a?ee():q()})},q=()=>{b.hide(),T=[],E=[],D=[],O=[],C=0,B(`betting`),z(),R(),y.textContent=`点「下注并发牌」开始一手`},ee=()=>{x=Ur[r.value]?r.value:`easy`,S=M().chips,j=0,q()};return g.addEventListener(`click`,()=>W()),_.addEventListener(`click`,()=>G()),v.addEventListener(`click`,()=>{D=H(T).slice(),R(),y.textContent=D.length===0?`提示：这手牌可以全留。`:`提示：高亮的牌建议换掉。`}),r.addEventListener(`change`,()=>ee()),ee(),B(`betting`),()=>{}}},Kr=e({default:()=>Xr}),qr=[{question:`太阳系中体积最大的行星是哪一颗？`,options:[`木星`,`土星`,`地球`,`火星`],answer:`木星`,tip:`木星直径约为地球的 11 倍。`},{question:`水的化学式是什么？`,options:[`H₂O`,`CO₂`,`O₂`,`NaCl`],answer:`H₂O`,tip:`两个氢原子加一个氧原子。`},{question:`世界上最长的河流通常认为是哪一条？`,options:[`尼罗河`,`亚马逊河`,`长江`,`密西西比河`],answer:`尼罗河`,tip:`尼罗河全长约 6650 公里。`},{question:`人体最大的器官是？`,options:[`皮肤`,`肝脏`,`肺`,`肾脏`],answer:`皮肤`,tip:`成年人皮肤面积约 1.5-2 平方米。`},{question:`黄金的化学符号是？`,options:[`Au`,`Ag`,`Cu`,`Fe`],answer:`Au`,tip:`来自拉丁语 aurum。`},{question:`《蒙娜丽莎》的作者是谁？`,options:[`达·芬奇`,`梵高`,`毕加索`,`米开朗基罗`],answer:`达·芬奇`,tip:`现藏于法国卢浮宫。`},{question:`被称为「红色星球」的是哪颗行星？`,options:[`火星`,`金星`,`水星`,`木星`],answer:`火星`,tip:`表面富含氧化铁，所以发红。`},{question:`光在真空中的传播速度约为多少？`,options:[`30 万公里/秒`,`3 万公里/秒`,`300 万公里/秒`,`3000 公里/秒`],answer:`30 万公里/秒`,tip:`精确值为 299792458 米/秒。`},{question:`世界上面积最小的国家是？`,options:[`梵蒂冈`,`摩纳哥`,`圣马力诺`,`列支敦士登`],answer:`梵蒂冈`,tip:`面积约 0.44 平方公里。`},{question:`哪个元素在元素周期表中原子序数为 1？`,options:[`氢`,`氦`,`氧`,`碳`],answer:`氢`,tip:`氢是最轻的元素。`},{question:`《罗密欧与朱丽叶》的作者是？`,options:[`莎士比亚`,`狄更斯`,`马克·吐温`,`托尔斯泰`],answer:`莎士比亚`,tip:`英国剧作家，写于 16 世纪末。`},{question:`地球大气中含量最多的气体是？`,options:[`氮气`,`氧气`,`二氧化碳`,`氩气`],answer:`氮气`,tip:`约占体积的 78%。`},{question:`青霉素的发现者是？`,options:[`弗莱明`,`居里夫人`,`巴斯德`,`牛顿`],answer:`弗莱明`,tip:`1928 年由亚历山大·弗莱明发现。`},{question:`撒哈拉沙漠位于哪个大洲？`,options:[`非洲`,`亚洲`,`大洋洲`,`南美洲`],answer:`非洲`,tip:`是世界最大的热沙漠。`},{question:`牛油果（鳄梨）的英文是？`,options:[`Avocado`,`Tomato`,`Onion`,`Pepper`],answer:`Avocado`,tip:`西班牙语为 aguacate。`},{question:`被称为「日出之国」的是哪个国家？`,options:[`日本`,`泰国`,`韩国`,`新加坡`],answer:`日本`,tip:`源自其国名「日本」的含义。`},{question:`一年中白昼最短的节气是？`,options:[`冬至`,`夏至`,`春分`,`秋分`],answer:`冬至`,tip:`北半球冬至白昼最短、夜最长。`},{question:`计算机中 1 字节（Byte）等于多少位（bit）？`,options:[`8`,`4`,`16`,`32`],answer:`8`,tip:`1 Byte = 8 bit 是最常见的定义。`}],Jr=e=>{let t=[...e];for(let e=t.length-1;e>0;e--){let n=Math.floor(Math.random()*(e+1));[t[e],t[n]]=[t[n],t[e]]}return t},Yr=`
.g-quiz-option {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    border: 1px solid var(--color-slate-200);
    border-radius: 0.75rem;
    background: var(--color-white);
    padding: 0.7rem 0.9rem;
    font-size: 0.9rem;
    color: var(--color-slate-600);
    cursor: pointer;
    transition: border-color 0.15s ease, background-color 0.15s ease;
}
.g-quiz-option:hover {
    border-color: #a5b4fc;
    background: var(--color-indigo-50);
}
.g-quiz-option input {
    accent-color: #6366f1;
}
.g-quiz-wrong-item {
    border-left: 3px solid var(--color-rose-400);
    border-radius: 0 0.75rem 0.75rem 0;
    background: var(--color-slate-50);
    padding: 0.6rem 0.8rem;
    font-size: 0.82rem;
    line-height: 1.6;
    color: var(--color-slate-500);
}
`,Xr={id:`quiz`,name:`知识问答`,desc:`18 道中文常识题，逐题作答并查看错题解析。`,tags:[`常识`,`鼠标 / 触控`],how:[`每题四个选项（顺序会随机打乱），选好后点「提交答案」进入下一题`,`全部答完显示得分，可以「查看答案」看错题清单与解析，或点「重做」再来一轮`,`每题的解析会在错题清单里一并给出，方便记住知识点`],mount(e){c(`quiz`,Yr);let t=s(e),n=a([[`progress`,`进度`,`0 / ${qr.length}`],[`score`,`答对`,0],[`best`,`最佳正确数`,r(`quiz`)]]),l=n.button(`提交答案`,()=>x(),{primary:!0});n.button(`重做`,()=>C()),n.button(`查看答案`,()=>S()),t.append(n.element);let u=document.createElement(`div`);u.className=`h-1.5 w-full max-w-xl overflow-hidden rounded-full bg-slate-200`;let d=document.createElement(`div`);d.className=`h-full w-0 rounded-full bg-indigo-500 transition-all duration-300`,u.append(d),t.append(u);let f=document.createElement(`div`);f.className=`w-full max-w-xl space-y-3`,t.append(f);let p=o(t),m=[],h=0,g=0,_=[],v=!1,y=()=>{n.set(`progress`,`${Math.min(h,qr.length)} / ${qr.length}`),n.set(`score`,g),d.style.width=`${Math.round(h/qr.length*100)}%`},b=()=>{let e=m[h];f.replaceChildren();let t=document.createElement(`p`);t.className=`text-base font-semibold text-slate-800`,t.textContent=`${h+1}. ${e.question}`,f.append(t),Jr(e.options).forEach(e=>{let t=document.createElement(`label`);t.className=`g-quiz-option`;let n=document.createElement(`input`);n.type=`radio`,n.name=`quiz`,n.value=e;let r=document.createElement(`span`);r.textContent=e,t.append(n,r),f.append(t)}),y(),l.disabled=!1,l.classList.remove(`opacity-50`)},x=()=>{if(v)return;let e=f.querySelector(`input[name="quiz"]:checked`);if(!e){p.show({heading:`还没选答案`,message:`先选一个选项，再点「提交答案」。`,label:`知道了`,onAction:()=>{}});return}let t=m[h];if(e.value===t.answer?g+=1:_.push({...t,picked:e.value}),h+=1,h<m.length){b();return}v=!0,n.set(`best`,i(`quiz`,g)),y(),l.disabled=!0,l.classList.add(`opacity-50`),f.replaceChildren();let r=document.createElement(`p`);r.className=`text-sm text-slate-600`,r.textContent=`答完啦：${m.length} 题答对 ${g} 题，正确率 ${Math.round(g/m.length*100)}%。点「查看答案」看错题解析，或「重做」再来一轮。`,f.append(r),p.show({heading:g===m.length?`全部答对 🎉`:`本轮结束`,message:`答对 ${g} / ${m.length} 题。`,label:`查看错题`,onAction:()=>S()})},S=()=>{if(!v){p.show({heading:`先答完再对答案吧`,message:`当前进度 ${Math.min(h,m.length)} / ${m.length}。`,label:`继续答题`,onAction:()=>{}});return}f.replaceChildren();let e=document.createElement(`p`);if(e.className=`text-sm font-medium text-slate-700`,e.textContent=`得分：${g} / ${m.length}`,f.append(e),_.length===0){let e=document.createElement(`p`);e.className=`text-sm text-emerald-600`,e.textContent=`全部答对，没有错题。`,f.append(e);return}_.forEach(e=>{let t=document.createElement(`div`);t.className=`g-quiz-wrong-item`;let n=document.createElement(`p`);n.className=`font-medium text-slate-600`,n.textContent=e.question;let r=document.createElement(`p`);r.textContent=`你选了「${e.picked}」，正确答案是「${e.answer}」。${e.tip}`,t.append(n,r),f.append(t)})},C=()=>{m=Jr(qr),h=0,g=0,_=[],v=!1,p.hide(),b()};return C(),()=>{}}},Zr=e({default:()=>ai}),Qr=8,$r=0,$=1,ei=-1,ti=[[-1,-1],[-1,0],[-1,1],[0,-1],[0,1],[1,-1],[1,0],[1,1]],ni=[[100,-20,10,5,5,10,-20,100],[-20,-40,-5,-5,-5,-5,-40,-20],[10,-5,2,1,1,2,-5,10],[5,-5,1,0,0,1,-5,5],[5,-5,1,0,0,1,-5,5],[10,-5,2,1,1,2,-5,10],[-20,-40,-5,-5,-5,-5,-40,-20],[100,-20,10,5,5,10,-20,100]],ri={easy:{label:`简单（随机走子）`,ai:`random`,hint:!0,undo:1/0,delay:250},medium:{label:`中等（贪心）`,ai:`greedy`,hint:!1,undo:3,delay:400},hard:{label:`困难（极小极大）`,ai:`minimax`,hint:!1,undo:0,delay:600}},ii=`
.g-reversi-board {
    display: grid;
    width: 100%;
    max-width: 26rem;
    aspect-ratio: 1 / 1;
    grid-template-columns: repeat(8, minmax(0, 1fr));
    gap: 2px;
    border-radius: 1rem;
    background: #14532d;
    padding: 6px;
}
.g-reversi-square {
    position: relative;
    display: grid;
    place-items: center;
    border: 0;
    border-radius: 4px;
    background: #166534;
    cursor: pointer;
}
.g-reversi-square.is-legal::after {
    content: '';
    position: absolute;
    width: 26%;
    height: 26%;
    border-radius: 9999px;
    background: rgb(250 250 250 / 0.45);
}
.g-reversi-square.is-hint {
    box-shadow: inset 0 0 0 2px #facc15;
}
.g-reversi-disc {
    width: 78%;
    height: 78%;
    border-radius: 9999px;
    transition: transform 0.15s ease;
}
.g-reversi-disc.is-black {
    background: radial-gradient(circle at 35% 30%, #475569, #0f172a 70%);
}
.g-reversi-disc.is-white {
    background: radial-gradient(circle at 35% 30%, #ffffff, #cbd5e1 70%);
}
`,ai={id:`reversi`,name:`黑白棋`,desc:`八个方向夹住对方棋子即可翻面，最后子多者胜。`,tags:[`棋类`,`鼠标 / 触控`],how:[`你是黑棋，点棋盘上的小圆点落子，落子后八个方向被夹住的对方棋子都会翻成你的颜色`,`一方无子可下时自动过手，双方都无子可下就结算子数；棋子多的一方获胜`,`三档难度对应随机 / 贪心 / 极小极大三种 AI；简单难度可看提示，中等可悔棋 3 次，困难不可悔棋`],mount(e){c(`reversi`,ii);let t=s(e),n=a([[`score`,`比分（● 黑 / ○ 白）`,`2 / 2`],[`turn`,`当前`,`你（黑）`],[`undo`,`可用悔棋`,`∞`]]),r=document.createElement(`select`);r.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(ri).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,r.append(n)}),n.actions.append(r);let i=n.button(`提示`,()=>B()),l=n.button(`悔棋`,()=>V());n.button(`重新开局`,()=>H(),{primary:!0}),t.append(n.element);let u=document.createElement(`div`);u.className=`g-reversi-board`,t.append(u);let d=document.createElement(`p`);d.className=`text-sm text-slate-500`,d.textContent=`你是黑棋，点小圆点落子`,t.append(d);let f=o(t),p=[],m=[],h=`easy`,g=$,_=[],v=[],y=1/0,b=!1,x=!1,S=null;for(let e=0;e<Qr;e++){let t=[];for(let n=0;n<Qr;n++){let r=document.createElement(`button`);r.type=`button`,r.className=`g-reversi-square`,r.addEventListener(`click`,()=>z(e,n)),u.append(r),t.push(r)}p.push(t)}let C=()=>ri[h],w=(e,t)=>e>=0&&e<Qr&&t>=0&&t<Qr,T=e=>e.map(e=>e.slice()),E=()=>{let e=Array.from({length:Qr},()=>Array(Qr).fill($r));return e[3][3]=ei,e[3][4]=$,e[4][3]=$,e[4][4]=ei,e},D=(e,t,n,r)=>{if(e[t][n]!==$r)return[];let i=[];return ti.forEach(([a,o])=>{let s=[],c=t+a,l=n+o;for(;w(c,l)&&e[c][l]===-r;)s.push([c,l]),c+=a,l+=o;s.length>0&&w(c,l)&&e[c][l]===r&&i.push(...s)}),i},O=(e,t)=>{let n=[];for(let r=0;r<Qr;r++)for(let i=0;i<Qr;i++){let a=D(e,r,i,t);a.length>0&&n.push({row:r,column:i,flips:a})}return n},k=(e,t,n)=>{let r=T(e);return r[t.row][t.column]=n,t.flips.forEach(([e,t])=>{r[e][t]=n}),r},A=(e,t)=>e.flat().filter(e=>e===t).length,j=e=>{let t=0;for(let n=0;n<Qr;n++)for(let r=0;r<Qr;r++)e[n][r]===$?t+=ni[n][r]:e[n][r]===ei&&(t-=ni[n][r]);return t+=(O(e,$).length-O(e,ei).length)*3,t},M=(e,t,n,r,i)=>{let a=n?$:ei,o=O(e,a);if(t===0)return j(e);if(o.length===0){if(O(e,-a).length===0){let t=A(e,$),n=A(e,ei);return t>n?1e5:n>t?-1e5:0}return M(e,t-1,!n,r,i)}if(n){let n=-1/0;return o.forEach(o=>{n=Math.max(n,M(k(e,o,a),t-1,!1,r,i)),r=Math.max(r,n)}),n}let s=1/0;return o.forEach(n=>{s=Math.min(s,M(k(e,n,a),t-1,!0,r,i)),i=Math.min(i,s)}),s},N=()=>{let e=O(m,ei);if(e.length===0)return null;if(C().ai===`random`){let t=e.filter(e=>e.row===0||e.row===7||e.column===0||e.column===7),n=Math.random()<.3&&t.length>0?t:e;return n[Math.floor(Math.random()*n.length)]}if(C().ai===`greedy`){let t=e.filter(e=>(e.row===0||e.row===7)&&(e.column===0||e.column===7));return t.length>0?t[0]:[...e].sort((e,t)=>t.flips.length-e.flips.length)[0]}let t=1/0,n=[];return e.forEach(e=>{let r=M(k(m,e,ei),2,!0,-1/0,1/0);r<t?(t=r,n=[e]):r===t&&n.push(e)}),n[Math.floor(Math.random()*n.length)]},P=()=>{let e=new Set(_.map(e=>`${e.row},${e.column}`));for(let t=0;t<Qr;t++)for(let n=0;n<Qr;n++){let r=p[t][n];if(r.className=`g-reversi-square`,r.replaceChildren(),!b&&!x&&g===$&&e.has(`${t},${n}`)&&r.classList.add(`is-legal`),S&&S.row===t&&S.column===n&&r.classList.add(`is-hint`),m[t][n]!==$r){let e=document.createElement(`span`);e.className=`g-reversi-disc ${m[t][n]===$?`is-black`:`is-white`}`,r.append(e)}}n.set(`score`,`${A(m,$)} / ${A(m,ei)}`),n.set(`turn`,b?`本局结束`:g===$?`你（黑）`:x?`AI 思考中…`:`AI（白）`),n.set(`undo`,C().undo===1/0?`∞`:String(Math.max(0,y))),l.disabled=C().undo===0||v.length===0||y<=0||x||b,l.classList.toggle(`opacity-50`,l.disabled),i.classList.toggle(`hidden`,!C().hint),i.disabled=b||x||g!==$},F=()=>{b=!0,_=[],S=null;let e=A(m,$),t=A(m,ei),n=e>t?`你赢了 🎉`:t>e?`AI 获胜`:`平局`;d.textContent=`${n}　黑 ${e} ： 白 ${t}`,f.show({heading:n,message:`黑 ${e} 子，白 ${t} 子。`,label:`再来一局`,onAction:()=>H()}),P()},I=()=>{S=null;let e=g,t=-e;if(O(m,t).length>0){g=t,g===ei?R():L();return}if(O(m,e).length===0){F();return}d.textContent=t===ei?`AI 无子可下，过手给你`:`你无子可下，过手给 AI`,e===ei?R():L()},L=()=>{if(g=$,x=!1,_=O(m,$),_.length===0){if(O(m,ei).length===0){F();return}d.textContent=`你无子可下，过手给 AI`,R();return}d.textContent=`轮到你了，点小圆点落子`,P()},R=()=>{g=ei,x=!0,_=[],S=null,d.textContent=`AI 思考中…`,P(),window.setTimeout(()=>{if(b)return;let e=N();if(!e){I();return}m=k(m,e,ei),x=!1,I()},C().delay)},z=(e,t)=>{if(b||x||g!==$)return;let n=_.find(n=>n.row===e&&n.column===t);n&&(v.push(T(m)),m=k(m,n,$),I())},B=()=>{!C().hint||b||x||g!==$||_.length===0||(S=_.filter(e=>(e.row===0||e.row===7)&&(e.column===0||e.column===7))[0]??[..._].sort((e,t)=>t.flips.length-e.flips.length)[0],d.textContent=`黄色方框是推荐落点（优先占角、其次多吃子）`,P())},V=()=>{C().undo===0||y<=0||v.length===0||x||b||(m=v.pop(),y=C().undo===1/0?1/0:y-1,S=null,b=!1,g=$,f.hide(),L())},H=()=>{h=ri[r.value]?r.value:`easy`,m=E(),g=$,_=[],v=[],b=!1,x=!1,S=null,y=C().undo,f.hide(),L()};return r.addEventListener(`change`,()=>H()),H(),()=>{}}},oi=e({default:()=>li}),si=[{id:`rock`,label:`石头`,emoji:`✊`,beats:`scissor`},{id:`paper`,label:`布`,emoji:`✋`,beats:`rock`},{id:`scissor`,label:`剪刀`,emoji:`✌️`,beats:`paper`}],ci=`
.g-rps-choice {
    display: grid;
    place-items: center;
    gap: 0.25rem;
    aspect-ratio: 1 / 1;
    border-radius: 1rem;
    background: var(--color-slate-100);
    font-size: clamp(2rem, 9vw, 2.75rem);
    cursor: pointer;
    transition: background-color 0.15s ease, transform 0.1s ease;
}
.g-rps-choice:hover {
    background: var(--color-slate-200);
}
.g-rps-choice:active {
    transform: scale(0.95);
}
.g-rps-choice.is-picked {
    background: var(--color-indigo-50);
    box-shadow: inset 0 0 0 2px #6366f1;
}
.g-rps-choice small {
    font-size: 0.7rem;
    color: var(--color-slate-500);
}
.g-rps-hand {
    display: grid;
    place-items: center;
    gap: 0.25rem;
    border-radius: 1rem;
    background: var(--color-slate-50);
    padding: 0.75rem;
}
.g-rps-hand span {
    font-size: clamp(2rem, 10vw, 3rem);
    line-height: 1;
}
.g-rps-hand small {
    font-size: 0.7rem;
    color: var(--color-slate-400);
}
`,li={id:`rock-paper-scissors`,name:`石头剪刀布`,desc:`和电脑猜拳，石头赢剪刀、剪刀赢布、布赢石头。`,tags:[`手速`,`鼠标 / 触控`],how:[`点石头 ✊、布 ✋ 或剪刀 ✌️ 出招，电脑同时随机出手`,`三种胜负关系判定与原文一致：石头 > 剪刀 > 布 > 石头，同拳算平局`,`双方比分一直累计，可点「重置比分」重新开始`],mount(e){c(`rock-paper-scissors`,ci);let t=s(e),n=a([[`user`,`你的得分`,0],[`computer`,`电脑得分`,0],[`rounds`,`回合数`,0]]);n.button(`重置比分`,()=>v(),{primary:!0}),t.append(n.element);let r=document.createElement(`div`);r.className=`grid w-full max-w-md grid-cols-2 gap-3`,t.append(r);let i=e=>{let t=document.createElement(`div`);t.className=`g-rps-hand`;let n=document.createElement(`span`);n.textContent=`❔`;let r=document.createElement(`small`);return r.textContent=e,t.append(n,r),{box:t,emoji:n}},o=i(`你出`),l=i(`电脑出`);r.append(o.box,l.box);let u=document.createElement(`p`);u.className=`text-sm font-medium text-slate-600`,u.textContent=`选一个手势开始吧`,t.append(u);let d=document.createElement(`div`);d.className=`grid w-full max-w-md grid-cols-3 gap-3`,t.append(d);let f=0,p=0,m=0,h=si.map(e=>{let t=document.createElement(`button`);t.type=`button`,t.className=`g-rps-choice`,t.dataset.choice=e.id;let n=document.createElement(`span`);n.textContent=e.emoji;let r=document.createElement(`small`);return r.textContent=e.label,t.append(n,r),t.addEventListener(`click`,()=>_(e)),d.append(t),t}),g=()=>si[Math.floor(Math.random()*si.length)],_=e=>{let t=g();h.forEach(t=>{t.classList.toggle(`is-picked`,t.dataset.choice===e.id)}),o.emoji.textContent=e.emoji,l.emoji.textContent=t.emoji,m+=1,e.id===t.id?u.textContent=`都是${e.label}，平局`:e.beats===t.id?(f+=1,u.textContent=`你赢了：${e.label} 胜过 ${t.label}`):(p+=1,u.textContent=`你输了：${t.label} 胜过 ${e.label}`),n.set(`user`,f),n.set(`computer`,p),n.set(`rounds`,m)},v=()=>{f=0,p=0,m=0,o.emoji.textContent=`❔`,l.emoji.textContent=`❔`,u.textContent=`比分已重置，选一个手势继续`,h.forEach(e=>e.classList.remove(`is-picked`)),n.set(`user`,0),n.set(`computer`,0),n.set(`rounds`,0)};return()=>{}}},ui=e({default:()=>hi}),di=0,fi=20,pi=`
.g-shape-clicker-field {
    position: relative;
    width: 100%;
    height: 18rem;
    overflow: hidden;
    border-radius: 1rem;
    background: var(--color-slate-100);
}
.g-shape-clicker-shape {
    position: absolute;
    display: none;
    border: 0;
    padding: 0;
    cursor: pointer;
    box-shadow: 0 4px 10px rgb(15 23 42 / 0.18);
}
.g-shape-clicker-shape.is-visible {
    display: block;
}
`,mi=e=>Math.floor(Math.random()*e),hi={id:`shape-clicker`,name:`图形点击`,desc:`图形会随机出现、大小与颜色都不固定，尽快点中它。`,tags:[`反应`,`鼠标 / 触控`],how:[`点「开始」后，图形会在 0-3 秒内的随机时刻出现在随机位置`,`图形的大小（20-70px）与圆角、颜色都是随机的，点中它即完成一轮`,`状态条会显示回合数、本轮用时与最快用时，追求越来越快的手速吧`],mount(e){c(`shape-clicker`,pi);let t=s(e),n=a([[`round`,`回合数`,0],[`last`,`最近用时`,`—`],[`best`,`最快用时`,`—`],[`avg`,`平均用时`,`—`]]),r=n.button(`开始`,()=>v(),{primary:!0});n.button(`重置统计`,()=>y()),t.append(n.element);let i=document.createElement(`div`);i.className=`g-shape-clicker-field w-full max-w-md`,t.append(i);let o=document.createElement(`button`);o.type=`button`,o.className=`g-shape-clicker-shape`,i.append(o);let l=document.createElement(`p`);l.className=`text-sm text-slate-500`,l.textContent=`点「开始」，图形出现后尽快点中它`,t.append(l);let u=!1,d=0,f=null,p=0,m=0,h=0,g=()=>{let e=i.clientWidth||320,t=i.clientHeight||288,n=[mi(50)+fi,mi(50)+fi];o.style.width=`${n[0]}px`,o.style.height=`${n[1]}px`,o.style.left=`${mi(Math.max(1,e-n[0]))}px`,o.style.top=`${mi(Math.max(1,t-n[1]))}px`,o.style.borderRadius=`${mi(50)}%`,o.style.backgroundColor=`#${Math.random().toString(16).slice(-6).padStart(6,`0`)}`,o.classList.add(`is-visible`),d=performance.now()},_=()=>{f=window.setTimeout(()=>{f=null,u&&g()},mi(3e3)+di)};o.addEventListener(`click`,()=>{if(!u)return;let e=(performance.now()-d)/1e3;o.classList.remove(`is-visible`),p+=1,h+=e,m=m===0||e<m?e:m,n.set(`round`,p),n.set(`last`,`${e.toFixed(3)} 秒`),n.set(`best`,`${m.toFixed(3)} 秒`),n.set(`avg`,`${(h/p).toFixed(3)} 秒`),l.textContent=`第 ${p} 轮：${e.toFixed(3)} 秒${m===e&&p>1?`，新纪录！`:``}`,_()});let v=()=>{u=!0,r.textContent=`进行中…`,r.disabled=!0,r.classList.add(`opacity-50`),l.textContent=`图形随时可能出现，注意屏幕`,_()},y=()=>{p=0,m=0,h=0,n.set(`round`,0),n.set(`last`,`—`),n.set(`best`,`—`),n.set(`avg`,`—`),l.textContent=u?`统计已重置，继续点图形`:`点「开始」，图形出现后尽快点中它`};return()=>{u=!1,window.clearTimeout(f)}}},gi=e({default:()=>xi}),_i=[{id:`green`,label:`绿`,color:`#22c55e`},{id:`red`,label:`红`,color:`#ef4444`},{id:`yellow`,label:`黄`,color:`#eab308`},{id:`blue`,label:`蓝`,color:`#3b82f6`}],vi=600,yi=300,bi=`
.g-simon-says-board {
    display: grid;
    width: 100%;
    max-width: 20rem;
    grid-template-columns: repeat(2, 1fr);
    gap: 0.6rem;
}
.g-simon-says-pad {
    aspect-ratio: 1 / 1;
    border: 0;
    border-radius: 1rem;
    opacity: 0.72;
    cursor: pointer;
    transition: opacity 0.12s ease, transform 0.12s ease, box-shadow 0.12s ease;
}
.g-simon-says-pad.is-active {
    opacity: 1;
    transform: scale(1.03);
    box-shadow: 0 0 0 5px rgb(99 102 241 / 0.35);
}
.g-simon-says-pad:disabled {
    cursor: default;
}
.g-simon-says-sequence {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 0.35rem;
    min-height: 1.75rem;
    font-size: 0.8rem;
    font-weight: 600;
}
`,xi={id:`simon-says`,name:`西蒙记忆`,desc:`记住并复现四色按钮的点亮顺序，每关多一个颜色。`,tags:[`记忆`,`鼠标 / 触控`],how:[`点「开始」后，四个颜色按钮会按随机顺序逐个亮起（间隔 0.6 秒）`,`按亮起的顺序依次点击对应按钮，全部正确就进入下一关（序列再加一个颜色）`,`点错即结束，会提示你错在哪一步，最高关卡会被记录下来`],mount(e){c(`simon-says`,bi);let t=s(e),n=a([[`level`,`当前关卡`,0],[`best`,`最高关卡`,r(`simon-says`)],[`clicks`,`本轮点击`,0]]),l=n.button(`开始`,()=>j(),{primary:!0});t.append(n.element);let u=document.createElement(`div`);u.className=`g-simon-says-board`,t.append(u);let d=document.createElement(`div`);d.className=`g-simon-says-sequence`,t.append(d);let f=document.createElement(`p`);f.className=`text-sm text-slate-500`,f.textContent=`点「开始」后注意观察颜色顺序`,t.append(f);let p=o(t),m=_i.map(e=>{let t=document.createElement(`button`);return t.type=`button`,t.className=`g-simon-says-pad`,t.style.backgroundColor=e.color,t.title=e.label,t.disabled=!0,t.addEventListener(`click`,()=>k(e.id)),u.append(t),t}),h=[],g=[],_=0,v=0,y=!1,b=!0,x=[],S=()=>{x.forEach(e=>window.clearTimeout(e)),x=[]},C=e=>{let t=_i.findIndex(t=>t.id===e),n=m[t];n&&(n.classList.add(`is-active`),x.push(window.setTimeout(()=>n.classList.remove(`is-active`),yi)))},w=()=>{d.replaceChildren(...g.map(e=>{let t=_i.find(t=>t.id===e),n=document.createElement(`span`);return n.style.color=t.color,n.textContent=t.label,n}))},T=()=>{n.set(`level`,_),n.set(`clicks`,v),n.set(`best`,r(`simon-says`))},E=e=>{b=e,m.forEach(t=>{t.disabled=e})},D=()=>{E(!0),f.textContent=`注意看颜色顺序…`;let e=0,t=()=>{if(C(h[e]),e+=1,e<h.length){x.push(window.setTimeout(t,vi));return}x.push(window.setTimeout(()=>{E(!1),f.textContent=`轮到你了：按顺序点出 ${h.length} 个颜色`},vi))};x.push(window.setTimeout(t,vi))},O=()=>{g=[],v=0,_+=1,h.push(_i[Math.floor(Math.random()*_i.length)].id),w(),T(),D()},k=e=>{if(b||!y)return;g.push(e),v+=1,C(e),w(),T();let t=g.length-1;if(g[t]!==h[t]){A(h[t]);return}g.length===h.length&&(E(!0),f.textContent=`第 ${_} 关通过！准备下一关…`,x.push(window.setTimeout(O,900)))},A=e=>{y=!1,E(!0),S();let t=_i.find(t=>t.id===e)?.label??``,n=Math.max(0,_-1),r=i(`simon-says`,n);f.textContent=`点错了，正确的是「${t}」`,T(),p.show({heading:`记错啦`,message:`你通过了 ${n} 关（最高 ${r} 关），错在第 ${g.length} 步，正确颜色是「${t}」。`,label:`再来一次`,onAction:()=>j()})},j=()=>{S(),p.hide(),h=[],g=[],_=0,v=0,y=!0,d.replaceChildren(),l.textContent=`进行中…`,l.disabled=!0,l.classList.add(`opacity-50`),O()};return()=>{y=!1,S()}}},Si=e({default:()=>Ti}),Ci={3:{label:`简单 3×3`,shuffle:300},4:{label:`中等 4×4`,shuffle:800},5:{label:`困难 5×5`,shuffle:1500}},wi=`
.g-sliding-puzzle-board {
    display: grid;
    gap: 0.35rem;
    width: 100%;
    max-width: 24rem;
}
.g-sliding-puzzle-tile {
    display: grid;
    place-items: center;
    aspect-ratio: 1 / 1;
    border: 0;
    border-radius: 0.7rem;
    background: linear-gradient(145deg, #6366f1, #8b5cf6);
    font-size: clamp(0.95rem, 4vw, 1.4rem);
    font-weight: 700;
    color: #fff;
    cursor: pointer;
    box-shadow: 0 3px 8px rgb(79 70 229 / 0.25);
    transition: transform 0.1s ease;
}
.g-sliding-puzzle-tile:active {
    transform: scale(0.95);
}
.g-sliding-puzzle-tile.is-empty {
    background: var(--color-slate-100);
    box-shadow: none;
    cursor: default;
}
.g-sliding-puzzle-tile.is-right {
    background: linear-gradient(145deg, #10b981, #059669);
}
`,Ti={id:`sliding-puzzle`,name:`数字华容道`,desc:`滑动方块把数字按顺序排好，右下角留空。`,tags:[`解谜`,`鼠标 / 触控`],how:[`点与空格相邻的方块即可把它滑进空格，只有相邻的方块能移动`,`把数字按 1、2、3…的顺序排好（右下角为空格）即获胜`,`三档难度 3×3 / 4×4 / 5×5，打乱方式是对已复原的局面做随机合法移动，所以一定可解`],mount(e){c(`sliding-puzzle`,wi);let t=s(e),n=a([[`moves`,`步数`,0],[`best`,`最少步数`,r(`sliding-puzzle:4`)||`—`]]),l=document.createElement(`select`);l.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(Ci).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,l.append(n)}),l.value=`4`,n.actions.append(l),n.button(`重新打乱`,()=>w(),{primary:!0}),t.append(n.element);let u=document.createElement(`div`);u.className=`g-sliding-puzzle-board`,t.append(u);let d=document.createElement(`p`);d.className=`text-sm text-slate-500`,d.textContent=`点空格旁边的方块开始滑动`,t.append(d);let f=o(t),p=4,m=[],h=0,g=0,_=!1,v=e=>{let t=Math.floor(e/p),n=e%p,r=[];return t>0&&r.push(e-p),t<p-1&&r.push(e+p),n>0&&r.push(e-1),n<p-1&&r.push(e+1),r},y=()=>{let e=p*p,t=[];for(let n=1;n<e;n++)t.push(n);t.push(0);let n=e-1,r=Ci[p].shuffle;for(let e=0;e<r;e++){let e=b(p,n),r=e[Math.floor(Math.random()*e.length)];[t[n],t[r]]=[t[r],t[n]],n=r}return{grid:t,emptyIndex:n}},b=(e,t)=>{let n=Math.floor(t/e),r=t%e,i=[];return n>0&&i.push(t-e),n<e-1&&i.push(t+e),r>0&&i.push(t-1),r<e-1&&i.push(t+1),i},x=()=>{for(let e=0;e<m.length-1;e++)if(m[e]!==e+1)return!1;return m[m.length-1]===0},S=()=>{n.set(`moves`,g),u.replaceChildren(),m.forEach((e,t)=>{let n=document.createElement(`button`);n.type=`button`,n.className=`g-sliding-puzzle-tile${e===0?` is-empty`:``}${e===t+1?` is-right`:``}`,n.textContent=e===0?``:String(e),n.disabled=e===0,e!==0&&n.addEventListener(`click`,()=>C(t)),u.append(n)})},C=e=>{if(!_&&v(h).includes(e)&&([m[h],m[e]]=[m[e],m[h]],h=e,g+=1,g%8==0||x()?S():(n.set(`moves`,g),[...u.children].forEach((e,t)=>{let n=m[t];e.className=`g-sliding-puzzle-tile${n===0?` is-empty`:``}${n===t+1?` is-right`:``}`,e.textContent=n===0?``:String(n)})),x())){_=!0;let e=`sliding-puzzle:${p}`,t=r(e),a=t===0||g<t;i(e,g),n.set(`best`,a?g:t),d.textContent=`复原完成，用了 ${g} 步`,f.show({heading:`复原完成 🎉`,message:a?`用了 ${g} 步，刷新了最少步数记录！`:`用了 ${g} 步，最少步数记录是 ${t} 步。`,label:`再来一局`,onAction:()=>w()})}},w=()=>{p=Number(l.value)||4;let e=y();m=e.grid,h=e.emptyIndex,g=0,_=!1,u.style.gridTemplateColumns=`repeat(${p}, minmax(0, 1fr))`,n.set(`best`,r(`sliding-puzzle:${p}`)||`—`),d.textContent=`${Ci[p].label}：把数字按顺序排好，右下角留空`,f.hide(),S()};return l.addEventListener(`change`,()=>w()),w(),()=>{}}},Ei=e({default:()=>Ai}),Di=30,Oi=100,ki=`snake`,Ai={id:`snake`,name:`贪吃蛇`,desc:`控制小蛇吃掉食物，撞墙或咬到自己就结束。`,tags:[`经典`,`键盘 / 触控`],how:[`↑ ↓ ← → 或 W A S D 控制方向，手机可用屏幕方向键或滑动棋盘`,`吃到食物长度加一、得分加一，速度固定为每 100 毫秒一步`,`撞到边界或咬到自己即结束；空格键可暂停 / 继续`],mount(e){let t=s(e),n=a([[`score`,`得分`],[`best`,`最高`,r(ki)]]),c=n.button(`暂停`,()=>A());n.button(`重新开始`,()=>j(),{primary:!0}),t.append(n.element);let l=document.createElement(`div`);l.className=`game-snake-board w-full max-w-md`,t.append(l);let d=o(t),f=document.createElement(`div`);f.className=`grid grid-cols-3 gap-1.5`;let p=(e,t,n)=>{let r=document.createElement(`button`);r.type=`button`,r.className=`tool-chip h-10 w-12 justify-center`,r.style.gridArea=n,r.textContent=e,r.addEventListener(`click`,()=>k(t)),f.append(r)};p(`↑`,`ArrowUp`,`1 / 2`),p(`←`,`ArrowLeft`,`2 / 1`),p(`↓`,`ArrowDown`,`2 / 2`),p(`→`,`ArrowRight`,`2 / 3`),t.append(f);let m=0,h=0,g=5,_=5,v=0,y=0,b=[],x=0,S=!1,C=!1,w=null,T=()=>{m=Math.floor(Math.random()*Di)+1,h=Math.floor(Math.random()*Di)+1},E=()=>{let e=document.createDocumentFragment(),t=document.createElement(`div`);t.className=`game-snake-food`,t.style.gridArea=`${h} / ${m}`,e.append(t),b.forEach(([t,n],r)=>{let i=document.createElement(`div`);i.className=r===0?`game-snake-body game-snake-head`:`game-snake-body`,i.style.gridArea=`${n} / ${t}`,e.append(i)}),l.replaceChildren(e)},D=()=>{if(!(S||C)){g===m&&_===h&&(T(),b.push([m,h]),x+=1,i(ki,x),n.set(`score`,x),n.set(`best`,r(ki))),g+=v,_+=y;for(let e=b.length-1;e>0;e--)b[e]=b[e-1];if(b.length>0&&(b[0]=[g,_]),g<=0||g>Di||_<=0||_>Di){O();return}if(b.some(([e,t],n)=>n!==0&&e===g&&t===_)){O();return}E()}},O=()=>{S=!0,window.clearInterval(w),w=null,i(ki,x),E(),d.show({heading:`游戏结束`,message:`本局得分 ${x}，最高分 ${r(ki)}。`,label:`再来一局`,onAction:()=>j()})},k=e=>{S||(e===`ArrowUp`&&y!==1?(v=0,y=-1):e===`ArrowDown`&&y!==-1?(v=0,y=1):e===`ArrowLeft`&&v!==1?(v=-1,y=0):e===`ArrowRight`&&v!==-1&&(v=1,y=0))},A=()=>{S||(C=!C,c.textContent=C?`继续`:`暂停`)},j=()=>{window.clearInterval(w),S=!1,C=!1,c.textContent=`暂停`,x=0,b=[],g=5,_=5,v=0,y=0,T(),b[0]=[g,_],n.set(`score`,x),n.set(`best`,r(ki)),d.hide(),E(),w=window.setInterval(D,Oi)},M={ArrowUp:`ArrowUp`,ArrowDown:`ArrowDown`,ArrowLeft:`ArrowLeft`,ArrowRight:`ArrowRight`,w:`ArrowUp`,s:`ArrowDown`,a:`ArrowLeft`,d:`ArrowRight`,W:`ArrowUp`,S:`ArrowDown`,A:`ArrowLeft`,D:`ArrowRight`},N=e=>{if(e.key===` `||e.code===`Space`){e.preventDefault(),A();return}let t=M[e.key];t&&(e.preventDefault(),k(t))};window.addEventListener(`keydown`,N);let P=u(l,e=>k({left:`ArrowLeft`,right:`ArrowRight`,up:`ArrowUp`,down:`ArrowDown`}[e]));return j(),()=>{window.removeEventListener(`keydown`,N),window.clearInterval(w),P()}}},ji=e({default:()=>Ri}),Mi=[`♠`,`♥`,`♦`,`♣`],Ni=[1,2],Pi=[1,2,3,4,5,6,7,8,9,10,11,12,13],Fi={1:`A`,11:`J`,12:`Q`,13:`K`},Ii={easy:{label:`简单（抽 1 张 · 无限悔棋 · 有提示）`,drawCount:1,undos:1/0,hints:!0},medium:{label:`中等（抽 1 张 · 5 次悔棋）`,drawCount:1,undos:5,hints:!0},hard:{label:`困难（抽 3 张 · 不可悔棋）`,drawCount:3,undos:0,hints:!1}},Li=`
.g-solitaire-card {
    position: relative;
    width: 100%;
    border-radius: 0.4rem;
    border: 1px solid var(--color-slate-300);
    background: var(--color-white);
    font-weight: 700;
    box-shadow: 0 2px 5px rgb(15 23 42 / 0.16);
}
.g-solitaire-card.is-red {
    color: #dc2626;
}
.g-solitaire-card.is-black {
    color: #0f172a;
}
.g-solitaire-card.is-back {
    background: repeating-linear-gradient(45deg, #4f46e5, #4f46e5 4px, #6366f1 4px, #6366f1 8px);
    border-color: #4338ca;
}
.g-solitaire-card.is-selected {
    outline: 3px solid #22c55e;
    transform: translateY(-4px);
}
.g-solitaire-card.is-hint {
    outline: 3px solid #facc15;
}
.g-solitaire-card .corner {
    position: absolute;
    left: 0.25rem;
    top: 0.15rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    font-size: 0.7rem;
    line-height: 1.05;
}
.g-solitaire-card .corner.is-bottom {
    left: auto;
    top: auto;
    right: 0.25rem;
    bottom: 0.15rem;
    transform: rotate(180deg);
}
.g-solitaire-slot {
    display: grid;
    place-items: center;
    width: 100%;
    aspect-ratio: 5 / 7;
    border-radius: 0.5rem;
    border: 1px dashed var(--color-slate-300);
    background: rgb(255 255 255 / 0.35);
    font-size: 1.1rem;
    color: var(--color-slate-400);
}
.g-solitaire-column {
    position: relative;
    min-height: 12rem;
}
`,Ri={id:`solitaire`,name:`纸牌接龙`,desc:`经典克朗代克接龙：把四花色从 A 到 K 全部收上基牌堆。`,tags:[`牌类`,`鼠标 / 触控`],how:[`点左上角的牌堆抽牌（困难模式每次抽 3 张），抽完后点空位会把废牌堆翻转回收`,`点一张明牌选中它，再点目标牌堆即可移动：牌堆要求红黑交替且点数递减，空列只能放 K`,`四堆基牌从 A 开始同花逐级叠到 K；52 张全部收上去即通关。三档难度对应抽牌数与悔棋次数`],mount(e){c(`solitaire`,Li);let t=s(e),n=a([[`moves`,`步数`,0],[`foundation`,`已收牌`,`0 / 52`],[`undo`,`可用悔棋`,`∞`],[`level`,`难度`,Ii.easy.label]]),r=document.createElement(`select`);r.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(Ii).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,r.append(n)}),n.actions.append(r);let i=n.button(`提示`,()=>L()),l=n.button(`悔棋`,()=>F());n.button(`重新发牌`,()=>C(),{primary:!0}),t.append(n.element);let u=document.createElement(`div`);u.className=`grid w-full max-w-3xl grid-cols-6 gap-3`,t.append(u);let d=document.createElement(`button`);d.type=`button`,d.className=`g-solitaire-slot`,d.textContent=`↻`,d.addEventListener(`click`,()=>P());let f=document.createElement(`div`);f.className=`g-solitaire-slot`,u.append(d,f);let p=[];for(let e=0;e<4;e++){let t=document.createElement(`button`);t.type=`button`,t.className=`g-solitaire-slot`,t.textContent=Mi[e],t.addEventListener(`click`,()=>N(e)),u.append(t),p.push(t)}let m=document.createElement(`div`);m.className=`grid w-full max-w-3xl grid-cols-7 gap-3`,t.append(m);let h=document.createElement(`p`);h.className=`text-sm text-slate-500`,h.textContent=`点牌堆抽牌，点明牌选中后再点目标牌堆移动`,t.append(h);let g=o(t),_=[],v=null;for(let e=0;e<7;e++){let t=document.createElement(`div`);t.className=`g-solitaire-column`,t.addEventListener(`click`,t=>{t.target.closest(`.g-solitaire-card`)||M({type:`tableau`,column:e})}),m.append(t),_.push(t)}let y=e=>Ni.includes(e),b=e=>Fi[e]??String(e),x=e=>{let t=e.slice();for(let e=t.length-1;e>0;e--){let n=Math.floor(Math.random()*(e+1));[t[e],t[n]]=[t[n],t[e]]}return t},S=()=>{let e=[];for(let t=0;t<4;t++)Pi.forEach(n=>e.push({suit:t,rank:n,faceUp:!1}));return x(e)},C=()=>{let e=Ii[r.value]??Ii.easy;v={level:r.value,tableau:Array.from({length:7},()=>[]),foundations:Array.from({length:4},()=>[]),stock:[],waste:[],drawCount:e.drawCount,undosLeft:e.undos,undoStack:[],selected:null,selectedFrom:null,moves:0,startedAt:Date.now()};let t=S(),n=0;for(let e=0;e<7;e++)for(let r=0;r<=e;r++){let i=t[n++];i.faceUp=r===e,v.tableau[e].push(i)}for(;n<52;)v.stock.push(t[n++]);g.hide(),h.textContent=e.hints?`点牌堆抽牌，卡住了可以用「提示」`:`点牌堆抽牌，点明牌选中后再点目标牌堆移动`,T()},w=(e,t,{draggableCard:n=!1}={})=>{let r=document.createElement(`div`);if(r.className=`g-solitaire-card`,!e.faceUp)r.classList.add(`is-back`),r.style.height=`1rem`;else{r.classList.add(y(e.suit)?`is-red`:`is-black`),r.style.height=`1rem`,r.style.paddingBottom=`130%`;let i=document.createElement(`span`);i.className=`corner`,i.innerHTML=`<span>${b(e.rank)}</span><span>${Mi[e.suit]}</span>`;let a=document.createElement(`span`);a.className=`corner is-bottom`,a.innerHTML=`<span>${b(e.rank)}</span><span>${Mi[e.suit]}</span>`,r.append(i,a),v.selected===e&&r.classList.add(`is-selected`),n&&(r.style.cursor=`pointer`),r.addEventListener(`click`,n=>{n.stopPropagation(),j(e,t)})}return r},T=()=>{let e=Ii[v.level];if(d.replaceChildren(),d.textContent=v.stock.length>0?``:`↻`,v.stock.length>0){let e=document.createElement(`div`);e.className=`g-solitaire-card is-back`,e.style.height=`1rem`,e.style.paddingBottom=`130%`,d.append(e)}if(f.replaceChildren(),v.waste.length>0){let e=v.waste[v.waste.length-1];f.append(w(e,{type:`waste`},{draggableCard:!0}))}p.forEach((e,t)=>{if(e.replaceChildren(),v.foundations[t].length>0){let n=v.foundations[t];e.append(w(n[n.length-1],{type:`foundation`,index:t}))}else e.textContent=Mi[t]}),_.forEach((e,t)=>{e.replaceChildren(...v.tableau[t].map((e,n)=>w(e,{type:`tableau`,column:t,index:n},{draggableCard:e.faceUp}))),e.style.display=`flex`,e.style.flexDirection=`column`,e.style.gap=`0.15rem`});let t=v.foundations.reduce((e,t)=>e+t.length,0);if(n.set(`moves`,v.moves),n.set(`foundation`,`${t} / 52`),n.set(`undo`,e.undos===1/0?`∞`:String(v.undosLeft)),n.set(`level`,e.label),l.disabled=e.undos===0||v.undoStack.length===0||v.undosLeft<=0,l.classList.toggle(`opacity-50`,l.disabled),i.classList.toggle(`hidden`,!e.hints),t===52){let e=Math.round((Date.now()-v.startedAt)/1e3);g.show({heading:`接龙完成 🎉`,message:`用时 ${Math.floor(e/60)} 分 ${e%60} 秒，共 ${v.moves} 步。`,label:`再来一局`,onAction:()=>C()})}},E=e=>{v.undoStack.push(e),v.undosLeft!==1/0&&(v.undosLeft=Math.max(0,v.undosLeft-1))},D=(e,t)=>{let n=v.foundations[t];if(n.length===0)return e.rank===1;let r=n[n.length-1];return r.suit===e.suit&&r.rank===e.rank-1},O=(e,t)=>{let n=v.tableau[t];if(n.length===0)return e.rank===13;let r=n[n.length-1];return r.faceUp&&y(e.suit)!==y(r.suit)&&r.rank===e.rank+1},k=(e,t)=>{if(!e||e.type!==`tableau`)return[t];let n=v.tableau[e.column],r=n.indexOf(t);return r<0?[]:n.slice(r)},A=(e,t,n)=>{let r=k(e,t);if(r.length===0)return!1;if(n.type===`foundation`){if(r.length>1||!D(t,n.index))return!1;v.foundations[n.index].push(t),e.type===`tableau`?v.tableau[e.column].pop():e.type===`waste`?v.waste.pop():e.type===`foundation`&&v.foundations[e.index].pop()}else{if(!O(t,n.column)||e.type===`tableau`&&e.column===n.column)return!1;v.tableau[n.column].push(...r),e.type===`tableau`?v.tableau[e.column].splice(v.tableau[e.column].length-r.length,r.length):e.type===`waste`?v.waste.pop():e.type===`foundation`&&v.foundations[e.index].pop()}if(e.type===`tableau`){let t=v.tableau[e.column];t.length>0&&!t[t.length-1].faceUp&&(t[t.length-1].faceUp=!0)}return v.moves+=1,E({type:`move`,from:JSON.parse(JSON.stringify(e)),to:JSON.parse(JSON.stringify(n)),count:r.length}),!0},j=(e,t)=>{if(e.faceUp){if(v.selected){let e=t.type===`tableau`?{type:`tableau`,column:t.column}:t.type===`foundation`?{type:`foundation`,index:t.index}:null;if(e&&A(v.selectedFrom,v.selected,e)){v.selected=null,v.selectedFrom=null,h.textContent=`移动完成`,T();return}v.selected=null,v.selectedFrom=null,T()}v.selected=e,v.selectedFrom=t,T()}},M=e=>{if(v.selected){if(A(v.selectedFrom,v.selected,e)){v.selected=null,v.selectedFrom=null,h.textContent=`移动完成`,T();return}e.type===`tableau`&&(v.selected=null,v.selectedFrom=null,T())}},N=e=>{if(!v.selected){let t=v.waste[v.waste.length-1];t&&D(t,e)&&(A({type:`waste`},t,{type:`foundation`,index:e}),T());return}M({type:`foundation`,index:e})},P=()=>{if(v.stock.length===0){if(v.waste.length===0)return;v.stock=v.waste.reverse(),v.waste=[],v.stock.forEach(e=>{e.faceUp=!1}),E({type:`recycle`}),h.textContent=`废牌堆已回收`}else{let e=Math.min(v.drawCount,v.stock.length),t=v.stock.splice(-e);t.forEach(e=>{e.faceUp=!0}),v.waste.push(...t),v.moves+=1,E({type:`draw`,count:t.length})}T()},F=()=>{if(Ii[v.level].undos===0||v.undoStack.length===0||v.undosLeft<=0)return;let e=v.undoStack.pop();if(v.undosLeft!==1/0&&(v.undosLeft+=1),e.type===`draw`){let t=v.waste.splice(v.waste.length-e.count,e.count);t.reverse().forEach(e=>{e.faceUp=!1}),v.stock.push(...t)}else if(e.type===`recycle`){let e=v.stock.splice(0);e.forEach(e=>{e.faceUp=!0}),v.waste=e.reverse()}else if(e.type===`move`){let t=[];if(t=e.to.type===`foundation`?v.foundations[e.to.index].splice(-1):v.tableau[e.to.column].splice(-e.count),e.from.type===`foundation`)v.foundations[e.from.index].push(...t);else if(e.from.type===`waste`)v.waste.push(...t);else{v.tableau[e.from.column].push(...t);let n=v.tableau[e.from.column];n.length>0&&!n[n.length-1].faceUp&&(n[n.length-1].faceUp=!0)}}h.textContent=`已撤销上一步`,T()},I=()=>{let e=v.waste[v.waste.length-1]??null;for(let t=0;t<4;t++){if(e&&D(e,t))return{card:e,from:{type:`waste`}};let n=v.foundations[t];if(n.length===0)continue;let r=n[n.length-1];for(let e=0;e<7;e++){let n=v.tableau[e];if((n.length!==0||r.rank!==13)&&n.length>0&&n[n.length-1].faceUp&&y(r.suit)!==y(n[n.length-1].suit)&&n[n.length-1].rank===r.rank+1)return{card:r,from:{type:`foundation`,index:t}}}}for(let e=0;e<7;e++){let t=v.tableau[e];for(let n=t.length-1;n>=0&&t[n].faceUp;n--){let r=t[n];for(let t=0;t<4;t++)if(D(r,t))return{card:r,from:{type:`tableau`,column:e,index:n}};for(let t=0;t<7;t++)if(t!==e&&O(r,t))return{card:r,from:{type:`tableau`,column:e,index:n}}}}if(e){for(let t=0;t<7;t++)if(O(e,t))return{card:e,from:{type:`waste`}}}return null},L=()=>{if(!Ii[v.level].hints)return;let e=I();if(!e){h.textContent=`暂时没有可走的牌，点牌堆继续抽牌吧`;return}v.selected=e.card,v.selectedFrom=e.from,h.textContent=`黄框提示：选中的这张牌可以移动`,T()};return r.addEventListener(`change`,()=>C()),C(),()=>{}}},zi=e({default:()=>Wi}),Bi=440,Vi=560,Hi={easy:{label:`简单`,rows:3,cols:8,speed:.6,lives:3,fireChance:.004},medium:{label:`中等`,rows:4,cols:10,speed:.9,lives:3,fireChance:.008},hard:{label:`困难`,rows:5,cols:11,speed:1.3,lives:2,fireChance:.012}},Ui=`
.g-space-invaders-canvas {
    display: block;
    border-radius: 1rem;
    background: #0f172a;
}
`,Wi={id:`space-invaders`,name:`太空侵略者`,desc:`左右移动飞船射击外星人，清空一波后难度提升。`,tags:[`街机`,`键盘 / 触控`],how:[`← → 或 A D 移动飞船，空格（或点「开火」）发射子弹`,`每消灭一个外星人得 10 分，绿色地堡可以挡子弹但只有 3 点耐久`,`清空一波外星人后进入下一波，整体速度和开火频率都会提高；被击中会掉一条命`],mount(e){c(`space-invaders`,Ui);let t=s(e),n=a([[`score`,`得分`,0],[`lives`,`生命`,Hi.easy.lives],[`wave`,`波数`,1],[`best`,`最高分`,r(`space-invaders`)]]),u=document.createElement(`select`);u.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(Hi).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=`${t.label}（${t.rows}×${t.cols}）`,u.append(n)}),u.value=`medium`,n.actions.append(u);let d=n.button(`暂停`,()=>F());n.button(`重新开始`,()=>P(!0),{primary:!0}),t.append(n.element);let{canvas:f,ctx:p}=l(t,{width:Bi,height:Vi,className:`g-space-invaders-canvas max-w-[22rem]`}),m=document.createElement(`div`);m.className=`flex w-full max-w-sm items-center gap-2`;let h=document.createElement(`button`);h.type=`button`,h.className=`tool-chip h-11 flex-1 justify-center`,h.textContent=`←`;let g=document.createElement(`button`);g.type=`button`,g.className=`tool-btn h-11 flex-1 justify-center`,g.textContent=`开火`;let _=document.createElement(`button`);_.type=`button`,_.className=`tool-chip h-11 flex-1 justify-center`,_.textContent=`→`,m.append(h,g,_),t.append(m);let v=document.createElement(`p`);v.className=`text-sm text-slate-500`,v.textContent=`← → 移动，空格开火`,t.append(v);let y=o(t),b={level:`medium`,score:0,lives:3,wave:1,running:!1,paused:!1,ship:{x:Bi/2-20,y:520,w:40,h:16},bullets:[],enemyBullets:[],aliens:[],bunkers:[],dir:1,stepTimer:0,keys:{left:!1,right:!1},shootCooldown:0},x=null,S=()=>Hi[b.level],C=()=>{let{rows:e,cols:t}=S(),n=[],r=Math.min(42,400/t),i=(Bi-t*r)/2+10;for(let a=0;a<e;a++)for(let e=0;e<t;e++)n.push({x:i+e*r,y:40+a*36+(b.wave-1)*8,w:28,h:20,alive:!0});return n},w=()=>{let e=[];return[70,200,330].forEach(t=>{for(let n=0;n<3;n++)for(let r=0;r<5;r++)n===2&&r>0&&r<4||e.push({x:t+r*12,y:440+n*10,w:11,h:9,hp:3})}),e},T=()=>{n.set(`score`,b.score),n.set(`lives`,Math.max(0,b.lives)),n.set(`wave`,b.wave),n.set(`best`,Math.max(r(`space-invaders`),b.score))},E=()=>b.aliens.filter(e=>e.alive),D=()=>{b.shootCooldown>0||!b.running||b.paused||(b.bullets.push({x:b.ship.x+b.ship.w/2-2,y:b.ship.y,w:4,h:10,vy:-8}),b.shootCooldown=12)},O=(e,t)=>e.x<t.x+t.w&&e.x+e.w>t.x&&e.y<t.y+t.h&&e.y+e.h>t.y,k=e=>{b.running=!1,e&&(b.wave+=1);let t=i(`space-invaders`,b.score);T(),y.show({heading:e?`第 ${b.wave-1} 波清空 🎉`:`游戏结束`,message:e?`当前 ${b.score} 分，下一波速度会更快。`:`得分 ${b.score}，到达第 ${b.wave} 波，最高分 ${t}。`,label:e?`下一波`:`重新开始`,onAction:()=>P(!e)})},A=e=>{e&&(b.score=0,b.lives=S().lives,b.wave=1),b.ship.x=Bi/2-20,b.bullets=[],b.enemyBullets=[],b.aliens=C(),b.bunkers=w(),b.dir=1,b.stepTimer=0,b.shootCooldown=0,b.running=!0,b.paused=!1,d.textContent=`暂停`,y.hide(),T()},j=()=>{if(!b.running||b.paused)return;let e=S(),t=e.speed*(1+(b.wave-1)*.15);if(b.keys.left&&(b.ship.x-=5),b.keys.right&&(b.ship.x+=5),b.ship.x=Math.max(8,Math.min(Bi-b.ship.w-8,b.ship.x)),b.shootCooldown>0&&--b.shootCooldown,b.stepTimer+=1,b.stepTimer>Math.max(18,40-t*10)){b.stepTimer=0;let e=!1,n=E();n.forEach(n=>{n.x+=b.dir*12*Math.min(t,2),(n.x<8||n.x+n.w>432)&&(e=!0)}),e&&(b.dir*=-1,n.forEach(e=>{e.y+=16}))}E().forEach(n=>{Math.random()<e.fireChance*(1+b.wave*.1)&&b.enemyBullets.push({x:n.x+n.w/2-2,y:n.y+n.h,w:4,h:10,vy:4+t}),n.y+n.h>=b.ship.y&&k(!1)}),b.bullets.forEach(e=>{e.y+=e.vy}),b.enemyBullets.forEach(e=>{e.y+=e.vy}),b.bullets=b.bullets.filter(e=>{if(e.y+e.h<0)return!1;for(let t of b.aliens)if(t.alive&&O(e,t))return t.alive=!1,b.score+=10,T(),!1;for(let t of b.bunkers)if(t.hp>0&&O(e,t))return--t.hp,!1;return!0}),b.enemyBullets=b.enemyBullets.filter(e=>{if(e.y>Vi)return!1;if(O(e,b.ship))return--b.lives,T(),b.lives<=0&&k(!1),!1;for(let t of b.bunkers)if(t.hp>0&&O(e,t))return--t.hp,!1;return!0}),b.running&&E().length===0&&k(!0)},M=()=>{p.fillStyle=`#0f172a`,p.fillRect(0,0,Bi,Vi),p.fillStyle=`rgb(255 255 255 / 0.35)`;for(let e=0;e<40;e++)p.fillRect(e*97%Bi,e*53%Vi,2,2);b.bunkers.forEach(e=>{e.hp<=0||(p.fillStyle=e.hp===3?`#22c55e`:e.hp===2?`#84cc16`:`#a3e635`,p.fillRect(e.x,e.y,e.w,e.h))}),b.aliens.forEach(e=>{e.alive&&(p.fillStyle=`#a855f7`,p.fillRect(e.x,e.y,e.w,e.h),p.fillStyle=`#e9d5ff`,p.fillRect(e.x+6,e.y+6,6,6),p.fillRect(e.x+16,e.y+6,6,6))}),p.fillStyle=`#22c55e`,p.fillRect(b.ship.x,b.ship.y,b.ship.w,b.ship.h),p.fillRect(b.ship.x+14,b.ship.y-8,12,8),p.fillStyle=`#f8fafc`,b.bullets.forEach(e=>p.fillRect(e.x,e.y,e.w,e.h)),p.fillStyle=`#ef4444`,b.enemyBullets.forEach(e=>p.fillRect(e.x,e.y,e.w,e.h)),b.paused&&(p.font=`700 22px system-ui, sans-serif`,p.fillStyle=`rgb(226 232 240 / 0.7)`,p.textAlign=`center`,p.fillText(`已暂停`,Bi/2,Vi/2),p.textAlign=`left`)},N=()=>{j(),M(),x=window.requestAnimationFrame(N)},P=e=>{b.level=Hi[u.value]?u.value:`medium`,A(e??!0),v.textContent=`← → 移动，空格开火`},F=()=>{b.running&&(b.paused=!b.paused,d.textContent=b.paused?`继续`:`暂停`)},I=e=>{[`ArrowLeft`,`a`,`A`].includes(e.key)&&(e.preventDefault(),b.keys.left=!0),[`ArrowRight`,`d`,`D`].includes(e.key)&&(e.preventDefault(),b.keys.right=!0),(e.key===` `||e.code===`Space`)&&(e.preventDefault(),D())},L=e=>{[`ArrowLeft`,`a`,`A`].includes(e.key)&&(b.keys.left=!1),[`ArrowRight`,`d`,`D`].includes(e.key)&&(b.keys.right=!1)},R=(e,t)=>{[`pointerdown`,`touchstart`].forEach(n=>e.addEventListener(n,e=>{e.preventDefault(),b.keys[t]=!0},{passive:!1})),[`pointerup`,`pointerleave`,`touchend`,`touchcancel`].forEach(n=>e.addEventListener(n,()=>{b.keys[t]=!1}))};return R(h,`left`),R(_,`right`),g.addEventListener(`click`,D),u.addEventListener(`change`,()=>P(!0)),window.addEventListener(`keydown`,I),window.addEventListener(`keyup`,L),P(!0),N(),()=>{b.running=!1,window.cancelAnimationFrame(x),window.removeEventListener(`keydown`,I),window.removeEventListener(`keyup`,L)}}},Gi=e({default:()=>qi}),Ki=`
.g-speak-number-transcript {
    display: grid;
    place-items: center;
    min-height: 3.5rem;
    border-radius: 1rem;
    background: var(--color-slate-50);
    padding: 0.75rem;
    font-size: 1.1rem;
    color: var(--color-slate-600);
}
.g-speak-number-field {
    width: 100%;
    border-radius: 0.75rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    padding: 0.7rem 0.9rem;
    text-align: center;
    outline: none;
}
.g-speak-number-field:focus {
    border-color: #a5b4fc;
    box-shadow: 0 0 0 3px rgb(99 102 241 / 0.15);
}
.g-speak-number-listen {
    position: relative;
    display: grid;
    place-items: center;
    width: 5rem;
    height: 5rem;
    border-radius: 9999px;
    background: var(--color-slate-100);
    font-size: 2rem;
    cursor: pointer;
}
.g-speak-number-listen.is-on {
    background: #eef2ff;
    color: #4f46e5;
    animation: g-speak-number-pulse 1.2s ease-in-out infinite;
}
@keyframes g-speak-number-pulse {
    0%, 100% { box-shadow: 0 0 0 0 rgb(99 102 241 / 0.35); }
    50% { box-shadow: 0 0 0 14px rgb(99 102 241 / 0); }
}
`,qi={id:`speak-number`,name:`语音猜数字`,desc:`用嘴说出 1-100 的数字来猜答案，不支持语音识别时可手动输入。`,tags:[`语音 / 输入`,`麦克风`],how:[`点麦克风按钮开始收音，直接说出 1 到 100 之间的数字`,`每次猜完会提示「再小一点」或「再大一点」，猜中即结束`,`浏览器不支持语音识别（如部分 Firefox / Safari）时，页面会自动切换成手动输入模式`],mount(e){c(`speak-number`,Ki);let t=s(e),n=window.SpeechRecognition??window.webkitSpeechRecognition,r=a([[`rounds`,`已猜次数`,0],[`best`,`最少次数`,`—`]]);r.button(`重新开始`,()=>C(),{primary:!0}),t.append(r.element);let i=document.createElement(`p`);i.className=`text-sm text-slate-500`,i.textContent=`点下面的麦克风，说出你猜的数字`,t.append(i);let l=document.createElement(`div`);l.className=`g-speak-number-transcript w-full max-w-sm`,l.textContent=`等待语音输入…`,t.append(l);let u=document.createElement(`button`);u.type=`button`,u.className=`g-speak-number-listen`,u.textContent=`🎤`,u.title=n?`开始 / 停止收音`:`当前浏览器不支持语音识别`,t.append(u);let d=document.createElement(`form`);d.className=`w-full max-w-sm space-y-2`;let f=document.createElement(`input`);f.className=`g-speak-number-field`,f.type=`number`,f.inputMode=`numeric`,f.min=`1`,f.max=`100`,f.placeholder=`手动输入 1-100`;let p=document.createElement(`button`);p.type=`submit`,p.className=`tool-btn w-full justify-center`,p.textContent=`提交数字`,d.append(f,p),t.append(d);let m=o(t),h=0,g=0,_=!1,v=null,y=(e,t=`text-slate-500`)=>{i.className=`text-sm ${t}`,i.textContent=e},b=()=>{if(v&&_)try{v.start()}catch{}},x=e=>{_=!1,v?.stop(),u.classList.remove(`is-on`),m.show({heading:`猜中了，答案是 ${h} 🎉`,message:`你一共说了 ${g} 次。`,label:`再来一局`,onAction:()=>C()})},S=e=>{let t=Number(String(e).replace(/[^\d.-]/g,``));if(g+=1,r.set(`rounds`,g),String(e).trim()===``||Number.isNaN(t)){l.textContent=`听到的是「${e}」，这好像不是一个数字`,y(`请说一个数字，例如「五十七」。`,`text-rose-500`);return}if(t<1||t>100){l.textContent=`听到的是 ${t}`,y(`数字需要在 1 到 100 之间。`,`text-rose-500`);return}if(l.textContent=`听到的是 ${t}`,t===h){y(`猜对了！`,`text-emerald-600`),x(t);return}y(t>h?`${t} 太大了，再小一点。`:`${t} 太小了，再大一点。`,`text-indigo-600`)};n?(v=new n,v.lang=`zh-CN`,v.interimResults=!1,v.continuous=!1,v.addEventListener(`result`,e=>{let t=e.results?.[0]?.[0]?.transcript??``;S(t)}),v.addEventListener(`end`,()=>b()),v.addEventListener(`error`,e=>{(e.error===`not-allowed`||e.error===`service-not-allowed`)&&(_=!1,u.classList.remove(`is-on`),y(`麦克风被拒绝或不可用，请改用手动输入。`,`text-rose-500`))})):(u.disabled=!0,u.classList.add(`opacity-50`),y(`这个浏览器不支持语音识别，已切换为手动输入模式。`,`text-amber-600`),l.textContent=`请在下方输入数字`),u.addEventListener(`click`,()=>{v&&(_=!_,u.classList.toggle(`is-on`,_),_?(y(`正在收音，请说出 1-100 的数字…`,`text-indigo-600`),b()):(y(`已停止收音，再点一次可以继续。`),v.stop()))}),d.addEventListener(`submit`,e=>{e.preventDefault(),S(f.value),f.value=``});let C=()=>{h=Math.floor(Math.random()*100)+1,g=0,m.hide(),l.textContent=n?`等待语音输入…`:`请在下方输入数字`,y(n?`点下面的麦克风，说出你猜的数字`:`这个浏览器不支持语音识别，请手动输入 1-100。`,n?`text-slate-500`:`text-amber-600`),r.set(`rounds`,0),r.set(`best`,`—`)};return C(),()=>{_=!1,v?.abort?.()}}},Ji=e({default:()=>Zi}),Yi=[`The quick brown fox jumps over the lazy dog.`,`Practice makes perfect when you keep typing every day.`,`A journey of a thousand miles begins with a single step.`,`Clean code always looks like it was written by someone who cares.`,`Knowledge is power, but character is more.`,`Simplicity is the soul of efficiency.`,`Talk is cheap, show me the code.`,`Every bug is a lesson written in a language you can read.`,`Stay hungry, stay foolish, and keep learning new things.`,`The best way to predict the future is to invent it.`,`Small steps every day lead to big changes over time.`,`Reading without thinking is like eating without digesting.`],Xi=`
.g-speed-typing-text {
    width: 100%;
    border-radius: 1rem;
    background: var(--color-slate-50);
    padding: 1rem;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 1rem;
    line-height: 1.9;
    letter-spacing: 0.01em;
    color: var(--color-slate-500);
    word-break: break-word;
}
.g-speed-typing-text span.is-right {
    color: #059669;
}
.g-speed-typing-text span.is-wrong {
    color: #e11d48;
    text-decoration: underline wavy #e11d48;
}
.g-speed-typing-input {
    width: 100%;
    min-height: 5rem;
    border-radius: 1rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    padding: 0.85rem 1rem;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 1rem;
    line-height: 1.7;
    outline: none;
    resize: vertical;
}
.g-speed-typing-input:focus {
    border-color: #a5b4fc;
    box-shadow: 0 0 0 3px rgb(99 102 241 / 0.15);
}
`,Zi={id:`speed-typing`,name:`打字测速`,desc:`照着屏幕上的句子打字，实时统计准确度与速度。`,tags:[`打字`,`键盘`],how:[`在下方输入框里照着上面的句子逐字输入，打对的字变绿、打错的变红`,`整句一字不差输完会自动换下一句，速度按「正确字符数 × 60 ÷ (秒数 × 5)」实时计算`,`计时从第一句开始累加，速度与用时都会显示在状态条上`],mount(e){c(`speed-typing`,Xi);let t=s(e),n=a([[`speed`,`速度（WPM）`,0],[`time`,`用时`,`0 秒`],[`right`,`正确字符`,0],[`best`,`最佳速度`,r(`speed-typing`)]]);n.button(`换一句`,()=>g(),{primary:!0}),t.append(n.element);let o=document.createElement(`div`);o.className=`g-speed-typing-text`,t.append(o);let l=document.createElement(`textarea`);l.className=`g-speed-typing-input`,l.placeholder=`在这里照着上面的句子输入…`,l.spellcheck=!1,l.autocapitalize=`off`,l.autocomplete=`off`,t.append(l);let u=``,d=0,f=null,p=r(`speed-typing`),m=()=>{let e=d===0?0:Math.floor((Date.now()-d)/1e3);n.set(`time`,`${e} 秒`)},h=()=>{o.replaceChildren(...u.split(``).map(e=>{let t=document.createElement(`span`);return t.textContent=e,t}))},g=()=>{u=Yi[Math.floor(Math.random()*Yi.length)],l.value=``,h(),l.focus()};return l.addEventListener(`input`,()=>{d===0&&(d=Date.now(),f=window.setInterval(m,1e3));let e=[...o.querySelectorAll(`span`)],t=l.value.split(``),r=!0,a=0;e.forEach((e,n)=>{let i=t[n];i===void 0?(e.classList.remove(`is-right`,`is-wrong`),r=!1):i===e.textContent?(e.classList.add(`is-right`),e.classList.remove(`is-wrong`),a+=1):(e.classList.remove(`is-right`),e.classList.add(`is-wrong`),r=!1)});let s=Math.max(1,(Date.now()-d)/1e3),c=Math.round(a*60/(s*5)*10)/10;n.set(`right`,a),n.set(`speed`,c),c>p&&a>0&&(p=i(`speed-typing`,c),n.set(`best`,p)),r&&t.length===e.length&&g()}),g(),()=>{window.clearInterval(f)}}},Qi=e({default:()=>ta}),$i={easy:{size:4,boxRows:2,boxCols:2,cluesMin:8,cluesMax:10,checkBox:!1,label:`简单 4×4`},medium:{size:6,boxRows:2,boxCols:3,cluesMin:18,cluesMax:22,checkBox:!0,label:`中等 6×6`},hard:{size:9,boxRows:3,boxCols:3,cluesMin:25,cluesMax:28,checkBox:!0,label:`困难 9×9`}},ea=`
.g-sudoku-board {
    display: grid;
    gap: 2px;
    width: 100%;
    max-width: 26rem;
    border-radius: 0.75rem;
    background: var(--color-slate-300);
    padding: 3px;
}
.g-sudoku-cell {
    display: grid;
    place-items: center;
    aspect-ratio: 1 / 1;
    background: var(--color-white);
    font-size: clamp(0.85rem, 4vw, 1.2rem);
    font-weight: 600;
    color: #4338ca;
    cursor: pointer;
    user-select: none;
}
.g-sudoku-cell.is-given {
    color: var(--color-slate-800);
    background: var(--color-slate-50);
    font-weight: 700;
}
.g-sudoku-cell.is-edge-r {
    margin-right: 2px;
}
.g-sudoku-cell.is-edge-b {
    margin-bottom: 2px;
}
.g-sudoku-cell.is-selected {
    background: #e0e7ff;
    box-shadow: inset 0 0 0 2px #6366f1;
}
.g-sudoku-cell.is-conflict {
    color: #e11d48;
    background: #ffe4e6;
}
.g-sudoku-pad {
    display: grid;
    gap: 0.4rem;
    width: 100%;
    max-width: 20rem;
    grid-template-columns: repeat(5, minmax(0, 1fr));
}
.g-sudoku-pad button {
    padding: 0.55rem 0;
    border-radius: 0.6rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    font-weight: 600;
    color: var(--color-slate-600);
    cursor: pointer;
}
.g-sudoku-pad button:hover {
    background: var(--color-indigo-50);
}
`,ta={id:`sudoku`,name:`数独`,desc:`按行、列与宫格的规则填满数字，三档难度可选。`,tags:[`解谜`,`键盘 / 触控`],how:[`点任意空格选中，再用键盘数字键或下方数字键盘填入 1-N（N 由棋盘尺寸决定）`,`行、列（中等与困难还要看宫格）里出现相同数字会标红提醒；方向键可以移动选中的格子`,`把全部格子填满且无冲突即通关，用时与难度会显示在状态条上`],mount(e){c(`sudoku`,ea);let t=s(e),n=a([[`level`,`难度`,$i.easy.label],[`time`,`用时`,`0:00`],[`empty`,`剩余空格`,0]]),r=document.createElement(`select`);r.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries($i).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,r.append(n)}),n.actions.append(r),n.button(`换一题`,()=>P(),{primary:!0}),t.append(n.element);let i=document.createElement(`div`);i.className=`g-sudoku-board`,t.append(i);let l=document.createElement(`div`);l.className=`g-sudoku-pad`,t.append(l);let u=o(t),d=$i.easy,f=4,p=[],m=[],h=[],g=[],_=null,v=0,y=null,b=`0:00`,x=[],S=e=>Array.from({length:e},()=>Array(e).fill(0)),C=(e,t,n,r)=>{for(let n=0;n<f;n++)if(e[t][n]===r)return!1;for(let t=0;t<f;t++)if(e[t][n]===r)return!1;if(d.checkBox){let i=Math.floor(t/d.boxRows)*d.boxRows,a=Math.floor(n/d.boxCols)*d.boxCols;for(let t=i;t<i+d.boxRows;t++)for(let n=a;n<a+d.boxCols;n++)if(e[t][n]===r)return!1}return!0},w=e=>{for(let t=0;t<f;t++)for(let n=0;n<f;n++){if(e[t][n]!==0)continue;let r=Array.from({length:f},(e,t)=>t+1).sort(()=>Math.random()-.5);for(let i of r)if(C(e,t,n,i)){if(e[t][n]=i,w(e))return!0;e[t][n]=0}return!1}return!0},T=(e,t)=>{let n=g[e][t];if(!n)return[];let r=[];for(let i=0;i<f;i++)i!==t&&g[e][i]===n&&r.push([e,i]);for(let i=0;i<f;i++)i!==e&&g[i][t]===n&&r.push([i,t]);if(d.checkBox){let i=Math.floor(e/d.boxRows)*d.boxRows,a=Math.floor(t/d.boxCols)*d.boxCols;for(let o=i;o<i+d.boxRows;o++)for(let i=a;i<a+d.boxCols;i++)(o!==e||i!==t)&&g[o][i]===n&&r.push([o,i])}return r},E=()=>{let e=0;for(let t=0;t<f;t++)for(let n=0;n<f;n++){let r=x[t*f+n],i=g[t][n],a=h[t][n],o=!a&&T(t,n).length>0;r.textContent=i===0?``:String(i),r.classList.toggle(`is-given`,a),r.classList.toggle(`is-conflict`,o),r.classList.toggle(`is-selected`,!!_&&_[0]===t&&_[1]===n),i===0&&(e+=1)}return n.set(`empty`,e),e},D=()=>{for(let e=0;e<f;e++)for(let t=0;t<f;t++)if(g[e][t]===0||T(e,t).length>0)return!1;return!0},O=()=>{D()&&(window.clearInterval(y),y=null,u.show({heading:`数独完成 🎉`,message:`${d.label} 用时 ${b}，换一题继续挑战吧。`,label:`换一题`,onAction:()=>P()}))},k=(e,t,n)=>{A(e,t)||(g[e][t]=n,E(),O())};function A(e,t){return h[e][t]}let j=(e,t)=>{h[e][t]||(_=[e,t],E())},M=()=>{l.replaceChildren();for(let e=1;e<=f;e++){let t=document.createElement(`button`);t.type=`button`,t.textContent=String(e),t.addEventListener(`click`,()=>{_&&k(_[0],_[1],e)}),l.append(t)}let e=document.createElement(`button`);e.type=`button`,e.textContent=`清空`,e.addEventListener(`click`,()=>{_&&k(_[0],_[1],0)}),l.append(e)},N=e=>{if(!_)return;let[t,n]=_;if(e.key>=`1`&&e.key<=`9`){let r=Number(e.key);r<=f&&(e.preventDefault(),k(t,n,r));return}if(e.key===`Backspace`||e.key===`Delete`){e.preventDefault(),k(t,n,0);return}let r={ArrowUp:[-1,0],ArrowDown:[1,0],ArrowLeft:[0,-1],ArrowRight:[0,1]}[e.key];if(!r)return;e.preventDefault();let[i,a]=[t+r[0],n+r[1]];for(;i>=0&&i<f&&a>=0&&a<f;){if(!h[i][a]){j(i,a);return}i+=r[0],a+=r[1]}},P=()=>{window.clearInterval(y),d=$i[r.value]??$i.easy,f=d.size,p=S(f),w(p),m=p.map(e=>e.slice()),h=m.map(e=>e.map(()=>!1));let e=d.cluesMin+Math.floor(Math.random()*(d.cluesMax-d.cluesMin+1)),t=[];for(let e=0;e<f;e++)for(let n=0;n<f;n++)t.push([e,n]);t.sort(()=>Math.random()-.5),t.slice(0,f*f-e).forEach(([e,t])=>{m[e][t]=null}),g=m.map((e,t)=>e.map((e,n)=>(h[t][n]=e!==null,e??0))),_=null,x.length=0,i.replaceChildren(),i.style.gridTemplateColumns=`repeat(${f}, minmax(0, 1fr))`;for(let e=0;e<f;e++)for(let t=0;t<f;t++){let n=document.createElement(`div`);n.className=`g-sudoku-cell`,(t+1)%d.boxCols===0&&t+1!==f&&n.classList.add(`is-edge-r`),(e+1)%d.boxRows===0&&e+1!==f&&n.classList.add(`is-edge-b`),n.addEventListener(`click`,()=>j(e,t)),i.append(n),x.push(n)}n.set(`level`,d.label),n.set(`time`,`0:00`),u.hide(),M(),E(),v=Date.now(),b=`0:00`,y=window.setInterval(()=>{let e=Math.floor((Date.now()-v)/1e3);b=`${Math.floor(e/60)}:${String(e%60).padStart(2,`0`)}`,n.set(`time`,b)},1e3)};return r.addEventListener(`change`,()=>P()),window.addEventListener(`keydown`,N),P(),()=>{window.removeEventListener(`keydown`,N),window.clearInterval(y)}}},na=e({default:()=>ha}),ra=24,ia=10,aa=22,oa=[[[-1,1],[0,1],[1,1],[0,0]],[[-1,0],[0,0],[1,0],[2,0]],[[-1,-1],[-1,0],[0,0],[1,0]],[[1,-1],[-1,0],[0,0],[1,0]],[[0,-1],[1,-1],[-1,0],[0,0]],[[-1,-1],[0,-1],[0,0],[1,0]],[[0,-1],[1,-1],[0,0],[1,0]]],sa=[`#38bdf8`,`#22d3ee`,`#f59e0b`,`#f97316`,`#22c55e`,`#ef4444`,`#a855f7`],ca=4,la=1,ua=700,da=75,fa=60,pa=10,ma=`
.g-tetris-canvas {
    display: block;
    border-radius: 1rem;
    background: #0f172a;
}
.g-tetris-next {
    display: grid;
    width: 5.5rem;
    height: 5.5rem;
    grid-template-columns: repeat(4, 1fr);
    grid-template-rows: repeat(4, 1fr);
    border-radius: 0.75rem;
    background: var(--color-slate-100);
    padding: 0.25rem;
}
.g-tetris-next span {
    border-radius: 3px;
}
`,ha={id:`tetris`,name:`俄罗斯方块`,desc:`经典俄罗斯方块：旋转方块消行，速度会越来越快。`,tags:[`方块`,`键盘 / 触控`],how:[`← → 左右移动，↑ 旋转，↓ 加速下落，Esc 或点「暂停」可以暂停`,`每消除一行得 40 × 当前等级的分，方块落地还有 5 × 等级的分`,`得分达到 1000 × 2 的（等级-1）次方就升级，每级下落间隔减少 75 毫秒，出生点被占即结束`],mount(e){c(`tetris`,ma);let t=s(e),n=a([[`score`,`得分`,0],[`lines`,`消行`,0],[`level`,`等级`,1],[`best`,`最高分`,r(`tetris`)]]),u=n.button(`暂停`,()=>J());n.button(`重新开始`,()=>te(),{primary:!0}),t.append(n.element);let d=document.createElement(`div`);d.className=`g-tetris-next`,t.append(d);let{canvas:f,ctx:p}=l(t,{width:240,height:528,className:`g-tetris-canvas max-w-[15rem]`}),m=document.createElement(`p`);m.className=`text-sm text-slate-500`,m.textContent=`← → 移动，↑ 旋转，↓ 加速，Esc 暂停`,t.append(m);let h=o(t),g=Array(220).fill(0),_=null,v=0,y=ca,b=la,x=0,S=[],C=0,w=0,T=1,E=ua,D=!1,O=!1,k=null,A=e=>1e3*2**(e-1),j=()=>{let e=[0,1,2,3,4,5,6];for(let t=e.length-1;t>0;t--){let n=Math.floor(Math.random()*(t+1));[e[t],e[n]]=[e[n],e[t]]}return e},M=()=>(S.length<=1&&(S=S.concat(j())),S.shift()),N=(e,t)=>g[e+t*ia],P=(e,t,n)=>{g[e+t*ia]=n},F=(e,t,n)=>n.some(([n,r])=>{let i=n+e,a=r+t;return i<0||i>9||a<0||a>21||N(i,a)===1}),I=(e,t,n)=>{p.fillStyle=n,p.fillRect(e*ra+1,t*ra+1,22,22),p.fillStyle=`rgb(255 255 255 / 0.18)`,p.fillRect(e*ra+3,t*ra+3,18,4)},L=()=>{let e=oa[x];d.replaceChildren();for(let t=0;t<4;t++)for(let n=0;n<4;n++){let r=document.createElement(`span`),i=e.some(([e,r])=>e+2===n&&r+2===t);r.style.backgroundColor=i?sa[x]:`transparent`,d.append(r)}},R=()=>{p.clearRect(0,0,240,528),p.strokeStyle=`rgb(148 163 184 / 0.08)`;for(let e=1;e<ia;e++)p.beginPath(),p.moveTo(e*ra,0),p.lineTo(e*ra,528),p.stroke();for(let e=1;e<aa;e++)p.beginPath(),p.moveTo(0,e*ra),p.lineTo(240,e*ra),p.stroke();if(g.forEach((e,t)=>{e===1&&I(t%ia,Math.floor(t/ia),`#64748b`)}),!_||O)return;let e=b;for(;!F(y,e+1,_);)e+=1;_.forEach(([t,n])=>{let r=t+y,i=n+e;i>=0&&(p.fillStyle=`rgb(148 163 184 / 0.18)`,p.fillRect(r*ra+1,i*ra+1,22,22))}),_.forEach(([e,t])=>{let n=e+y,r=t+b;r>=0&&I(n,r,sa[v])})},z=()=>{n.set(`score`,C),n.set(`lines`,w),n.set(`level`,T),n.set(`best`,Math.max(r(`tetris`),C))},B=()=>{v=M(),x=S[0]??M(),_=oa[v],y=ca,b=la,L(),R(),F(y,b,_)&&ee()},V=()=>{_.forEach(([e,t])=>{let n=e+y,r=t+b;r>=0&&r<aa&&n>=0&&n<ia&&P(n,r,1)}),C+=5*T,H(),z(),U(),B()},H=()=>{let e=0;for(let t=21;t>=0;t--){if(!Array.from({length:ia},(e,n)=>N(n,t)).every(e=>e===1)){if(e>0)for(let n=0;n<ia;n++)P(n,t+e,N(n,t));continue}e+=1}for(let t=0;t<e;t++)for(let e=0;e<ia;e++)P(e,t,0);e>0&&(w+=e,C+=e*40*T)},U=()=>{for(;T<pa&&C>=A(T);)T+=1,E=Math.max(fa,ua-da*(T-1))},W=()=>{D||O||(F(y,b+1,_)?V():(b+=1,R()))},G=()=>{window.clearInterval(k),k=window.setInterval(W,E)},K=e=>{if(!(D||O||!_)){if(e===`left`&&!F(y-1,b,_))--y;else if(e===`right`&&!F(y+1,b,_))y+=1;else if(e===`down`){if(!F(y,b+1,_))b+=1;else{V();return}}R()}},q=()=>{if(D||O||!_||v===6)return;let e=_.map(([e,t])=>[t*-1,e]);F(y,b,e)||(_=e,R())},ee=()=>{O=!0,window.clearInterval(k);let e=i(`tetris`,C);z(),m.textContent=`游戏结束，本局 ${C} 分`,R(),h.show({heading:`游戏结束`,message:`得分 ${C}，消除 ${w} 行，到达 ${T} 级${C>=e?`，刷新了最高分！`:`，最高分 ${e}`}。`,label:`再来一局`,onAction:()=>te()})},J=()=>{O||(D=!D,u.textContent=D?`继续`:`暂停`,m.textContent=D?`已暂停，点「继续」或按 Esc 恢复`:`← → 移动，↑ 旋转，↓ 加速，Esc 暂停`)},te=()=>{window.clearInterval(k),g=Array(220).fill(0),S=j(),C=0,w=0,T=1,E=ua,D=!1,O=!1,u.textContent=`暂停`,h.hide(),m.textContent=`← → 移动，↑ 旋转，↓ 加速，Esc 暂停`,v=M(),x=S.shift()??M(),_=oa[v],y=ca,b=la,L(),z(),R(),G()},ne=e=>{let t={ArrowLeft:()=>K(`left`),ArrowRight:()=>K(`right`),ArrowDown:()=>K(`down`),ArrowUp:()=>q(),a:()=>K(`left`),d:()=>K(`right`),s:()=>K(`down`),w:()=>q(),A:()=>K(`left`),D:()=>K(`right`),S:()=>K(`down`),W:()=>q()};if(e.key===`Escape`){e.preventDefault(),J();return}let n=t[e.key];n&&(e.preventDefault(),n())},re=document.createElement(`div`);return re.className=`flex w-full max-w-xs items-center justify-between gap-2`,[[`←`,()=>K(`left`)],[`↻`,()=>q()],[`↓`,()=>K(`down`)],[`→`,()=>K(`right`)]].forEach(([e,t])=>{let n=document.createElement(`button`);n.type=`button`,n.className=`tool-chip h-11 flex-1 justify-center text-base`,n.textContent=e,n.addEventListener(`click`,t),re.append(n)}),t.append(re),window.addEventListener(`keydown`,ne),te(),()=>{window.removeEventListener(`keydown`,ne),window.clearInterval(k)}}},ga=e({default:()=>va}),_a=[[0,1,2],[3,4,5],[6,7,8],[0,3,6],[1,4,7],[2,5,8],[0,4,8],[2,4,6]],va={id:`tictactoe`,name:`井字棋`,desc:`三连成线即胜，可双人对战或挑战电脑。`,tags:[`棋类`,`鼠标 / 触控`],how:[`轮流在 3×3 棋盘上落子，先连成一条线（横 / 竖 / 斜）者获胜`,`默认与电脑对战（电脑会先堵你的连线），也可切换成双人对战`,`点「重新开始」清空棋盘，右侧记录累计胜负平局数`],mount(e){let t=s(e),n=a([[`score`,`你 / X 胜`],[`draw`,`平局`]]),r=n.button(`双人对战`,()=>x());n.button(`重新开始`,()=>S(),{primary:!0}),t.append(n.element);let i=document.createElement(`p`);i.className=`text-sm font-medium text-slate-600`,t.append(i);let c=document.createElement(`div`);c.className=`grid w-full max-w-sm grid-cols-3 gap-2`,t.append(c);let l=o(t),u=[];for(let e=0;e<9;e++){let t=document.createElement(`button`);t.type=`button`,t.className=`game-ttt-cell aspect-square`,t.dataset.index=String(e),t.addEventListener(`click`,()=>v(e)),c.append(t),u.push(t)}let d=Array(9).fill(``),f=`X`,p=!1,m=!0,h=0,g=0,_=()=>{u.forEach((e,t)=>{e.textContent=d[t]===`X`?`✕`:d[t]===`O`?`◯`:``,e.classList.toggle(`is-x`,d[t]===`X`),e.classList.toggle(`is-o`,d[t]===`O`)}),n.set(`score`,h),n.set(`draw`,g)},v=e=>{d[e]===``&&p&&(d[e]=f,_(),!y()&&(f=f===`X`?`O`:`X`,i.textContent=m?`电脑思考中…`:`轮到 ${f} 落子`,m&&f===`O`&&window.setTimeout(()=>{if(!p)return;let e=b();d[e]=`O`,_(),y()||(f=`X`,i.textContent=`轮到你落子`)},260)))},y=()=>{for(let[e,t,n]of _a)if(d[e]!==``&&d[e]===d[t]&&d[t]===d[n]){p=!1,[e,t,n].forEach(e=>u[e].classList.add(`is-win`));let r=d[e];return r===`X`&&(h+=1),_(),i.textContent=r===`X`?`你赢了 🎉`:m?`电脑获胜`:`O 获胜`,m&&r===`O`?l.show({heading:`电脑获胜`,message:`再试一次？电脑会优先堵住你的连线。`,label:`再来一局`,onAction:()=>S()}):m||l.show({heading:`${r} 获胜 🎉`,message:`点「重新开始」清空棋盘继续对战。`,label:`再来一局`,onAction:()=>S()}),!0}return!d.includes(``)&&(p=!1,g+=1,_(),i.textContent=`平局`,l.show({heading:`平局`,message:`棋盘已满，谁都没能连成三子。`,label:`再来一局`,onAction:()=>S()}),!0)},b=()=>{let e=d.map((e,t)=>e===``?t:-1).filter(e=>e>=0),t=e=>{for(let t of _a){let n=t.filter(t=>d[t]===e),r=t.filter(e=>d[e]===``);if(n.length===2&&r.length===1)return r[0]}return-1},n=t(`O`);if(n>=0)return n;let r=t(`X`);return r>=0?r:[4,0,2,6,8,1,3,5,7].find(t=>e.includes(t))??e[0]},x=()=>{m=!m,r.textContent=m?`双人对战`:`人机对战`,S()},S=()=>{d=Array(9).fill(``),f=`X`,p=!0,l.hide(),u.forEach(e=>e.classList.remove(`is-win`)),_(),i.textContent=m?`轮到你落子（你先手 ✕）`:`轮到 X 落子`};return S(),()=>{}}},ya=e({default:()=>Ma}),ba=10,xa=35,Sa=10,Ca=18,wa=2,Ta=.01,Ea=360,Da=325,Oa=[[0,0,!0,10],[0,0,!1,9],[0,9,!0,10],[10,0,!1,9],[0,6,!0,1],[0,8,!0,1],[1,1,!0,2],[1,7,!0,1],[2,2,!0,2],[2,4,!0,1],[2,5,!0,1],[2,6,!0,1],[3,3,!0,1],[3,8,!0,3],[4,6,!0,1],[5,2,!0,2],[5,7,!0,1],[6,1,!0,1],[6,6,!0,2],[7,3,!0,2],[7,7,!0,2],[8,1,!0,1],[8,2,!0,1],[8,3,!0,1],[8,4,!0,2],[8,8,!0,2],[1,1,!1,2],[1,4,!1,2],[2,2,!1,2],[2,5,!1,1],[2,7,!1,2],[3,0,!1,1],[3,4,!1,1],[3,6,!1,2],[4,1,!1,2],[4,6,!1,1],[5,0,!1,2],[5,6,!1,1],[5,8,!1,1],[6,4,!1,1],[6,6,!1,1],[7,1,!1,4],[7,7,!1,2],[8,2,!1,1],[8,4,!1,2],[9,1,!1,1],[9,5,!1,2]],ka=[[0,5],[2,0],[2,4],[4,6],[6,2],[6,8],[8,1],[8,2]],Aa=[[1,1],[1,7],[7,1],[7,7],[5,5],[3,2]],ja=`
.g-tilting-maze-canvas {
    display: block;
    border-radius: 1rem;
    background: #1e293b;
}
`,Ma={id:`tilting-maze`,name:`重力迷宫`,desc:`倾斜迷宫让小球滚进洞里，三个球都进洞即过关。`,tags:[`物理`,`鼠标 / 触控`],how:[`按住画布拖动（或拖动左侧摇杆方向）改变迷宫倾斜角度，小球会顺着重力滚动`,`也可以直接用 ↑ ↓ ← → 或 W A S D 倾斜；按 H 切到困难模式（洞口更多）`,`小球掉出洞口即算成功，三个球全部进洞过关；碰到墙壁会被挡住并损失一点速度`],mount(e){c(`tilting-maze`,ja);let t=s(e),n=a([[`balls`,`剩余小球`,3],[`level`,`模式`,`普通`],[`time`,`用时`,`0:00`]]);n.button(`重新开始`,()=>D(!1),{primary:!0}),n.button(`困难模式`,()=>D(!0)),t.append(n.element);let{canvas:r,ctx:i}=l(t,{width:Ea,height:Da,className:`g-tilting-maze-canvas max-w-[24rem]`}),u=document.createElement(`div`);u.className=`grid w-40 grid-cols-3 gap-1.5`;let d=(e,t,n,r)=>{let i=document.createElement(`button`);i.type=`button`,i.className=`tool-chip h-10 justify-center`,i.style.gridArea=t,i.textContent=e,i.addEventListener(`pointerdown`,e=>{e.preventDefault(),T.x=n,T.y=r}),u.append(i)};d(`↑`,`1 / 2`,0,12),d(`←`,`2 / 1`,-12,0),d(`↓`,`2 / 2`,0,-12),d(`→`,`2 / 3`,12,0),t.append(u);let f=document.createElement(`p`);f.className=`text-sm text-slate-500`,f.textContent=`拖动鼠标 / 手指倾斜迷宫，或用方向键`,t.append(f);let p=o(t),m=Oa.map(([e,t,n,r])=>({x:e*xa,y:t*xa,w:n?r*xa:ba,h:n?ba:r*xa})),h=[],g=[],_=0,v=0,y=`普通`,b=null,x=0,S=`0:00`,C=!1,w=null,T={x:0,y:0},E=()=>{n.set(`balls`,g.filter(e=>!e.fallen).length),n.set(`level`,y),n.set(`time`,S)},D=e=>{window.cancelAnimationFrame(b),e&&(y=y===`困难`?`普通`:`困难`),h=(y===`困难`?[...ka,...Aa]:ka).map(([e,t])=>({x:e*xa+35/2,y:t*xa+35/2,r:Ca/2})),g=Array.from({length:3},()=>({x:22.5,y:22.5,vx:0,vy:0,fallen:!1,fallenAt:0})),_=0,v=0,p.hide(),f.textContent=y===`困难`?`困难模式：洞口更多了`:`拖动鼠标 / 手指倾斜迷宫，或用方向键`,x=Date.now(),S=`0:00`,E(),A()},O=(e,t)=>{if(e.fallen)return;let n=wa*Math.sin(_/180*Math.PI),r=wa*Math.sin(v/180*Math.PI),i=wa*Math.cos(_/180*Math.PI)*Ta,a=wa*Math.cos(v/180*Math.PI)*Ta;e.vx+=n*t*60,e.vy+=r*t*60,Math.abs(e.vx)>i?e.vx-=Math.sign(e.vx)*i*t*60:e.vx=0,Math.abs(e.vy)>a?e.vy-=Math.sign(e.vy)*a*t*60:e.vy=0;let o=Sa/2,s=e.x+e.vx*t*60,c=e.y+e.vy*t*60;m.forEach(t=>{let n=Math.max(t.x,Math.min(s,t.x+t.w)),r=Math.max(t.y,Math.min(c,t.y+t.h)),i=s-n,a=c-r;i*i+a*a>25||(Math.abs(i)>Math.abs(a)?(s=i>0?t.x+t.w+o:t.x-o,e.vx*=-.35):(c=a>0?t.y+t.h+o:t.y-o,e.vy*=-.35))}),e.x=Math.max(o,Math.min(355,s)),e.y=Math.max(o,Math.min(320,c)),h.forEach(t=>{e.fallen||Math.hypot(e.x-t.x,e.y-t.y)<t.r*.6&&(e.fallen=!0,e.fallenAt=performance.now())})},k=()=>{i.fillStyle=`#1e293b`,i.fillRect(0,0,Ea,Da),i.fillStyle=`#0f172a`,i.fillRect(ba/2,ba/2,350,315),i.fillStyle=`#38bdf8`,m.forEach(e=>{i.fillRect(e.x,e.y,e.w,e.h)}),h.forEach(e=>{i.fillStyle=`#020617`,i.beginPath(),i.arc(e.x,e.y,e.r,0,Math.PI*2),i.fill(),i.strokeStyle=`#f59e0b`,i.lineWidth=2,i.stroke()}),g.forEach(e=>{e.fallen&&performance.now()-e.fallenAt>500||(i.fillStyle=e.fallen?`#22c55e`:`#f1f5f9`,i.beginPath(),i.arc(e.x,e.y,Sa/2,0,Math.PI*2),i.fill())}),i.fillStyle=`rgb(148 163 184 / 0.85)`,i.font=`12px system-ui, sans-serif`,i.fillText(`倾斜 ${_.toFixed(0)}° / ${v.toFixed(0)}°`,12,18)},A=()=>{if((T.x!==0||T.y!==0)&&(_=T.x,v=T.y),g.forEach(e=>O(e,.016666666666666666)),g.filter(e=>!e.fallen).length===0){let e=Math.round((Date.now()-x)/1e3);p.show({heading:`全部落洞 🎉`,message:`三个小球都进洞了，用时 ${Math.floor(e/60)} 分 ${e%60} 秒。`,label:`再来一次`,onAction:()=>D(!1)}),f.textContent=`全部落洞！`,k();return}let e=Math.floor((Date.now()-x)/1e3);S=`${Math.floor(e/60)}:${String(e%60).padStart(2,`0`)}`,E(),k(),b=window.requestAnimationFrame(A)},j=e=>{C=!0,w={x:e.clientX,y:e.clientY}},M=e=>{if(!C||!w)return;e.preventDefault();let t=Math.max(-15,Math.min(15,w.x-e.clientX)),n=Math.max(-15,Math.min(15,w.y-e.clientY));_=t*.8,v=n*.8},N=()=>{C=!1,w=null};r.addEventListener(`pointerdown`,j),r.addEventListener(`pointermove`,M,{passive:!1}),window.addEventListener(`pointerup`,N);let P=e=>{if(e.key===` `||e.key===`Spacebar`){e.preventDefault(),D(!1);return}if(e.key===`h`||e.key===`H`){e.preventDefault(),D(!0);return}let t={ArrowUp:[0,12],w:[0,12],W:[0,12],ArrowDown:[0,-12],s:[0,-12],S:[0,-12],ArrowLeft:[-12,0],a:[-12,0],A:[-12,0],ArrowRight:[12,0],d:[12,0],D:[12,0]}[e.key];t&&(e.preventDefault(),T.x=t[0],T.y=t[1])},F=e=>{({ArrowUp:1,w:1,W:1,ArrowDown:1,s:1,S:1,ArrowLeft:1,a:1,A:1,ArrowRight:1,d:1,D:1})[e.key]&&(T.x=0,T.y=0)};return window.addEventListener(`keydown`,P),window.addEventListener(`keyup`,F),D(!1),()=>{window.cancelAnimationFrame(b),window.removeEventListener(`keydown`,P),window.removeEventListener(`keyup`,F),window.removeEventListener(`pointerup`,N)}}},Na=e({default:()=>Ha}),Pa=480,Fa=640,Ia=12,La=120,Ra=24,za=.3*Ia,Ba=220,Va=`
.g-tower-blocks-canvas {
    display: block;
    border-radius: 1rem;
    background: linear-gradient(#d0cbc7, #e7e5e4);
}
`,Ha={id:`tower-blocks`,name:`堆方块`,desc:`在方块来回移动时点一下把它叠上去，越叠越高。`,tags:[`节奏`,`鼠标 / 触控`],how:[`点画布、按空格或点「放置」把正在移动的方块叠到塔上`,`只有重叠的部分会保留，露在外面的会被切掉；重叠得越准塔越宽，完全错开就结束`,`放得几乎严丝合缝会算「完美放置」并额外加 1 分，方块速度会随层数越来越快`],mount(e){c(`tower-blocks`,Va);let t=s(e),n=a([[`score`,`得分`,0],[`height`,`层数`,1],[`best`,`最高分`,r(`tower-blocks`)]]);n.button(`放置`,()=>D(),{primary:!0}),n.button(`重新开始`,()=>C(),{primary:!0}),t.append(n.element);let{canvas:u,ctx:d}=l(t,{width:Pa,height:Fa,className:`g-tower-blocks-canvas max-w-[18rem]`}),f=document.createElement(`p`);f.className=`text-sm text-slate-500`,f.textContent=`点画布或按空格放置方块`,t.append(f);let p=o(t),m=[],h=null,g=0,_=0,v=null,y=0,b=!1,x=(e,t)=>{let n=e+t,r=Math.sin(.3*n)*55+200,i=Math.sin(.3*n+2)*55+200,a=Math.sin(.3*n+4)*55+200;return`rgb(${Math.round(r)} ${Math.round(i)} ${Math.round(a)})`},S=e=>{let t=e?e.index+1:1,n=e?e.width:La,r=e?e.x:180,i=Math.min(.1+t*.005,4)*12,a=t%2==1?1:-1;return{index:t,x:r,y:e?e.y-Ra:536,width:n,height:Ra,color:x(t,e?.colorOffset??Math.round(Math.random()*100)),colorOffset:e?.colorOffset??Math.round(Math.random()*100),moving:!!e,speed:i,direction:a,position:e?r+a*6*Ia:r}},C=()=>{window.cancelAnimationFrame(v),m=[],b=!1,_=0;let e=S(null);e.moving=!1,e.x=180,m.push(e),g=e.y-576,h=S(e),h.x=h.position,n.set(`score`,0),n.set(`height`,1),n.set(`best`,r(`tower-blocks`)),f.textContent=`点画布或按空格放置方块`,p.hide(),y=performance.now(),v=window.requestAnimationFrame(O)},w=e=>{let t=e.y-g;t<-e.height-20||t>680||(d.fillStyle=e.color,d.fillRect(e.x,t,e.width,e.height),d.fillStyle=`rgb(255 255 255 / 0.35)`,d.fillRect(e.x,t,e.width,3),d.fillStyle=`rgb(15 23 42 / 0.12)`,d.fillRect(e.x,t+e.height-3,e.width,3))},T=()=>{d.clearRect(0,0,Pa,Fa),m.forEach(w),h&&!b&&(h.y=m[m.length-1].y-Ra,w(h),d.strokeStyle=`rgb(79 70 229 / 0.35)`,d.setLineDash([5,5]),d.beginPath(),d.moveTo(h.x,h.y-g-6),d.lineTo(h.x+h.width,h.y-g-6),d.stroke(),d.setLineDash([]))},E=()=>{b=!0,window.cancelAnimationFrame(v);let e=i(`tower-blocks`,_);n.set(`best`,e),f.textContent=`完全错开了，本局 ${_} 分`,p.show({heading:`塔塌了`,message:`叠了 ${m.length} 层，得分 ${_}，最高分 ${e}。`,label:`再来一次`,onAction:()=>C()})},D=()=>{if(!h||b)return;let e=m[m.length-1],t=Math.abs(h.x-e.x),i=e.width-t;if(i<=0){f.textContent=`完全错开了…`,E();return}let a=i,o=!1;(i<za||i>=e.width)&&(a=e.width,o=!0);let s={...h,x:t===0?e.x:Math.max(h.x,e.x),width:a,moving:!1};s.x=Math.min(Math.max(s.x,0),Pa-s.width),m.push(s),_+=o?2:1,n.set(`score`,_),n.set(`height`,m.length),n.set(`best`,Math.max(r(`tower-blocks`),_)),f.textContent=o?`完美放置！+2 分`:`放置成功，当前 ${m.length} 层`,h=S(s),h.x=h.position;let c=s.y-Ba;g=Math.min(g,c)},O=e=>{if(b)return;let t=Math.min(32,e-y);y=e,h&&(h.x+=h.direction*h.speed*(t/16.67),h.position=h.x,h.x<=0?(h.x=0,h.direction=1):h.x+h.width>=Pa&&(h.x=Pa-h.width,h.direction=-1)),T(),v=window.requestAnimationFrame(O)},k=e=>{(e.code===`Space`||e.key===` `)&&(e.preventDefault(),D())};return u.addEventListener(`pointerdown`,e=>{e.preventDefault(),D()}),window.addEventListener(`keydown`,k),C(),()=>{window.cancelAnimationFrame(v),window.removeEventListener(`keydown`,k)}}},Ua=e({default:()=>Ja}),Wa=`sigh.tense.airplane.ball.pies.juice.warlike.bad.north.dependent.steer.silver.highfalutin.superficial.quince.eight.feeble.admit.drag.loving.breeze.cabin.dolphin.engine.forest.gadget.harbor.island.jungle.kettle`.split(`.`),Ga={easy:5,medium:3,hard:2},Ka=10,qa=`
.g-typing-game-word {
    display: grid;
    place-items: center;
    width: 100%;
    min-height: 6rem;
    border-radius: 1rem;
    background: var(--color-slate-50);
    font-size: clamp(1.5rem, 8vw, 2.25rem);
    font-weight: 700;
    letter-spacing: 0.02em;
    color: var(--color-slate-800);
}
.g-typing-game-word.is-wrong {
    animation: g-typing-game-shake 0.25s ease;
    color: var(--color-rose-500);
}
@keyframes g-typing-game-shake {
    0%, 100% { transform: translateX(0); }
    30% { transform: translateX(-8px); }
    70% { transform: translateX(8px); }
}
.g-typing-game-input {
    width: 100%;
    border-radius: 1rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    padding: 0.8rem 1rem;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 1.05rem;
    text-align: center;
    outline: none;
}
.g-typing-game-input:focus {
    border-color: #a5b4fc;
    box-shadow: 0 0 0 3px rgb(99 102 241 / 0.15);
}
.g-typing-game-time {
    height: 0.5rem;
    overflow: hidden;
    border-radius: 9999px;
    background: var(--color-slate-200);
}
.g-typing-game-time > span {
    display: block;
    height: 100%;
    border-radius: 9999px;
    background: #6366f1;
    transition: width 0.25s linear;
}
`,Ja={id:`typing-game`,name:`打字消词`,desc:`10 秒内尽可能多地把屏幕上的单词打出来，打对加时。`,tags:[`打字`,`键盘`],how:[`在输入框里照着屏幕上的单词原样输入，输入正确会自动换下一个词并加 1 分`,`每打对一个词获得加时：简单 +5 秒、中等 +3 秒、困难 +2 秒`,`初始只有 10 秒，时间归零结束；难度会记住你上次的选择`],mount(e){c(`typing-game`,qa);let t=s(e),n=a([[`score`,`得分`,0],[`time`,`剩余`,`${Ka}s`],[`best`,`最高分`,r(`typing-game`)]]),l=document.createElement(`select`);l.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,[`easy`,`medium`,`hard`].forEach(e=>{let t=document.createElement(`option`);t.value=e,t.textContent={easy:`简单 +5s`,medium:`中等 +3s`,hard:`困难 +2s`}[e],l.append(t)});let u=window.localStorage.getItem(`games:typing-game:difficulty`);l.value=Ga[u]?u:`medium`,n.actions.append(l),n.button(`重新开始`,()=>E(),{primary:!0}),t.append(n.element);let d=document.createElement(`div`);d.className=`g-typing-game-time w-full max-w-xl`;let f=document.createElement(`span`);f.style.width=`100%`,d.append(f),t.append(d);let p=document.createElement(`div`);p.className=`g-typing-game-word w-full max-w-xl`,t.append(p);let m=document.createElement(`input`);m.className=`g-typing-game-input w-full max-w-xl`,m.type=`text`,m.placeholder=`照着上面的单词输入，回车提交`,m.autocapitalize=`off`,m.autocomplete=`off`,m.spellcheck=!1,t.append(m);let h=o(t),g=``,_=0,v=Ka,y=null,b=!1,x=()=>{n.set(`time`,`${v}s`),f.style.width=`${Math.max(0,Math.min(100,v/20*100))}%`},S=()=>{g=Wa[Math.floor(Math.random()*Wa.length)],p.classList.remove(`is-wrong`),p.textContent=g,m.value=``},C=()=>{b=!1,window.clearInterval(y),y=null,m.disabled=!0;let e=i(`typing-game`,_);n.set(`best`,e),h.show({heading:`时间到`,message:`本轮得分 ${_}，最高分 ${e}。`,label:`再来一局`,onAction:()=>E()})},w=()=>{--v,x(),v<=0&&(v=0,C())},T=()=>{if(b){if(m.value.trim().toLowerCase()!==g.toLowerCase()){p.classList.add(`is-wrong`),window.setTimeout(()=>p.classList.remove(`is-wrong`),260);return}_+=1,n.set(`score`,_),v+=Ga[l.value]??Ga.medium,x(),S()}};m.addEventListener(`input`,()=>{b&&m.value.trim().toLowerCase()===g.toLowerCase()&&T()}),m.addEventListener(`keydown`,e=>{e.key===`Enter`&&(e.preventDefault(),T())}),l.addEventListener(`change`,()=>{window.localStorage.setItem(`games:typing-game:difficulty`,l.value),b&&S()});let E=()=>{window.clearInterval(y),_=0,v=Ka,b=!0,m.disabled=!1,h.hide(),n.set(`score`,0),n.set(`best`,r(`typing-game`)),x(),S(),m.focus(),y=window.setInterval(w,1e3)};return E(),()=>{b=!1,window.clearInterval(y)}}},Ya=e({default:()=>Qa}),Xa=[`A day in the life of programmer`,`What is JavaScript?`,`What is React?`,`What is Programming Language?`,`Where are you from?`,`This is just random word`,`What is Remix.js?`,`New Technologies`,`Is programming hard?`,`Why do you wanna become a programmer?`,`Which programming language you like the most?`,`What is Golang? and why do you wanna learn it?`,`What is CSS`,`How do you debug a memory leak?`],Za=`
.g-typing-test-target {
    display: grid;
    place-items: center;
    width: 100%;
    min-height: 6rem;
    border-radius: 1rem;
    background: var(--color-slate-50);
    padding: 1rem;
    text-align: center;
    font-size: clamp(1rem, 4.5vw, 1.35rem);
    font-weight: 600;
    line-height: 1.8;
    color: var(--color-slate-800);
}
.g-typing-test-area {
    width: 100%;
    min-height: 5rem;
    border-radius: 1rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    padding: 0.85rem 1rem;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 0.95rem;
    line-height: 1.7;
    outline: none;
    resize: vertical;
}
.g-typing-test-area:focus {
    border-color: #a5b4fc;
    box-shadow: 0 0 0 3px rgb(99 102 241 / 0.15);
}
.g-typing-test-area:disabled {
    background: var(--color-slate-50);
    color: var(--color-slate-400);
}
`,Qa={id:`typing-test`,name:`一句话打字`,desc:`照着例句完整敲一遍，按单词命中率和用时计分。`,tags:[`打字`,`键盘`],how:[`点「开始」后例句会出现在上方，在下方输入框里照着敲一遍`,`敲完点「完成」（或按 Ctrl / ⌘ + Enter），系统会按空格切词逐个比对`,`结果显示用时与命中词数（如 6 / 8），最佳命中率会被记录下来`],mount(e){c(`typing-test`,Za);let t=s(e),n=a([[`time`,`用时`,`—`],[`score`,`命中词数`,`—`],[`best`,`最佳命中`,r(`typing-test`)]]),l=n.button(`开始`,()=>v(),{primary:!0}),u=n.button(`完成`,()=>y());t.append(n.element);let d=document.createElement(`div`);d.className=`g-typing-test-target w-full max-w-xl`,d.textContent=`点「开始」抽取一句话`,t.append(d);let f=document.createElement(`textarea`);f.className=`g-typing-test-area w-full max-w-xl`,f.placeholder=`在这里照着上面的句子输入…`,f.disabled=!0,f.spellcheck=!1,f.autocapitalize=`off`,t.append(f);let p=o(t),m=``,h=0,g=!1,_=()=>{l.textContent=g?`换一句`:`开始`,u.disabled=!g,u.classList.toggle(`opacity-50`,!g)},v=()=>{m=Xa[Math.floor(Math.random()*Xa.length)],d.textContent=m,f.value=``,f.disabled=!1,f.focus(),h=Date.now(),g=!0,n.set(`time`,`计时中…`),n.set(`score`,`—`),p.hide(),_()},y=()=>{if(!g)return;g=!1,f.disabled=!0;let e=Math.round((Date.now()-h)/1e3*10)/10,t=m.split(` `),r=f.value.split(` `),a=0;t.forEach((e,t)=>{e===r[t]&&(a+=1)});let o=i(`typing-test`,a);n.set(`time`,`${e} 秒`),n.set(`score`,`${a} / ${t.length}`),n.set(`best`,o),_(),p.show({heading:a===t.length?`一字不差 🎉`:`本句完成`,message:`用时 ${e} 秒，命中 ${a} / ${t.length} 个词，最佳命中 ${o} 个。`,label:`再来一句`,onAction:()=>v()})};return f.addEventListener(`keydown`,e=>{e.key===`Enter`&&(e.ctrlKey||e.metaKey)&&(e.preventDefault(),y())}),_(),()=>{}}},$a=e({default:()=>ro}),eo=9,to=1e4,no=`whack`,ro={id:`whack`,name:`打地鼠`,desc:`10 秒内尽量多地敲中冒出来的地鼠。`,tags:[`反应`,`鼠标 / 触控`],how:[`点「开始挑战」后地鼠会在九个洞里随机冒头，敲中一次得 1 分`,`每只地鼠停留 200–1000 毫秒，不会连续两次出现在同一个洞`,`限时 10 秒，结束后可以再来一次，最高分会记在本地`],mount(e){let t=s(e),n=a([[`score`,`得分`],[`best`,`最高`,r(no)],[`time`,`剩余`,`${to/1e3} 秒`]]),c=n.button(`开始挑战`,()=>x(),{primary:!0});t.append(n.element);let l=document.createElement(`div`);l.className=`grid w-full max-w-md grid-cols-3 gap-3`,t.append(l);let u=o(t),d=[];for(let e=0;e<eo;e++){let t=document.createElement(`button`);t.type=`button`,t.className=`game-whack-hole aspect-square`,t.dataset.index=String(e);let n=document.createElement(`span`);n.className=`game-whack-mole`,n.textContent=`🐹`,t.append(n),t.addEventListener(`click`,()=>b(t)),l.append(t),d.push(t)}let f=0,p=!1,m=null,h=null,g=null,_=()=>d.filter(e=>e.classList.contains(`is-up`)),v=()=>{let e=d.filter(e=>e!==m),t=e[Math.floor(Math.random()*e.length)];return m=t,t},y=()=>{if(!p)return;let e=v(),t=Math.round(Math.random()*800+200);e.classList.add(`is-up`),window.setTimeout(()=>{e.classList.remove(`is-up`),p&&y()},t)},b=e=>{p&&e.classList.contains(`is-up`)&&(f+=1,e.classList.remove(`is-up`),e.classList.add(`is-hit`),window.setTimeout(()=>e.classList.remove(`is-hit`),200),n.set(`score`,f))},x=()=>{window.clearTimeout(null),window.clearInterval(h),window.clearInterval(g),_().forEach(e=>e.classList.remove(`is-up`)),f=0,p=!0,m=null,n.set(`score`,f),n.set(`time`,`${to/1e3} 秒`),u.hide(),c.disabled=!0,c.classList.add(`opacity-50`),c.textContent=`进行中…`;let e=Date.now()+to;y(),g=window.setInterval(()=>{let t=Math.max(0,Math.ceil((e-Date.now())/1e3));n.set(`time`,`${t} 秒`)},250),h=window.setInterval(()=>{if(Date.now()<e)return;window.clearInterval(h),window.clearInterval(g),p=!1,_().forEach(e=>e.classList.remove(`is-up`));let t=r(no),a=f>t;i(no,f),n.set(`best`,r(no)),n.set(`time`,`0 秒`),c.disabled=!1,c.classList.remove(`opacity-50`),c.textContent=`再来一次`,u.show({heading:a?`刷新最高分 🎉`:`时间到`,message:a?`敲中 ${f} 只地鼠，是新的最高分！`:`敲中 ${f} 只地鼠，最高分 ${r(no)}。`,label:`再来一次`,onAction:()=>x()})},200)};return()=>{p=!1,window.clearTimeout(null),window.clearInterval(h),window.clearInterval(g)}}},io=e({default:()=>lo}),ao={4:`able.acid.area.army.away.baby.back.ball.band.bank.base.bath.bear.beat.bell.best.bird.blue.boat.body.bone.book.boot.bowl.cake.calm.card.care.case.cash.city.club.coat.code.cold.cook.cool.copy.dark.data.dawn.deep.desk.door.down.draw.east.easy.edge.face`.split(`.`),5:`about.above.actor.admit.adopt.adult.after.again.agent.agree.ahead.alarm.album.alert.alive.allow.alone.along.among.anger.angle.apple.apply.arena.argue.arise.array.aside.asset.audio.avoid.awake.award.aware.basic.beach.begin.below.bench.birth.black.blame.blind.block.blood.board.boost.brain.brand.bread.break.brief.bring.broad.brown.build.buyer.cable.carry.catch.cause.chain.chair.charm.chart.chase.cheap.check.chest.chief.child.civil.claim.class.clean.clear.click.clock.close.coach.coast.count.court.cover.craft.crash.cream.crime.cross.crowd.crown.curve.cycle.daily.dance.dealt.death.delay.depth.doubt`.split(`.`),6:`accept.access.across.action.active.actual.advice.affect.afford.agenda.almost.always.amount.animal.annual.answer.anyone.appeal.appear.around.artist.aspect.assess.assist.assume.attach.attack.attend.author.avenue.backup.balance.barrel.basket.battle.beauty.become.before.behalf.behind.belief.belong.better.beyond.bitter.border.bottle.bottom.branch.breath.bridge.bright.broken.budget.button.camera.cancel.cancer.candle.canvas`.split(`.`)},oo={4:{guesses:6,label:`简单（4 字母 · 6 次）`},5:{guesses:6,label:`中等（5 字母 · 6 次）`},6:{guesses:5,label:`困难（6 字母 · 5 次）`}},so=[`qwertyuiop`,`asdfghjkl`,`zxcvbnm`],co=`
.g-wordle-board {
    display: grid;
    gap: 0.4rem;
}
.g-wordle-row {
    display: grid;
    gap: 0.4rem;
}
.g-wordle-tile {
    display: grid;
    place-items: center;
    aspect-ratio: 1 / 1;
    border-radius: 0.6rem;
    border: 2px solid var(--color-slate-200);
    background: var(--color-white);
    font-size: clamp(1rem, 4vw, 1.35rem);
    font-weight: 700;
    text-transform: uppercase;
    color: var(--color-slate-700);
    transition: background-color 0.15s ease, border-color 0.15s ease, transform 0.1s ease;
}
.g-wordle-tile.is-filled {
    border-color: var(--color-slate-400);
}
.g-wordle-tile.is-correct {
    border-color: #16a34a;
    background: #16a34a;
    color: #fff;
}
.g-wordle-tile.is-present {
    border-color: #ca8a04;
    background: #ca8a04;
    color: #fff;
}
.g-wordle-tile.is-absent {
    border-color: var(--color-slate-400);
    background: var(--color-slate-400);
    color: #fff;
}
.g-wordle-keys {
    display: grid;
    width: 100%;
    max-width: 24rem;
    gap: 0.3rem;
}
.g-wordle-key {
    flex: 1 1 auto;
    min-width: 1.9rem;
    padding: 0.5rem 0;
    border-radius: 0.5rem;
    background: var(--color-slate-200);
    font-size: 0.78rem;
    font-weight: 600;
    text-transform: uppercase;
    color: var(--color-slate-600);
    cursor: pointer;
}
.g-wordle-key.is-correct {
    background: #16a34a;
    color: #fff;
}
.g-wordle-key.is-present {
    background: #ca8a04;
    color: #fff;
}
.g-wordle-key.is-absent {
    background: var(--color-slate-300);
    color: var(--color-slate-500);
}
`,lo={id:`wordle`,name:`猜单词`,desc:`6 次机会猜出隐藏的英文单词，用颜色反馈逐步逼近答案。`,tags:[`单词`,`键盘 / 触控`],how:[`先选难度：4 / 5 字母有 6 次机会，6 字母有 5 次机会`,`每猜一个词后，绿色表示字母和位置都对，黄色表示字母存在但位置不对，灰色表示答案里没有这个字母`,`实体键盘直接输入，回车提交、退格删除；也可以点屏幕键盘。猜中会显示用了多少次机会`],mount(e){c(`wordle`,co);let t=s(e),n=a([[`row`,`已猜`,0],[`left`,`剩余机会`,0],[`best`,`最少次数`,r(`wordle`)||`—`]]),l=document.createElement(`select`);l.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(oo).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,l.append(n)}),l.value=`5`,n.actions.append(l),n.button(`重新开始`,()=>M(),{primary:!0}),t.append(n.element);let u=document.createElement(`div`);u.className=`g-wordle-board`,t.append(u);let d=document.createElement(`div`);d.className=`g-wordle-keys`,t.append(d);let f=document.createElement(`p`);f.className=`text-sm text-slate-500`,f.textContent=`用键盘或屏幕键盘输入单词，回车提交`,t.append(f);let p=o(t),m=5,h=6,g=``,_=[],v=``,y=!1,b=new Map,x=[],S=[],C=()=>{x.forEach(e=>{let t=b.get(e.dataset.letter);e.classList.remove(`is-correct`,`is-present`,`is-absent`),t&&e.classList.add(`is-${t}`)})},w=()=>{S.forEach((e,t)=>{let n=_[t]??``,r=_[t]?T(n):null;e.forEach((e,i)=>{let a=r?n[i]:t===_.length?v[i]??``:``;e.textContent=a??``,e.classList.toggle(`is-filled`,!!a),e.classList.remove(`is-correct`,`is-present`,`is-absent`),r&&e.classList.add(`is-${r[i]}`)})}),n.set(`row`,_.length),n.set(`left`,Math.max(0,h-_.length))},T=e=>{let t=Array(m).fill(`absent`),n=g.split(``);return e.split(``).forEach((e,r)=>{e===g[r]&&(t[r]=`correct`,n[r]=null)}),e.split(``).forEach((e,r)=>{if(t[r]===`correct`)return;let i=n.indexOf(e);i>=0&&(t[r]=`present`,n[i]=null)}),t},E=e=>{let t=T(e),n={absent:0,present:1,correct:2};e.split(``).forEach((e,r)=>{let i=t[r],a=b.get(e);(!a||n[i]>n[a])&&b.set(e,i)}),C()},D=e=>{y=!0;let t=_.length,a=e?i(`wordle`,Math.max(1,h-t+1)):r(`wordle`);n.set(`best`,a||`—`),f.textContent=e?`猜中了！答案 ${g}`:`没猜出来，答案是 ${g}`,p.show({heading:e?`猜中了 🎉（第 ${t} 次）`:`机会用完了`,message:e?`答案是 ${g}，最少次数记录已更新为 ${a}。`:`正确答案是 ${g}，再试一次吧。`,label:`再来一局`,onAction:()=>M()})},O=()=>{if(!y){if(v.length!==m){f.textContent=`需要输入 ${m} 个字母`;return}if(_.push(v),E(v),v=``,w(),_[_.length-1]===g){D(!0);return}if(_.length>=h){D(!1);return}f.textContent=`还剩 ${h-_.length} 次机会`}},k=e=>{y||v.length>=m||(v+=e,w())},A=()=>{y||v.length===0||(v=v.slice(0,-1),w())},j=e=>{if(!(e.metaKey||e.ctrlKey||e.altKey)){if(e.key===`Enter`){e.preventDefault(),O();return}if(e.key===`Backspace`){e.preventDefault(),A();return}e.key.length===1&&/[a-zA-Z]/.test(e.key)&&k(e.key.toLowerCase())}};so.forEach((e,t)=>{let n=document.createElement(`div`);if(n.className=`flex justify-center gap-1`,t===2){let e=document.createElement(`button`);e.type=`button`,e.className=`g-wordle-key`,e.textContent=`回车`,e.addEventListener(`click`,()=>O()),n.append(e)}if(e.split(``).forEach(e=>{let t=document.createElement(`button`);t.type=`button`,t.className=`g-wordle-key`,t.dataset.letter=e,t.textContent=e,t.addEventListener(`click`,()=>k(e)),n.append(t),x.push(t)}),t===2){let e=document.createElement(`button`);e.type=`button`,e.className=`g-wordle-key`,e.textContent=`⌫`,e.addEventListener(`click`,()=>A()),n.append(e)}d.append(n)});let M=()=>{m=Number(l.value)||5,h=oo[m].guesses,g=ao[m][Math.floor(Math.random()*ao[m].length)],_=[],v=``,y=!1,b.clear(),C(),p.hide(),f.textContent=`${m} 个字母，共 ${h} 次机会，回车提交`,u.replaceChildren(),u.style.gridTemplateColumns,u.style.gridTemplateColumns=`repeat(${m}, minmax(0, 1fr))`,S.length=0;for(let e=0;e<h;e++){let e=document.createElement(`div`);e.className=`g-wordle-row`,e.style.gridTemplateColumns=`repeat(${m}, minmax(0, 1fr))`;let t=[];for(let n=0;n<m;n++){let n=document.createElement(`div`);n.className=`g-wordle-tile`,e.append(n),t.push(n)}u.append(e),S.push(t)}w()};return l.addEventListener(`change`,()=>M()),window.addEventListener(`keydown`,j),M(),()=>{window.removeEventListener(`keydown`,j)}}},uo=[[`candy-crush`,`消消乐`],[`pac-man`,`吃豆人`],[`chess`,`国际象棋`],[`doodle-jump`,`跳跳跳`],[`solitaire`,`纸牌接龙`],[`sudoku`,`数独`],[`crossy-road`,`过马路`],[`rock-paper-scissors`,`石头剪刀布`],[`flappy-bird`,`像素鸟`],[`g2048`,`2048`],[`wordle`,`猜单词`],[`hangman`,`猜词吊人`],[`tower-blocks`,`堆方块`],[`archery`,`射箭`],[`tictactoe`,`井字棋`],[`minesweeper`,`扫雷`],[`speed-typing`,`打字测速`],[`breakout`,`打砖块`],[`ping-pong`,`乒乓球`],[`tetris`,`俄罗斯方块`],[`tilting-maze`,`重力迷宫`],[`memory`,`记忆翻牌`],[`number-guessing`,`猜数字`],[`snake`,`贪吃蛇`],[`connect-four`,`四子棋`],[`insect-catch`,`捉虫子`],[`typing-game`,`打字消词`],[`dice-roll`,`掷骰子`],[`shape-clicker`,`图形点击`],[`typing-test`,`一句话打字`],[`speak-number`,`语音猜数字`],[`fruit-slicer`,`切水果`],[`quiz`,`知识问答`],[`emoji-catcher`,`接住表情`],[`whack`,`打地鼠`],[`simon-says`,`西蒙记忆`],[`sliding-puzzle`,`数字华容道`],[`mastermind`,`猜颜色`],[`blackjack`,`21 点`],[`bubble-shooter`,`泡泡龙`],[`checkers`,`国际跳棋`],[`space-invaders`,`太空侵略者`],[`asteroids`,`小行星`],[`reversi`,`黑白棋`],[`mahjong-solitaire`,`麻将连连看`],[`frogger`,`青蛙过河`],[`poker`,`视频扑克`],[`battleship`,`海战棋`],[`nonogram`,`数织`],[`lights-out`,`关灯游戏`],[`plants-vs-zombies`,`植物大战僵尸`]],fo=Object.assign({"./games/archery.js":d,"./games/asteroids.js":w,"./games/battleship.js":B,"./games/blackjack.js":K,"./games/breakout.js":re,"./games/bubble-shooter.js":le,"./games/candy-crush.js":ye,"./games/checkers.js":Ee,"./games/chess.js":je,"./games/connect-four.js":Re,"./games/crossy-road.js":Ue,"./games/dice-roll.js":tt,"./games/doodle-jump.js":st,"./games/emoji-catcher.js":xt,"./games/flappy-bird.js":Dt,"./games/frogger.js":Ht,"./games/fruit-slicer.js":nn,"./games/g2048.js":fn,"./games/hangman.js":_n,"./games/insect-catch.js":Cn,"./games/lights-out.js":On,"./games/mahjong-solitaire.js":Nn,"./games/mastermind.js":Vn,"./games/memory.js":Kn,"./games/minesweeper.js":Zn,"./games/nonogram.js":rr,"./games/number-guessing.js":dr,"./games/pac-man.js":gr,"./games/ping-pong.js":Cr,"./games/plants-vs-zombies.js":Nr,"./games/poker.js":Rr,"./games/quiz.js":Kr,"./games/reversi.js":Zr,"./games/rock-paper-scissors.js":oi,"./games/shape-clicker.js":ui,"./games/shell.js":t,"./games/simon-says.js":gi,"./games/sliding-puzzle.js":Si,"./games/snake.js":Ei,"./games/solitaire.js":ji,"./games/space-invaders.js":zi,"./games/speak-number.js":Gi,"./games/speed-typing.js":Ji,"./games/sudoku.js":Qi,"./games/tetris.js":na,"./games/tictactoe.js":ga,"./games/tilting-maze.js":ya,"./games/tower-blocks.js":Na,"./games/typing-game.js":Ua,"./games/typing-test.js":Ya,"./games/whack.js":$a,"./games/wordle.js":io}),po=uo.map(([e,t])=>({id:e,name:t,load:fo[`./games/${e}.js`]??null}));function mo(){let e=document.querySelector(`[data-games]`);if(!e)return;let t=e.querySelector(`[data-game-tabs]`),n=e.querySelector(`[data-game-filter]`),r=e.querySelector(`[data-game-stage]`),i=e.querySelector(`[data-game-name]`),a=e.querySelector(`[data-game-desc]`),o=e.querySelector(`[data-game-tags]`),s=e.querySelector(`[data-game-how]`),c=e.querySelector(`[data-game-meta]`),l=e.querySelector(`[data-game-clear]`),u=e.querySelector(`[data-game-panel]`),d=e.querySelector(`[data-game-fullscreen]`),f=e.querySelector(`[data-game-fullscreen-label]`),p=e.querySelector(`[data-game-switch]`);r.addEventListener(`contextmenu`,e=>{let t=e.target;t instanceof Element&&t.closest(`input, textarea, [contenteditable]`)||e.preventDefault()});let m=new Map,h=null,g=null,_=0,v=e=>{c&&(c.textContent=e)},y=(e,t)=>t.replaceChildren(...e.map(e=>{let t=document.createElement(`li`);return t.textContent=e,t})),b=()=>{typeof h==`function`&&h(),h=null},x=e=>{if(g===e.id)return;b(),_+=1;let n=_;if(g=e.id,t.querySelectorAll(`[data-game]`).forEach(t=>{t.classList.toggle(`tool-tab-active`,t.dataset.game===e.id)}),p&&(p.value=e.id),r.replaceChildren(),i.textContent=e.name,o.replaceChildren(),y([],s),v(``),window.history.replaceState(window.history.state,``,`#${e.id}`),!e.load){r.dataset.activeGame=``,a.textContent=`这个游戏还在移植中，先玩别的吧。`;let e=document.createElement(`p`);e.className=`py-10 text-center text-sm text-slate-400`,e.textContent=`即将上线`,r.append(e);return}let c=m.get(e.id)??e.load;if(n!==_)return;let l=c?.default;if(!l||typeof l.mount!=`function`){a.textContent=`这个游戏暂时不可用。`;return}m.set(e.id,c),i.textContent=l.name??e.name,a.textContent=l.desc??``,o.replaceChildren(...(l.tags??[]).map(e=>{let t=document.createElement(`span`);return t.className=`rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-500`,t.textContent=e,t})),y(l.how??[],s);try{h=l.mount(r)??null}catch(t){console.error(`游戏挂载失败`,e.id,t),r.replaceChildren(),a.textContent=`这个游戏启动失败了，换一个试试。`;return}r.dataset.activeGame=l.id??e.id};po.forEach(e=>{let n=document.createElement(`button`);n.type=`button`,n.className=`tool-tab shrink-0`,n.dataset.game=e.id,n.dataset.name=e.name,n.textContent=e.name,n.addEventListener(`click`,()=>{x(e)}),t.append(n)});let S=()=>{let e=n.value.trim().toLowerCase(),r=0;t.querySelectorAll(`[data-game]`).forEach(t=>{let n=e===``||t.dataset.name.toLowerCase().includes(e)||t.dataset.game.includes(e);t.classList.toggle(`hidden`,!n),r+=+!!n}),c&&(c.textContent=e===``?`点游戏名切换，也可以用搜索框筛选`:`匹配到 ${r} 个游戏`),l?.classList.toggle(`hidden`,e===``)};n?.addEventListener(`input`,S),l?.addEventListener(`click`,()=>{n.value=``,S(),n.focus()}),p&&(po.forEach(e=>{let t=document.createElement(`option`);t.value=e.id,t.textContent=`${e.name}（${e.id}）`,p.append(t)}),p.addEventListener(`change`,()=>{let e=po.find(e=>e.id===p.value);e&&x(e)}));let C=`is-game-pseudo-fullscreen`,w=()=>document.fullscreenElement===u,T=()=>!!u?.classList.contains(C),E=()=>{let e=w()||T();u?.classList.toggle(`is-game-fullscreen`,w()),document.body.classList.toggle(`has-game-fullscreen`,e),f&&(f.textContent=e?`退出全屏`:`全屏`),d?.setAttribute(`aria-pressed`,e?`true`:`false`),window.dispatchEvent(new Event(`resize`))},D=async()=>{if(u){if(w()){await document.exitFullscreen?.(),E();return}if(T()){u.classList.remove(C),E();return}try{if(typeof u.requestFullscreen!=`function`)throw Error(`fullscreen-unsupported`);await u.requestFullscreen({navigationUI:`hide`}),E()}catch{u.classList.add(C),E()}}};d?.addEventListener(`click`,()=>{D()}),document.addEventListener(`fullscreenchange`,E),document.addEventListener(`keydown`,e=>{e.key===`Escape`&&T()&&(u.classList.remove(C),E())}),window.__gamesPageBound||(window.__gamesPageBound=!0,document.addEventListener(`pjax:navigate`,()=>{window.__gamesPage?.cleanup(),window.__gamesPage=null,document.fullscreenElement&&document.exitFullscreen?.()})),x(po.find(e=>`#${e.id}`===window.location.hash)??po[0]),window.__gamesPage={cleanup:b}}typeof document<`u`&&(document.readyState===`loading`?document.addEventListener(`DOMContentLoaded`,mo):mo());