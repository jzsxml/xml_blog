import{createBar as e,createOverlay as t,createStage as n,useGameStyles as r}from"./shell-CKscAe9Z.js";var i=8,a=0,o=1,s=-1,c=[[-1,-1],[-1,0],[-1,1],[0,-1],[0,1],[1,-1],[1,0],[1,1]],l=[[100,-20,10,5,5,10,-20,100],[-20,-40,-5,-5,-5,-5,-40,-20],[10,-5,2,1,1,2,-5,10],[5,-5,1,0,0,1,-5,5],[5,-5,1,0,0,1,-5,5],[10,-5,2,1,1,2,-5,10],[-20,-40,-5,-5,-5,-5,-40,-20],[100,-20,10,5,5,10,-20,100]],u={easy:{label:`简单（随机走子）`,ai:`random`,hint:!0,undo:1/0,delay:250},medium:{label:`中等（贪心）`,ai:`greedy`,hint:!1,undo:3,delay:400},hard:{label:`困难（极小极大）`,ai:`minimax`,hint:!1,undo:0,delay:600}},d=`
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
`,f={id:`reversi`,name:`黑白棋`,desc:`八个方向夹住对方棋子即可翻面，最后子多者胜。`,tags:[`棋类`,`鼠标 / 触控`],how:[`你是黑棋，点棋盘上的小圆点落子，落子后八个方向被夹住的对方棋子都会翻成你的颜色`,`一方无子可下时自动过手，双方都无子可下就结算子数；棋子多的一方获胜`,`三档难度对应随机 / 贪心 / 极小极大三种 AI；简单难度可看提示，中等可悔棋 3 次，困难不可悔棋`],mount(f){r(`reversi`,d);let p=n(f),m=e([[`score`,`比分（● 黑 / ○ 白）`,`2 / 2`],[`turn`,`当前`,`你（黑）`],[`undo`,`可用悔棋`,`∞`]]),h=document.createElement(`select`);h.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(u).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,h.append(n)}),m.actions.append(h);let g=m.button(`提示`,()=>J()),_=m.button(`悔棋`,()=>Y());m.button(`重新开局`,()=>X(),{primary:!0}),p.append(m.element);let v=document.createElement(`div`);v.className=`g-reversi-board`,p.append(v);let y=document.createElement(`p`);y.className=`text-sm text-slate-500`,y.textContent=`你是黑棋，点小圆点落子`,p.append(y);let b=t(p),x=[],S=[],C=`easy`,w=o,T=[],E=[],D=1/0,O=!1,k=!1,A=null;for(let e=0;e<i;e++){let t=[];for(let n=0;n<i;n++){let r=document.createElement(`button`);r.type=`button`,r.className=`g-reversi-square`,r.addEventListener(`click`,()=>q(e,n)),v.append(r),t.push(r)}x.push(t)}let j=()=>u[C],M=(e,t)=>e>=0&&e<i&&t>=0&&t<i,N=e=>e.map(e=>e.slice()),P=()=>{let e=Array.from({length:i},()=>Array(i).fill(a));return e[3][3]=s,e[3][4]=o,e[4][3]=o,e[4][4]=s,e},F=(e,t,n,r)=>{if(e[t][n]!==a)return[];let i=[];return c.forEach(([a,o])=>{let s=[],c=t+a,l=n+o;for(;M(c,l)&&e[c][l]===-r;)s.push([c,l]),c+=a,l+=o;s.length>0&&M(c,l)&&e[c][l]===r&&i.push(...s)}),i},I=(e,t)=>{let n=[];for(let r=0;r<i;r++)for(let a=0;a<i;a++){let i=F(e,r,a,t);i.length>0&&n.push({row:r,column:a,flips:i})}return n},L=(e,t,n)=>{let r=N(e);return r[t.row][t.column]=n,t.flips.forEach(([e,t])=>{r[e][t]=n}),r},R=(e,t)=>e.flat().filter(e=>e===t).length,z=e=>{let t=0;for(let n=0;n<i;n++)for(let r=0;r<i;r++)e[n][r]===o?t+=l[n][r]:e[n][r]===s&&(t-=l[n][r]);return t+=(I(e,o).length-I(e,s).length)*3,t},B=(e,t,n,r,i)=>{let a=n?o:s,c=I(e,a);if(t===0)return z(e);if(c.length===0){if(I(e,-a).length===0){let t=R(e,o),n=R(e,s);return t>n?1e5:n>t?-1e5:0}return B(e,t-1,!n,r,i)}if(n){let n=-1/0;return c.forEach(o=>{n=Math.max(n,B(L(e,o,a),t-1,!1,r,i)),r=Math.max(r,n)}),n}let l=1/0;return c.forEach(n=>{l=Math.min(l,B(L(e,n,a),t-1,!0,r,i)),i=Math.min(i,l)}),l},V=()=>{let e=I(S,s);if(e.length===0)return null;if(j().ai===`random`){let t=e.filter(e=>e.row===0||e.row===7||e.column===0||e.column===7),n=Math.random()<.3&&t.length>0?t:e;return n[Math.floor(Math.random()*n.length)]}if(j().ai===`greedy`){let t=e.filter(e=>(e.row===0||e.row===7)&&(e.column===0||e.column===7));return t.length>0?t[0]:[...e].sort((e,t)=>t.flips.length-e.flips.length)[0]}let t=1/0,n=[];return e.forEach(e=>{let r=B(L(S,e,s),2,!0,-1/0,1/0);r<t?(t=r,n=[e]):r===t&&n.push(e)}),n[Math.floor(Math.random()*n.length)]},H=()=>{let e=new Set(T.map(e=>`${e.row},${e.column}`));for(let t=0;t<i;t++)for(let n=0;n<i;n++){let r=x[t][n];if(r.className=`g-reversi-square`,r.replaceChildren(),!O&&!k&&w===o&&e.has(`${t},${n}`)&&r.classList.add(`is-legal`),A&&A.row===t&&A.column===n&&r.classList.add(`is-hint`),S[t][n]!==a){let e=document.createElement(`span`);e.className=`g-reversi-disc ${S[t][n]===o?`is-black`:`is-white`}`,r.append(e)}}m.set(`score`,`${R(S,o)} / ${R(S,s)}`),m.set(`turn`,O?`本局结束`:w===o?`你（黑）`:k?`AI 思考中…`:`AI（白）`),m.set(`undo`,j().undo===1/0?`∞`:String(Math.max(0,D))),_.disabled=j().undo===0||E.length===0||D<=0||k||O,_.classList.toggle(`opacity-50`,_.disabled),g.classList.toggle(`hidden`,!j().hint),g.disabled=O||k||w!==o},U=()=>{O=!0,T=[],A=null;let e=R(S,o),t=R(S,s),n=e>t?`你赢了 🎉`:t>e?`AI 获胜`:`平局`;y.textContent=`${n}　黑 ${e} ： 白 ${t}`,b.show({heading:n,message:`黑 ${e} 子，白 ${t} 子。`,label:`再来一局`,onAction:()=>X()}),H()},W=()=>{A=null;let e=w,t=-e;if(I(S,t).length>0){w=t,w===s?K():G();return}if(I(S,e).length===0){U();return}y.textContent=t===s?`AI 无子可下，过手给你`:`你无子可下，过手给 AI`,e===s?K():G()},G=()=>{if(w=o,k=!1,T=I(S,o),T.length===0){if(I(S,s).length===0){U();return}y.textContent=`你无子可下，过手给 AI`,K();return}y.textContent=`轮到你了，点小圆点落子`,H()},K=()=>{w=s,k=!0,T=[],A=null,y.textContent=`AI 思考中…`,H(),window.setTimeout(()=>{if(O)return;let e=V();if(!e){W();return}S=L(S,e,s),k=!1,W()},j().delay)},q=(e,t)=>{if(O||k||w!==o)return;let n=T.find(n=>n.row===e&&n.column===t);n&&(E.push(N(S)),S=L(S,n,o),W())},J=()=>{!j().hint||O||k||w!==o||T.length===0||(A=T.filter(e=>(e.row===0||e.row===7)&&(e.column===0||e.column===7))[0]??[...T].sort((e,t)=>t.flips.length-e.flips.length)[0],y.textContent=`黄色方框是推荐落点（优先占角、其次多吃子）`,H())},Y=()=>{j().undo===0||D<=0||E.length===0||k||O||(S=E.pop(),D=j().undo===1/0?1/0:D-1,A=null,O=!1,w=o,b.hide(),G())},X=()=>{C=u[h.value]?h.value:`easy`,S=P(),w=o,T=[],E=[],O=!1,k=!1,A=null,D=j().undo,b.hide(),G()};return h.addEventListener(`change`,()=>X()),X(),()=>{}}};export{f as default};