import{createBar as e,createStage as t,useGameStyles as n}from"./shell-CKscAe9Z.js";var r=0,i=20,a=`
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
`,o=e=>Math.floor(Math.random()*e),s={id:`shape-clicker`,name:`图形点击`,desc:`图形会随机出现、大小与颜色都不固定，尽快点中它。`,tags:[`反应`,`鼠标 / 触控`],how:[`点「开始」后，图形会在 0-3 秒内的随机时刻出现在随机位置`,`图形的大小（20-70px）与圆角、颜色都是随机的，点中它即完成一轮`,`状态条会显示回合数、本轮用时与最快用时，追求越来越快的手速吧`],mount(s){n(`shape-clicker`,a);let c=t(s),l=e([[`round`,`回合数`,0],[`last`,`最近用时`,`—`],[`best`,`最快用时`,`—`],[`avg`,`平均用时`,`—`]]),u=l.button(`开始`,()=>S(),{primary:!0});l.button(`重置统计`,()=>C()),c.append(l.element);let d=document.createElement(`div`);d.className=`g-shape-clicker-field w-full max-w-md`,c.append(d);let f=document.createElement(`button`);f.type=`button`,f.className=`g-shape-clicker-shape`,d.append(f);let p=document.createElement(`p`);p.className=`text-sm text-slate-500`,p.textContent=`点「开始」，图形出现后尽快点中它`,c.append(p);let m=!1,h=0,g=null,_=0,v=0,y=0,b=()=>{let e=d.clientWidth||320,t=d.clientHeight||288,n=[o(50)+i,o(50)+i];f.style.width=`${n[0]}px`,f.style.height=`${n[1]}px`,f.style.left=`${o(Math.max(1,e-n[0]))}px`,f.style.top=`${o(Math.max(1,t-n[1]))}px`,f.style.borderRadius=`${o(50)}%`,f.style.backgroundColor=`#${Math.random().toString(16).slice(-6).padStart(6,`0`)}`,f.classList.add(`is-visible`),h=performance.now()},x=()=>{g=window.setTimeout(()=>{g=null,m&&b()},o(3e3)+r)};f.addEventListener(`click`,()=>{if(!m)return;let e=(performance.now()-h)/1e3;f.classList.remove(`is-visible`),_+=1,y+=e,v=v===0||e<v?e:v,l.set(`round`,_),l.set(`last`,`${e.toFixed(3)} 秒`),l.set(`best`,`${v.toFixed(3)} 秒`),l.set(`avg`,`${(y/_).toFixed(3)} 秒`),p.textContent=`第 ${_} 轮：${e.toFixed(3)} 秒${v===e&&_>1?`，新纪录！`:``}`,x()});let S=()=>{m=!0,u.textContent=`进行中…`,u.disabled=!0,u.classList.add(`opacity-50`),p.textContent=`图形随时可能出现，注意屏幕`,x()},C=()=>{_=0,v=0,y=0,l.set(`round`,0),l.set(`last`,`—`),l.set(`best`,`—`),l.set(`avg`,`—`),p.textContent=m?`统计已重置，继续点图形`:`点「开始」，图形出现后尽快点中它`};return()=>{m=!1,window.clearTimeout(g)}}};export{s as default};