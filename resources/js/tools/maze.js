import { ALGORITHMS, EAST, NORTH, SOUTH, WEST, generateMaze, solveMaze } from './lib/maze-utils.js';
import { download, initToolkit, showFeedback } from './shared.js';

/**
 * 迷宫生成器：三种算法生成完美迷宫，可显示答案并导出 PNG。
 *
 * 画布固定按 2 倍分辨率绘制（下载更清晰），显示时交给 CSS 等比缩小，
 * 所以改窗口大小不需要重绘。
 */

const CELL = 24; // 每格的逻辑像素
const SCALE = 2; // 绘制倍率

function init() {
    const root = document.querySelector('[data-tool]');

    if (! root) {
        return;
    }

    initToolkit();

    const widthInput = root.querySelector('#maze-width');
    const heightInput = root.querySelector('#maze-height');
    const algorithmSelect = root.querySelector('#maze-algorithm');
    const braidInput = root.querySelector('#maze-braid');
    const generateButton = root.querySelector('#maze-generate');
    const solutionButton = root.querySelector('#maze-solution');
    const downloadButton = root.querySelector('#maze-download');
    const status = root.querySelector('#maze-status');
    const canvas = root.querySelector('#maze-canvas');
    const empty = root.querySelector('#maze-empty');

    let maze = null;
    let showSolution = false;

    ALGORITHMS.forEach((algorithm) => {
        const option = document.createElement('option');

        option.value = algorithm.id;
        option.textContent = algorithm.label;
        algorithmSelect.append(option);
    });

    /**
     * 画墙：每格只画上、左两条边，最后一行/列补齐下、右边，
     * 这样公共边不会重复描两次（否则线条会变粗）。
     */
    const drawWalls = (context) => {
        const { width, height, cells, entrance, exit } = maze;

        context.beginPath();

        for (let y = 0; y < height; y++) {
            for (let x = 0; x < width; x++) {
                const mask = cells[y * width + x];
                const left = x * CELL * SCALE;
                const top = y * CELL * SCALE;
                const right = left + CELL * SCALE;
                const bottom = top + CELL * SCALE;

                // 入口开在左上角格子的上边，出口开在右下角格子的右边
                const isEntrance = x === entrance[0] && y === entrance[1];
                const isExit = x === exit[0] && y === exit[1];

                if (! (mask & NORTH) && ! isEntrance) {
                    context.moveTo(left, top);
                    context.lineTo(right, top);
                }

                if (! (mask & WEST)) {
                    context.moveTo(left, top);
                    context.lineTo(left, bottom);
                }

                if (y === height - 1 && ! (mask & SOUTH)) {
                    context.moveTo(left, bottom);
                    context.lineTo(right, bottom);
                }

                if (x === width - 1 && ! (mask & EAST) && ! isExit) {
                    context.moveTo(right, top);
                    context.lineTo(right, bottom);
                }
            }
        }

        context.stroke();
    };

    const drawSolution = (context) => {
        if (! showSolution) {
            return;
        }

        const path = solveMaze(maze);

        if (! path || path.length === 0) {
            return;
        }

        context.beginPath();
        path.forEach(([x, y], index) => {
            const cx = x * CELL * SCALE + (CELL * SCALE) / 2;
            const cy = y * CELL * SCALE + (CELL * SCALE) / 2;

            if (index === 0) {
                context.moveTo(cx, cy);
            } else {
                context.lineTo(cx, cy);
            }
        });

        context.strokeStyle = '#6366f1';
        context.lineWidth = 4 * SCALE;
        context.lineJoin = 'round';
        context.lineCap = 'round';
        context.stroke();
    };

    const drawEndpoints = (context) => {
        const { entrance, exit } = maze;
        const half = (CELL * SCALE) / 2;

        [
            [entrance, '#10b981'],
            [exit, '#f43f5e'],
        ].forEach(([[x, y], color]) => {
            context.beginPath();
            context.arc(x * CELL * SCALE + half, y * CELL * SCALE + half, 4 * SCALE, 0, Math.PI * 2);
            context.fillStyle = color;
            context.fill();
        });
    };

    const render = () => {
        if (! maze) {
            return;
        }

        const { width, height } = maze;
        const padding = SCALE;

        canvas.width = width * CELL * SCALE + padding * 2;
        canvas.height = height * CELL * SCALE + padding * 2;
        // 宽屏时保持 1 倍显示不虚，窄屏时等比缩小
        canvas.style.width = '100%';
        canvas.style.maxWidth = `${width * CELL}px`;
        canvas.style.height = 'auto';
        canvas.classList.remove('hidden');
        empty.classList.add('hidden');

        const context = canvas.getContext('2d');

        context.setTransform(1, 0, 0, 1, 0, 0);
        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.translate(padding, padding);

        drawSolution(context);

        context.strokeStyle = '#334155';
        context.lineWidth = 2 * SCALE;
        context.lineCap = 'square';
        drawWalls(context);

        drawEndpoints(context);

        solutionButton.textContent = showSolution ? '隐藏答案' : '显示答案';
        solutionButton.disabled = false;
        downloadButton.disabled = false;
    };

    const generate = () => {
        const width = Math.min(60, Math.max(5, Number(widthInput.value) || 25));
        const height = Math.min(60, Math.max(5, Number(heightInput.value) || 18));

        widthInput.value = String(width);
        heightInput.value = String(height);

        const started = performance.now();

        try {
            maze = generateMaze({
                width,
                height,
                algorithm: algorithmSelect.value,
                braid: braidInput.checked ? 0.9 : 0,
            });
        } catch (error) {
            showFeedback(status, error.message);

            return;
        }

        showSolution = false;
        render();

        const elapsed = Math.max(1, Math.round(performance.now() - started));

        showFeedback(status, `已生成 ${width} × ${height} 迷宫 · ${elapsed} ms`, 'ok');
    };

    generateButton.addEventListener('click', generate);

    solutionButton.addEventListener('click', () => {
        showSolution = ! showSolution;
        render();
    });

    downloadButton.addEventListener('click', () => {
        if (! maze) {
            return;
        }

        canvas.toBlob((blob) => {
            if (! blob) {
                showFeedback(status, '导出失败，请重试');

                return;
            }

            download(`maze-${maze.width}x${maze.height}.png`, blob, 'image/png');
            showFeedback(status, '已开始下载 PNG', 'ok');
        }, 'image/png');
    });

    [algorithmSelect, braidInput].forEach((element) => {
        element.addEventListener('change', generate);
    });

    generate();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
