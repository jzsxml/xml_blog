import{createBar as e,createOverlay as t,createStage as n,useGameStyles as r}from"./shell-CKscAe9Z.js";var i=44,a=56,o=(()=>{let e=[];for(let t=1;t<=9;t++)e.push({id:`c${t}`,label:String(t),sub:`筒`,tone:`#0ea5e9`}),e.push({id:`b${t}`,label:String(t),sub:`竹`,tone:`#16a34a`}),e.push({id:`h${t}`,label:String(t),sub:`萬`,tone:`#dc2626`});return[[`we`,`E`],[`ws`,`S`],[`ww`,`W`],[`wn`,`N`]].forEach(([t,n])=>{e.push({id:t,label:n,sub:`風`,tone:`#4f46e5`})}),e.push({id:`dr`,label:`R`,sub:`龍`,tone:`#dc2626`}),e.push({id:`dg`,label:`G`,sub:`龍`,tone:`#16a34a`}),e.push({id:`dw`,label:`W`,sub:`龍`,tone:`#0f172a`}),e.push({id:`x1`,label:`★`,sub:`特`,tone:`#f59e0b`}),e.push({id:`x2`,label:`◆`,sub:`特`,tone:`#7c3aed`}),e})(),s=new Map(o.map(e=>[e.id,e])),c={easy:{label:`简单（72 张 · 无限提示悔棋）`,layout:`easy`,copies:2,hints:1/0,undos:1/0,reshuffles:2,timerSec:null},medium:{label:`中等（144 张 · 12 分钟）`,layout:`turtle`,copies:4,hints:3,undos:5,reshuffles:1,timerSec:720},hard:{label:`困难（144 张 · 8 分钟且超时判负）`,layout:`turtle`,copies:4,hints:0,undos:0,reshuffles:0,timerSec:480}},l=`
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
`,u={id:`mahjong-solitaire`,name:`麻将连连看`,desc:`点两张相同的可点麻将牌消除，清空整副牌即获胜。`,tags:[`消除`,`鼠标 / 触控`],how:[`只有「左右没有被同层牌压住、上方没有更高层的牌」的牌才能点，被压住的牌会显示得暗一些`,`先点一张牌，再点另一张同花色的可点牌即可消除；提示会高亮一对可消的牌`,`清空所有牌即获胜；三档难度分别是 72 张不限时 / 144 张 12 分钟 / 144 张 8 分钟且超时判负，并限制提示、悔棋与重排次数`],mount(u){r(`mahjong-solitaire`,l);let d=n(u),f=e([[`left`,`剩余张数`,0],[`pairs`,`已消对数`,0],[`time`,`剩余时间`,`不限时`],[`hint`,`提示`,`∞`]]),p=document.createElement(`select`);p.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(c).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,p.append(n)}),p.value=`easy`,f.actions.append(p);let m=f.button(`提示`,()=>K()),h=f.button(`悔棋`,()=>q()),g=f.button(`重排`,()=>J());f.button(`重新开局`,()=>Y(),{primary:!0}),d.append(f.element);let _=document.createElement(`div`);_.className=`g-mahjong-board`,d.append(_);let v=document.createElement(`p`);v.className=`text-sm text-slate-500`,v.textContent=`点两张相同的可点牌消除`,d.append(v);let y=t(d),b=[],x=null,S=`easy`,C=0,w=1/0,T=1/0,E=2,D=0,O=!1,k=null,A=null,j=(e,t)=>Array.from({length:t-e+1},(t,n)=>e+n),M=(e,t,n,r)=>n.forEach(n=>{e.push({x:n,y:t,z:r})}),N=()=>{let e=[];M(e,0,j(2,9),0),M(e,1,j(1,10),0),M(e,2,j(1,10),0),M(e,3,j(1,10),0),M(e,4,j(2,9),0),e.push({x:0,y:2,z:0}),e.push({x:11,y:2,z:0});for(let t=1;t<=3;t++)for(let n=3;n<=7;n++)e.push({x:n,y:t,z:1});for(let t=1;t<=3;t++)for(let n=4;n<=6;n++)e.push({x:n,y:t,z:2});return e},P=()=>{let e=[];M(e,0,j(1,12),0),M(e,1,j(3,10),0),M(e,2,j(2,11),0),M(e,3,j(1,12),0),M(e,4,j(1,12),0),M(e,5,j(2,11),0),M(e,6,j(3,10),0),M(e,7,j(1,12),0),e.push({x:0,y:3.5,z:0}),e.push({x:13,y:3.5,z:0}),e.push({x:14,y:3.5,z:0});for(let t=1;t<=6;t++)for(let n=4;n<=9;n++)e.push({x:n,y:t,z:1});for(let t=2;t<=5;t++)for(let n=5;n<=8;n++)e.push({x:n,y:t,z:2});for(let t=3;t<=4;t++)for(let n=6;n<=7;n++)e.push({x:n,y:t,z:3});return e.push({x:6.5,y:3.5,z:4}),e},F=e=>{let t=e.slice();for(let e=t.length-1;e>0;e--){let n=Math.floor(Math.random()*(e+1));[t[e],t[n]]=[t[n],t[e]]}return t},I=e=>{let t=b.some(t=>t!==e&&!t.removed&&t.z===e.z&&Math.abs(t.y-e.y)<1&&t.x<e.x&&t.x+1>e.x),n=b.some(t=>t!==e&&!t.removed&&t.z===e.z&&Math.abs(t.y-e.y)<1&&t.x>e.x&&t.x<e.x+1),r=b.some(t=>t!==e&&!t.removed&&t.z===e.z+1&&Math.abs(t.x-e.x)<1.5&&Math.abs(t.y-e.y)<1.5);return!t&&!n&&!r},L=()=>b.filter(e=>!e.removed),R=e=>{let t=e.element;if(e.removed){t.style.display=`none`;return}t.style.display=`grid`,t.classList.toggle(`is-blocked`,!I(e)),t.classList.toggle(`is-selected`,x===e),t.classList.toggle(`is-hint`,!!e.hinted)},z=()=>{b.forEach(R);let e=L().length;f.set(`left`,e),f.set(`pairs`,C),f.set(`time`,c[S].timerSec===null?`不限时`:`${Math.floor(D/60)}:${String(D%60).padStart(2,`0`)}`),f.set(`hint`,w===1/0?`∞`:String(w)),h.disabled=c[S].undos===0||T<=0||B.length===0,h.classList.toggle(`opacity-50`,h.disabled),g.disabled=E<=0,g.classList.toggle(`opacity-50`,g.disabled),m.disabled=w<=0,m.classList.toggle(`opacity-50`,m.disabled),m.classList.toggle(`hidden`,c[S].hints===0)},B=[],V=()=>{let e=L().filter(I);for(let t=0;t<e.length;t++)for(let n=t+1;n<e.length;n++)if(e[t].face===e[n].face)return[e[t],e[n]];return null},H=(e,t)=>{O=!0,window.clearInterval(k),y.show({heading:e?`全部消完 🎉`:`没有可消的牌了`,message:t,label:e?`再来一局`:`重新开局`,onAction:()=>Y()})},U=()=>L().length===0?(H(!0,`用了 ${C} 步消完，剩余提示 ${w===1/0?`∞`:w} 次。`),!0):!V()&&E<=0&&(H(!1,`还剩 ${L().length} 张牌，但已经找不到可消的一对了。`),!0),W=e=>{e.removed=!0,e.hinted=!1,R(e)},G=e=>{if(O||e.removed||!I(e))return;if(!x){x=e,z(),v.textContent=`再点一张相同的牌`;return}if(x===e){x=null,z();return}if(x.face!==e.face){x=e,z(),v.textContent=`两张牌不同，重新选了这一张`;return}let t=x;x=null,W(t),W(e),C+=1,B.push([t,e]),v.textContent=`消掉一对，还剩 ${L().length} 张`,z(),U()},K=()=>{if(O||w<=0)return;let e=V();if(!e){v.textContent=`没有可消的对子了，试试重排`;return}w=w===1/0?1/0:w-1,e.forEach(e=>{e.hinted=!0}),z(),v.textContent=`绿框是提示的一对`,window.clearTimeout(A),A=window.setTimeout(()=>{e.forEach(e=>{e.hinted=!1}),z()},1600)},q=()=>{O||c[S].undos===0||T<=0||B.length===0||(B.pop().forEach(e=>{e.removed=!1}),T=T===1/0?1/0:T-1,C=Math.max(0,C-1),v.textContent=`已撤销上一步`,z())},J=()=>{if(O||E<=0)return;let e=L(),t=F(e.map(e=>e.face));e.forEach((e,n)=>{e.face=t[n],e.element.querySelector(`.label`).textContent=s.get(e.face).label,e.element.querySelector(`.sub`).textContent=s.get(e.face).sub,e.element.querySelector(`.label`).style.color=s.get(e.face).tone}),--E,x=null,v.textContent=`已重新排布剩余的牌`,z(),!V()&&E<=0&&U()},Y=()=>{window.clearInterval(k),window.clearTimeout(A),S=c[p.value]?p.value:`easy`;let e=c[S],t=e.layout===`easy`?N():P(),n=F(o.flatMap(t=>Array.from({length:e.copies},()=>t.id))),r=t.length,l=F(n.slice(0,r));b=[],x=null,C=0,B=[],O=!1,w=e.hints,T=e.undos,E=e.reshuffles,D=e.timerSec??0;let u=Math.min(...t.map(e=>e.x)),d=Math.max(...t.map(e=>e.x)),f=Math.max(...t.map(e=>e.y));_.replaceChildren(),_.style.width=`${(d-u+2)*i}px`,_.style.height=`${(f+1)*a}px`,_.style.maxWidth=`100%`,t.forEach((e,t)=>{let n=l[t%l.length],r=s.get(n),o=document.createElement(`button`);o.type=`button`,o.className=`g-mahjong-tile`,o.style.width=`42px`,o.style.height=`50px`,o.style.left=`${(e.x-u)*i}px`,o.style.top=`${e.y*a-e.z*6}px`,o.style.zIndex=String(10+e.z*10+Math.round(e.y));let c=document.createElement(`span`);c.className=`label`,c.textContent=r.label,c.style.color=r.tone;let d=document.createElement(`span`);d.className=`sub`,d.textContent=r.sub,o.append(c,d);let f={...e,face:n,element:o,removed:!1,hinted:!1};o.addEventListener(`click`,()=>G(f)),_.append(o),b.push(f)}),y.hide(),v.textContent=`点两张相同的可点牌消除`,z(),e.timerSec!==null&&(k=window.setInterval(()=>{--D,z(),D<=0&&H(!1,`时间到，未能清空牌局。`)},1e3))};return p.addEventListener(`change`,()=>Y()),Y(),()=>{window.clearInterval(k),window.clearTimeout(A)}}};export{u as default};