import{createBar as e,createOverlay as t,createStage as n,useGameStyles as r}from"./shell-CKscAe9Z.js";var i=`
.g-speak-number-transcript {
    display: grid;
    place-items: center;
    min-height: 3.5rem;
    border-radius: 1rem;
    background: var(--color-slate-50);
    padding: 0.75rem;
    font-size: 1.1rem;
    color: var(--color-slate-600);
}
.g-speak-number-field {
    width: 100%;
    border-radius: 0.75rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    padding: 0.7rem 0.9rem;
    text-align: center;
    outline: none;
}
.g-speak-number-field:focus {
    border-color: #a5b4fc;
    box-shadow: 0 0 0 3px rgb(99 102 241 / 0.15);
}
.g-speak-number-listen {
    position: relative;
    display: grid;
    place-items: center;
    width: 5rem;
    height: 5rem;
    border-radius: 9999px;
    background: var(--color-slate-100);
    font-size: 2rem;
    cursor: pointer;
}
.g-speak-number-listen.is-on {
    background: #eef2ff;
    color: #4f46e5;
    animation: g-speak-number-pulse 1.2s ease-in-out infinite;
}
@keyframes g-speak-number-pulse {
    0%, 100% { box-shadow: 0 0 0 0 rgb(99 102 241 / 0.35); }
    50% { box-shadow: 0 0 0 14px rgb(99 102 241 / 0); }
}
`,a={id:`speak-number`,name:`语音猜数字`,desc:`用嘴说出 1-100 的数字来猜答案，不支持语音识别时可手动输入。`,tags:[`语音 / 输入`,`麦克风`],how:[`点麦克风按钮开始收音，直接说出 1 到 100 之间的数字`,`每次猜完会提示「再小一点」或「再大一点」，猜中即结束`,`浏览器不支持语音识别（如部分 Firefox / Safari）时，页面会自动切换成手动输入模式`],mount(a){r(`speak-number`,i);let o=n(a),s=window.SpeechRecognition??window.webkitSpeechRecognition,c=e([[`rounds`,`已猜次数`,0],[`best`,`最少次数`,`—`]]);c.button(`重新开始`,()=>w(),{primary:!0}),o.append(c.element);let l=document.createElement(`p`);l.className=`text-sm text-slate-500`,l.textContent=`点下面的麦克风，说出你猜的数字`,o.append(l);let u=document.createElement(`div`);u.className=`g-speak-number-transcript w-full max-w-sm`,u.textContent=`等待语音输入…`,o.append(u);let d=document.createElement(`button`);d.type=`button`,d.className=`g-speak-number-listen`,d.textContent=`🎤`,d.title=s?`开始 / 停止收音`:`当前浏览器不支持语音识别`,o.append(d);let f=document.createElement(`form`);f.className=`w-full max-w-sm space-y-2`;let p=document.createElement(`input`);p.className=`g-speak-number-field`,p.type=`number`,p.inputMode=`numeric`,p.min=`1`,p.max=`100`,p.placeholder=`手动输入 1-100`;let m=document.createElement(`button`);m.type=`submit`,m.className=`tool-btn w-full justify-center`,m.textContent=`提交数字`,f.append(p,m),o.append(f);let h=t(o),g=0,_=0,v=!1,y=null,b=(e,t=`text-slate-500`)=>{l.className=`text-sm ${t}`,l.textContent=e},x=()=>{if(y&&v)try{y.start()}catch{}},S=e=>{v=!1,y?.stop(),d.classList.remove(`is-on`),h.show({heading:`猜中了，答案是 ${g} 🎉`,message:`你一共说了 ${_} 次。`,label:`再来一局`,onAction:()=>w()})},C=e=>{let t=Number(String(e).replace(/[^\d.-]/g,``));if(_+=1,c.set(`rounds`,_),String(e).trim()===``||Number.isNaN(t)){u.textContent=`听到的是「${e}」，这好像不是一个数字`,b(`请说一个数字，例如「五十七」。`,`text-rose-500`);return}if(t<1||t>100){u.textContent=`听到的是 ${t}`,b(`数字需要在 1 到 100 之间。`,`text-rose-500`);return}if(u.textContent=`听到的是 ${t}`,t===g){b(`猜对了！`,`text-emerald-600`),S(t);return}b(t>g?`${t} 太大了，再小一点。`:`${t} 太小了，再大一点。`,`text-indigo-600`)};s?(y=new s,y.lang=`zh-CN`,y.interimResults=!1,y.continuous=!1,y.addEventListener(`result`,e=>{let t=e.results?.[0]?.[0]?.transcript??``;C(t)}),y.addEventListener(`end`,()=>x()),y.addEventListener(`error`,e=>{(e.error===`not-allowed`||e.error===`service-not-allowed`)&&(v=!1,d.classList.remove(`is-on`),b(`麦克风被拒绝或不可用，请改用手动输入。`,`text-rose-500`))})):(d.disabled=!0,d.classList.add(`opacity-50`),b(`这个浏览器不支持语音识别，已切换为手动输入模式。`,`text-amber-600`),u.textContent=`请在下方输入数字`),d.addEventListener(`click`,()=>{y&&(v=!v,d.classList.toggle(`is-on`,v),v?(b(`正在收音，请说出 1-100 的数字…`,`text-indigo-600`),x()):(b(`已停止收音，再点一次可以继续。`),y.stop()))}),f.addEventListener(`submit`,e=>{e.preventDefault(),C(p.value),p.value=``});let w=()=>{g=Math.floor(Math.random()*100)+1,_=0,h.hide(),u.textContent=s?`等待语音输入…`:`请在下方输入数字`,b(s?`点下面的麦克风，说出你猜的数字`:`这个浏览器不支持语音识别，请手动输入 1-100。`,s?`text-slate-500`:`text-amber-600`),c.set(`rounds`,0),c.set(`best`,`—`)};return w(),()=>{v=!1,y?.abort?.()}}};export{a as default};