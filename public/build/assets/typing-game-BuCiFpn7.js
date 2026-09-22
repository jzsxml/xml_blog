import{createBar as e,createOverlay as t,createStage as n,readBest as r,saveBest as i,useGameStyles as a}from"./shell-CKscAe9Z.js";var o=`sigh.tense.airplane.ball.pies.juice.warlike.bad.north.dependent.steer.silver.highfalutin.superficial.quince.eight.feeble.admit.drag.loving.breeze.cabin.dolphin.engine.forest.gadget.harbor.island.jungle.kettle`.split(`.`),s={easy:5,medium:3,hard:2},c=10,l=`
.g-typing-game-word {
    display: grid;
    place-items: center;
    width: 100%;
    min-height: 6rem;
    border-radius: 1rem;
    background: var(--color-slate-50);
    font-size: clamp(1.5rem, 8vw, 2.25rem);
    font-weight: 700;
    letter-spacing: 0.02em;
    color: var(--color-slate-800);
}
.g-typing-game-word.is-wrong {
    animation: g-typing-game-shake 0.25s ease;
    color: var(--color-rose-500);
}
@keyframes g-typing-game-shake {
    0%, 100% { transform: translateX(0); }
    30% { transform: translateX(-8px); }
    70% { transform: translateX(8px); }
}
.g-typing-game-input {
    width: 100%;
    border-radius: 1rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    padding: 0.8rem 1rem;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 1.05rem;
    text-align: center;
    outline: none;
}
.g-typing-game-input:focus {
    border-color: #a5b4fc;
    box-shadow: 0 0 0 3px rgb(99 102 241 / 0.15);
}
.g-typing-game-time {
    height: 0.5rem;
    overflow: hidden;
    border-radius: 9999px;
    background: var(--color-slate-200);
}
.g-typing-game-time > span {
    display: block;
    height: 100%;
    border-radius: 9999px;
    background: #6366f1;
    transition: width 0.25s linear;
}
`,u={id:`typing-game`,name:`打字消词`,desc:`10 秒内尽可能多地把屏幕上的单词打出来，打对加时。`,tags:[`打字`,`键盘`],how:[`在输入框里照着屏幕上的单词原样输入，输入正确会自动换下一个词并加 1 分`,`每打对一个词获得加时：简单 +5 秒、中等 +3 秒、困难 +2 秒`,`初始只有 10 秒，时间归零结束；难度会记住你上次的选择`],mount(u){a(`typing-game`,l);let d=n(u),f=e([[`score`,`得分`,0],[`time`,`剩余`,`${c}s`],[`best`,`最高分`,r(`typing-game`)]]),p=document.createElement(`select`);p.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,[`easy`,`medium`,`hard`].forEach(e=>{let t=document.createElement(`option`);t.value=e,t.textContent={easy:`简单 +5s`,medium:`中等 +3s`,hard:`困难 +2s`}[e],p.append(t)});let m=window.localStorage.getItem(`games:typing-game:difficulty`);p.value=s[m]?m:`medium`,f.actions.append(p),f.button(`重新开始`,()=>A(),{primary:!0}),d.append(f.element);let h=document.createElement(`div`);h.className=`g-typing-game-time w-full max-w-xl`;let g=document.createElement(`span`);g.style.width=`100%`,h.append(g),d.append(h);let _=document.createElement(`div`);_.className=`g-typing-game-word w-full max-w-xl`,d.append(_);let v=document.createElement(`input`);v.className=`g-typing-game-input w-full max-w-xl`,v.type=`text`,v.placeholder=`照着上面的单词输入，回车提交`,v.autocapitalize=`off`,v.autocomplete=`off`,v.spellcheck=!1,d.append(v);let y=t(d),b=``,x=0,S=c,C=null,w=!1,T=()=>{f.set(`time`,`${S}s`),g.style.width=`${Math.max(0,Math.min(100,S/20*100))}%`},E=()=>{b=o[Math.floor(Math.random()*o.length)],_.classList.remove(`is-wrong`),_.textContent=b,v.value=``},D=()=>{w=!1,window.clearInterval(C),C=null,v.disabled=!0;let e=i(`typing-game`,x);f.set(`best`,e),y.show({heading:`时间到`,message:`本轮得分 ${x}，最高分 ${e}。`,label:`再来一局`,onAction:()=>A()})},O=()=>{--S,T(),S<=0&&(S=0,D())},k=()=>{if(w){if(v.value.trim().toLowerCase()!==b.toLowerCase()){_.classList.add(`is-wrong`),window.setTimeout(()=>_.classList.remove(`is-wrong`),260);return}x+=1,f.set(`score`,x),S+=s[p.value]??s.medium,T(),E()}};v.addEventListener(`input`,()=>{w&&v.value.trim().toLowerCase()===b.toLowerCase()&&k()}),v.addEventListener(`keydown`,e=>{e.key===`Enter`&&(e.preventDefault(),k())}),p.addEventListener(`change`,()=>{window.localStorage.setItem(`games:typing-game:difficulty`,p.value),w&&E()});let A=()=>{window.clearInterval(C),x=0,S=c,w=!0,v.disabled=!1,y.hide(),f.set(`score`,0),f.set(`best`,r(`typing-game`)),T(),E(),v.focus(),C=window.setInterval(O,1e3)};return A(),()=>{w=!1,window.clearInterval(C)}}};export{u as default};