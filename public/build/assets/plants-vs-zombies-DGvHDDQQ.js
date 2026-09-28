import{createStage as e,useGameStyles as t}from"./shell-CKscAe9Z.js";var n=900,r=600,i=`
.g-pvz-frame-wrap {
    width: 100%;
    max-width: 900px;
    margin: 0 auto;
}
.g-pvz-frame {
    display: block;
    width: 100%;
    border: 0;
    border-radius: 0.5rem;
    background: #f5f5d8;
    box-shadow: 0 10px 26px rgb(15 23 42 / 0.2);
}
`,a={id:`plants-vs-zombies`,name:`植物大战僵尸`,desc:`原版 1:1 移植：收集阳光、种植植物，抵挡一波波僵尸，除草车是每行最后的防线。`,tags:[`塔防`,`鼠标 / 触控`],how:[`先点画面中的「点击开始游戏」；然后从左侧卡片选植物，再点草坪对应格子放置`,`阳光靠天上掉落与向日葵产出积累，点一下阳光即可收集`,`豌豆射手 / 双发豌豆 / 加特林负责输出，坚果墙挡路，食人花吞僵尸，樱桃炸弹清掉一片`,`每行有一辆除草车，僵尸突破最左侧时会自动清掉整行；该行除草车用完后被突破就结束了`],mount(a){t(`plants-vs-zombies`,i);let o=e(a);o.classList.replace(`max-w-xl`,`max-w-5xl`);let s=document.createElement(`div`);s.className=`g-pvz-frame-wrap`;let c=document.createElement(`iframe`);c.className=`g-pvz-frame`,c.title=`植物大战僵尸`,c.src=`/games/plants-vs-zombies/index.html`,c.setAttribute(`allowfullscreen`,`true`),c.style.height=`${r}px`,s.append(c),o.append(s);let l=document.createElement(`p`);l.className=`text-xs leading-relaxed text-slate-400`,l.textContent=`原版素材与逻辑来自开源项目 yangyunhe369/h5-game-plantsVSzombies（MIT 许可），游戏美术版权归原作者及原版权方所有，仅作学习交流。`,o.append(l);let u=()=>{let e=s.clientWidth||n,t=Math.min(1.6,e/n);c.style.height=`${Math.round(r*t)}px`;try{let e=c.contentDocument;e?.documentElement&&(e.documentElement.style.zoom=String(t),e.documentElement.style.overflow=`hidden`)}catch{}},d=()=>u();c.addEventListener(`load`,d);let f=typeof ResizeObserver==`function`?new ResizeObserver(u):null;return f?.observe(s),window.addEventListener(`resize`,u),u(),()=>{f?.disconnect(),window.removeEventListener(`resize`,u),c.removeEventListener(`load`,d),c.remove()}}};export{a as default};