import{createBar as e,createOverlay as t,createStage as n,useGameStyles as r}from"./shell-CKscAe9Z.js";var i=[`♠`,`♥`,`♦`,`♣`],a=[`A`,`2`,`3`,`4`,`5`,`6`,`7`,`8`,`9`,`10`,`J`,`Q`,`K`],o={easy:{label:`简单（1000 筹码 / 最低 10）`,chips:1e3,minBet:10,hints:!0},medium:{label:`中等（500 筹码 / 最低 25）`,chips:500,minBet:25,hints:!1},hard:{label:`困难（200 筹码 / 最低 50）`,chips:200,minBet:50,hints:!1}},s=`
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
`,c={id:`blackjack`,name:`21 点`,desc:`经典的 21 点牌局：要牌、停牌或加倍，比谁更接近 21。`,tags:[`牌类`,`鼠标 / 触控`],how:[`先选难度并用「加注 / 减注」调整下注额，再点「发牌」开始`,`手牌点数尽量接近 21 但不超过：点「要牌」补牌、「停牌」交给庄家、「加倍」再压一倍只能再补一张`,`A 可算 11 或 1 点，两张牌凑成 21 即 Blackjack（按 3:2 赔付）；庄家未满 17 点必须继续补牌。全部是虚拟筹码，不涉及真钱`],mount(c){r(`blackjack`,s);let l=n(c),u=e([[`chips`,`筹码`,o.easy.chips],[`bet`,`当前下注`,o.easy.minBet],[`rounds`,`已玩局数`,0]]),d=document.createElement(`select`);d.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(o).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,d.append(n)}),u.actions.append(d),l.append(u.element);let f=document.createElement(`div`);f.className=`w-full max-w-xl space-y-2`;let p=document.createElement(`p`);p.className=`text-xs font-medium text-slate-400`,p.textContent=`庄家`;let m=document.createElement(`div`);m.className=`g-blackjack-hand`,f.append(p,m);let h=document.createElement(`div`);h.className=`w-full max-w-xl space-y-2`;let g=document.createElement(`p`);g.className=`text-xs font-medium text-slate-400`,g.textContent=`你的手牌`;let _=document.createElement(`div`);_.className=`g-blackjack-hand`,h.append(g,_),l.append(f,h);let v=document.createElement(`div`);v.className=`flex w-full max-w-xl flex-wrap items-center gap-2`;let y=(e,t=`tool-chip`)=>{let n=document.createElement(`button`);return n.type=`button`,n.className=t,n.textContent=e,v.append(n),n},b=y(`减注`),x=y(`加注`),S=y(`发牌`,`tool-btn`),C=y(`要牌`),w=y(`停牌`),T=y(`加倍`),E=y(`策略提示`);l.append(v);let D=document.createElement(`p`);D.className=`text-sm text-slate-500`,D.textContent=`调整下注后点「发牌」`,l.append(D);let O=t(l),k=`easy`,A=o.easy.chips,j=o.easy.minBet,M=[],N=[],P=[],F=`betting`,I=!0,L=0,R=()=>o[k],z=()=>{let e=[];i.forEach(t=>a.forEach(n=>e.push({suit:t,rank:n})));for(let t=e.length-1;t>0;t--){let n=Math.floor(Math.random()*(t+1));[e[t],e[n]]=[e[n],e[t]]}return e},B=()=>(M.length<20&&(M=z()),M.pop()),V=e=>e===`A`?11:[`K`,`Q`,`J`].includes(e)?10:parseInt(e,10),H=e=>{let t=e.reduce((e,t)=>e+V(t.rank),0),n=e.filter(e=>e.rank===`A`).length;for(;t>21&&n>0;)t-=10,--n;return t},U=e=>e.length===2&&H(e)===21,W=()=>{u.set(`chips`,A),u.set(`bet`,Math.min(j,Math.max(A,R().minBet))),u.set(`rounds`,L)},G=(e,t)=>{let n=document.createElement(`div`);if(n.className=`g-blackjack-card`,t)return n.classList.add(`is-back`),n;n.classList.add([`♥`,`♦`].includes(e.suit)?`is-red`:`is-black`);let r=document.createElement(`span`);r.className=`rank`,r.textContent=e.rank;let i=document.createElement(`span`);return i.className=`suit`,i.textContent=e.suit,n.append(r,i),n},K=()=>{m.replaceChildren(...P.map((e,t)=>G(e,I&&t===0))),_.replaceChildren(...N.map(e=>G(e,!1)));let e=I&&P.length>0?`(?)`:P.length>0?`(${H(P)})`:``;p.textContent=`庄家 ${e}`,g.textContent=N.length>0?`你的手牌 (${H(N)})`:`你的手牌`},q=e=>{F=e,b.disabled=F!==`betting`,x.disabled=F!==`betting`,S.disabled=F!==`betting`,C.disabled=F!==`playing`,w.disabled=F!==`playing`,T.disabled=!(F===`playing`&&N.length===2&&A>=j),E.disabled=!(R().hints&&F===`playing`),E.classList.toggle(`hidden`,!R().hints),[b,x,S,C,w,T].forEach(e=>{e.classList.toggle(`opacity-50`,e.disabled)})},J=()=>{let e=H(N),t=I?V(P[1]?.rank??`2`):H(P);return e>=17?`停牌`:e<=11||e>=12&&e<=16&&t>=7?`要牌`:e>=12&&e<=16&&t<=6?`停牌`:e<17?`要牌`:`停牌`},Y=e=>{I=!1,K(),q(`settled`),L+=1;let t=H(N),n=H(P),r=U(N),i=U(P),a=``,o=``,s=0;e?r&&i?(a=`平局`,o=`双方都是 Blackjack。`,s=j):r?(a=`Blackjack！`,o=`按 3:2 赔付。`,s=j+Math.floor(j*1.5)):(a=`庄家 Blackjack`,o=`这局你输了。`,s=0):t>21?(a=`爆点`,o=`你的点数超过 21。`):n>21?(a=`你赢了！`,o=`庄家爆点。`,s=j*2):t>n?(a=`你赢了！`,o=`${t} 比 ${n}。`,s=j*2):t<n?(a=`庄家胜`,o=`${n} 比 ${t}。`):(a=`平局`,o=`双方都是 ${t} 点，退还下注。`,s=j),A+=s,W();let c=A<R().minBet;O.show({heading:a,message:`${o}${c?` 筹码不够了，将开始新的一局。`:``}`,label:c?`重新开始`:`下一局`,onAction:()=>c?$():Q()}),D.textContent=`${a}　筹码 ${A}`},X=()=>{if(A<j){D.textContent=`筹码不足，先减少下注额。`;return}if(A-=j,N=[B(),B()],P=[B(),B()],I=!0,W(),K(),O.hide(),U(N)||U(P)){Y(!0);return}q(`playing`),D.textContent=`要牌、停牌或加倍`},Z=()=>{F===`playing`&&(N.push(B()),K(),T.disabled=!0,H(N)>21&&Y(!1))},ee=()=>{if(F===`playing`){for(I=!1;H(P)<17;)P.push(B());K(),Y(!1)}},te=()=>{if(!(F!==`playing`||N.length!==2||A<j)){if(A-=j,j*=2,W(),N.push(B()),K(),H(N)>21){Y(!1);return}for(I=!1;H(P)<17;)P.push(B());K(),Y(!1)}},Q=()=>{let e=R();A<e.minBet&&(A=e.chips),j=Math.min(Math.max(e.minBet,Math.min(j,A)),A),N=[],P=[],I=!0,O.hide(),W(),K(),q(`betting`),D.textContent=`调整下注后点「发牌」`},$=()=>{k=o[d.value]?d.value:`easy`,A=R().chips,j=R().minBet,L=0,M=z(),Q()};return x.addEventListener(`click`,()=>{j=Math.min(j+R().minBet,A),W()}),b.addEventListener(`click`,()=>{j=Math.max(j-R().minBet,R().minBet),W()}),S.addEventListener(`click`,()=>X()),C.addEventListener(`click`,()=>Z()),w.addEventListener(`click`,()=>ee()),T.addEventListener(`click`,()=>te()),E.addEventListener(`click`,()=>{D.textContent=`策略建议：${J()}（基于基本策略表）`}),d.addEventListener(`change`,()=>$()),$(),()=>{}}};export{c as default};