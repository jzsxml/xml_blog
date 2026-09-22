/**
 * 贪吃蛇 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保持原实现的 30×30 网格、100ms 步进与吃食物加长逻辑，
 * 改为模块化并补上：暂停、触控方向键、结束遮罩（原实现是 alert + 刷新页面）。
 */

import { bindSwipe, createBar, createOverlay, createStage, readBest, saveBest } from './shell.js';

const SIZE = 30;
const STEP_MS = 100;
const BEST_KEY = 'snake';

export default {
    id: 'snake',
    name: '贪吃蛇',
    desc: '控制小蛇吃掉食物，撞墙或咬到自己就结束。',
    tags: ['经典', '键盘 / 触控'],
    how: [
        '↑ ↓ ← → 或 W A S D 控制方向，手机可用屏幕方向键或滑动棋盘',
        '吃到食物长度加一、得分加一，速度固定为每 100 毫秒一步',
        '撞到边界或咬到自己即结束；空格键可暂停 / 继续',
    ],

    mount(root) {
        const stage = createStage(root);

        const bar = createBar([
            ['score', '得分'],
            ['best', '最高', readBest(BEST_KEY)],
        ]);
        const pauseButton = bar.button('暂停', () => togglePause());
        bar.button('重新开始', () => reset(), { primary: true });
        stage.append(bar.element);

        const board = document.createElement('div');
        board.className = 'game-snake-board w-full max-w-md';
        stage.append(board);

        const overlay = createOverlay(stage);

        // 屏幕方向键：移动端也能玩
        const pad = document.createElement('div');
        pad.className = 'grid grid-cols-3 gap-1.5';

        const makePadButton = (label, key, area) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'tool-chip h-10 w-12 justify-center';
            button.style.gridArea = area;
            button.textContent = label;
            button.addEventListener('click', () => changeDirection(key));
            pad.append(button);
        };

        makePadButton('↑', 'ArrowUp', '1 / 2');
        makePadButton('←', 'ArrowLeft', '2 / 1');
        makePadButton('↓', 'ArrowDown', '2 / 2');
        makePadButton('→', 'ArrowRight', '2 / 3');
        stage.append(pad);

        let foodX = 0;
        let foodY = 0;
        let snakeX = 5;
        let snakeY = 5;
        let velocityX = 0;
        let velocityY = 0;
        let body = [];
        let score = 0;
        let over = false;
        let paused = false;
        let timer = null;

        const updateFood = () => {
            foodX = Math.floor(Math.random() * SIZE) + 1;
            foodY = Math.floor(Math.random() * SIZE) + 1;
        };

        const paint = () => {
            const fragment = document.createDocumentFragment();

            const food = document.createElement('div');
            food.className = 'game-snake-food';
            food.style.gridArea = `${foodY} / ${foodX}`;
            fragment.append(food);

            body.forEach(([x, y], index) => {
                const part = document.createElement('div');
                part.className = index === 0 ? 'game-snake-body game-snake-head' : 'game-snake-body';
                part.style.gridArea = `${y} / ${x}`;
                fragment.append(part);
            });

            board.replaceChildren(fragment);
        };

        const step = () => {
            if (over || paused) {
                return;
            }

            if (snakeX === foodX && snakeY === foodY) {
                updateFood();
                body.push([foodX, foodY]);
                score += 1;
                saveBest(BEST_KEY, score);
                bar.set('score', score);
                bar.set('best', readBest(BEST_KEY));
            }

            snakeX += velocityX;
            snakeY += velocityY;

            for (let index = body.length - 1; index > 0; index--) {
                body[index] = body[index - 1];
            }

            if (body.length > 0) {
                body[0] = [snakeX, snakeY];
            }

            if (snakeX <= 0 || snakeX > SIZE || snakeY <= 0 || snakeY > SIZE) {
                finish();

                return;
            }

            if (body.some(([x, y], index) => index !== 0 && x === snakeX && y === snakeY)) {
                finish();

                return;
            }

            paint();
        };

        const finish = () => {
            over = true;
            window.clearInterval(timer);
            timer = null;
            saveBest(BEST_KEY, score);
            paint();
            overlay.show({
                heading: '游戏结束',
                message: `本局得分 ${score}，最高分 ${readBest(BEST_KEY)}。`,
                label: '再来一局',
                onAction: () => reset(),
            });
        };

        const changeDirection = (key) => {
            if (over) {
                return;
            }

            if (key === 'ArrowUp' && velocityY !== 1) {
                velocityX = 0;
                velocityY = -1;
            } else if (key === 'ArrowDown' && velocityY !== -1) {
                velocityX = 0;
                velocityY = 1;
            } else if (key === 'ArrowLeft' && velocityX !== 1) {
                velocityX = -1;
                velocityY = 0;
            } else if (key === 'ArrowRight' && velocityX !== -1) {
                velocityX = 1;
                velocityY = 0;
            }
        };

        const togglePause = () => {
            if (over) {
                return;
            }

            paused = ! paused;
            pauseButton.textContent = paused ? '继续' : '暂停';
        };

        const reset = () => {
            window.clearInterval(timer);
            over = false;
            paused = false;
            pauseButton.textContent = '暂停';
            score = 0;
            body = [];
            snakeX = 5;
            snakeY = 5;
            velocityX = 0;
            velocityY = 0;
            updateFood();
            body[0] = [snakeX, snakeY];
            bar.set('score', score);
            bar.set('best', readBest(BEST_KEY));
            overlay.hide();
            paint();
            timer = window.setInterval(step, STEP_MS);
        };

        const KEY_MAP = {
            ArrowUp: 'ArrowUp', ArrowDown: 'ArrowDown', ArrowLeft: 'ArrowLeft', ArrowRight: 'ArrowRight',
            w: 'ArrowUp', s: 'ArrowDown', a: 'ArrowLeft', d: 'ArrowRight',
            W: 'ArrowUp', S: 'ArrowDown', A: 'ArrowLeft', D: 'ArrowRight',
        };

        const onKeydown = (event) => {
            if (event.key === ' ' || event.code === 'Space') {
                event.preventDefault();
                togglePause();

                return;
            }

            const direction = KEY_MAP[event.key];

            if (! direction) {
                return;
            }

            event.preventDefault();
            changeDirection(direction);
        };

        window.addEventListener('keydown', onKeydown);
        const unbindSwipe = bindSwipe(board, (direction) => changeDirection({
            left: 'ArrowLeft', right: 'ArrowRight', up: 'ArrowUp', down: 'ArrowDown',
        }[direction]));

        reset();

        return () => {
            window.removeEventListener('keydown', onKeydown);
            window.clearInterval(timer);
            unbindSwipe();
        };
    },
};
