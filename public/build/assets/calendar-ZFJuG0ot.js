import{c as e,f as t,s as n}from"./shared-fcGPBbm8.js";import{_ as r,a as i,c as a,d as o,f as s,g as c,h as l,i as u,l as d,m as f,n as ee,o as te,p,r as m,s as ne,t as h,u as g}from"./calendar-utils-BikLYdDr.js";var _=e=>String(e??``).replaceAll(`&`,`&amp;`).replaceAll(`<`,`&lt;`).replaceAll(`>`,`&gt;`).replaceAll(`"`,`&quot;`),re=[`text-rose-500`,`text-slate-700`,`text-slate-700`,`text-slate-700`,`text-slate-700`,`text-slate-700`,`text-indigo-500`],v=e=>(e??[]).map(([e,t])=>`
    <div class="flex gap-2">
        <span class="shrink-0 text-slate-400">${_(e)}</span>
        <span class="min-w-0 flex-1 text-right text-slate-700">${_(t||`—`)}</span>
    </div>
`).join(``),y=(e,t)=>{let n=e??[];if(n.length===0)return`<span class="text-xs text-slate-400">无</span>`;let r=t===`good`?`bg-emerald-50 text-emerald-700`:`bg-rose-50 text-rose-600`;return n.map(e=>`<span class="rounded-lg ${r} px-2 py-0.5 text-[11px]">${_(e)}</span>`).join(` `)};function ie(e){let t=e.lunar,n=[];return e.holiday&&n.push(`<span class="rounded-lg bg-rose-50 px-2 py-0.5 text-[11px] text-rose-600">${_(e.holiday.name)}${e.holiday.work?`（调休上班）`:`（休）`}</span>`),t.jieQi&&n.push(`<span class="rounded-lg bg-emerald-50 px-2 py-0.5 text-[11px] text-emerald-700">${_(t.jieQi)}</span>`),[...t.festivals,...t.otherFestivals].forEach(e=>{n.push(`<span class="rounded-lg bg-indigo-50 px-2 py-0.5 text-[11px] text-indigo-600">${_(e)}</span>`)}),`
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="text-lg font-semibold text-slate-900">${_(e.month)} 月 ${_(e.day)} 日</span>
            <span class="text-xs text-slate-500">星期${_(e.weekLabel)}</span>
            ${e.isToday?`<span class="rounded-lg bg-indigo-600 px-2 py-0.5 text-[11px] text-white">今天</span>`:``}
        </div>

        ${n.length>0?`<div class="mt-2 flex flex-wrap gap-1.5">${n.join(``)}</div>`:``}

        <p class="mt-2 text-sm text-slate-700">
            ${_(t.yearInGanZhi)}年 ${_(t.monthInChinese)}月${_(t.dayInChinese)} · 属${_(t.shengXiao)}
        </p>

        <div class="mt-3 space-y-1.5 text-xs">
            ${v([[`公历`,`${e.ymd}（第 ${e.weekOfYear} 周 · 第 ${e.dayOfYear} 天）`],[`干支`,`${t.yearInGanZhi}年 ${t.monthInGanZhi}月 ${t.dayInGanZhi}日`],[`时辰`,`${t.timeZhi}时 ${t.timeInGanZhi}（${e.hour}:00 前后）`],[`星座`,`${e.xingZuo}座（${r(e.xingZuo)}）`],[`节气`,t.jieQi||`无`],[`纳音 / 值星`,`${t.naYin} · ${t.zhiXing}日`],[`星宿`,`${t.xiu}（${t.xiuLuck}）`],[`冲煞`,`${t.chongDesc} · 煞${t.sha}方`],[`胎神`,t.taiShen],[`儒略日`,String(e.julianDay)]])}
        </div>

        <div class="mt-4 space-y-2">
            <div>
                <p class="tool-label mb-1">宜</p>
                <div class="flex flex-wrap gap-1">${y(t.yi,`good`)}</div>
            </div>
            <div>
                <p class="tool-label mb-1">忌</p>
                <div class="flex flex-wrap gap-1">${y(t.ji,`bad`)}</div>
            </div>
        </div>

        <div class="mt-4 space-y-1.5 text-xs">
            ${v([[`吉神宜趋`,t.jiShen.slice(0,10).join(`、`)],[`凶煞宜忌`,t.xiongSha.slice(0,10).join(`、`)]])}
        </div>

        <div class="mt-3 flex flex-wrap gap-1.5">
            ${t.positions.map(([e,t])=>`<span class="rounded-lg bg-slate-100 px-2 py-0.5 text-[11px] text-slate-600">${_(e)} ${_(t)}</span>`).join(``)}
        </div>

        <p class="mt-3 text-[11px] leading-relaxed text-slate-400">
            彭祖百忌：${_(t.pengZu[0])}；${_(t.pengZu[1])}
        </p>

        ${t.timeYi.length>0?`
            <div class="mt-3 border-t border-slate-100 pt-3">
                <p class="tool-label mb-1">${_(t.timeZhi)}时 宜 / 忌</p>
                <div class="flex flex-wrap gap-1">${y(t.timeYi.slice(0,8),`good`)}</div>
                <div class="mt-1 flex flex-wrap gap-1">${y((t.timeJi??[]).slice(0,8),`bad`)}</div>
            </div>
        `:``}
    `}function b(){let r=document.querySelector(`[data-tool]`);if(!r)return;e(),n();let y=e=>r.querySelector(e),b=y(`[data-cal-grid]`),x=y(`[data-cal-year]`),S=y(`[data-cal-month]`),ae=y(`[data-cal-summary]`),C=y(`[data-day-detail]`),w=y(`[data-cal-badge]`),T=y(`[data-jieqi-list]`),oe=y(`[data-jieqi-year]`),E=p(),D=E.getYear(),O=E.getMonth(),k=i(E);for(let e=1901;e<=2099;e+=1)x.insertAdjacentHTML(`beforeend`,`<option value="${e}">${e} 年</option>`);for(let e=1;e<=12;e+=1)S.insertAdjacentHTML(`beforeend`,`<option value="${e}">${e} 月</option>`);let A=(e,t,n)=>{e.innerHTML=ie(t),n&&(n.textContent=t.holiday?t.holiday.name:t.lunar.jieQi||``)},j=(e,t,n)=>{k=`${e}-${String(t).padStart(2,`0`)}-${String(n).padStart(2,`0`)}`;let r=k===i(E)?new Date().getHours():12;A(C,m(e,t,n,r),w),M()},M=()=>{let e=d(D,O);b.innerHTML=e.map(e=>{let t=e.solarText===k,n=!e.current,r=n?`text-slate-300`:re[e.week],i=e.holiday?e.holiday.work?`<span class="rounded bg-slate-100 px-1 text-[10px] text-slate-500">班</span>`:`<span class="rounded bg-rose-50 px-1 text-[10px] text-rose-500">休</span>`:``,a=e.jieQi?`text-emerald-600`:`text-indigo-500`,o=n?`text-slate-300`:e.week===0?`text-rose-500`:e.week===6?`text-indigo-500`:`text-slate-700`;return`
                <button type="button"
                        data-cal-day="${e.year}-${e.month}-${e.day}"
                        class="flex h-[4.6rem] flex-col items-center justify-start rounded-xl border px-1 py-1.5 transition
                            ${t?`border-indigo-500 bg-indigo-50`:`border-transparent hover:border-indigo-200 hover:bg-slate-50`}">
                    <span class="flex items-center gap-1 text-sm font-semibold ${o}">
                        ${e.day}
                        ${e.isToday?`<span class="inline-block h-1.5 w-1.5 rounded-full bg-indigo-500"></span>`:``}
                        ${i}
                    </span>
                    <span class="mt-0.5 text-[10px] leading-tight ${r}">${_(e.lunarDay)}</span>
                    ${e.badge?`<span class="mt-0.5 text-[10px] leading-tight ${a}">${_(e.badge)}</span>`:``}
                </button>
            `}).join(``);let t=m(D,O,1,12);ae.textContent=`${t.lunar.yearInGanZhi}年 · 属${t.lunar.shengXiao} · 本月 ${t.daysOfMonth} 天 · ${D} 年${t.isLeapYear?`闰`:`平`}年 · 第 ${f(D,O,1)} 周起`},N=new Map,se=()=>{N.has(D)||N.set(D,te(D));let e=N.get(D);oe.textContent=`${D} 年 · ${e.length} 个`,T.innerHTML=e.map(e=>`
            <button type="button" data-cal-day="${D}-${e.month}-${e.day}"
                    class="flex items-center justify-between rounded-lg bg-slate-50 px-2 py-1 text-slate-600 transition hover:bg-indigo-50">
                <span class="text-emerald-600">${_(e.name)}</span>
                <span class="text-slate-400">${_(e.text)}</span>
            </button>
        `).join(``)},P=()=>{x.value=String(D),S.value=String(O),M(),se();let[e,t,n]=k.split(`-`).map(Number);A(C,m(e,t,n,k===i(E)?new Date().getHours():12),w)},F=e=>{let n=O+e,r=D;if(n<1?(n=12,--r):n>12&&(n=1,r+=1),r<1901||r>2099){t(`超出支持范围（1901—2099 年）`,`error`);return}D=r,O=n,P()};b.addEventListener(`click`,e=>{let t=e.target.closest(`[data-cal-day]`);if(!t)return;let[n,r,i]=t.dataset.calDay.split(`-`).map(Number);(n!==D||r!==O)&&(D=n,O=r),j(n,r,i),P()}),T.addEventListener(`click`,e=>{let t=e.target.closest(`[data-cal-day]`);if(!t)return;let[n,r,i]=t.dataset.calDay.split(`-`).map(Number);D=n,O=r,j(n,r,i),P()}),y(`[data-cal-prev]`).addEventListener(`click`,()=>F(-1)),y(`[data-cal-next]`).addEventListener(`click`,()=>F(1)),y(`[data-cal-today]`).addEventListener(`click`,()=>{D=E.getYear(),O=E.getMonth(),j(D,O,E.getDay()),P()}),x.addEventListener(`change`,()=>{D=Number(x.value),P()}),S.addEventListener(`change`,()=>{O=Number(S.value),P()});let I=y(`#cq-date`),L=y(`#cq-time`),ce=y(`[data-query-detail]`),le=y(`[data-query-badge]`),R=()=>{let e=o(I.value);if(!e){t(`请选择有效的日期`,`error`);return}let n=Number((L.value||`12:00`).split(`:`)[0]),r=m(e.getYear(),e.getMonth(),e.getDay(),n);A(ce,r,le)};y(`[data-query-run]`).addEventListener(`click`,R),y(`[data-query-today]`).addEventListener(`click`,()=>{let e=p();I.value=i(e),L.value=`${String(new Date().getHours()).padStart(2,`0`)}:00`,R()}),r.querySelectorAll(`[data-query-shift]`).forEach(e=>{e.addEventListener(`click`,()=>{let t=(o(I.value)??p()).next(Number(e.dataset.queryShift));I.value=i(t),R()})}),I.addEventListener(`change`,R),L.addEventListener(`change`,R);let z=y(`#cc-from`),B=y(`#cc-to`),V=y(`[data-calc-diff-result]`);y(`[data-calc-diff]`).addEventListener(`click`,()=>{let e=o(z.value),n=o(B.value);if(!e||!n){t(`请选择两个有效日期`,`error`);return}let r=u(e,n),a=(r/7).toFixed(2),s=l(e,n),d=c(e,n),f=g(e,1);V.classList.remove(`hidden`),V.innerHTML=`
            <p class="text-sm font-medium text-slate-700">${_(i(e))} → ${_(i(n))}（${r>=0?`向后`:`向前`} ${Math.abs(r)} 天）</p>
            <div class="mt-2 space-y-1">
                ${v([[`相差天数`,`${Math.abs(r)} 天`],[`相差周数`,`${Math.abs(a)} 周`],[`相差整年`,`${Math.abs(d)} 年`],[`其中工作日`,`${s} 天`],[`起始日之后首个工作日`,i(f)]])}
            </div>
        `});let H=y(`#ca-base`),ue=y(`#ca-amount`),de=y(`#ca-unit`),U=y(`[data-calc-add-result]`);y(`[data-calc-add]`).addEventListener(`click`,()=>{let e=o(H.value);if(!e){t(`请选择起始日期`,`error`);return}let n=de.value,r=Number(ue.value)||0,a=ee(e,n,r),c={day:`天`,week:`周`,month:`月`,year:`年`}[n],l=s(a);U.classList.remove(`hidden`),U.innerHTML=`
            <p class="text-sm font-medium text-slate-700">${_(i(e))} ${r>=0?`+`:`-`} ${Math.abs(r)} ${c} = ${_(i(a))}</p>
            <div class="mt-2 space-y-1">
                ${v([[`星期`,`星期${[`日`,`一`,`二`,`三`,`四`,`五`,`六`][a.getWeek()]}`],[`农历`,l.text],[`是否周末`,a.getWeek()===0||a.getWeek()===6?`是`:`否`],[`之后首个工作日`,i(g(a,1))]])}
            </div>
        `});let W=y(`#cl-year`),G=y(`#cl-month`),K=y(`#cl-day`),q=y(`#cl-leap`),J=y(`[data-leap-hint]`),Y=y(`[data-cal-lunar-result]`),X=()=>{G.innerHTML=h.map((e,t)=>`<option value="${t+1}">${e}</option>`).join(``);let e=ne(Number(W.value));e>0?(q.disabled=!1,J.textContent=`该年闰${h[e-1]}`,J.className=`text-indigo-600`):(q.disabled=!0,q.checked=!1,J.textContent=`该年无闰月`,J.className=`text-slate-400`)};W.addEventListener(`change`,X),y(`[data-calc-lunar]`).addEventListener(`click`,()=>{let e=Number(W.value),n=Number(G.value),r=Number(K.value);if(e<1901||e>2099||r<1||r>30){t(`请填写有效日期（1901—2099 年）`,`error`);return}try{let t=a(e,n,r,q.checked),o=m(t.getYear(),t.getMonth(),t.getDay(),12);Y.classList.remove(`hidden`),Y.innerHTML=`
                <p class="text-sm font-medium text-slate-700">农历 ${_(h[n-1])}${q.checked?`（闰）`:``}${r} 日 → 公历 ${_(i(t))}</p>
                <div class="mt-2 space-y-1">
                    ${v([[`星期`,`星期${o.weekLabel}`],[`农历`,`${o.lunar.monthInChinese}月${o.lunar.dayInChinese}`],[`干支`,`${o.lunar.yearInGanZhi}年 ${o.lunar.dayInGanZhi}日`],[`生肖 / 星座`,`${o.lunar.shengXiao} · ${o.xingZuo}座`],[`距今天`,`${u(p(),t)} 天`]])}
                </div>
            `}catch(e){t(`转换失败：${e.message}`,`error`)}});let Z=y(`#cs-date`),Q=y(`[data-cal-solar-result]`);y(`[data-calc-solar]`).addEventListener(`click`,()=>{let e=o(Z.value);if(!e){t(`请选择有效日期`,`error`);return}let n=m(e.getYear(),e.getMonth(),e.getDay(),12);Q.classList.remove(`hidden`),Q.innerHTML=`
            <p class="text-sm font-medium text-slate-700">${_(i(e))} → 农历 ${_(n.lunar.monthInChinese)}月${_(n.lunar.dayInChinese)}</p>
            <div class="mt-2 space-y-1">
                ${v([[`干支`,`${n.lunar.yearInGanZhi}年 ${n.lunar.monthInGanZhi}月 ${n.lunar.dayInGanZhi}日`],[`生肖`,n.lunar.shengXiao],[`星期`,`星期${n.weekLabel}`],[`星座`,`${n.xingZuo}座`],[`是否闰月`,n.lunar.isLeapMonth?`是`:`否`],[`节气`,n.lunar.jieQi||`无`]])}
            </div>
        `});let $=i(E);I.value=$,Z.value=$,z.value=$,B.value=i(E.next(30)),H.value=$,W.value=String(E.getYear()),K.value=`1`,X(),P(),R()}typeof document<`u`&&(document.readyState===`loading`?document.addEventListener(`DOMContentLoaded`,b):b());