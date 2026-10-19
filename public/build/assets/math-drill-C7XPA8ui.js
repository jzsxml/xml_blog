import{c as e,d as t,u as n}from"./shared-pVM0hZZn.js";var r=(e,t)=>Math.floor(Math.random()*(t-e+1))+e;function i(e,t){if(e===`add`){let n=r(1,t-1),i=r(1,t-n);return{op:e,a:n,b:i,answer:n+i,text:`${n} + ${i}`}}if(e===`sub`){let n=r(2,t),i=r(1,n-1);return{op:e,a:n,b:i,answer:n-i,text:`${n} − ${i}`}}if(e===`mul`){let t=r(2,9),n=r(2,9);return{op:e,a:t,b:n,answer:t*n,text:`${t} × ${n}`}}let n=r(2,9),i=r(2,9);return{op:e,a:n*i,b:n,answer:i,text:`${n*i} ÷ ${n}`}}function a({ops:e,max:t,count:n}){let a=[],o=new Set,s=0;for(;a.length<n&&s<n*50;){s+=1;let n=e[r(0,e.length-1)],c=i(n,t),l=c.text;o.has(l)||(o.add(l),a.push(c))}return a}function o(){let r=document.querySelector(`[data-tool]`);if(!r)return;e();let i=r.querySelector(`#md-max`),o=r.querySelector(`#md-count`),s=r.querySelector(`#md-ops`),c=r.querySelector(`#md-generate`),l=r.querySelector(`#md-check`),u=r.querySelector(`#md-reveal`),d=r.querySelector(`#md-print`),f=r.querySelector(`#md-reset`),p=r.querySelector(`#md-list`),m=r.querySelector(`#md-status`),h=r.querySelector(`#md-score`),g=r.querySelector(`#md-timer`),_=[],v=0,y=0,b=`00:00`,x=()=>{y&&=(window.clearInterval(y),0)},S=()=>{x(),v=Date.now(),b=`00:00`,g.textContent=b,y=window.setInterval(()=>{let e=Math.floor((Date.now()-v)/1e3);b=`${String(Math.floor(e/60)).padStart(2,`0`)}:${String(e%60).padStart(2,`0`)}`,g.textContent=b},1e3)},C=()=>{let e=Array.from(s.querySelectorAll(`input[type="checkbox"]:checked`)).map(e=>e.value);return e.length>0?e:[`add`]},w=()=>{p.replaceChildren(),_.length!==0&&_.forEach((e,t)=>{let n=document.createElement(`div`);n.className=`md-question`;let r=document.createElement(`span`);r.className=`md-index`,r.textContent=String(t+1).padStart(2,`0`);let i=document.createElement(`span`);i.className=`md-text`,i.textContent=`${e.text} =`;let a=document.createElement(`input`);a.type=`text`,a.inputMode=`numeric`,a.autocomplete=`off`,a.className=`md-input`,a.dataset.index=String(t),a.setAttribute(`aria-label`,`第 ${t+1} 题答案`),a.addEventListener(`keydown`,e=>{e.key===`Enter`&&(e.preventDefault(),p.querySelector(`.md-input[data-index="${t+1}"]`)?.focus())}),n.append(r,i,a),p.append(n)})},T=()=>{let e=Number(i.value),t=Number(o.value);_=a({ops:C(),max:e,count:t}),h.textContent=`未批改`,h.className=`text-xs text-slate-400`,w(),S(),n(m,`已生成 ${_.length} 道题，可以开始作答。`,`ok`)};c.addEventListener(`click`,T),l.addEventListener(`click`,()=>{if(_.length===0)return;let e=0,t=0;p.querySelectorAll(`.md-input`).forEach(n=>{let r=Number(n.dataset.index),i=_[r],a=n.value.trim(),o=n.closest(`.md-question`);o.classList.remove(`is-right`,`is-wrong`),a!==``&&(t+=1,Number(a)===i.answer?(e+=1,o.classList.add(`is-right`)):o.classList.add(`is-wrong`))}),h.textContent=`${e} / ${_.length} 正确（已答 ${t}）`,h.className=e===_.length?`text-xs font-medium text-emerald-600`:`text-xs text-slate-500`,t===0?n(m,`还没有填写答案。`,`error`):e===_.length?(x(),n(m,`全部正确，用时 ${b}。`,`ok`)):n(m,`批改完成：答对 ${e} 题，答错 ${t-e} 题。`,`error`)}),u.addEventListener(`click`,()=>{_.length!==0&&(p.querySelectorAll(`.md-input`).forEach(e=>{e.value=String(_[Number(e.dataset.index)].answer)}),x(),h.textContent=`已显示答案`,h.className=`text-xs text-slate-400`,n(m,`答案已填入，点「重做」可以清空后重新练习。`,`ok`))}),f.addEventListener(`click`,()=>{p.querySelectorAll(`.md-input`).forEach(e=>{e.value=``,e.closest(`.md-question`)?.classList.remove(`is-right`,`is-wrong`)}),h.textContent=`未批改`,h.className=`text-xs text-slate-400`,S(),n(m,`已清空答案，重新计时。`,`ok`)}),d.addEventListener(`click`,()=>{if(_.length===0)return;let e=window.open(``,`_blank`);if(!e){t(`打印窗口被浏览器拦截，请允许弹窗后再试`,`error`);return}let n=_.map((e,t)=>`
            <div class="item">
                <span class="no">${t+1}.</span>
                <span class="q">${e.text} =</span>
                <span class="line"></span>
            </div>`).join(``);e.document.open(),e.document.write(`<!doctype html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<title>小学口算题</title>
<style>
    @page { size: A4 portrait; margin: 16mm; }
    * { box-sizing: border-box; }
    body { margin: 0; color: #0f172a; font-family: "PingFang SC", "Microsoft YaHei", system-ui, sans-serif; }
    h1 { margin: 0 0 4px; font-size: 20px; }
    p { margin: 0 0 16px; color: #64748b; font-size: 12px; }
    .sheet { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px 28px; }
    .item { display: flex; align-items: flex-end; gap: 6px; font-size: 18px; }
    .no { width: 2.2em; color: #94a3b8; font-size: 13px; }
    .q { white-space: nowrap; }
    .line { flex: 1; border-bottom: 1px solid #94a3b8; height: 1.2em; }
</style>
</head>
<body>
    <h1>小学口算题</h1>
    <p>共 ${_.length} 题 · 范围 ${i.value} · 建议用时 ${Math.max(1,Math.round(_.length/2))} 分钟</p>
    <div class="sheet">${n}</div>
</body>
</html>`),e.document.close(),e.focus(),window.setTimeout(()=>e.print(),300)}),s.querySelectorAll(`input[type="checkbox"]`).forEach(e=>{e.addEventListener(`change`,()=>{s.querySelectorAll(`input[type="checkbox"]:checked`).length===0&&(e.checked=!0)})}),T()}document.readyState===`loading`?document.addEventListener(`DOMContentLoaded`,o):o();