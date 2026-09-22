import{createBar as e,createOverlay as t,createStage as n,useGameStyles as r}from"./shell-CKscAe9Z.js";var i={easy:{size:4,boxRows:2,boxCols:2,cluesMin:8,cluesMax:10,checkBox:!1,label:`简单 4×4`},medium:{size:6,boxRows:2,boxCols:3,cluesMin:18,cluesMax:22,checkBox:!0,label:`中等 6×6`},hard:{size:9,boxRows:3,boxCols:3,cluesMin:25,cluesMax:28,checkBox:!0,label:`困难 9×9`}},a=`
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
`,o={id:`sudoku`,name:`数独`,desc:`按行、列与宫格的规则填满数字，三档难度可选。`,tags:[`解谜`,`键盘 / 触控`],how:[`点任意空格选中，再用键盘数字键或下方数字键盘填入 1-N（N 由棋盘尺寸决定）`,`行、列（中等与困难还要看宫格）里出现相同数字会标红提醒；方向键可以移动选中的格子`,`把全部格子填满且无冲突即通关，用时与难度会显示在状态条上`],mount(o){r(`sudoku`,a);let s=n(o),c=e([[`level`,`难度`,i.easy.label],[`time`,`用时`,`0:00`],[`empty`,`剩余空格`,0]]),l=document.createElement(`select`);l.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(i).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,l.append(n)}),c.actions.append(l),c.button(`换一题`,()=>I(),{primary:!0}),s.append(c.element);let u=document.createElement(`div`);u.className=`g-sudoku-board`,s.append(u);let d=document.createElement(`div`);d.className=`g-sudoku-pad`,s.append(d);let f=t(s),p=i.easy,m=4,h=[],g=[],_=[],v=[],y=null,b=0,x=null,S=`0:00`,C=[],w=e=>Array.from({length:e},()=>Array(e).fill(0)),T=(e,t,n,r)=>{for(let n=0;n<m;n++)if(e[t][n]===r)return!1;for(let t=0;t<m;t++)if(e[t][n]===r)return!1;if(p.checkBox){let i=Math.floor(t/p.boxRows)*p.boxRows,a=Math.floor(n/p.boxCols)*p.boxCols;for(let t=i;t<i+p.boxRows;t++)for(let n=a;n<a+p.boxCols;n++)if(e[t][n]===r)return!1}return!0},E=e=>{for(let t=0;t<m;t++)for(let n=0;n<m;n++){if(e[t][n]!==0)continue;let r=Array.from({length:m},(e,t)=>t+1).sort(()=>Math.random()-.5);for(let i of r)if(T(e,t,n,i)){if(e[t][n]=i,E(e))return!0;e[t][n]=0}return!1}return!0},D=(e,t)=>{let n=v[e][t];if(!n)return[];let r=[];for(let i=0;i<m;i++)i!==t&&v[e][i]===n&&r.push([e,i]);for(let i=0;i<m;i++)i!==e&&v[i][t]===n&&r.push([i,t]);if(p.checkBox){let i=Math.floor(e/p.boxRows)*p.boxRows,a=Math.floor(t/p.boxCols)*p.boxCols;for(let o=i;o<i+p.boxRows;o++)for(let i=a;i<a+p.boxCols;i++)(o!==e||i!==t)&&v[o][i]===n&&r.push([o,i])}return r},O=()=>{let e=0;for(let t=0;t<m;t++)for(let n=0;n<m;n++){let r=C[t*m+n],i=v[t][n],a=_[t][n],o=!a&&D(t,n).length>0;r.textContent=i===0?``:String(i),r.classList.toggle(`is-given`,a),r.classList.toggle(`is-conflict`,o),r.classList.toggle(`is-selected`,!!y&&y[0]===t&&y[1]===n),i===0&&(e+=1)}return c.set(`empty`,e),e},k=()=>{for(let e=0;e<m;e++)for(let t=0;t<m;t++)if(v[e][t]===0||D(e,t).length>0)return!1;return!0},A=()=>{k()&&(window.clearInterval(x),x=null,f.show({heading:`数独完成 🎉`,message:`${p.label} 用时 ${S}，换一题继续挑战吧。`,label:`换一题`,onAction:()=>I()}))},j=(e,t,n)=>{M(e,t)||(v[e][t]=n,O(),A())};function M(e,t){return _[e][t]}let N=(e,t)=>{_[e][t]||(y=[e,t],O())},P=()=>{d.replaceChildren();for(let e=1;e<=m;e++){let t=document.createElement(`button`);t.type=`button`,t.textContent=String(e),t.addEventListener(`click`,()=>{y&&j(y[0],y[1],e)}),d.append(t)}let e=document.createElement(`button`);e.type=`button`,e.textContent=`清空`,e.addEventListener(`click`,()=>{y&&j(y[0],y[1],0)}),d.append(e)},F=e=>{if(!y)return;let[t,n]=y;if(e.key>=`1`&&e.key<=`9`){let r=Number(e.key);r<=m&&(e.preventDefault(),j(t,n,r));return}if(e.key===`Backspace`||e.key===`Delete`){e.preventDefault(),j(t,n,0);return}let r={ArrowUp:[-1,0],ArrowDown:[1,0],ArrowLeft:[0,-1],ArrowRight:[0,1]}[e.key];if(!r)return;e.preventDefault();let[i,a]=[t+r[0],n+r[1]];for(;i>=0&&i<m&&a>=0&&a<m;){if(!_[i][a]){N(i,a);return}i+=r[0],a+=r[1]}},I=()=>{window.clearInterval(x),p=i[l.value]??i.easy,m=p.size,h=w(m),E(h),g=h.map(e=>e.slice()),_=g.map(e=>e.map(()=>!1));let e=p.cluesMin+Math.floor(Math.random()*(p.cluesMax-p.cluesMin+1)),t=[];for(let e=0;e<m;e++)for(let n=0;n<m;n++)t.push([e,n]);t.sort(()=>Math.random()-.5),t.slice(0,m*m-e).forEach(([e,t])=>{g[e][t]=null}),v=g.map((e,t)=>e.map((e,n)=>(_[t][n]=e!==null,e??0))),y=null,C.length=0,u.replaceChildren(),u.style.gridTemplateColumns=`repeat(${m}, minmax(0, 1fr))`;for(let e=0;e<m;e++)for(let t=0;t<m;t++){let n=document.createElement(`div`);n.className=`g-sudoku-cell`,(t+1)%p.boxCols===0&&t+1!==m&&n.classList.add(`is-edge-r`),(e+1)%p.boxRows===0&&e+1!==m&&n.classList.add(`is-edge-b`),n.addEventListener(`click`,()=>N(e,t)),u.append(n),C.push(n)}c.set(`level`,p.label),c.set(`time`,`0:00`),f.hide(),P(),O(),b=Date.now(),S=`0:00`,x=window.setInterval(()=>{let e=Math.floor((Date.now()-b)/1e3);S=`${Math.floor(e/60)}:${String(e%60).padStart(2,`0`)}`,c.set(`time`,S)},1e3)};return l.addEventListener(`change`,()=>I()),window.addEventListener(`keydown`,F),I(),()=>{window.removeEventListener(`keydown`,F),window.clearInterval(x)}}};export{o as default};