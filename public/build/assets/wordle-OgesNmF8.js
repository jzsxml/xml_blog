import{createBar as e,createOverlay as t,createStage as n,readBest as r,saveBest as i,useGameStyles as a}from"./shell-CKscAe9Z.js";var o={4:`able.acid.area.army.away.baby.back.ball.band.bank.base.bath.bear.beat.bell.best.bird.blue.boat.body.bone.book.boot.bowl.cake.calm.card.care.case.cash.city.club.coat.code.cold.cook.cool.copy.dark.data.dawn.deep.desk.door.down.draw.east.easy.edge.face`.split(`.`),5:`about.above.actor.admit.adopt.adult.after.again.agent.agree.ahead.alarm.album.alert.alive.allow.alone.along.among.anger.angle.apple.apply.arena.argue.arise.array.aside.asset.audio.avoid.awake.award.aware.basic.beach.begin.below.bench.birth.black.blame.blind.block.blood.board.boost.brain.brand.bread.break.brief.bring.broad.brown.build.buyer.cable.carry.catch.cause.chain.chair.charm.chart.chase.cheap.check.chest.chief.child.civil.claim.class.clean.clear.click.clock.close.coach.coast.count.court.cover.craft.crash.cream.crime.cross.crowd.crown.curve.cycle.daily.dance.dealt.death.delay.depth.doubt`.split(`.`),6:`accept.access.across.action.active.actual.advice.affect.afford.agenda.almost.always.amount.animal.annual.answer.anyone.appeal.appear.around.artist.aspect.assess.assist.assume.attach.attack.attend.author.avenue.backup.balance.barrel.basket.battle.beauty.become.before.behalf.behind.belief.belong.better.beyond.bitter.border.bottle.bottom.branch.breath.bridge.bright.broken.budget.button.camera.cancel.cancer.candle.canvas`.split(`.`)},s={4:{guesses:6,label:`简单（4 字母 · 6 次）`},5:{guesses:6,label:`中等（5 字母 · 6 次）`},6:{guesses:5,label:`困难（6 字母 · 5 次）`}},c=[`qwertyuiop`,`asdfghjkl`,`zxcvbnm`],l=`
.g-wordle-board {
    display: grid;
    gap: 0.4rem;
}
.g-wordle-row {
    display: grid;
    gap: 0.4rem;
}
.g-wordle-tile {
    display: grid;
    place-items: center;
    aspect-ratio: 1 / 1;
    border-radius: 0.6rem;
    border: 2px solid var(--color-slate-200);
    background: var(--color-white);
    font-size: clamp(1rem, 4vw, 1.35rem);
    font-weight: 700;
    text-transform: uppercase;
    color: var(--color-slate-700);
    transition: background-color 0.15s ease, border-color 0.15s ease, transform 0.1s ease;
}
.g-wordle-tile.is-filled {
    border-color: var(--color-slate-400);
}
.g-wordle-tile.is-correct {
    border-color: #16a34a;
    background: #16a34a;
    color: #fff;
}
.g-wordle-tile.is-present {
    border-color: #ca8a04;
    background: #ca8a04;
    color: #fff;
}
.g-wordle-tile.is-absent {
    border-color: var(--color-slate-400);
    background: var(--color-slate-400);
    color: #fff;
}
.g-wordle-keys {
    display: grid;
    width: 100%;
    max-width: 24rem;
    gap: 0.3rem;
}
.g-wordle-key {
    flex: 1 1 auto;
    min-width: 1.9rem;
    padding: 0.5rem 0;
    border-radius: 0.5rem;
    background: var(--color-slate-200);
    font-size: 0.78rem;
    font-weight: 600;
    text-transform: uppercase;
    color: var(--color-slate-600);
    cursor: pointer;
}
.g-wordle-key.is-correct {
    background: #16a34a;
    color: #fff;
}
.g-wordle-key.is-present {
    background: #ca8a04;
    color: #fff;
}
.g-wordle-key.is-absent {
    background: var(--color-slate-300);
    color: var(--color-slate-500);
}
`,u={id:`wordle`,name:`猜单词`,desc:`6 次机会猜出隐藏的英文单词，用颜色反馈逐步逼近答案。`,tags:[`单词`,`键盘 / 触控`],how:[`先选难度：4 / 5 字母有 6 次机会，6 字母有 5 次机会`,`每猜一个词后，绿色表示字母和位置都对，黄色表示字母存在但位置不对，灰色表示答案里没有这个字母`,`实体键盘直接输入，回车提交、退格删除；也可以点屏幕键盘。猜中会显示用了多少次机会`],mount(u){a(`wordle`,l);let d=n(u),f=e([[`row`,`已猜`,0],[`left`,`剩余机会`,0],[`best`,`最少次数`,r(`wordle`)||`—`]]),p=document.createElement(`select`);p.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(s).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,p.append(n)}),p.value=`5`,f.actions.append(p),f.button(`重新开始`,()=>I(),{primary:!0}),d.append(f.element);let m=document.createElement(`div`);m.className=`g-wordle-board`,d.append(m);let h=document.createElement(`div`);h.className=`g-wordle-keys`,d.append(h);let g=document.createElement(`p`);g.className=`text-sm text-slate-500`,g.textContent=`用键盘或屏幕键盘输入单词，回车提交`,d.append(g);let _=t(d),v=5,y=6,b=``,x=[],S=``,C=!1,w=new Map,T=[],E=[],D=()=>{T.forEach(e=>{let t=w.get(e.dataset.letter);e.classList.remove(`is-correct`,`is-present`,`is-absent`),t&&e.classList.add(`is-${t}`)})},O=()=>{E.forEach((e,t)=>{let n=x[t]??``,r=x[t]?k(n):null;e.forEach((e,i)=>{let a=r?n[i]:t===x.length?S[i]??``:``;e.textContent=a??``,e.classList.toggle(`is-filled`,!!a),e.classList.remove(`is-correct`,`is-present`,`is-absent`),r&&e.classList.add(`is-${r[i]}`)})}),f.set(`row`,x.length),f.set(`left`,Math.max(0,y-x.length))},k=e=>{let t=Array(v).fill(`absent`),n=b.split(``);return e.split(``).forEach((e,r)=>{e===b[r]&&(t[r]=`correct`,n[r]=null)}),e.split(``).forEach((e,r)=>{if(t[r]===`correct`)return;let i=n.indexOf(e);i>=0&&(t[r]=`present`,n[i]=null)}),t},A=e=>{let t=k(e),n={absent:0,present:1,correct:2};e.split(``).forEach((e,r)=>{let i=t[r],a=w.get(e);(!a||n[i]>n[a])&&w.set(e,i)}),D()},j=e=>{C=!0;let t=x.length,n=e?i(`wordle`,Math.max(1,y-t+1)):r(`wordle`);f.set(`best`,n||`—`),g.textContent=e?`猜中了！答案 ${b}`:`没猜出来，答案是 ${b}`,_.show({heading:e?`猜中了 🎉（第 ${t} 次）`:`机会用完了`,message:e?`答案是 ${b}，最少次数记录已更新为 ${n}。`:`正确答案是 ${b}，再试一次吧。`,label:`再来一局`,onAction:()=>I()})},M=()=>{if(!C){if(S.length!==v){g.textContent=`需要输入 ${v} 个字母`;return}if(x.push(S),A(S),S=``,O(),x[x.length-1]===b){j(!0);return}if(x.length>=y){j(!1);return}g.textContent=`还剩 ${y-x.length} 次机会`}},N=e=>{C||S.length>=v||(S+=e,O())},P=()=>{C||S.length===0||(S=S.slice(0,-1),O())},F=e=>{if(!(e.metaKey||e.ctrlKey||e.altKey)){if(e.key===`Enter`){e.preventDefault(),M();return}if(e.key===`Backspace`){e.preventDefault(),P();return}e.key.length===1&&/[a-zA-Z]/.test(e.key)&&N(e.key.toLowerCase())}};c.forEach((e,t)=>{let n=document.createElement(`div`);if(n.className=`flex justify-center gap-1`,t===2){let e=document.createElement(`button`);e.type=`button`,e.className=`g-wordle-key`,e.textContent=`回车`,e.addEventListener(`click`,()=>M()),n.append(e)}if(e.split(``).forEach(e=>{let t=document.createElement(`button`);t.type=`button`,t.className=`g-wordle-key`,t.dataset.letter=e,t.textContent=e,t.addEventListener(`click`,()=>N(e)),n.append(t),T.push(t)}),t===2){let e=document.createElement(`button`);e.type=`button`,e.className=`g-wordle-key`,e.textContent=`⌫`,e.addEventListener(`click`,()=>P()),n.append(e)}h.append(n)});let I=()=>{v=Number(p.value)||5,y=s[v].guesses,b=o[v][Math.floor(Math.random()*o[v].length)],x=[],S=``,C=!1,w.clear(),D(),_.hide(),g.textContent=`${v} 个字母，共 ${y} 次机会，回车提交`,m.replaceChildren(),m.style.gridTemplateColumns,m.style.gridTemplateColumns=`repeat(${v}, minmax(0, 1fr))`,E.length=0;for(let e=0;e<y;e++){let e=document.createElement(`div`);e.className=`g-wordle-row`,e.style.gridTemplateColumns=`repeat(${v}, minmax(0, 1fr))`;let t=[];for(let n=0;n<v;n++){let n=document.createElement(`div`);n.className=`g-wordle-tile`,e.append(n),t.push(n)}m.append(e),E.push(t)}O()};return p.addEventListener(`change`,()=>I()),window.addEventListener(`keydown`,F),I(),()=>{window.removeEventListener(`keydown`,F)}}};export{u as default};