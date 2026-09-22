import{createBar as e,createOverlay as t,createStage as n,useGameStyles as r}from"./shell-CKscAe9Z.js";var i=6,a=7,o=`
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
`,s={id:`connect-four`,name:`四子棋`,desc:`双方轮流落子，最先在任意方向连成四子的一方获胜。`,tags:[`对弈`,`鼠标 / 触控`],how:[`棋盘 6×7，双方轮流点空格落子（与原实现一致，点任意空格都可以，不受重力限制）`,`横、竖、斜任意方向先连成 4 子即获胜，42 格填满仍未连成算平局`,`可以切换「人机对战」，电脑会优先补自己的连线并封堵你的四连`],mount(s){r(`connect-four`,o);let c=n(s),l=e([[`turn`,`当前落子`,`黄方（先手）`],[`steps`,`已落子`,0],[`score`,`比分（黄 : 红）`,`0 : 0`]]),u=l.button(`人机对战`,()=>D());l.button(`重新开始`,()=>O(),{primary:!0}),c.append(l.element);let d=document.createElement(`div`);d.className=`g-connect-four-board`,c.append(d);let f=document.createElement(`p`);f.className=`text-sm text-slate-500`,f.textContent=`黄方先手，点击任意一列落子（棋子会落到最底）`,c.append(f);let p=t(c),m=[],h=[],g=1,_=0,v=!1,y=!1,b={1:0,2:0};for(let e=0;e<i;e++){let t=[];for(let n=0;n<a;n++){let r=document.createElement(`button`);r.type=`button`,r.className=`g-connect-four-cell`,r.addEventListener(`click`,()=>T(e,n)),d.append(r),t.push(r)}m.push(t)}let x=(e,t)=>{let n=h[e][t],r=m[e][t];r.classList.toggle(`is-p1`,n===1),r.classList.toggle(`is-p2`,n===2)},S=(e,t,n)=>{for(let[r,o]of[[0,1],[1,0],[1,1],[1,-1]]){let s=[[e,t]];if([[r,o],[-r,-o]].forEach(([r,o])=>{let c=e+r,l=t+o;for(;c>=0&&c<i&&l>=0&&l<a&&h[c][l]===n;)s.push([c,l]),c+=r,l+=o}),s.length>=4)return s}return null},C=(e,t)=>{v=!0,t&&t.forEach(([e,t])=>m[e][t].classList.add(`is-win`));let n=e===1?`黄方`:`红方`;(e===1||e===2)&&(b[e]+=1),l.set(`score`,`${b[1]} : ${b[2]}`),l.set(`turn`,`本局结束`),f.textContent=t?`${n}连成四子获胜！`:`棋盘填满，平局`,p.show({heading:t?`${n}获胜 🎉`:`平局`,message:t?`${n}先连成了四个，比分 ${b[1]} : ${b[2]}。`:`棋盘已满，比分 ${b[1]} : ${b[2]}。`,label:`再来一局`,onAction:()=>O()})},w=e=>{for(let t=5;t>=0;t--)if(h[t][e]===-1)return t;return-1},T=(e,t)=>{if(v)return;let n=w(t);if(n===-1){f.textContent=`这一列已经满了，换一列试试`;return}h[n][t]=g,_+=1,x(n,t),l.set(`steps`,_);let r=S(n,t,g);if(r){C(g,r);return}if(_===42){C(0,null);return}g=g===1?2:1,l.set(`turn`,g===1?`黄方`:`红方`),y&&g===2?(f.textContent=`电脑思考中…`,window.setTimeout(()=>{if(!v){let e=E();e&&T(e.row,e.column)}},320)):f.textContent=`轮到${g===1?`黄方`:`红方`}落子`},E=()=>{let e=[];for(let t=0;t<a;t++){let n=w(t);n!==-1&&e.push({row:n,column:t})}if(e.length===0)return null;let t=t=>e.find(({row:e,column:n})=>{h[e][n]=t;let r=S(e,n,t);return h[e][n]=-1,!!r}),n=t(2);if(n)return n;let r=t(1);if(r)return r;let i=e=>Math.abs(e.column-3);return e.sort((e,t)=>i(e)-i(t))[0]},D=()=>{y=!y,u.textContent=y?`双人对战`:`人机对战`,O()},O=()=>{h=Array.from({length:i},()=>Array(a).fill(-1)),g=1,_=0,v=!1,p.hide(),m.flat().forEach(e=>e.classList.remove(`is-p1`,`is-p2`,`is-win`)),l.set(`turn`,`黄方（先手）`),l.set(`steps`,0),l.set(`score`,`${b[1]} : ${b[2]}`),f.textContent=y?`你执黄方先手`:`黄方先手，点击任意一列落子（棋子会落到最底）`};return O(),()=>{}}};export{s as default};