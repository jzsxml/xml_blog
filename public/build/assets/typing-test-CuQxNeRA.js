import{createBar as e,createOverlay as t,createStage as n,readBest as r,saveBest as i,useGameStyles as a}from"./shell-CKscAe9Z.js";var o=[`A day in the life of programmer`,`What is JavaScript?`,`What is React?`,`What is Programming Language?`,`Where are you from?`,`This is just random word`,`What is Remix.js?`,`New Technologies`,`Is programming hard?`,`Why do you wanna become a programmer?`,`Which programming language you like the most?`,`What is Golang? and why do you wanna learn it?`,`What is CSS`,`How do you debug a memory leak?`],s=`
.g-typing-test-target {
    display: grid;
    place-items: center;
    width: 100%;
    min-height: 6rem;
    border-radius: 1rem;
    background: var(--color-slate-50);
    padding: 1rem;
    text-align: center;
    font-size: clamp(1rem, 4.5vw, 1.35rem);
    font-weight: 600;
    line-height: 1.8;
    color: var(--color-slate-800);
}
.g-typing-test-area {
    width: 100%;
    min-height: 5rem;
    border-radius: 1rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    padding: 0.85rem 1rem;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 0.95rem;
    line-height: 1.7;
    outline: none;
    resize: vertical;
}
.g-typing-test-area:focus {
    border-color: #a5b4fc;
    box-shadow: 0 0 0 3px rgb(99 102 241 / 0.15);
}
.g-typing-test-area:disabled {
    background: var(--color-slate-50);
    color: var(--color-slate-400);
}
`,c={id:`typing-test`,name:`一句话打字`,desc:`照着例句完整敲一遍，按单词命中率和用时计分。`,tags:[`打字`,`键盘`],how:[`点「开始」后例句会出现在上方，在下方输入框里照着敲一遍`,`敲完点「完成」（或按 Ctrl / ⌘ + Enter），系统会按空格切词逐个比对`,`结果显示用时与命中词数（如 6 / 8），最佳命中率会被记录下来`],mount(c){a(`typing-test`,s);let l=n(c),u=e([[`time`,`用时`,`—`],[`score`,`命中词数`,`—`],[`best`,`最佳命中`,r(`typing-test`)]]),d=u.button(`开始`,()=>b(),{primary:!0}),f=u.button(`完成`,()=>x());l.append(u.element);let p=document.createElement(`div`);p.className=`g-typing-test-target w-full max-w-xl`,p.textContent=`点「开始」抽取一句话`,l.append(p);let m=document.createElement(`textarea`);m.className=`g-typing-test-area w-full max-w-xl`,m.placeholder=`在这里照着上面的句子输入…`,m.disabled=!0,m.spellcheck=!1,m.autocapitalize=`off`,l.append(m);let h=t(l),g=``,_=0,v=!1,y=()=>{d.textContent=v?`换一句`:`开始`,f.disabled=!v,f.classList.toggle(`opacity-50`,!v)},b=()=>{g=o[Math.floor(Math.random()*o.length)],p.textContent=g,m.value=``,m.disabled=!1,m.focus(),_=Date.now(),v=!0,u.set(`time`,`计时中…`),u.set(`score`,`—`),h.hide(),y()},x=()=>{if(!v)return;v=!1,m.disabled=!0;let e=Math.round((Date.now()-_)/1e3*10)/10,t=g.split(` `),n=m.value.split(` `),r=0;t.forEach((e,t)=>{e===n[t]&&(r+=1)});let a=i(`typing-test`,r);u.set(`time`,`${e} 秒`),u.set(`score`,`${r} / ${t.length}`),u.set(`best`,a),y(),h.show({heading:r===t.length?`一字不差 🎉`:`本句完成`,message:`用时 ${e} 秒，命中 ${r} / ${t.length} 个词，最佳命中 ${a} 个。`,label:`再来一句`,onAction:()=>b()})};return m.addEventListener(`keydown`,e=>{e.key===`Enter`&&(e.ctrlKey||e.metaKey)&&(e.preventDefault(),x())}),y(),()=>{}}};export{c as default};