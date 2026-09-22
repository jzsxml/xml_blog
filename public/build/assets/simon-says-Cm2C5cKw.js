import{createBar as e,createOverlay as t,createStage as n,readBest as r,saveBest as i,useGameStyles as a}from"./shell-CKscAe9Z.js";var o=[{id:`green`,label:`绿`,color:`#22c55e`},{id:`red`,label:`红`,color:`#ef4444`},{id:`yellow`,label:`黄`,color:`#eab308`},{id:`blue`,label:`蓝`,color:`#3b82f6`}],s=600,c=300,l=`
.g-simon-says-board {
    display: grid;
    width: 100%;
    max-width: 20rem;
    grid-template-columns: repeat(2, 1fr);
    gap: 0.6rem;
}
.g-simon-says-pad {
    aspect-ratio: 1 / 1;
    border: 0;
    border-radius: 1rem;
    opacity: 0.72;
    cursor: pointer;
    transition: opacity 0.12s ease, transform 0.12s ease, box-shadow 0.12s ease;
}
.g-simon-says-pad.is-active {
    opacity: 1;
    transform: scale(1.03);
    box-shadow: 0 0 0 5px rgb(99 102 241 / 0.35);
}
.g-simon-says-pad:disabled {
    cursor: default;
}
.g-simon-says-sequence {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 0.35rem;
    min-height: 1.75rem;
    font-size: 0.8rem;
    font-weight: 600;
}
`,u={id:`simon-says`,name:`西蒙记忆`,desc:`记住并复现四色按钮的点亮顺序，每关多一个颜色。`,tags:[`记忆`,`鼠标 / 触控`],how:[`点「开始」后，四个颜色按钮会按随机顺序逐个亮起（间隔 0.6 秒）`,`按亮起的顺序依次点击对应按钮，全部正确就进入下一关（序列再加一个颜色）`,`点错即结束，会提示你错在哪一步，最高关卡会被记录下来`],mount(u){a(`simon-says`,l);let d=n(u),f=e([[`level`,`当前关卡`,0],[`best`,`最高关卡`,r(`simon-says`)],[`clicks`,`本轮点击`,0]]),p=f.button(`开始`,()=>F(),{primary:!0});d.append(f.element);let m=document.createElement(`div`);m.className=`g-simon-says-board`,d.append(m);let h=document.createElement(`div`);h.className=`g-simon-says-sequence`,d.append(h);let g=document.createElement(`p`);g.className=`text-sm text-slate-500`,g.textContent=`点「开始」后注意观察颜色顺序`,d.append(g);let _=t(d),v=o.map(e=>{let t=document.createElement(`button`);return t.type=`button`,t.className=`g-simon-says-pad`,t.style.backgroundColor=e.color,t.title=e.label,t.disabled=!0,t.addEventListener(`click`,()=>N(e.id)),m.append(t),t}),y=[],b=[],x=0,S=0,C=!1,w=!0,T=[],E=()=>{T.forEach(e=>window.clearTimeout(e)),T=[]},D=e=>{let t=o.findIndex(t=>t.id===e),n=v[t];n&&(n.classList.add(`is-active`),T.push(window.setTimeout(()=>n.classList.remove(`is-active`),c)))},O=()=>{h.replaceChildren(...b.map(e=>{let t=o.find(t=>t.id===e),n=document.createElement(`span`);return n.style.color=t.color,n.textContent=t.label,n}))},k=()=>{f.set(`level`,x),f.set(`clicks`,S),f.set(`best`,r(`simon-says`))},A=e=>{w=e,v.forEach(t=>{t.disabled=e})},j=()=>{A(!0),g.textContent=`注意看颜色顺序…`;let e=0,t=()=>{if(D(y[e]),e+=1,e<y.length){T.push(window.setTimeout(t,s));return}T.push(window.setTimeout(()=>{A(!1),g.textContent=`轮到你了：按顺序点出 ${y.length} 个颜色`},s))};T.push(window.setTimeout(t,s))},M=()=>{b=[],S=0,x+=1,y.push(o[Math.floor(Math.random()*o.length)].id),O(),k(),j()},N=e=>{if(w||!C)return;b.push(e),S+=1,D(e),O(),k();let t=b.length-1;if(b[t]!==y[t]){P(y[t]);return}b.length===y.length&&(A(!0),g.textContent=`第 ${x} 关通过！准备下一关…`,T.push(window.setTimeout(M,900)))},P=e=>{C=!1,A(!0),E();let t=o.find(t=>t.id===e)?.label??``,n=Math.max(0,x-1),r=i(`simon-says`,n);g.textContent=`点错了，正确的是「${t}」`,k(),_.show({heading:`记错啦`,message:`你通过了 ${n} 关（最高 ${r} 关），错在第 ${b.length} 步，正确颜色是「${t}」。`,label:`再来一次`,onAction:()=>F()})},F=()=>{E(),_.hide(),y=[],b=[],x=0,S=0,C=!0,h.replaceChildren(),p.textContent=`进行中…`,p.disabled=!0,p.classList.add(`opacity-50`),M()};return()=>{C=!1,E()}}};export{u as default};