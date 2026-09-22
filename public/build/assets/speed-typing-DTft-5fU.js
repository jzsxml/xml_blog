import{createBar as e,createStage as t,readBest as n,saveBest as r,useGameStyles as i}from"./shell-CKscAe9Z.js";var a=[`The quick brown fox jumps over the lazy dog.`,`Practice makes perfect when you keep typing every day.`,`A journey of a thousand miles begins with a single step.`,`Clean code always looks like it was written by someone who cares.`,`Knowledge is power, but character is more.`,`Simplicity is the soul of efficiency.`,`Talk is cheap, show me the code.`,`Every bug is a lesson written in a language you can read.`,`Stay hungry, stay foolish, and keep learning new things.`,`The best way to predict the future is to invent it.`,`Small steps every day lead to big changes over time.`,`Reading without thinking is like eating without digesting.`],o=`
.g-speed-typing-text {
    width: 100%;
    border-radius: 1rem;
    background: var(--color-slate-50);
    padding: 1rem;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 1rem;
    line-height: 1.9;
    letter-spacing: 0.01em;
    color: var(--color-slate-500);
    word-break: break-word;
}
.g-speed-typing-text span.is-right {
    color: #059669;
}
.g-speed-typing-text span.is-wrong {
    color: #e11d48;
    text-decoration: underline wavy #e11d48;
}
.g-speed-typing-input {
    width: 100%;
    min-height: 5rem;
    border-radius: 1rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    padding: 0.85rem 1rem;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 1rem;
    line-height: 1.7;
    outline: none;
    resize: vertical;
}
.g-speed-typing-input:focus {
    border-color: #a5b4fc;
    box-shadow: 0 0 0 3px rgb(99 102 241 / 0.15);
}
`,s={id:`speed-typing`,name:`打字测速`,desc:`照着屏幕上的句子打字，实时统计准确度与速度。`,tags:[`打字`,`键盘`],how:[`在下方输入框里照着上面的句子逐字输入，打对的字变绿、打错的变红`,`整句一字不差输完会自动换下一句，速度按「正确字符数 × 60 ÷ (秒数 × 5)」实时计算`,`计时从第一句开始累加，速度与用时都会显示在状态条上`],mount(s){i(`speed-typing`,o);let c=t(s),l=e([[`speed`,`速度（WPM）`,0],[`time`,`用时`,`0 秒`],[`right`,`正确字符`,0],[`best`,`最佳速度`,n(`speed-typing`)]]);l.button(`换一句`,()=>v(),{primary:!0}),c.append(l.element);let u=document.createElement(`div`);u.className=`g-speed-typing-text`,c.append(u);let d=document.createElement(`textarea`);d.className=`g-speed-typing-input`,d.placeholder=`在这里照着上面的句子输入…`,d.spellcheck=!1,d.autocapitalize=`off`,d.autocomplete=`off`,c.append(d);let f=``,p=0,m=null,h=n(`speed-typing`),g=()=>{let e=p===0?0:Math.floor((Date.now()-p)/1e3);l.set(`time`,`${e} 秒`)},_=()=>{u.replaceChildren(...f.split(``).map(e=>{let t=document.createElement(`span`);return t.textContent=e,t}))},v=()=>{f=a[Math.floor(Math.random()*a.length)],d.value=``,_(),d.focus()};return d.addEventListener(`input`,()=>{p===0&&(p=Date.now(),m=window.setInterval(g,1e3));let e=[...u.querySelectorAll(`span`)],t=d.value.split(``),n=!0,i=0;e.forEach((e,r)=>{let a=t[r];a===void 0?(e.classList.remove(`is-right`,`is-wrong`),n=!1):a===e.textContent?(e.classList.add(`is-right`),e.classList.remove(`is-wrong`),i+=1):(e.classList.remove(`is-right`),e.classList.add(`is-wrong`),n=!1)});let a=Math.max(1,(Date.now()-p)/1e3),o=Math.round(i*60/(a*5)*10)/10;l.set(`right`,i),l.set(`speed`,o),o>h&&i>0&&(h=r(`speed-typing`,o),l.set(`best`,h)),n&&t.length===e.length&&v()}),v(),()=>{window.clearInterval(m)}}};export{s as default};