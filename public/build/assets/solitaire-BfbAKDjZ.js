import{createBar as e,createOverlay as t,createStage as n,useGameStyles as r}from"./shell-CKscAe9Z.js";var i=[`♠`,`♥`,`♦`,`♣`],a=[1,2],o=[1,2,3,4,5,6,7,8,9,10,11,12,13],s={1:`A`,11:`J`,12:`Q`,13:`K`},c={easy:{label:`简单（抽 1 张 · 无限悔棋 · 有提示）`,drawCount:1,undos:1/0,hints:!0},medium:{label:`中等（抽 1 张 · 5 次悔棋）`,drawCount:1,undos:5,hints:!0},hard:{label:`困难（抽 3 张 · 不可悔棋）`,drawCount:3,undos:0,hints:!1}},l=`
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
`,u={id:`solitaire`,name:`纸牌接龙`,desc:`经典克朗代克接龙：把四花色从 A 到 K 全部收上基牌堆。`,tags:[`牌类`,`鼠标 / 触控`],how:[`点左上角的牌堆抽牌（困难模式每次抽 3 张），抽完后点空位会把废牌堆翻转回收`,`点一张明牌选中它，再点目标牌堆即可移动：牌堆要求红黑交替且点数递减，空列只能放 K`,`四堆基牌从 A 开始同花逐级叠到 K；52 张全部收上去即通关。三档难度对应抽牌数与悔棋次数`],mount(u){r(`solitaire`,l);let d=n(u),f=e([[`moves`,`步数`,0],[`foundation`,`已收牌`,`0 / 52`],[`undo`,`可用悔棋`,`∞`],[`level`,`难度`,c.easy.label]]),p=document.createElement(`select`);p.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(c).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,p.append(n)}),f.actions.append(p);let m=f.button(`提示`,()=>U()),h=f.button(`悔棋`,()=>V());f.button(`重新发牌`,()=>k(),{primary:!0}),d.append(f.element);let g=document.createElement(`div`);g.className=`grid w-full max-w-3xl grid-cols-6 gap-3`,d.append(g);let _=document.createElement(`button`);_.type=`button`,_.className=`g-solitaire-slot`,_.textContent=`↻`,_.addEventListener(`click`,()=>B());let v=document.createElement(`div`);v.className=`g-solitaire-slot`,g.append(_,v);let y=[];for(let e=0;e<4;e++){let t=document.createElement(`button`);t.type=`button`,t.className=`g-solitaire-slot`,t.textContent=i[e],t.addEventListener(`click`,()=>z(e)),g.append(t),y.push(t)}let b=document.createElement(`div`);b.className=`grid w-full max-w-3xl grid-cols-7 gap-3`,d.append(b);let x=document.createElement(`p`);x.className=`text-sm text-slate-500`,x.textContent=`点牌堆抽牌，点明牌选中后再点目标牌堆移动`,d.append(x);let S=t(d),C=[],w=null;for(let e=0;e<7;e++){let t=document.createElement(`div`);t.className=`g-solitaire-column`,t.addEventListener(`click`,t=>{t.target.closest(`.g-solitaire-card`)||R({type:`tableau`,column:e})}),b.append(t),C.push(t)}let T=e=>a.includes(e),E=e=>s[e]??String(e),D=e=>{let t=e.slice();for(let e=t.length-1;e>0;e--){let n=Math.floor(Math.random()*(e+1));[t[e],t[n]]=[t[n],t[e]]}return t},O=()=>{let e=[];for(let t=0;t<4;t++)o.forEach(n=>e.push({suit:t,rank:n,faceUp:!1}));return D(e)},k=()=>{let e=c[p.value]??c.easy;w={level:p.value,tableau:Array.from({length:7},()=>[]),foundations:Array.from({length:4},()=>[]),stock:[],waste:[],drawCount:e.drawCount,undosLeft:e.undos,undoStack:[],selected:null,selectedFrom:null,moves:0,startedAt:Date.now()};let t=O(),n=0;for(let e=0;e<7;e++)for(let r=0;r<=e;r++){let i=t[n++];i.faceUp=r===e,w.tableau[e].push(i)}for(;n<52;)w.stock.push(t[n++]);S.hide(),x.textContent=e.hints?`点牌堆抽牌，卡住了可以用「提示」`:`点牌堆抽牌，点明牌选中后再点目标牌堆移动`,j()},A=(e,t,{draggableCard:n=!1}={})=>{let r=document.createElement(`div`);if(r.className=`g-solitaire-card`,!e.faceUp)r.classList.add(`is-back`),r.style.height=`1rem`;else{r.classList.add(T(e.suit)?`is-red`:`is-black`),r.style.height=`1rem`,r.style.paddingBottom=`130%`;let a=document.createElement(`span`);a.className=`corner`,a.innerHTML=`<span>${E(e.rank)}</span><span>${i[e.suit]}</span>`;let o=document.createElement(`span`);o.className=`corner is-bottom`,o.innerHTML=`<span>${E(e.rank)}</span><span>${i[e.suit]}</span>`,r.append(a,o),w.selected===e&&r.classList.add(`is-selected`),n&&(r.style.cursor=`pointer`),r.addEventListener(`click`,n=>{n.stopPropagation(),L(e,t)})}return r},j=()=>{let e=c[w.level];if(_.replaceChildren(),_.textContent=w.stock.length>0?``:`↻`,w.stock.length>0){let e=document.createElement(`div`);e.className=`g-solitaire-card is-back`,e.style.height=`1rem`,e.style.paddingBottom=`130%`,_.append(e)}if(v.replaceChildren(),w.waste.length>0){let e=w.waste[w.waste.length-1];v.append(A(e,{type:`waste`},{draggableCard:!0}))}y.forEach((e,t)=>{if(e.replaceChildren(),w.foundations[t].length>0){let n=w.foundations[t];e.append(A(n[n.length-1],{type:`foundation`,index:t}))}else e.textContent=i[t]}),C.forEach((e,t)=>{e.replaceChildren(...w.tableau[t].map((e,n)=>A(e,{type:`tableau`,column:t,index:n},{draggableCard:e.faceUp}))),e.style.display=`flex`,e.style.flexDirection=`column`,e.style.gap=`0.15rem`});let t=w.foundations.reduce((e,t)=>e+t.length,0);if(f.set(`moves`,w.moves),f.set(`foundation`,`${t} / 52`),f.set(`undo`,e.undos===1/0?`∞`:String(w.undosLeft)),f.set(`level`,e.label),h.disabled=e.undos===0||w.undoStack.length===0||w.undosLeft<=0,h.classList.toggle(`opacity-50`,h.disabled),m.classList.toggle(`hidden`,!e.hints),t===52){let e=Math.round((Date.now()-w.startedAt)/1e3);S.show({heading:`接龙完成 🎉`,message:`用时 ${Math.floor(e/60)} 分 ${e%60} 秒，共 ${w.moves} 步。`,label:`再来一局`,onAction:()=>k()})}},M=e=>{w.undoStack.push(e),w.undosLeft!==1/0&&(w.undosLeft=Math.max(0,w.undosLeft-1))},N=(e,t)=>{let n=w.foundations[t];if(n.length===0)return e.rank===1;let r=n[n.length-1];return r.suit===e.suit&&r.rank===e.rank-1},P=(e,t)=>{let n=w.tableau[t];if(n.length===0)return e.rank===13;let r=n[n.length-1];return r.faceUp&&T(e.suit)!==T(r.suit)&&r.rank===e.rank+1},F=(e,t)=>{if(!e||e.type!==`tableau`)return[t];let n=w.tableau[e.column],r=n.indexOf(t);return r<0?[]:n.slice(r)},I=(e,t,n)=>{let r=F(e,t);if(r.length===0)return!1;if(n.type===`foundation`){if(r.length>1||!N(t,n.index))return!1;w.foundations[n.index].push(t),e.type===`tableau`?w.tableau[e.column].pop():e.type===`waste`?w.waste.pop():e.type===`foundation`&&w.foundations[e.index].pop()}else{if(!P(t,n.column)||e.type===`tableau`&&e.column===n.column)return!1;w.tableau[n.column].push(...r),e.type===`tableau`?w.tableau[e.column].splice(w.tableau[e.column].length-r.length,r.length):e.type===`waste`?w.waste.pop():e.type===`foundation`&&w.foundations[e.index].pop()}if(e.type===`tableau`){let t=w.tableau[e.column];t.length>0&&!t[t.length-1].faceUp&&(t[t.length-1].faceUp=!0)}return w.moves+=1,M({type:`move`,from:JSON.parse(JSON.stringify(e)),to:JSON.parse(JSON.stringify(n)),count:r.length}),!0},L=(e,t)=>{if(e.faceUp){if(w.selected){let e=t.type===`tableau`?{type:`tableau`,column:t.column}:t.type===`foundation`?{type:`foundation`,index:t.index}:null;if(e&&I(w.selectedFrom,w.selected,e)){w.selected=null,w.selectedFrom=null,x.textContent=`移动完成`,j();return}w.selected=null,w.selectedFrom=null,j()}w.selected=e,w.selectedFrom=t,j()}},R=e=>{if(w.selected){if(I(w.selectedFrom,w.selected,e)){w.selected=null,w.selectedFrom=null,x.textContent=`移动完成`,j();return}e.type===`tableau`&&(w.selected=null,w.selectedFrom=null,j())}},z=e=>{if(!w.selected){let t=w.waste[w.waste.length-1];t&&N(t,e)&&(I({type:`waste`},t,{type:`foundation`,index:e}),j());return}R({type:`foundation`,index:e})},B=()=>{if(w.stock.length===0){if(w.waste.length===0)return;w.stock=w.waste.reverse(),w.waste=[],w.stock.forEach(e=>{e.faceUp=!1}),M({type:`recycle`}),x.textContent=`废牌堆已回收`}else{let e=Math.min(w.drawCount,w.stock.length),t=w.stock.splice(-e);t.forEach(e=>{e.faceUp=!0}),w.waste.push(...t),w.moves+=1,M({type:`draw`,count:t.length})}j()},V=()=>{if(c[w.level].undos===0||w.undoStack.length===0||w.undosLeft<=0)return;let e=w.undoStack.pop();if(w.undosLeft!==1/0&&(w.undosLeft+=1),e.type===`draw`){let t=w.waste.splice(w.waste.length-e.count,e.count);t.reverse().forEach(e=>{e.faceUp=!1}),w.stock.push(...t)}else if(e.type===`recycle`){let e=w.stock.splice(0);e.forEach(e=>{e.faceUp=!0}),w.waste=e.reverse()}else if(e.type===`move`){let t=[];if(t=e.to.type===`foundation`?w.foundations[e.to.index].splice(-1):w.tableau[e.to.column].splice(-e.count),e.from.type===`foundation`)w.foundations[e.from.index].push(...t);else if(e.from.type===`waste`)w.waste.push(...t);else{w.tableau[e.from.column].push(...t);let n=w.tableau[e.from.column];n.length>0&&!n[n.length-1].faceUp&&(n[n.length-1].faceUp=!0)}}x.textContent=`已撤销上一步`,j()},H=()=>{let e=w.waste[w.waste.length-1]??null;for(let t=0;t<4;t++){if(e&&N(e,t))return{card:e,from:{type:`waste`}};let n=w.foundations[t];if(n.length===0)continue;let r=n[n.length-1];for(let e=0;e<7;e++){let n=w.tableau[e];if((n.length!==0||r.rank!==13)&&n.length>0&&n[n.length-1].faceUp&&T(r.suit)!==T(n[n.length-1].suit)&&n[n.length-1].rank===r.rank+1)return{card:r,from:{type:`foundation`,index:t}}}}for(let e=0;e<7;e++){let t=w.tableau[e];for(let n=t.length-1;n>=0&&t[n].faceUp;n--){let r=t[n];for(let t=0;t<4;t++)if(N(r,t))return{card:r,from:{type:`tableau`,column:e,index:n}};for(let t=0;t<7;t++)if(t!==e&&P(r,t))return{card:r,from:{type:`tableau`,column:e,index:n}}}}if(e){for(let t=0;t<7;t++)if(P(e,t))return{card:e,from:{type:`waste`}}}return null},U=()=>{if(!c[w.level].hints)return;let e=H();if(!e){x.textContent=`暂时没有可走的牌，点牌堆继续抽牌吧`;return}w.selected=e.card,w.selectedFrom=e.from,x.textContent=`黄框提示：选中的这张牌可以移动`,j()};return p.addEventListener(`change`,()=>k()),k(),()=>{}}};export{u as default};