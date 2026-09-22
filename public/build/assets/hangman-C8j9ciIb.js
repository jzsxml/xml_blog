import{createBar as e,createOverlay as t,createStage as n,useGameStyles as r}from"./shell-CKscAe9Z.js";var i=[`application`,`programming`,`interface`,`wizard`,`element`,`prototype`,`callback`,`undefined`,`arguments`,`settings`,`selector`,`container`,`instance`,`response`,`console`,`constructor`,`token`,`function`,`return`,`length`,`type`,`node`,`variable`,`component`],a=6,o=`abcdefghijklmnopqrstuvwxyz`.split(``),s=`
.g-hangman-word {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 0.4rem;
    font-size: clamp(1.25rem, 6vw, 1.75rem);
    font-weight: 700;
    letter-spacing: 0.05em;
    color: var(--color-slate-800);
}
.g-hangman-word span {
    display: grid;
    place-items: center;
    width: 2rem;
    height: 2.5rem;
    border-bottom: 2px solid var(--color-slate-300);
}
.g-hangman-wrong {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 0.35rem;
    min-height: 2rem;
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--color-rose-500);
}
.g-hangman-keys {
    display: grid;
    width: 100%;
    max-width: 26rem;
    grid-template-columns: repeat(9, minmax(0, 1fr));
    gap: 0.35rem;
}
.g-hangman-key {
    padding: 0.4rem 0;
    border: 1px solid var(--color-slate-200);
    border-radius: 0.5rem;
    background: var(--color-white);
    font-size: 0.85rem;
    font-weight: 600;
    text-transform: uppercase;
    color: var(--color-slate-600);
    cursor: pointer;
}
.g-hangman-key:disabled {
    opacity: 0.35;
    cursor: default;
}
.g-hangman-hearts {
    letter-spacing: 0.15em;
    font-size: 1.1rem;
}
`,c={id:`hangman`,name:`猜词吊人`,desc:`逐个字母猜出隐藏的英文单词，猜错 6 次就输。`,tags:[`单词`,`键盘 / 触控`],how:[`隐藏单词有几个字母就有几条下划线，用键盘或屏幕键盘猜字母`,`猜对会填进对应的位置，猜错累计一次，错 6 次即失败`,`同一个字母猜两次会提示「已经猜过了」，不会浪费机会`],mount(c){r(`hangman`,s);let l=n(c),u=e([[`row`,`已经猜过的字母`,0],[`chances`,`剩余机会`,a]]);u.button(`换一个词`,()=>O(),{primary:!0}),l.append(u.element);let d=document.createElement(`p`);d.className=`g-hangman-hearts text-slate-500`,l.append(d);let f=document.createElement(`div`);f.className=`g-hangman-word`,l.append(f);let p=document.createElement(`div`);p.className=`g-hangman-wrong`,l.append(p);let m=document.createElement(`div`);m.className=`g-hangman-keys`,l.append(m);let h=document.createElement(`p`);h.className=`text-sm text-slate-500`,h.textContent=`按键盘字母，或点下面的字母键`,l.append(h);let g=t(l),_=``,v=[],y=[],b=!0,x=o.map(e=>{let t=document.createElement(`button`);return t.type=`button`,t.className=`g-hangman-key`,t.textContent=e,t.addEventListener(`click`,()=>E(e)),m.append(t),t}),S=()=>{f.replaceChildren(..._.split(``).map(e=>{let t=document.createElement(`span`);return t.textContent=v.includes(e)?e:``,t}))},C=()=>{if(p.replaceChildren(),y.length===0)return;let e=document.createElement(`span`);e.className=`text-xs font-normal text-slate-400`,e.textContent=`猜错的字母：`,p.append(e),y.forEach(e=>{let t=document.createElement(`span`);t.textContent=e.toUpperCase(),p.append(t)})},w=()=>{u.set(`row`,new Set([...v,...y]).size),u.set(`chances`,Math.max(0,a-y.length)),d.textContent=`❤️`.repeat(Math.max(0,a-y.length))+`🖤`.repeat(Math.min(a,y.length))},T=e=>{b=!1,x.forEach(e=>{e.disabled=!0}),g.show({heading:e?`猜对了 🎉`:`机会用完了`,message:e?`答案就是 ${_}。`:`正确答案是 ${_}。`,label:`换一个词`,onAction:()=>O()})},E=e=>{if(!b)return;let t=String(e).toLowerCase();if(!(t<`a`||t>`z`)){if(v.includes(t)||y.includes(t)){h.textContent=`字母 ${t.toUpperCase()} 已经猜过了`,h.className=`text-sm text-amber-600`;return}if(h.className=`text-sm text-slate-500`,x.find(e=>e.textContent===t).disabled=!0,_.includes(t)){v.push(t),S(),h.textContent=`猜对了，单词里有 ${t.toUpperCase()}`,_.split(``).every(e=>v.includes(e))&&(w(),T(!0));return}y.push(t),C(),w(),h.textContent=`单词里没有 ${t.toUpperCase()}`,y.length>=a&&T(!1)}},D=e=>{if(e.metaKey||e.ctrlKey||e.altKey||e.key.length!==1)return;let t=e.key.toLowerCase();t>=`a`&&t<=`z`&&E(t)},O=()=>{_=i[Math.floor(Math.random()*i.length)],v=[],y=[],b=!0,x.forEach(e=>{e.disabled=!1}),h.className=`text-sm text-slate-500`,h.textContent=`按键盘字母，或点下面的字母键`,g.hide(),S(),C(),w()};return window.addEventListener(`keydown`,D),O(),()=>{window.removeEventListener(`keydown`,D)}}};export{c as default};