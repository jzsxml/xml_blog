import{c as e,d as t,f as n,i as r,u as i}from"./shared-fcGPBbm8.js";var a=1123,o=[{id:`large`,label:`大格（72）`,size:72},{id:`medium`,label:`中格（56）`,size:56},{id:`small`,label:`小格（44）`,size:44}],s=[{id:`tian`,label:`田字格`},{id:`mi`,label:`米字格`},{id:`hui`,label:`回宫格`},{id:`plain`,label:`方格`}],c=[{id:`trace`,label:`浅灰描红`},{id:`hollow`,label:`空心描边`},{id:`solid`,label:`实心`}],l=[{id:`kai`,label:`楷体`,stack:`"KaiTi", "STKaiti", "Kaiti SC", "楷体", serif`},{id:`song`,label:`宋体`,stack:`"SimSun", "Songti SC", "宋体", serif`},{id:`hei`,label:`黑体`,stack:`"SimHei", "Heiti SC", "Microsoft YaHei", "黑体", sans-serif`}];function u(e){return Array.from(String(e??``).replace(/\s+/g,``)).filter(e=>/\p{Script=Han}/u.test(e))}function d(e){let t=Math.trunc(Number(e));return Number.isFinite(t)?Math.min(6,Math.max(1,t)):3}function f(e,t=12){return e===`row`?Math.max(1,Math.trunc(Number(t))||1):d(e)}function p(e,t=3,n=12){let r=f(t,n),i=[];return e.forEach(e=>{for(let t=0;t<r;t++)i.push(e)}),i}function m(e){let t=o.find(t=>t.id===e||String(t.size)===String(e));return t?t.size:o[1].size}function h({cell:e,pageWidth:t=794,pageHeight:n=a,margin:r=56,headerHeight:i=72,footerHeight:o=32}){let s=t-r*2,c=n-r*2-i-o,l=Math.max(1,Math.floor(s/e)),u=Math.max(1,Math.floor(c/e));return{cols:l,rows:u,perPage:l*u,gridWidth:l*e,gridHeight:u*e,originX:r+Math.floor((s-l*e)/2),originY:r+i}}function g(e,t){if(t<=0)return[];let n=[];for(let r=0;r<e.length;r+=t)n.push(e.slice(r,r+t));return n}var _=[{id:`g1a`,label:`一年级上册`,chars:`一二三上 口目耳手 日田禾火 虫云山 八十
了子人大 月儿头里 可东西 天四是
女开
水去来不 小少牛果鸟 早书刀尺本 木林土力心 中五立正
在后我好 长比巴把 下个雨们 问有半从你 才明同学 自己门衣 白的又和
竹牙马用几 只石多出见 对妈全回
工厂`},{id:`g1b`,label:`一年级下册`,chars:`春冬风雪花飞入 姓什么双国王方 青清气晴情请生 字左右红时动万
吃叫主江住没以 会走北京门广公 过各种样伙伴这 太阳校金秋因为 他地河说也听哥
单居招呼快乐 玩很当音讲行许 思床前光低故乡 色外看爸晚笑再 午节叶米真分豆
那着到高兴千成 间迷造运池欢网 古凉细夕李语香 打拍跑足声身体 之相近习远玉义
首采无树爱尖角 亮机台放鱼朵美 直呀边呢吗吧加 文次找平办让包 钟元洗共已经坐
要连百还舌点 块非常往瓜进空 病医别干奇七星 吓怕跟家羊象都 捉条爬姐您草房`},{id:`g2a`,label:`二年级上册`,chars:`两就哪宽顶肚皮孩跳 变极片傍海洋作坏给带 法如脚它娃她毛更知识
处园桥群队旗铜号领巾 杨壮桐枫松柏棉杉化桂 歌写丛深六熊猫九朋友 季吹肥农事忙归戴辛苦
称柱底杆秤做岁站船然 画幅评奖纸报另及拿并 封信支圆珠笔灯句电影 哄先闭脸沉发窗沙
依尽黄层照炉烟挂川 南部些巨位每升闪狗 湾名胜迹央丽展现 产份坡枝客老收城市
井观沿答渴喝话际 脚道阵朗枯却第将难纷 棵谢次想盯言呢邻治怪 楼年夜披轻利
扁担志伍师军战士 忘泼度龙炮穿始令 刘胡兰反村关 危敢惊阴似野苍茫 孩于论岸屋切久散步
唱赶旺旁浑候谁汽 食物爷就爪神活猪 折张祝扎抓吵但哭 得秧苗汗急场被伤路`},{id:`g2b`,label:`二年级下册`,chars:`诗童趁碧妆绿丝剪 冲寻姑娘仔吐柳荡桃杏 鲜邮递员原叔局堆认礼 邓植格引注满休息
锋昨冒留弯背洒温暖 能桌味买具甘甜菜劳 匹妹波纹像景恋舍求 州华岛峡族谊齐奋
贴街舟艾敬转团热闹 贝壳甲骨钱币与财购 烧茄烤鸭肉鸡蛋炒饭 彩梦森拉结苹般精灵
伞姨弟便教游戏母 周围句补充药合死记 屁股净总幸婶使劲 亡牢钻劝丢告筋疲
图课摆座室交哈页抢嘻 愿意麦该伯刻突掉 湖莲穷荷绝含岭吴 雷乌黑压垂户新迎扑
指针帮助导永碰特积 杯失洗澡容易浴桶 扇慢遇兔安根痛最 店决定商夫终完换期
蛙卖搬倒籽泉破应 整抽纺织编怎布消 祖啊浓望蓝摘掏赛忆 觉值类艰弓炎害此`},{id:`g3a`,label:`三年级上册`,chars:`晨绒球汉艳服装扮静停粗影 荒笛舞狂功罚假互所够猜扬臂 寒径斜霜赠盖菊残君橙送挑
铺泥晶院墙印排列规则乱棕迟 盒颜料票飘争仙闻梨勾油曲丰 柴冷旧裙怜饿乎焰蜡烛富诉离
旅咱偷救命拼扫胃管乎咬流泪 准备等暴睡壁砍蜘蛛漂撞饱晒 搭亲父啦响羽翠嘴悄吞哦捕
蒲英盛耍喊欠钓而察拢趣喜 断楚至孤帆饮初镜未磨遥银盘 优淡浅错岩挺刺鼓数厚宝贵业
滨灰飘渔遍躺载靠亚夏除踩洁 脑袋严实挡视线坛显材软刮库 妙演奏琴感受激击器滴敲鸣诉
读虾麻勇蚂蚁短栽梨寸柔摇册 朝雾蒙鼻抖露湿吸猎翅膀重 司庭登跌众弃持
郊养粉谷粒男或者冻冷惜肯诚 术斗焰刚烈离血仍取匆险`},{id:`g3b`,label:`三年级下册`,chars:`融燕鸳鸯惠崇芦芽梅溪泛减 凑拂集聚形掠偶尔沾倦闲纤痕 瓣蓬胀裂姿势仿佛随蹈止
守株待宋耕触颈释其 骄傲谦虚懦弱提尘讶捧代价 鹿塘映欣赏匀致配哎狮追叹
符欲魂借酒何牧兄独异佳 世界伟录保存约验捞阿欧洲社 赵省县匠设计史创举且智慧历
芬芳内醒寿苏强示昆修建组 蜜蜂辨阻跨括检查确误途陌 宇宙淌秘密栋梯铃乘绪篇越
状狐狸腰零巧克力肠继续抬烦 墨染竿腾碎拨浪葫爽蘑菇 表胆理夺骂仇差付倍虽鬼泡件
皂剩碗悠若透娇扯仰串婴希 呈幻诱润芒冰剑普模型 宁官汪参攻推迅速退轮煤铁
必胡灿骑秒腿凶猛接庙威武镇 性卷货算夹夸务衬衫负责艺 漏喂胖驴贼狼莫厉抱架胶粘偏`},{id:`g4a`,label:`四年级上册`,chars:`潮据堤阔盼滚顿逐渐堵犹崩震霎余 淘牵鹅卵坑洼填庄稼俗跃葡萄稻熟
豌按舒适暗恐僵硬枪耐探愉曾沟溢 蚊即科横竖绳系蝇证研究达驾驶
唤纪技改程超亿核奥益联质哲任善 暮吟题侧峰庐缘降费须逊输
虎操占嫩顺均叠隙茎柄萎瞧固 宅临慎选择址良穴厅卧专卫较
睁翻斧劈缓浊丈撑竭累血液奔茂滋 帝曰溺返衔
悲惨兽佩坚违抗环锁既狠著愤获 嗅呆奈巢齿躯掩护幼搏庞量愣
级链颤攀猴念辫呵 摸甚跪捶绕顽脖脱概惹昏握摔凭掐
段俩练套裤逃罩亏挖撤堂砸锅 否旋况败椅尤恨帅预溃品丑豪
塞秦征词催醉杰亦雄项 肃晰振胸怀赞效凡顾训斥 戎尝诸竞唯
豹派娶媳妇淹逼浮旱徒扔饶骗灌溉`},{id:`g4b`,label:`四年级下册`,chars:`杂稀蜻蜓蝶宿徐疏茅檐翁笼赖剥 构饰蹲凤序投例率耸踏倘绘谐寄眠
慰藉卜锐滩帐烁蝙蝠霸鹰 怒吼脂拭餐划晌辣渗挣番埋刷测详
笨钝鸽毫凌末描隧态吨颅膨肢翼辟 纳拥箱臭蔬碳钢隐健康胞疾防灶需
繁漫灭藤萝膝涛躲 瓶挤叉挥 桦涂茸绣潇穗朦胧寂霞抹
忧虑贪职屏蹭稿腔解闷蛇遭殃盆勃 讨厌坝忠毒绩孵警戒歪咕汤掘伏啼
调促颇剧苟譬侍馆附脾敏捷昂供添 扩范努刹烂替镶紫仅
浙罗杜鹃窄郁肩臀移额陆乳笋端源 囊萤恭勤博贫逢
晋扭炕铅晃哩栓胳膊劫绸扒敌尸慌 芙蓉洛壶雁砚乾坤 射弹启荣爆炸
伦腹剖窟窿混嘶维秩岗宰措遣践 介绍妖矩乖撵烫丫拽福舔葵瘦棒罢
硕允砌牌禁惩踪啸私颊拆`},{id:`g5a`,label:`五年级上册`,chars:`宜鹤嫌朱嵌框匣嗜哨恩韵 亩播浇吩咐亭榨慕矮谈 懂兰箩婆糕饼浸缠茶捡
汛访鞋挽隔懒惰稳衡协绰 召臣议宫献诺典抄罪怯拒荆 冠俯喷枚箭筒束赤圈置
侵略筑堡党丘妨蔽陷拐 酬珍叮嘱塌焦誓谎延悔扶 郎爹嫂辆歹罕纱妻趟托溜婚辈挨
祭乃熏杭亥恃哀拘 泻潜试胎皇履疆 毁估拱辉煌殿陵览境宏唐闯统销奉
摄氏殖粮炭区杀菌疗 鼠秀玲珑歇窝滑拾狭勉梳 辞抑碌吊酷暑噪脊罩竟哇忍械酸权
蚕考疼席糖屑迪钉陪毕煮枕 孙泊愁寺榆畔 黎晕漆幕愈旷怡逸免
桨榕纠耀桩涨塔梢暇眉抛 耻诲谓诵岂 舅津斩限凯葛述贾衰刊琐朴`},{id:`g5b`,label:`五年级下册`,chars:`昼耘桑晓 蝴蝶蚱嗡樱榆拔瞎铲锄割尾承拴瓢逛 妒忌曹督委鲁遮疑惑寨擂呐插
冈饥碟斤俺榜杖申兼勿拖悉坠膛截 篱仞岳摩遗涕巫 彭拟谋瑞损锻炼眷赴搞殊尊签革
庆诊沃龄匪绷审剂施吭崭衷慈祥 跤搂仗鞭欺挠扳腕剃腮疤监侄喉咙
浆傅袱障芝圣犯馅轰堪诈傻捏怔 矛盾誉吾 丧瞪耀讥讽蔑锣赢
艘航肆帽桅撕逗唬钩扭咧舱鸥瞄 尼斯艇纵艄翘垫姆祷雇簇哗码
仪眺骏驰辽绵凳吆铛罐恢踢牲畜 梁聪诣禽 拇搔痒秽轧拧螺纽扣貌仓渺享庸憎`},{id:`g6a`,label:`六年级上册`,chars:`毯陈裳虹蹄腐羞涩微 缀窥幽雅案拙帘薄糊蕾恰襟恍怨 德鹊蝉 律崖渡索
寇副榴弹抡贯棋悬沸涧雹屹悦迈屈 政府宾盏栏汇爆宣阅制坦距隆射
凛疙瘩棍裁筹橡雕跺颓沮丧趴屉 谜尚氧倾揭斑燥漠磁御素盗
咆哮嗓哑揪瞪呻废 汹涌澎湃熄掀困唉淋嘿糟嘛皱勺 棚苔藓坪蔗瀑增缝谚
袖篷缩疯瓦柜喧甩嚷蒜酱唇蹦 涯莺 莹裹篮蔼资矿慷慨贡滥基睹 哉巍弦锦曝矣
谱菜茵盲纯键缕陶 郑拜租厨毡羞撒缚猬伶俐窜 搁综澄萍漾削瞬凝骤掷陡`},{id:`g6b`,label:`六年级下册`,chars:`醋饺摊拌擦眨宵燃戚贩彼贺轿骆驼 腊粥腻枣咽匙搅稠肿熬褐缸脏筷
御侯皎章泣盈脉栖鸦 惧凄寞宴霉籍聊乏控贷剔毙抵袭覆 藏挪徘徊蒸裸
媚砖叨绊绞耽揉绽沫搓惶吻偎 络锤凿焚 稚避峻啪僻瞅靴魔刑哼绑啃袍押执
彻迁泰迫批标牺炊葬 援俱弗辩 域惯圃盐溅蕊搜蚯蚓版阶 脆拦恶蟋蟀`}];function v(e){let t=_.find(t=>t.id===e);return t?t.chars:``}var y=2,b={red:`rgba(248, 113, 113, 0.55)`,blue:`rgba(96, 165, 250, 0.55)`,gray:`rgba(148, 163, 184, 0.65)`},x={trace:`#cbd5e1`,hollow:`#94a3b8`,solid:`#0f172a`};function S(){let d=document.querySelector(`[data-tool]`);if(!d)return;e();let S=d.dataset.endpoint??``,C=d.querySelector(`#cb-text`),w=d.querySelector(`#cb-grade`),T=d.querySelector(`#cb-grade-fill`),E=d.querySelector(`#cb-title`),D=d.querySelector(`#cb-repeat`),O=d.querySelector(`#cb-cell`),k=d.querySelector(`#cb-grid`),A=d.querySelector(`#cb-font`),j=d.querySelector(`#cb-trace`),M=d.querySelector(`#cb-color`),N=d.querySelector(`#cb-pinyin`),P=d.querySelector(`#cb-generate`),F=d.querySelector(`#cb-print`),I=d.querySelector(`#cb-status`),L=d.querySelector(`#cb-meta`),R=d.querySelector(`#cb-pages`),z=d.querySelector(`#cb-empty`),B=(e,t,n)=>{t.forEach(t=>{let r=document.createElement(`option`);r.value=t.id??String(t.size),r.textContent=t.label,r.selected=t.id?t.id===n:t.size===n,e.append(r)})};B(O,o,`medium`),B(k,s,`tian`),B(A,l,`kai`),B(j,c,`trace`),w&&(w.replaceChildren(),B(w,_,`g1a`));let V=[],H=0,U=0,W=new Map,G=async e=>{if(!S)return null;if(W.has(e))return W.get(e);try{let t=await i(S,{text:e,mode:`chars`,tone:`symbol`,separator:``}),n=Array.isArray(t.items)?t.items:[],r=Array.from(e).length;return n.length===r?(W.size>20&&W.clear(),W.set(e,n),n):null}catch{return null}},K=(e,t,n,r,i,a)=>{if(e.save(),e.strokeStyle=a,e.lineWidth=1,e.strokeRect(t+.5,n+.5,r-1,r-1),i!==`plain`&&(e.beginPath(),e.setLineDash([4,3]),e.moveTo(t+r/2,n+1),e.lineTo(t+r/2,n+r-1),e.moveTo(t+1,n+r/2),e.lineTo(t+r-1,n+r/2),e.stroke()),i===`mi`&&(e.beginPath(),e.setLineDash([4,3]),e.moveTo(t+1,n+1),e.lineTo(t+r-1,n+r-1),e.moveTo(t+r-1,n+1),e.lineTo(t+1,n+r-1),e.stroke()),i===`hui`){let i=r/4;e.beginPath(),e.setLineDash([]),e.strokeRect(t+i+.5,n+i+.5,r-i*2-1,r-i*2-1),e.stroke()}e.restore()},q=(e,t,n,r,i,a,o)=>{let s=n+i/2,c=r+i/2+(o?i*.06:0);o&&(e.save(),e.fillStyle=`#64748b`,e.font=`${Math.max(9,Math.round(i*.16))}px ui-sans-serif, system-ui, sans-serif`,e.textAlign=`center`,e.textBaseline=`middle`,e.fillText(o,s,r+i*.16),e.restore()),e.save(),e.font=`${Math.round(i*.78)}px ${a.fontStack}`,e.textAlign=`center`,e.textBaseline=`middle`,e.lineJoin=`round`,a.trace===`hollow`?(e.strokeStyle=x.hollow,e.lineWidth=1.2,e.strokeText(t,s,c)):(e.fillStyle=x[a.trace]??x.trace,e.fillText(t,s,c)),e.restore()},J=(e,t,n,r,i,o)=>{let s=document.createElement(`canvas`);s.width=794*y,s.height=a*y,s.className=`block w-full rounded-lg border border-slate-200 bg-white`;let c=s.getContext(`2d`);return c.scale(y,y),c.fillStyle=`#ffffff`,c.fillRect(0,0,794,a),c.fillStyle=`#0f172a`,c.font=`bold 24px ui-sans-serif, system-ui, -apple-system, sans-serif`,c.textAlign=`left`,c.textBaseline=`alphabetic`,c.fillText(n.title||`练字`,t.margin,t.margin+22),c.fillStyle=`#94a3b8`,c.font=`13px ui-sans-serif, system-ui, sans-serif`,c.textAlign=`right`,c.fillText(`第 ${i+1} / ${o} 页`,794-t.margin,t.margin+22),e.forEach((e,i)=>{let a=i%t.cols,o=Math.floor(i/t.cols),s=t.originX+a*n.cell,l=t.originY+o*n.cell;K(c,s,l,n.cell,n.grid,n.gridColor),q(c,e,s,l,n.cell,n,r.get(e)??null)}),s},Y=(e,t,i,a)=>{V=[],R.replaceChildren(),z.classList.toggle(`hidden`,e.length>0),e.forEach((o,s)=>{let c=J(o,t,i,a,s,e.length);V.push(c);let l=document.createElement(`div`);l.className=`space-y-2`;let u=document.createElement(`div`);u.className=`flex items-center justify-between gap-2`;let d=document.createElement(`span`);d.className=`text-xs text-slate-400`,d.textContent=`第 ${s+1} 页 · ${o.length} 格`;let f=document.createElement(`button`);f.type=`button`,f.className=`tool-chip`,f.textContent=`下载本页 PNG`,f.addEventListener(`click`,()=>{c.toBlob(e=>{if(!e){n(`导出失败，请重试`,`error`);return}r(`${i.title||`字帖`}-第${s+1}页.png`,e,`image/png`)},`image/png`)}),u.append(d,f),l.append(c,u),R.append(l)})},X=async()=>{let e=u(C.value);if(e.length===0){V=[],R.replaceChildren(),z.classList.remove(`hidden`),L.textContent=``,F.disabled=!0,t(I,`请先输入要练的汉字（标点与空格会自动忽略）。`);return}let r=++H,i=m(O.value),a={...h({cell:i}),cell:i,margin:56},o=D.value,s=f(o,a.cols),c=p(e,o,a.cols),d=g(c,a.perPage),_={title:E.value.trim(),cell:i,grid:k.value,trace:j.value,fontStack:l.find(e=>e.id===A.value)?.stack??l[0].stack,gridColor:b[M.value]??b.red},v=new Map;if(N.checked){t(I,`正在生成拼音…`,`ok`);let i=await G(e.join(``));if(r!==H)return;i?e.forEach((e,t)=>{v.has(e)||v.set(e,i[t])}):n(`拼音获取失败，已生成不带拼音的字帖`,`error`)}Y(d,a,_,v);let y=o===`row`?`每字占满一行（${s} 遍）`:`每字 ${s} 遍`;L.textContent=`${d.length} 页 · ${c.length} 格 · ${e.length} 个字 · ${y}`,F.disabled=V.length===0,t(I,`已生成 ${d.length} 页字帖`,`ok`)},Z=()=>{window.clearTimeout(U),U=window.setTimeout(X,400)};P.addEventListener(`click`,X),T?.addEventListener(`click`,()=>{let e=_.find(e=>e.id===w?.value),n=Array.from(new Set(u(v(w?.value??``))));if(n.length===0){t(I,`这一册暂时没有字表，请直接在输入框里输入要练的字。`,`error`);return}C.value=n.join(``),X(),t(I,`已填入${e?.label??``}写字表 ${n.length} 个字，可以继续增删。`,`ok`)}),[C,E].forEach(e=>e.addEventListener(`input`,Z)),[D,O,k,A,j,M,N].forEach(e=>e.addEventListener(`change`,Z)),F.addEventListener(`click`,()=>{if(V.length===0)return;let e=window.open(``,`_blank`);if(!e){n(`浏览器拦截了打印窗口，请允许弹窗后重试`,`error`);return}let t=V.map(e=>`<img src="${e.toDataURL(`image/png`)}" alt="">`).join(``);e.document.write(`<!doctype html><html lang="zh-CN"><head><meta charset="utf-8"><title>${E.value.trim()||`字帖`}</title><style>@page{size:A4;margin:0}html,body{margin:0;padding:0}img{display:block;width:100%;page-break-after:always}img:last-child{page-break-after:auto}</style></head><body>${t}</body></html>`),e.document.close(),e.focus(),e.setTimeout(()=>e.print(),400)}),X()}typeof document<`u`&&(document.readyState===`loading`?document.addEventListener(`DOMContentLoaded`,S):S());