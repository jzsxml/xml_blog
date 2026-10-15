const __vite__mapDeps=(i,m=__vite__mapDeps,d=(m.f||(m.f=["assets/main-CpRtNLAl.js","assets/rolldown-runtime-Dd_uD5pT.js","assets/lib-BvtjpejU.js","assets/esm-Dnt3XeLP.js"])))=>i.map(i=>d[i]);
import{t as e}from"./preload-helper-CwIXHf_L.js";import{a as t,c as n,t as r,u as i}from"./shared-pVM0hZZn.js";import{n as a,t as o}from"./html-minify-DGz9DBgm.js";var s={javascript:{label:`JavaScript`,extension:`js`,format:async t=>{let[n,r,i]=await Promise.all([e(()=>import(`./standalone-DbyFjvTU.js`),[]),e(()=>import(`./babel-Bi_28hhi.js`),[]),e(()=>import(`./estree-DGmLqopC.js`),[])]);return n.format(t,{parser:`babel`,plugins:[r,i],printWidth:100,singleQuote:!0})},minify:async t=>{let{minify:n}=await e(async()=>{let{minify:e}=await import(`./main-CpRtNLAl.js`);return{minify:e}},__vite__mapDeps([0,1])),r=await n(t,{compress:!0,mangle:!0,format:{comments:!1}});if(r.code===void 0)throw Error(`压缩失败，未返回结果`);return r.code}},css:{label:`CSS`,extension:`css`,format:async t=>{let[n,r]=await Promise.all([e(()=>import(`./standalone-DbyFjvTU.js`),[]),e(()=>import(`./postcss-BGPku9Nr.js`),[])]);return n.format(t,{parser:`css`,plugins:[r]})},minify:async t=>{let{minify:n}=await e(async()=>{let{minify:e}=await import(`./lib-BvtjpejU.js`);return{minify:e}},__vite__mapDeps([2,1]));return n(t).css}},html:{label:`HTML`,extension:`html`,format:async t=>{let[n,r,i,a,o]=await Promise.all([e(()=>import(`./standalone-DbyFjvTU.js`),[]),e(()=>import(`./babel-Bi_28hhi.js`),[]),e(()=>import(`./estree-DGmLqopC.js`),[]),e(()=>import(`./postcss-BGPku9Nr.js`),[]),e(()=>import(`./html-BryNQ_yx.js`),[])]);return n.format(t,{parser:`html`,plugins:[o,r,i,a],printWidth:100})},minify:e=>o(e)},json:{label:`JSON`,extension:`json`,format:e=>JSON.stringify(JSON.parse(e),null,2),minify:e=>JSON.stringify(JSON.parse(e))},sql:{label:`SQL`,extension:`sql`,format:async t=>{let{format:n}=await e(async()=>{let{format:e}=await import(`./esm-Dnt3XeLP.js`).then(e=>e.t);return{format:e}},__vite__mapDeps([3,1]));return n(t,{language:`sql`,keywordCase:`upper`,tabWidth:2})},minify:e=>a(e)}},c={javascript:`// 斐波那契数列
function fib(n) {
  if (n <= 1) { return n; }
  return fib(n - 1) + fib(n - 2);
}

const cache = new Map();
const result = [1, 2, 3, 4, 5].map(function (item) { return item * 2; });
console.log("结果", result, fib(10), cache);`,css:`/* 卡片样式 */
.card   {
    display:flex;
    padding :  16px 20px ;
    border-radius:12px;
    background : #ffffff ;
}
.card:hover{ box-shadow:0 10px 20px rgba(15,23,42,.08); }`,html:`<!-- 页面片段 -->
<div class="card">
  <h2 class="title">  标题  </h2>
  <p>
     这是一段文字，行内 <strong> 加粗 </strong> 以及 <a href="#">链接</a>。
  </p>
  <pre>  这里的空白   会被保留  </pre>
</div>`,json:`{"name":"blog","tags":["laravel","tailwind"],"author":{"name":"站长","admin":true}}`,sql:`-- 查询最近发布的文章
SELECT p.id, p.title, c.name AS category, COUNT(v.id) AS views
FROM posts p
LEFT JOIN categories c ON c.id = p.category_id
LEFT JOIN views v ON v.post_id = p.id
/* 只看已发布 */
WHERE p.status = 'published' AND p.published_at <= NOW()
GROUP BY p.id, p.title, c.name
ORDER BY p.published_at DESC
LIMIT 20;`};function l(e){let t=e?.loc?.start?.line??e?.line,n=e?.loc?.start?.column??e?.col,r=String(e?.message??e).split(`
`)[0];return t?`${r}（第 ${t} 行${typeof n==`number`?`，第 ${n+1} 列`:``}）`:r}function u(){let e=document.querySelector(`[data-tool]`);if(!e)return;n();let a=e.querySelector(`#code-language`),o=e.querySelector(`#code-input`),u=e.querySelector(`#code-output`),d=e.querySelector(`#code-status`),f=e.querySelector(`#code-stats`),p=e.querySelector(`[data-download]`),m=()=>s[a.value],h=!1,g=async e=>{let n=o.value;if(!h){if(!n.trim()){i(d,`请输入需要处理的代码。`);return}h=!0,i(d,`正在加载处理引擎…`,`ok`);try{let a=await m()[e](n),o=r(n),s=r(a);u.textContent=a,f.textContent=e===`minify`?`${t(o)} → ${t(s)} · 减少 ${Math.max(0,Math.round((1-s/o)*100))}%`:`${t(o)} → ${t(s)}`,p&&(p.dataset.filename=`result.${m().extension}`),i(d,e===`minify`?`压缩完成。`:`格式化完成。`,`ok`)}catch(e){i(d,`处理失败：${l(e)}`)}finally{h=!1}}};e.querySelector(`#code-format`)?.addEventListener(`click`,()=>g(`format`)),e.querySelector(`#code-minify`)?.addEventListener(`click`,()=>g(`minify`)),e.querySelector(`#code-sample`)?.addEventListener(`click`,()=>{o.value=c[a.value]??``,u.textContent=``,f.textContent=``,i(d,`已载入 ${m().label} 示例代码。`,`ok`)}),a.addEventListener(`change`,()=>{u.textContent=``,f.textContent=``,d.classList.add(`hidden`),p&&(p.dataset.filename=`result.${m().extension}`)}),o.addEventListener(`input`,()=>{f.textContent=o.value?`输入 ${t(r(o.value))}`:``}),o.value=c.javascript}typeof document<`u`&&(document.readyState===`loading`?document.addEventListener(`DOMContentLoaded`,u):u());