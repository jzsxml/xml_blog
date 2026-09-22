const __vite__mapDeps=(i,m=__vite__mapDeps,d=(m.f||(m.f=["assets/main-CpRtNLAl.js","assets/rolldown-runtime-Dd_uD5pT.js","assets/lib-BvtjpejU.js","assets/esm-Dnt3XeLP.js"])))=>i.map(i=>d[i]);
import{a as e,c as t,t as n,u as r}from"./shared-pVM0hZZn.js";import{n as i,t as a}from"./html-minify-DGz9DBgm.js";import{t as o}from"./preload-helper-CwIXHf_L.js";var s={javascript:{label:`JavaScript`,extension:`js`,format:async e=>{let[t,n,r]=await Promise.all([o(()=>import(`./standalone-DbyFjvTU.js`),[]),o(()=>import(`./babel-Bi_28hhi.js`),[]),o(()=>import(`./estree-DGmLqopC.js`),[])]);return t.format(e,{parser:`babel`,plugins:[n,r],printWidth:100,singleQuote:!0})},minify:async e=>{let{minify:t}=await o(async()=>{let{minify:e}=await import(`./main-CpRtNLAl.js`);return{minify:e}},__vite__mapDeps([0,1])),n=await t(e,{compress:!0,mangle:!0,format:{comments:!1}});if(n.code===void 0)throw Error(`压缩失败，未返回结果`);return n.code}},css:{label:`CSS`,extension:`css`,format:async e=>{let[t,n]=await Promise.all([o(()=>import(`./standalone-DbyFjvTU.js`),[]),o(()=>import(`./postcss-BGPku9Nr.js`),[])]);return t.format(e,{parser:`css`,plugins:[n]})},minify:async e=>{let{minify:t}=await o(async()=>{let{minify:e}=await import(`./lib-BvtjpejU.js`);return{minify:e}},__vite__mapDeps([2,1]));return t(e).css}},html:{label:`HTML`,extension:`html`,format:async e=>{let[t,n,r,i,a]=await Promise.all([o(()=>import(`./standalone-DbyFjvTU.js`),[]),o(()=>import(`./babel-Bi_28hhi.js`),[]),o(()=>import(`./estree-DGmLqopC.js`),[]),o(()=>import(`./postcss-BGPku9Nr.js`),[]),o(()=>import(`./html-BryNQ_yx.js`),[])]);return t.format(e,{parser:`html`,plugins:[a,n,r,i],printWidth:100})},minify:e=>a(e)},json:{label:`JSON`,extension:`json`,format:e=>JSON.stringify(JSON.parse(e),null,2),minify:e=>JSON.stringify(JSON.parse(e))},sql:{label:`SQL`,extension:`sql`,format:async e=>{let{format:t}=await o(async()=>{let{format:e}=await import(`./esm-Dnt3XeLP.js`).then(e=>e.t);return{format:e}},__vite__mapDeps([3,1]));return t(e,{language:`sql`,keywordCase:`upper`,tabWidth:2})},minify:e=>i(e)}},c={javascript:`// 斐波那契数列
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
`)[0];return t?`${r}（第 ${t} 行${typeof n==`number`?`，第 ${n+1} 列`:``}）`:r}function u(){let i=document.querySelector(`[data-tool]`);if(!i)return;t();let a=i.querySelector(`#code-language`),o=i.querySelector(`#code-input`),u=i.querySelector(`#code-output`),d=i.querySelector(`#code-status`),f=i.querySelector(`#code-stats`),p=i.querySelector(`[data-download]`),m=()=>s[a.value],h=!1,g=async t=>{let i=o.value;if(!h){if(!i.trim()){r(d,`请输入需要处理的代码。`);return}h=!0,r(d,`正在加载处理引擎…`,`ok`);try{let a=await m()[t](i),o=n(i),s=n(a);u.textContent=a,f.textContent=t===`minify`?`${e(o)} → ${e(s)} · 减少 ${Math.max(0,Math.round((1-s/o)*100))}%`:`${e(o)} → ${e(s)}`,p&&(p.dataset.filename=`result.${m().extension}`),r(d,t===`minify`?`压缩完成。`:`格式化完成。`,`ok`)}catch(e){r(d,`处理失败：${l(e)}`)}finally{h=!1}}};i.querySelector(`#code-format`)?.addEventListener(`click`,()=>g(`format`)),i.querySelector(`#code-minify`)?.addEventListener(`click`,()=>g(`minify`)),i.querySelector(`#code-sample`)?.addEventListener(`click`,()=>{o.value=c[a.value]??``,u.textContent=``,f.textContent=``,r(d,`已载入 ${m().label} 示例代码。`,`ok`)}),a.addEventListener(`change`,()=>{u.textContent=``,f.textContent=``,d.classList.add(`hidden`),p&&(p.dataset.filename=`result.${m().extension}`)}),o.addEventListener(`input`,()=>{f.textContent=o.value?`输入 ${e(n(o.value))}`:``}),o.value=c.javascript}typeof document<`u`&&(document.readyState===`loading`?document.addEventListener(`DOMContentLoaded`,u):u());