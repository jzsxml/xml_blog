import{createBar as e,createOverlay as t,createStage as n,useGameStyles as r}from"./shell-CKscAe9Z.js";var i={K:`♚`,Q:`♛`,R:`♜`,B:`♝`,N:`♞`,P:`♟`},a=[`a`,`b`,`c`,`d`,`e`,`f`,`g`,`h`],o={P:1,N:3,B:3,R:5,Q:9,K:0},s={K:`王`,Q:`后`,R:`车`,B:`象`,N:`马`,P:`兵`},c=`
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
`,l={id:`chess`,name:`国际象棋`,desc:`完整规则的象棋对局，可双人对战或挑战电脑。`,tags:[`棋类`,`鼠标 / 触控`],how:[`点自己的棋子，再点高亮的目标格落子；支持吃过路兵、王车易位与兵到底线升变`,`被将军时格子会红框提示，将杀或逼和会立即结算`,`默认人机对战（你执白，电脑用材料估值 + 深度 2 的极小极大），也可以切换成双人对战`],mount(l){r(`chess`,c);let u=n(l),d=e([[`turn`,`当前`,`白方走子`],[`white`,`白方战力`,39],[`black`,`黑方战力`,39],[`eaten`,`已吃子`,`—`]]),f=d.button(`双人对战`,()=>te());d.button(`重新开局`,()=>$(),{primary:!0}),u.append(d.element);let p=document.createElement(`div`);p.className=`g-chess-board`,u.append(p);let m=document.createElement(`p`);m.className=`text-sm text-slate-500`,m.textContent=`点自己的棋子选棋，再点目标格落子`,u.append(m);let h=t(u),g=[],_=[],v=[],y=`w`,b=null,x=[],S=`ai`,C={w:!1,b:!1},w={w:[!1,!1],b:[!1,!1]},T=null,E=!1,D=null,O=(e,t)=>e>=0&&e<8&&t>=0&&t<8,k=(e,t)=>O(e,t)?v[e][t]:null,A=()=>{v=[[{type:`R`,color:`b`},{type:`N`,color:`b`},{type:`B`,color:`b`},{type:`Q`,color:`b`},{type:`K`,color:`b`},{type:`B`,color:`b`},{type:`N`,color:`b`},{type:`R`,color:`b`}],Array.from({length:8},()=>({type:`P`,color:`b`})),...Array.from({length:4},()=>Array(8).fill(null)),Array.from({length:8},()=>({type:`P`,color:`w`})),[{type:`R`,color:`w`},{type:`N`,color:`w`},{type:`B`,color:`w`},{type:`Q`,color:`w`},{type:`K`,color:`w`},{type:`B`,color:`w`},{type:`N`,color:`w`},{type:`R`,color:`w`}]],y=`w`,b=null,x=[],C={w:!1,b:!1},w={w:[!1,!1],b:[!1,!1]},T=null,D=null,E=!1},j=e=>{for(let t=0;t<8;t++)for(let n=0;n<8;n++){let r=k(t,n);if(r&&r.type===`K`&&r.color===e)return[t,n]}return null},M=(e,t,n)=>{for(let r=0;r<8;r++)for(let i=0;i<8;i++){let a=k(r,i);if(a&&a.color===n&&N(r,i,!0).some(([n,r])=>n===e&&r===t))return!0}return!1},N=(e,t,n)=>{let r=k(e,t);if(!r)return[];let{type:i,color:a}=r,o=[],s=[[-1,0],[1,0],[0,-1],[0,1],[-1,-1],[-1,1],[1,-1],[1,1]],c=[[-2,-1],[-2,1],[-1,-2],[-1,2],[1,-2],[1,2],[2,-1],[2,1]],l=(e,t)=>{if(!O(e,t))return;let n=k(e,t);(!n||n.color!==a)&&o.push([e,t])},u=(n,r)=>{let i=e+n,s=t+r;for(;O(i,s);){let e=k(i,s);if(!e){o.push([i,s]),i+=n,s+=r;continue}e.color!==a&&o.push([i,s]);break}};if(i===`R`)[[-1,0],[1,0],[0,-1],[0,1]].forEach(([e,t])=>u(e,t));else if(i===`B`)[[-1,-1],[-1,1],[1,-1],[1,1]].forEach(([e,t])=>u(e,t));else if(i===`Q`)s.forEach(([e,t])=>u(e,t));else if(i===`N`)c.forEach(([n,r])=>l(e+n,t+r));else if(i===`K`){if(s.forEach(([n,r])=>l(e+n,t+r)),!n){let e=a===`w`?7:0,t=a===`w`?`b`:`w`,n=a===`w`?C.w:C.b,r=a===`w`?w.w:w.b;!n&&!r[0]&&!k(e,1)&&!k(e,2)&&!k(e,3)&&!M(e,4,t)&&!M(e,3,t)&&!M(e,2,t)&&o.push([e,2]),!n&&!r[1]&&!k(e,5)&&!k(e,6)&&!M(e,4,t)&&!M(e,5,t)&&!M(e,6,t)&&o.push([e,6])}}else if(i===`P`){let r=a===`w`?-1:1,i=a===`w`?6:1;n||k(e+r,t)||(o.push([e+r,t]),e===i&&!k(e+2*r,t)&&o.push([e+2*r,t])),[[e+r,t-1],[e+r,t+1]].forEach(([t,i])=>{if(!O(t,i))return;let s=k(t,i);s&&s.color!==a&&o.push([t,i]),!n&&T?.piece===`P`&&T.fromColumn===T.toColumn&&T.toRow===e&&T.fromRow===e+2*r&&T.toColumn===i&&o.push([t,i])})}return o},P=(e,t)=>{let n=k(e,t);if(!n||n.color!==y)return[];let r=N(e,t,!1),i=[],a=n.type===`K`?[e,t]:j(y);return r.forEach(([r,o])=>{let s=v[r][o],c=v[e][t];v[r][o]=c,v[e][t]=null;let l=null;n.type===`P`&&T?.piece===`P`&&T.fromColumn===T.toColumn&&T.toRow===e&&T.fromRow===e+(y===`w`?-2:2)&&T.toColumn===o&&(l=[T.toRow,T.toColumn],v[T.toRow][T.toColumn]=null);let u=null;if(n.type===`K`&&Math.abs(o-t)===2){let t=o===2?0:7,n=o===2?3:5;u={from:[e,t],to:[e,n],piece:v[e][t]},v[e][n]=v[e][t],v[e][t]=null}let d=n.type===`K`?r:a[0],f=n.type===`K`?o:a[1],p=M(d,f,y===`w`?`b`:`w`);v[e][t]=c,v[r][o]=s,l&&(v[l[0]][l[1]]={type:`P`,color:y===`w`?`b`:`w`}),u&&(v[u.from[0]][u.from[1]]=u.piece,v[u.to[0]][u.to[1]]=null),p||i.push([r,o])}),i},F=e=>{let t=[];for(let n=0;n<8;n++)for(let r=0;r<8;r++){let i=k(n,r);i&&i.color===e&&P(n,r).forEach(([e,i])=>t.push({from:[n,r],to:[e,i]}))}return t},I=e=>{let t=j(e);return!!t&&M(t[0],t[1],e===`w`?`b`:`w`)},L=e=>I(e)&&F(e).length===0,R=e=>!I(e)&&F(e).length===0,z=(e,t,n,r,i)=>{let a=v[e][t];if(!a||!P(e,t).some(([e,t])=>e===n&&t===r))return!1;if(T={piece:a.type,fromRow:e,fromColumn:t,toRow:n,toColumn:r},a.type===`K`&&(a.color===`w`?C.w=!0:C.b=!0,Math.abs(r-t)===2)){let t=r===2?0:7,n=r===2?3:5;v[e][n]=v[e][t],v[e][t]=null}if(a.type===`R`){let e=a.color===`w`?w.w:w.b;t===0&&(e[0]=!0),t===7&&(e[1]=!0)}a.type===`P`&&T.piece===`P`&&Math.abs(T.fromColumn-T.toColumn)===1&&T.toRow===e&&T.fromRow===e+(a.color===`w`?-2:2)&&T.toColumn===r&&(v[T.toRow][T.toColumn]=null);let o=i;return a.type===`P`&&(n===0||n===7)&&(o||=`Q`),v[n][r]=o?{type:o,color:a.color}:a,v[e][t]=null,y=y===`w`?`b`:`w`,!0},B=()=>v.map(e=>e.map(e=>e?{...e}:null)),V=()=>({kingMoved:{...C},rookMoved:{w:[...w.w],b:[...w.b]}}),H=(e,t,n,r)=>{v=e.map(e=>e.map(e=>e?{...e}:null)),C=t.kingMoved,w={w:[...t.rookMoved.w],b:[...t.rookMoved.b]},y=n,T=r},U=()=>{let e=0;for(let t=0;t<8;t++)for(let n=0;n<8;n++){let r=k(t,n);r&&(e+=r.color===`w`?o[r.type]:-o[r.type])}return e},W=(e,t,n,r)=>{if(e===0)return U();let i=r?`b`:`w`,a=F(i);if(a.length===0)return I(i)?r?-1e4:1e4:0;let o=B(),s=V(),c=y,l=T?{...T}:null;if(r){let r=-1/0;return a.forEach(i=>{z(i.from[0],i.from[1],i.to[0],i.to[1]);let a=W(e-1,t,n,!1);H(o,s,c,l),r=Math.max(r,a),t=Math.max(t,a)}),r}let u=1/0;return a.forEach(r=>{z(r.from[0],r.from[1],r.to[0],r.to[1]);let i=W(e-1,t,n,!0);H(o,s,c,l),u=Math.min(u,i),n=Math.min(n,i)}),u},G=e=>{let t=F(`b`);if(t.length===0)return null;let n=B(),r=V(),i=y,a=T?{...T}:null,o=-1/0,s=t[0];return t.forEach(t=>{z(t.from[0],t.from[1],t.to[0],t.to[1]);let c=-W(e-1,-1/0,1/0,!1);H(n,r,i,a),c>o&&(o=c,s=t)}),s},K=e=>v.flat().reduce((t,n)=>n&&n.color===e?t+o[n.type]:t,0),q=()=>{d.set(`turn`,E?`本局结束`:y===`w`?`白方走子`:S===`ai`?`电脑思考中…`:`黑方走子`),d.set(`white`,K(`w`)),d.set(`black`,K(`b`));let e=39-K(`w`)+39-K(`b`);d.set(`eaten`,e>0?`${e} 点`:`—`)},J=()=>{let e=j(y),t=e&&M(e[0],e[1],y===`w`?`b`:`w`),n=new Set(x.map(([e,t])=>`${e},${t}`));for(let r=0;r<8;r++)for(let a=0;a<8;a++){let o=g[r][a],s=_[r][a],c=k(r,a);o.className=`g-chess-square ${(r+a)%2==0?`is-light`:`is-dark`}`,s.className=`g-chess-piece${c?c.color===`w`?` is-white`:` is-black`:``}`,s.textContent=c?i[c.type]:``,b&&b[0]===r&&b[1]===a&&o.classList.add(`is-selected`),n.has(`${r},${a}`)&&o.classList.add(c?`is-target-capture`:`is-target`),e&&r===e[0]&&a===e[1]&&t&&o.classList.add(`is-check`),T&&(r===T.fromRow&&a===T.fromColumn||r===T.toRow&&a===T.toColumn)&&o.classList.add(`is-last`)}q()},Y=(e,t,n,r)=>{D={fromRow:e,fromColumn:t,toRow:n,toColumn:r};let a=v[e][t].color;h.show({heading:`选择升变的棋子`,message:`${a===`w`?`白`:`黑`}兵走到了底线，选一个棋子：`,label:`升变为后`,onAction:()=>X(`Q`)});let o=document.createElement(`div`);o.className=`mt-3 flex justify-center gap-2`,o.dataset.promotion=`1`,[`Q`,`R`,`B`,`N`].forEach(e=>{let t=document.createElement(`button`);t.type=`button`,t.className=`g-chess-promo ${a===`w`?`is-white-piece`:`is-black-piece`}`,t.textContent=i[e],t.title=s[e],t.addEventListener(`click`,()=>X(e)),o.append(t)}),h.element.querySelector(`.max-w-xs`)?.append(o)},X=e=>{if(!D)return;let{fromRow:t,fromColumn:n,toRow:r,toColumn:i}=D;D=null,z(t,n,r,i,e),b=null,x=[],J(),Q(`${Z({type:e},[t,n],[r,i])}（升变）`)},Z=(e,t,n,r=``)=>{let i=`${a[t[1]]}${8-t[0]}`,o=`${a[n[1]]}${8-n[0]}`;return`${r}${s[e.type]} ${i} → ${o}`},Q=e=>{if(L(`w`)){E=!0,J(),h.show({heading:`将杀！黑方获胜`,message:`白方被将杀。`,label:`再来一局`,onAction:()=>$()});return}if(L(`b`)){E=!0,J(),h.show({heading:`将杀！白方获胜 🎉`,message:`黑方被将杀。`,label:`再来一局`,onAction:()=>$()});return}if(R(y)){E=!0,J(),h.show({heading:`逼和`,message:`当前一方无子可动但未被将军，判和。`,label:`再来一局`,onAction:()=>$()});return}I(y)?m.textContent=e?`${e}，将军！`:`${y===`w`?`白方`:`黑方`}被将军！`:m.textContent=e??(y===`w`?`轮到白方走子`:`轮到黑方走子`),J(),S===`ai`&&y===`b`&&(m.textContent=`电脑思考中…`,window.setTimeout(()=>{if(E)return;let e=G(2);if(!e)return;let t=v[e.from[0]][e.from[1]],n=t.type===`P`&&(e.to[0]===0||e.to[0]===7)?`Q`:void 0;z(e.from[0],e.from[1],e.to[0],e.to[1],n),J(),Q(Z(t,e.from,e.to,`电脑走了 `))},300))},ee=(e,t)=>{if(E||D||S===`ai`&&y===`b`)return;if(b&&b[0]===e&&b[1]===t){b=null,x=[],m.textContent=`已取消选择`,J();return}if(b){let[n,r]=b;if(x.some(([n,r])=>n===e&&r===t)){let i=v[n][r];if(i.type===`P`&&(e===0||e===7)){Y(n,r,e,t);return}z(n,r,e,t),b=null,x=[],J(),Q(Z(i,[n,r],[e,t]));return}}let n=k(e,t);if(n&&n.color===y){b=[e,t],x=P(e,t);let r=`${a[t]}${8-e}`;m.textContent=x.length>0?`${s[n.type]}（${r}）可走 ${x.length} 步，点高亮格落子`:`${s[n.type]}（${r}）暂时没有可走的格子`,J();return}b=null,x=[],J()};for(let e=0;e<8;e++){let t=[],n=[];for(let r=0;r<8;r++){let i=document.createElement(`button`);if(i.type=`button`,i.className=`g-chess-square`,i.setAttribute(`aria-label`,`${a[r]}${8-e}`),i.addEventListener(`click`,()=>ee(e,r)),e===7){let e=document.createElement(`span`);e.className=`g-chess-coord is-file`,e.textContent=a[r],i.append(e)}if(r===0){let t=document.createElement(`span`);t.className=`g-chess-coord is-rank`,t.textContent=String(8-e),i.append(t)}let o=document.createElement(`span`);o.className=`g-chess-piece`,i.append(o),p.append(i),t.push(i),n.push(o)}g.push(t),_.push(n)}let te=()=>{S=S===`ai`?`friend`:`ai`,f.textContent=S===`ai`?`双人对战`:`人机对战`,$()},$=()=>{A(),h.hide(),h.element.querySelector(`[data-promotion]`)?.remove(),m.textContent=S===`ai`?`你执白，点棋子选棋`:`双人对战：白方先走`,J()};return $(),()=>{}}};export{l as default};