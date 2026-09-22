import{createBar as e,createOverlay as t,createStage as n,useGameStyles as r}from"./shell-CKscAe9Z.js";var i=10,a=[{id:`carrier`,name:`航母`,length:5},{id:`battleship`,name:`战列舰`,length:4},{id:`cruiser`,name:`巡洋舰`,length:3},{id:`submarine`,name:`潜艇`,length:3},{id:`destroyer`,name:`驱逐舰`,length:2}],o={easy:{label:`简单（随机射击）`},medium:{label:`中等（命中后追打四周）`},hard:{label:`困难（轴线补射 + 奇偶搜索）`}},s=`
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
`,c={id:`battleship`,name:`海战棋`,desc:`布阵后轮流开炮，先击沉对方全部舰船者获胜。`,tags:[`策略`,`鼠标 / 触控`],how:[`布阵阶段：点下方的舰船选中它，再点左边自己的海域放置；按 R 或点「旋转」切换横竖，双击已放的船可以拿回来`,`放好五艘船后点「开战」，然后点右侧敌方海域开炮：橙色是命中、红色是击沉、浅蓝是落空`,`先击沉对方全部舰船即获胜；三档难度对应 AI 的随机射击 / 命中后追打四周 / 轴线补射加奇偶搜索`],mount(c){r(`battleship`,s);let l=n(c),u=e([[`phase`,`阶段`,`布阵`],[`ships`,`我方存活`,a.length],[`enemy`,`敌方存活`,a.length],[`shots`,`我方开炮`,0]]),d=document.createElement(`select`);d.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(o).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,d.append(n)}),u.actions.append(d);let f=u.button(`旋转`,()=>ye()),p=u.button(`开战`,()=>be(),{primary:!0});u.button(`重新布阵`,()=>$(),{primary:!0}),l.append(u.element);let m=document.createElement(`div`);m.className=`flex w-full flex-wrap gap-2`,l.append(m);let h=document.createElement(`div`);h.className=`g-battleship-boards`;let g=document.createElement(`div`);g.className=`space-y-1.5`;let _=document.createElement(`p`);_.className=`text-xs font-medium text-slate-400`,_.textContent=`我方海域（布阵时点这里放船，双击拿回）`;let v=document.createElement(`div`);v.className=`g-battleship-board`,g.append(_,v);let y=document.createElement(`div`);y.className=`space-y-1.5`;let b=document.createElement(`p`);b.className=`text-xs font-medium text-slate-400`,b.textContent=`敌方海域（点格子开炮）`;let x=document.createElement(`div`);x.className=`g-battleship-board`,y.append(b,x),h.append(g,y),l.append(h);let S=document.createElement(`p`);S.className=`text-sm text-slate-500`,S.textContent=`点下方舰船，再点自己的海域放置`,l.append(S);let C=t(l),w=`easy`,T=`placement`,E=!0,D=a[0].id,O=!0,k=!1,A=null,j=0,M=[],N=[],P=[],F=[],I=[],L=[],R=[],z=[],B=0,V=[],H=[],U=()=>Array.from({length:i},()=>Array(i).fill(null)),W=(e,t)=>e>=0&&e<i&&t>=0&&t<i,ee=e=>{let t=e.slice();for(let e=t.length-1;e>0;e--){let n=Math.floor(Math.random()*(e+1));[t[e],t[n]]=[t[n],t[e]]}return t},G=(e,t,n,r)=>Array.from({length:n},(n,i)=>({row:r?e:e+i,column:r?t+i:t})),K=(e,t,n,r,i)=>G(t,n,r,i).every(t=>W(t.row,t.column)&&e[t.row][t.column]===null),q=(e,t)=>e.find(e=>e.id===t),J=(e,t,n,r,i,a)=>{if(!K(e,r,i,n.length,a))return!1;let o=G(r,i,n.length,a);return o.forEach(t=>{e[t.row][t.column]=n.id}),t.push({...n,cells:o,hits:0,sunk:!1}),!0},te=(e,t,n)=>{let r=t.findIndex(e=>e.id===n);r<0||(t[r].cells.forEach(t=>{e[t.row][t.column]=null}),t.splice(r,1))},ne=(e,t)=>{for(let t=0;t<i;t++)for(let n=0;n<i;n++)e[t][n]=null;t.length=0;for(let n of a){let r=!1;for(let a=0;a<400&&!r;a++)r=J(e,t,n,Math.floor(Math.random()*i),Math.floor(Math.random()*i),Math.random()<.5);if(!r)return!1}return!0},Y=e=>e.length>0&&e.every(e=>e.sunk),X=(e,t,n,r,i)=>{if(n[r][i]!==null)return null;let a=e[r][i];if(!a)return n[r][i]=`miss`,{result:`miss`,ship:null};n[r][i]=`hit`;let o=q(t,a);return o.hits+=1,o.hits>=o.length?(o.sunk=!0,o.cells.forEach(e=>{n[e.row][e.column]=`sunk`}),{result:`sunk`,ship:o}):{result:`hit`,ship:o}},re=()=>{R=[],z=[],B=Math.random()<.5?0:1},ie=(e,t)=>[{row:e-1,column:t},{row:e+1,column:t},{row:e,column:t-1},{row:e,column:t+1}].filter(e=>W(e.row,e.column)),ae=()=>{let e=[];for(let t=0;t<i;t++)for(let n=0;n<i;n++)L[t][n]===null&&e.push({row:t,column:n});return e},oe=(e,t)=>{ee(ie(e,t)).forEach(e=>{L[e.row][e.column]===null&&(R.some(t=>t.row===e.row&&t.column===e.column)||R.push(e))})},se=()=>{if(z.length<2)return null;let e=z.map(e=>e.row),t=z.map(e=>e.column),n=e.every(t=>t===e[0]),r=t.every(e=>e===t[0]);if(!n&&!r)return null;let i=[];if(n){let n=[...t].sort((e,t)=>e-t),r=n[0]-1,a=n[n.length-1]+1;W(e[0],r)&&L[e[0]][r]===null&&i.push({row:e[0],column:r}),W(e[0],a)&&L[e[0]][a]===null&&i.push({row:e[0],column:a})}else{let n=[...e].sort((e,t)=>e-t),r=n[0]-1,a=n[n.length-1]+1;W(r,t[0])&&L[r][t[0]]===null&&i.push({row:r,column:t[0]}),W(a,t[0])&&L[a][t[0]]===null&&i.push({row:a,column:t[0]})}return i.length>0?i[Math.floor(Math.random()*i.length)]:null},ce=()=>{let e=ae(),t=e.filter(e=>(e.row+e.column)%2===B),n=t.length>0?t:e;return n.length>0?n[Math.floor(Math.random()*n.length)]:null},le=()=>{let e=ae();return e.length>0?e[Math.floor(Math.random()*e.length)]:null},ue=()=>{if(w===`easy`)return le();if(R=R.filter(e=>L[e.row][e.column]===null),w===`hard`){let e=se();if(e)return e}for(;R.length>0;){let e=R.shift();if(L[e.row][e.column]===null)return e}return w===`hard`?ce():le()},de=(e,t,n)=>{w!==`easy`&&(n.result===`hit`?(z.push({row:e,column:t}),oe(e,t)):n.result===`sunk`&&(z=[],R=[]))},fe=()=>{let e=P.filter(e=>!e.sunk).length,t=F.filter(e=>!e.sunk).length;u.set(`phase`,T===`placement`?`布阵`:T===`combat`?O?`轮到你开炮`:`敌方回合`:`已结束`),u.set(`ships`,e),u.set(`enemy`,t),u.set(`shots`,j),p.disabled=T!==`placement`||P.length!==a.length,p.classList.toggle(`opacity-50`,p.disabled),f.disabled=T!==`placement`,f.classList.toggle(`opacity-50`,f.disabled)},Z=()=>{m.replaceChildren(...a.map(e=>{let t=!!q(P,e.id),n=document.createElement(`button`);n.type=`button`,n.className=`g-battleship-ship-chip${t?` is-placed`:``}${D===e.id?` is-selected`:``}`,n.disabled=t,n.dataset.shipId=e.id;let r=document.createElement(`span`);r.textContent=`${e.name}（${e.length}）`;let i=document.createElement(`span`);i.className=`flex gap-0.5`;for(let t=0;t<e.length;t++)i.append(document.createElement(`i`));return n.append(r,i),t||n.addEventListener(`click`,()=>{D=e.id,Z(),Q(),S.textContent=`已选${e.name}，点自己的海域放置（R 或「旋转」切换方向）`}),n}))},pe=()=>{if(T!==`placement`||!D||!A)return null;let e=a.find(e=>e.id===D);return e?{cells:G(A.row,A.column,e.length,E),valid:K(M,A.row,A.column,e.length,E)}:null},Q=()=>{let e=pe(),t=new Set((e?.cells??[]).filter(e=>W(e.row,e.column)).map(e=>`${e.row},${e.column}`));for(let n=0;n<i;n++)for(let r=0;r<i;r++){let i=V[n][r];i.className=`g-battleship-cell`;let a=L[n][r],o=M[n][r];a===`sunk`?i.classList.add(`is-sunk`):a===`hit`?i.classList.add(`is-hit`):a===`miss`?i.classList.add(`is-miss`):o&&i.classList.add(`is-ship`),t.has(`${n},${r}`)&&i.classList.add(e.valid?`is-preview-valid`:`is-preview-invalid`);let s=H[n][r];s.className=`g-battleship-cell`;let c=I[n][r];c===`sunk`?s.classList.add(`is-sunk`):c===`hit`?s.classList.add(`is-hit`):c===`miss`&&s.classList.add(`is-miss`)}fe()},me=e=>{T=`result`,O=!1,k=!1,Q(),C.show({heading:e?`全歼敌舰队 🎉`:`我方舰队被击沉`,message:`${e?`你把对方五艘舰船全部击沉`:`对方击沉了你全部舰船`}（开炮 ${j} 次），再来一局？`,label:`重新布阵`,onAction:()=>$()})},he=()=>Y(F)?(me(!0),!0):Y(P)?(me(!1),!0):!1,ge=()=>{k=!0,S.textContent=`敌方瞄准中…`,fe(),window.setTimeout(()=>{if(T!==`combat`)return;let e=ue();if(!e){k=!1,O=!0,S.textContent=`轮到你开炮`,Q();return}let t=X(M,P,L,e.row,e.column);de(e.row,e.column,t),t.result===`miss`?S.textContent=`敌方落空`:t.result===`hit`?S.textContent=`敌方命中了你的${t.ship.name}！`:S.textContent=`敌方击沉了你的${t.ship.name}！`,k=!1,Q(),!he()&&(O=!0,S.textContent=`轮到你开炮`,Q())},400+Math.floor(Math.random()*201))},_e=(e,t)=>{if(T!==`combat`||!O||k||I[e][t]!==null)return;let n=X(N,F,I,e,t);n&&(j+=1,n.result===`miss`?S.textContent=`落空`:n.result===`hit`?S.textContent=`命中${n.ship.name}！`:S.textContent=`击沉对方${n.ship.name}！`,Q(),!he()&&(O=!1,ge()))},ve=(e,t)=>{if(T!==`placement`||!D)return;let n=a.find(e=>e.id===D);if(!n||q(P,n.id))return;if(!K(M,e,t,n.length,E)){S.textContent=`这里放不下，换个位置或旋转方向`;return}J(M,P,n,e,t,E);let r=a.find(e=>!q(P,e.id));D=r?r.id:null,A=null,Z(),Q(),P.length===a.length?S.textContent=`五艘船就位，点「开战」开始对轰`:r&&(S.textContent=`接着放${r.name}（R 或「旋转」切方向）`)},ye=()=>{T===`placement`&&(E=!E,Q(),S.textContent=E?`方向：横向`:`方向：纵向`)},be=()=>{if(P.length!==a.length)return;let e=!1;for(let t=0;t<50&&!e;t++)e=ne(N,F);if(!e){S.textContent=`敌方布阵失败，请再点一次「开战」`;return}T=`combat`,O=!0,k=!1,D=null,A=null,j=0,S.textContent=`轮到你开炮：点右侧敌方海域`,Q()},$=()=>{w=o[d.value]?d.value:`easy`,T=`placement`,E=!0,D=a[0].id,O=!0,k=!1,A=null,j=0,M=U(),N=U(),P=[],F=[],I=U(),L=U(),re(),C.hide(),S.textContent=`点下方舰船，再点自己的海域放置`,Z(),Q()};for(let e=0;e<i;e++){let t=[],n=[];for(let r=0;r<i;r++){let i=document.createElement(`button`);i.type=`button`,i.className=`g-battleship-cell`,i.addEventListener(`click`,()=>ve(e,r)),i.addEventListener(`mouseenter`,()=>{T===`placement`&&D&&(A={row:e,column:r},Q())}),i.addEventListener(`dblclick`,()=>{if(T!==`placement`)return;let t=M[e][r];t&&(te(M,P,t),D=t,Z(),Q(),S.textContent=`把拿回的船重新放好`)}),v.append(i),t.push(i);let a=document.createElement(`button`);a.type=`button`,a.className=`g-battleship-cell`,a.addEventListener(`click`,()=>_e(e,r)),x.append(a),n.push(a)}V.push(t),H.push(n)}v.addEventListener(`mouseleave`,()=>{T===`placement`&&A&&(A=null,Q())});let xe=e=>{T===`placement`&&(e.key===`r`||e.key===`R`)&&(e.preventDefault(),ye())};return window.addEventListener(`keydown`,xe),d.addEventListener(`change`,()=>$()),$(),()=>{window.removeEventListener(`keydown`,xe)}}};export{c as default};