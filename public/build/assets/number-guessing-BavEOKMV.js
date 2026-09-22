import{createBar as e,createOverlay as t,createStage as n,useGameStyles as r}from"./shell-CKscAe9Z.js";var i=10,a=100,o=`
.g-number-guessing-field {
    width: 100%;
    border-radius: 0.75rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    padding: 0.7rem 0.9rem;
    font-size: 1rem;
    text-align: center;
    outline: none;
}
.g-number-guessing-field:focus {
    border-color: #a5b4fc;
    box-shadow: 0 0 0 3px rgb(99 102 241 / 0.15);
}
.g-number-guessing-hint {
    min-height: 1.5rem;
    font-size: 0.9rem;
    font-weight: 500;
}
`,s={id:`number-guessing`,name:`猜数字`,desc:`10 次机会猜出 0-99 之间的随机数字。`,tags:[`推理`,`键盘 / 触控`],how:[`目标数字是 0 到 99 之间的随机整数，你有 10 次机会`,`每次猜完会提示「高了」还是「低了」，输入框按回车也能提交`,`用完 10 次机会即失败，猜中或失败都可以直接点遮罩里的按钮重开`],mount(s){r(`number-guessing`,o);let c=n(s),l=e([[`chances`,`剩余机会`,i],[`tries`,`已猜次数`,0]]);l.button(`重新开始`,()=>S(),{primary:!0}),c.append(l.element);let u=document.createElement(`form`);u.className=`g-number-guessing-form w-full max-w-sm space-y-3`,c.append(u);let d=document.createElement(`input`);d.className=`g-number-guessing-field`,d.type=`number`,d.inputMode=`numeric`,d.min=`0`,d.max=`99`,d.placeholder=`输入 0-99 的数字`,d.autocomplete=`off`;let f=document.createElement(`p`);f.className=`g-number-guessing-hint text-center text-slate-500`,f.textContent=`输入数字后点「猜！」或直接回车`;let p=document.createElement(`button`);p.type=`submit`,p.className=`tool-btn w-full justify-center`,p.textContent=`猜！`,u.append(d,p,f);let m=document.createElement(`div`);m.className=`w-full max-w-sm rounded-2xl bg-slate-50 p-3 text-center text-xs text-slate-400`,m.textContent=`有效范围：0 - 99`,c.append(m);let h=t(c),g=0,_=i,v=0,y=!1,b=(e,t=`text-slate-500`)=>{f.className=`g-number-guessing-hint text-center ${t}`,f.textContent=e},x=e=>{y=!0,d.disabled=!0,p.disabled=!0,h.show({heading:e?`猜中了 🎉`:`机会用完了`,message:e?`答案就是 ${g}，你用了 ${v} 次机会。`:`答案其实是 ${g}，下次试试二分法。`,label:`再来一局`,onAction:()=>S()})};u.addEventListener(`submit`,e=>{if(e.preventDefault(),y)return;let t=d.value.trim(),n=Number(t);if(--_,v+=1,l.set(`chances`,Math.max(0,_)),l.set(`tries`,v),d.value=``,t===``||Number.isNaN(n)||n<0||n>=a)b(`这不是一个有效的数字（需要 0-99）。`,`text-rose-500`);else if(n===g){b(`恭喜，猜对了！`,`text-emerald-600`),x(!0);return}else b(n>g?`猜高了，往小一点试。`:`猜低了，往大一点试。`,`text-indigo-600`);_<=0?(b(`机会用完了，答案是 ${g}。`,`text-rose-500`),x(!1)):y||d.focus()});let S=()=>{g=Math.floor(Math.random()*a),_=i,v=0,y=!1,d.disabled=!1,p.disabled=!1,d.value=``,b(`输入数字后点「猜！」或直接回车`),l.set(`chances`,i),l.set(`tries`,0),h.hide(),d.focus()};return S(),()=>{}}};export{s as default};