import{createBar as e,createOverlay as t,createStage as n,useGameStyles as r}from"./shell-CKscAe9Z.js";var i=8,a={easy:{label:`简单（随机）`,depth:0},medium:{label:`中等（深度 2）`,depth:2},hard:{label:`困难（深度 4）`,depth:4}},o=`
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
`,s={id:`checkers`,name:`国际跳棋`,desc:`美式跳棋：斜走一格、跳吃对方棋子，走到对方底线升王。`,tags:[`棋类`,`鼠标 / 触控`],how:[`你是红方，点自己的棋子再点目标格落子；只能沿斜线走一格，跳吃时越过对方棋子落到它后面的空格`,`可以连吃多颗（原实现是可吃可不吃），走到对方底线即升王，王可以四个斜向移动与跳吃`,`吃光对方所有棋子或让对方无子可走即获胜；同一局面重复三次判和。三档难度对应随机 / 深度 2 / 深度 4 的 AI`],mount(s){r(`checkers`,o);let c=n(s),l=e([[`red`,`红方（你）`,12],[`black`,`黑方（AI）`,12],[`turn`,`当前`,`你`]]),u=document.createElement(`select`);u.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(a).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,u.append(n)}),l.actions.append(u),l.button(`重新开局`,()=>q(),{primary:!0}),c.append(l.element);let d=document.createElement(`div`);d.className=`g-checkers-board`,c.append(d);let f=document.createElement(`p`);f.className=`text-sm text-slate-500`,f.textContent=`你是红方，点自己的棋子开始`,c.append(f);let p=t(c),m=[],h=`easy`,g=1,_=null,v=[],y=[],b=!1,x=!1,S=[],C=[],w=()=>a[h],T=(e,t)=>(e+t)%2==1,E=(e,t)=>e>=0&&e<i&&t>=0&&t<i,D=e=>e.map(e=>e.slice()),O=e=>e>0?1:e<0?-1:0,k=e=>Math.abs(e)===2,A=(e,t)=>`${t}|${e.map(e=>e.join(`,`)).join(`;`)}`,j=()=>{let e=Array.from({length:i},()=>Array(i).fill(0));for(let t=0;t<i;t++)for(let n=0;n<i;n++)T(t,n)&&(t<3?e[t][n]=-1:t>4&&(e[t][n]=1));return e},M=e=>k(e)?[[-1,-1],[-1,1],[1,-1],[1,1]]:e===1?[[-1,-1],[-1,1]]:[[1,-1],[1,1]],N=(e,t,n)=>{let r=e[t][n],i=[];return M(r).forEach(([r,a])=>{let o=t+r,s=n+a;E(o,s)&&T(o,s)&&e[o][s]===0&&i.push({from:{row:t,column:n},path:[{row:o,column:s}],captures:[]})}),i},P=(e,t,n)=>{let r=[],i=e[t][n],a=(e,i,o,s,c,l)=>{let u=!1;M(l).forEach(([t,n])=>{let r=i+t,d=o+n,f=i+2*t,p=o+2*n;if(!E(f,p)||!T(f,p)||e[f][p]!==0||O(e[r][d])!==-O(l)||c.some(e=>e.row===r&&e.column===d))return;u=!0;let m=D(e);m[i][o]=0,m[r][d]=0,m[f][p]=l,a(m,f,p,s.concat([{row:f,column:p}]),c.concat([{row:r,column:d}]),l)}),!u&&s.length>0&&r.push({from:{row:t,column:n},path:s.slice(),captures:c.slice()})};return a(e,t,n,[],[],i),r},F=(e,t)=>{let n=[];for(let r=0;r<i;r++)for(let a=0;a<i;a++)O(e[r][a])===t&&(n.push(...P(e,r,a)),n.push(...N(e,r,a)));return n},I=(e,t)=>{let n=D(e),r=n[t.from.row][t.from.column];n[t.from.row][t.from.column]=0,t.captures.forEach(e=>{n[e.row][e.column]=0});let i=t.path[t.path.length-1];return r===1&&i.row===0&&(r=2),r===-1&&i.row===7&&(r=-2),n[i.row][i.column]=r,n},L=(e,t)=>e.flat().filter(e=>O(e)===t).length,R=e=>{let t=0;for(let n=0;n<i;n++)for(let r=0;r<i;r++){let i=e[n][r];if(i===0)continue;let a=Math.abs(i)===2?175:100;i===1&&(a+=(7-n)*3),i===-1&&(a+=n*3),a+=(3-Math.abs(r-3.5))*2,t+=i>0?a:-a}return t},z=(e,t,n,r,i)=>{let a=F(e,n?1:-1);if(a.length===0)return n?-1e5+t:1e5-t;if(t===0)return R(e);if(n){let n=-1/0;return a.forEach(a=>{n=Math.max(n,z(I(e,a),t-1,!1,r,i)),r=Math.max(r,n)}),n}let o=1/0;return a.forEach(n=>{o=Math.min(o,z(I(e,n),t-1,!0,r,i)),i=Math.min(i,o)}),o},B=()=>{let e=F(m,-1);if(e.length===0)return null;if(h===`easy`){let t=e.filter(e=>e.captures.length>0),n=t.length>0?t:e;return n[Math.floor(Math.random()*n.length)]}let t=w().depth-1,n=1/0,r=[];return e.forEach(e=>{let i=z(I(m,e),t,!0,-1/0,1/0);i<n?(n=i,r=[e]):i===n&&r.push(e)}),r[Math.floor(Math.random()*r.length)]},V=()=>{let e=new Map;v.forEach(t=>{let n=t.path[t.path.length-1],r=`${n.row},${n.column}`;e.set(r,[...e.get(r)??[],t])});let t=new Set(y.filter(e=>e.captures.length>0).map(e=>`${e.from.row},${e.from.column}`));for(let n=0;n<i;n++)for(let r=0;r<i;r++){let i=C[n][r],a=`${n},${r}`;i.className=`g-checkers-square ${T(n,r)?`is-dark`:`is-light`}`,i.replaceChildren(),_&&_.row===n&&_.column===r&&i.classList.add(`is-selected`),e.has(a)&&(i.classList.add(`is-target`),e.get(a).some(e=>e.captures.length>0)&&i.classList.add(`is-capture-target`)),g===1&&!x&&!_&&t.has(a)&&i.classList.add(`is-capture-origin`);let o=m[n][r];if(o!==0){let e=document.createElement(`span`);e.className=`g-checkers-piece ${o>0?`is-red`:`is-black`}${k(o)?` is-king`:``}`,i.append(e)}}l.set(`red`,L(m,1)),l.set(`black`,L(m,-1)),l.set(`turn`,b?`本局结束`:g===1?`你（红）`:x?`AI 思考中…`:`AI（黑）`)},H=(e,t)=>{b=!0,x=!1,f.textContent=t,V();let n=e===`win`?`你赢了 🎉`:e===`lose`?`你输了`:`和棋`;p.show({heading:n,message:t,label:`再来一局`,onAction:()=>q()})},U=e=>{let t=-e;if(S.push(A(m,t)),L(m,t)===0){H(e===1?`win`:`lose`,e===1?`对方棋子全被吃光了。`:`你的棋子全被吃光了。`);return}if(F(m,t).length===0){H(e===1?`win`:`lose`,e===1?`对方无子可走。`:`你无子可走。`);return}let n=A(m,t);if(S.filter(e=>e===n).length>=3){H(`draw`,`同一局面重复三次，判和。`);return}g=t,g===-1?G():W()},W=()=>{g=1,x=!1,_=null,v=[],y=F(m,1),f.textContent=`轮到你了，点棋子再点目标格`,V();let e=new Set(y.map(e=>`${e.from.row},${e.from.column}`));if(e.size===1){let[t]=[...e],[n,r]=t.split(`,`).map(Number);_={row:n,column:r},v=y.filter(e=>e.from.row===n&&e.from.column===r),V()}},G=()=>{g=-1,x=!0,_=null,v=[],y=[],f.textContent=h===`hard`?`AI 思考中（深度 4 可能需要一两秒）…`:`AI 思考中…`,V(),window.setTimeout(()=>{if(b)return;let e=B();if(!e){H(`win`,`对方无子可走。`);return}m=I(m,e),x=!1,U(-1)},h===`hard`?300:200)},K=(e,t)=>{if(b||x||g!==1)return;let n=v.filter(n=>{let r=n.path[n.path.length-1];return r.row===e&&r.column===t});if(n.length>0&&_){n.sort((e,t)=>t.captures.length-e.captures.length),m=I(m,n[0]),_=null,v=[],y=[],U(1);return}if(O(m[e][t])===1){let n=y.filter(n=>n.from.row===e&&n.from.column===t);if(n.length===0){_=null,v=[],V();return}_={row:e,column:t},v=n,V();return}_=null,v=[],V()};for(let e=0;e<i;e++){let t=[];for(let n=0;n<i;n++){let r=document.createElement(`button`);r.type=`button`,r.className=`g-checkers-square`,r.addEventListener(`click`,()=>K(e,n)),d.append(r),t.push(r)}C.push(t)}let q=()=>{h=a[u.value]?u.value:`easy`,m=j(),b=!1,x=!1,_=null,v=[],y=[],S=[A(m,1)],p.hide(),W()};return u.addEventListener(`change`,()=>q()),q(),()=>{}}};export{s as default};