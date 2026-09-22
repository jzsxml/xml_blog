import{createBar as e,createOverlay as t,createStage as n,readBest as r,saveBest as i,useGameStyles as a}from"./shell-CKscAe9Z.js";var o=[`#e74c3c`,`#3498db`,`#2ecc71`,`#f1c40f`,`#9b59b6`,`#e67e22`,`#1abc9c`,`#94a3b8`],s={easy:{label:`简单 4 孔 4 色`,pegs:4,colors:4,guesses:12},medium:{label:`中等 4 孔 6 色`,pegs:4,colors:6,guesses:10},hard:{label:`困难 5 孔 8 色`,pegs:5,colors:8,guesses:8}},c=`
.g-mastermind-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.4rem;
}
.g-mastermind-peg {
    display: grid;
    place-items: center;
    width: 1.9rem;
    height: 1.9rem;
    border-radius: 9999px;
    border: 1px solid var(--color-slate-300);
    background: var(--color-white);
    cursor: pointer;
    transition: transform 0.1s ease;
}
.g-mastermind-peg.is-hidden {
    background: repeating-linear-gradient(45deg, var(--color-slate-200), var(--color-slate-200) 4px, var(--color-slate-300) 4px, var(--color-slate-300) 8px);
    cursor: default;
}
.g-mastermind-peg.is-empty {
    box-shadow: inset 0 0 0 2px var(--color-slate-100);
}
.g-mastermind-history {
    display: grid;
    gap: 0.4rem;
    max-height: 15rem;
    overflow-y: auto;
}
.g-mastermind-history-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    border-radius: 0.75rem;
    background: var(--color-slate-50);
    padding: 0.35rem 0.6rem;
}
.g-mastermind-feedback {
    display: flex;
    gap: 0.2rem;
}
.g-mastermind-fb {
    width: 0.7rem;
    height: 0.7rem;
    border-radius: 9999px;
    border: 1px solid var(--color-slate-300);
}
.g-mastermind-fb.is-black {
    background: #0f172a;
    border-color: #0f172a;
}
.g-mastermind-fb.is-white {
    background: var(--color-white);
}
`,l={id:`mastermind`,name:`猜颜色`,desc:`猜出隐藏的颜色组合，黑钉表示位置和颜色都对。`,tags:[`推理`,`鼠标 / 触控`],how:[`从下方调色板点颜色填入孔位，填满后点「提交」给出反馈`,`反馈里黑色表示颜色和位置都对，白色表示颜色对但位置不对（不含具体是哪一个）`,`在规定的猜测次数内猜中全部孔位即获胜；三档难度分别是 4 孔 4 色 12 次、4 孔 6 色 10 次、5 孔 8 色 8 次`],mount(l){a(`mastermind`,c);let u=n(l),d=e([[`left`,`剩余次数`,0],[`round`,`已猜次数`,0],[`best`,`最少次数`,`—`]]),f=document.createElement(`select`);f.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(s).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,f.append(n)}),d.actions.append(f),d.button(`重新开局`,()=>I(),{primary:!0}),u.append(d.element);let p=document.createElement(`div`);p.className=`g-mastermind-row justify-center`,u.append(p);let m=document.createElement(`div`);m.className=`g-mastermind-row justify-center`,u.append(m);let h=document.createElement(`div`);h.className=`g-mastermind-row justify-center`,u.append(h);let g=document.createElement(`div`);g.className=`flex gap-2`;let _=document.createElement(`button`);_.type=`button`,_.className=`tool-chip`,_.textContent=`清空本行`;let v=document.createElement(`button`);v.type=`button`,v.className=`tool-btn`,v.textContent=`提交`,g.append(_,v),u.append(g);let y=document.createElement(`div`);y.className=`g-mastermind-history w-full max-w-md`,u.append(y);let b=document.createElement(`p`);b.className=`text-sm text-slate-500`,b.textContent=`点调色板填满本行后提交`,u.append(b);let x=t(u),S=`easy`,C=s.easy,w=[],T=[],E=[],D=!1,O=(e,{hidden:t=!1}={})=>{let n=document.createElement(`span`);return n.className=`g-mastermind-peg${t?` is-hidden`:e===void 0?` is-empty`:``}`,!t&&e!==void 0&&(n.style.backgroundColor=o[e]),n},k=e=>{let t=0,n=[],r=[];e.forEach((e,i)=>{e===w[i]?t+=1:(n.push(w[i]),r.push(e))});let i=0,a=Array(n.length).fill(!1);return r.forEach(e=>{let t=n.findIndex((t,n)=>!a[n]&&t===e);t>=0&&(a[t]=!0,i+=1)}),{blacks:t,whites:i}},A=e=>{p.replaceChildren(...w.map((t,n)=>O(e?t:void 0,{hidden:!e})));let t=document.createElement(`span`);t.className=`text-xs text-slate-400`,t.textContent=`答案：`,p.prepend(t)},j=()=>{m.replaceChildren(...T.map((e,t)=>{let n=O(e);return n.addEventListener(`click`,()=>{D||(T[t]=void 0,j())}),n}));let e=T.filter(e=>e!==void 0).length;v.disabled=D||e!==C.pegs,v.classList.toggle(`opacity-50`,v.disabled)},M=()=>{h.replaceChildren(...Array.from({length:C.colors},(e,t)=>{let n=O(t);return n.style.width=`2.2rem`,n.style.height=`2.2rem`,n.addEventListener(`click`,()=>P(t)),n}))},N=()=>{y.replaceChildren(...E.map(e=>{let t=document.createElement(`div`);t.className=`g-mastermind-history-row`;let n=document.createElement(`div`);n.className=`flex gap-1.5`,e.guess.forEach(e=>n.append(O(e)));let r=document.createElement(`div`);return r.className=`g-mastermind-feedback`,Array.from({length:C.pegs},(t,n)=>{let r=document.createElement(`span`);return r.className=`g-mastermind-fb${n<e.blacks?` is-black`:n<e.blacks+e.whites?` is-white`:``}`,r}).forEach(e=>r.append(e)),t.append(n,r),t})),d.set(`round`,E.length),d.set(`left`,Math.max(0,C.guesses-E.length))},P=e=>{if(D)return;let t=T.findIndex(e=>e===void 0);t<0||(T[t]=e,j())},F=e=>{D=!0,A(!0),j();let t=r(`mastermind:${S}`),n=e&&(t===0||E.length<t);n&&i(`mastermind:${S}`,E.length),d.set(`best`,(n?E.length:t)||`—`),b.textContent=e?`猜中了，用了 ${E.length} 次`:`次数用完了，答案已公布`,x.show({heading:e?`猜中了 🎉`:`机会用完了`,message:e?`用了 ${E.length} 次猜出颜色组合${n?`，刷新了最少次数记录！`:`。`}`:`正确答案已经显示在上方，再来一局吧。`,label:`再来一局`,onAction:()=>I()})};v.addEventListener(`click`,()=>{if(D||T.filter(e=>e!==void 0).length!==C.pegs)return;let e=T.slice(),{blacks:t,whites:n}=k(e);if(E.push({guess:e,blacks:t,whites:n}),T=Array(C.pegs).fill(void 0),N(),j(),t===C.pegs){F(!0);return}if(E.length>=C.guesses){F(!1);return}b.textContent=`黑钉 ${t} 个（位置和颜色都对），白钉 ${n} 个（颜色对但位置不对）`}),_.addEventListener(`click`,()=>{D||(T=Array(C.pegs).fill(void 0),j())});let I=()=>{S=f.value,C=s[S],w=Array.from({length:C.pegs},()=>Math.floor(Math.random()*C.colors)),T=Array(C.pegs).fill(void 0),E=[],D=!1,d.set(`best`,r(`mastermind:${S}`)||`—`),b.textContent=`共 ${C.guesses} 次机会，点调色板填满本行后提交`,x.hide(),A(!1),M(),j(),N()};return f.addEventListener(`change`,()=>I()),I(),()=>{}}};export{l as default};