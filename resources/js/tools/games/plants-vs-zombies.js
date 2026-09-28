/**
 * 植物大战僵尸 —— 1:1 移植自开源项目 yangyunhe369/h5-game-plantsVSzombies（MIT）。
 *
 * 原项目是固定 900×600 画面（canvas 1400×600 居中裁切）的独立页面，
 * 依赖逐帧精灵图素材与全局类实现动画。为保持 1:1 一致，这里不改写它的逻辑，
 * 而是把整份源码（index.html + css + js + images，共 356 个文件）原样放在
 * public/games/plants-vs-zombies/ 下，用 iframe 内嵌运行：
 *
 *  - 资源与全局变量完全隔离，不会污染本站页面（原项目用了 window._main 等）；
 *  - 父页面按容器宽度对内部做等比缩放（zoom），窄屏与全屏都能自适应；
 *  - 离开游戏或切换游戏时直接移除 iframe，内部计时器随之销毁。
 *
 * 素材版权归原作者与游戏原版权方所有，仅作学习用途。
 */

import { createStage, useGameStyles } from './shell.js';

/** 原项目的设计尺寸（css/style.css 里 .content-box 为 900×600） */
const DESIGN_WIDTH = 900;
const DESIGN_HEIGHT = 600;

const STYLES = `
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
`;

export default {
    id: 'plants-vs-zombies',
    name: '植物大战僵尸',
    desc: '原版 1:1 移植：收集阳光、种植植物，抵挡一波波僵尸，除草车是每行最后的防线。',
    tags: ['塔防', '鼠标 / 触控'],
    how: [
        '先点画面中的「点击开始游戏」；然后从左侧卡片选植物，再点草坪对应格子放置',
        '阳光靠天上掉落与向日葵产出积累，点一下阳光即可收集',
        '豌豆射手 / 双发豌豆 / 加特林负责输出，坚果墙挡路，食人花吞僵尸，樱桃炸弹清掉一片',
        '每行有一辆除草车，僵尸突破最左侧时会自动清掉整行；该行除草车用完后被突破就结束了',
    ],

    mount(root) {
        useGameStyles('plants-vs-zombies', STYLES);

        const stage = createStage(root);
        // 游戏画面比通用游戏区更宽，桌面端可接近原版 1:1
        stage.classList.replace('max-w-xl', 'max-w-5xl');

        const wrap = document.createElement('div');
        wrap.className = 'g-pvz-frame-wrap';

        const frame = document.createElement('iframe');
        frame.className = 'g-pvz-frame';
        frame.title = '植物大战僵尸';
        frame.src = '/games/plants-vs-zombies/index.html';
        frame.setAttribute('allowfullscreen', 'true');
        frame.style.height = `${DESIGN_HEIGHT}px`;

        wrap.append(frame);
        stage.append(wrap);

        const note = document.createElement('p');
        note.className = 'text-xs leading-relaxed text-slate-400';
        note.textContent = '原版素材与逻辑来自开源项目 yangyunhe369/h5-game-plantsVSzombies（MIT 许可），'
            + '游戏美术版权归原作者及原版权方所有，仅作学习交流。';
        stage.append(note);

        /** 按容器宽度等比缩放 iframe 内部内容 */
        const fit = () => {
            const available = wrap.clientWidth || DESIGN_WIDTH;
            const scale = Math.min(1.6, available / DESIGN_WIDTH);

            frame.style.height = `${Math.round(DESIGN_HEIGHT * scale)}px`;

            try {
                const inner = frame.contentDocument;

                if (inner?.documentElement) {
                    // zoom 让整页等比缩放，内部布局不必改
                    inner.documentElement.style.zoom = String(scale);
                    inner.documentElement.style.overflow = 'hidden';
                }
            } catch {
                /* 同源读取失败时忽略 */
            }
        };

        const onLoad = () => fit();
        frame.addEventListener('load', onLoad);

        const observer = typeof ResizeObserver === 'function' ? new ResizeObserver(fit) : null;
        observer?.observe(wrap);
        window.addEventListener('resize', fit);
        fit();

        return () => {
            observer?.disconnect();
            window.removeEventListener('resize', fit);
            frame.removeEventListener('load', onLoad);
            frame.remove();
        };
    },
};
