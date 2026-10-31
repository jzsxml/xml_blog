import {
    CELL_SIZES,
    FONTS,
    GRID_STYLES,
    MARGIN,
    PAGE_HEIGHT,
    PAGE_WIDTH,
    TRACE_STYLES,
    buildSequence,
    computeLayout,
    paginate,
    resolveCellSize,
    resolveRepeat,
    toCharacters,
} from './lib/copybook-utils.js';
import { GRADE_BOOKS, findBookChars } from './lib/copybook-grades.js';
import { download, initToolkit, postJson, showFeedback, toast } from './shared.js';

/**
 * 在线字帖生成器：田字格 / 米字格 / 回宫格，可带拼音、多页 A4、导出 PNG 或打印。
 *
 * 每页画在 2 倍分辨率的 canvas 上（794 × 1123 逻辑像素，A4 @96dpi），
 * 打印时把每页转成图片塞进一个极简页面，避免站点导航混进打印稿。
 */

const SCALE = 2;

const GRID_COLORS = {
    red: 'rgba(248, 113, 113, 0.55)',
    blue: 'rgba(96, 165, 250, 0.55)',
    gray: 'rgba(148, 163, 184, 0.65)',
};

const TRACE_COLORS = {
    trace: '#cbd5e1',
    hollow: '#94a3b8',
    solid: '#0f172a',
};

function init() {
    const root = document.querySelector('[data-tool]');

    if (! root) {
        return;
    }

    initToolkit();

    const endpoint = root.dataset.endpoint ?? '';
    const textInput = root.querySelector('#cb-text');
    const gradeSelect = root.querySelector('#cb-grade');
    const gradeFillButton = root.querySelector('#cb-grade-fill');
    const titleInput = root.querySelector('#cb-title');
    const repeatInput = root.querySelector('#cb-repeat');
    const cellSelect = root.querySelector('#cb-cell');
    const gridSelect = root.querySelector('#cb-grid');
    const fontSelect = root.querySelector('#cb-font');
    const traceSelect = root.querySelector('#cb-trace');
    const colorSelect = root.querySelector('#cb-color');
    const pinyinInput = root.querySelector('#cb-pinyin');
    const generateButton = root.querySelector('#cb-generate');
    const printButton = root.querySelector('#cb-print');
    const status = root.querySelector('#cb-status');
    const meta = root.querySelector('#cb-meta');
    const pagesBox = root.querySelector('#cb-pages');
    const empty = root.querySelector('#cb-empty');

    const fillSelect = (select, options, selected) => {
        options.forEach((option) => {
            const item = document.createElement('option');

            item.value = option.id ?? String(option.size);
            item.textContent = option.label;
            item.selected = option.id ? option.id === selected : option.size === selected;
            select.append(item);
        });
    };

    fillSelect(cellSelect, CELL_SIZES, 'medium');
    fillSelect(gridSelect, GRID_STYLES, 'tian');
    fillSelect(fontSelect, FONTS, 'kai');
    fillSelect(traceSelect, TRACE_STYLES, 'trace');

    if (gradeSelect) {
        // 先清掉模板里的「加载中…」占位，再按字库填充 12 册
        gradeSelect.replaceChildren();
        fillSelect(gradeSelect, GRADE_BOOKS, 'g1a');
    }

    let pages = [];
    let job = 0;
    let timer = 0;
    const pinyinCache = new Map();

    /* ---------------- 拼音 ---------------- */

    const fetchPinyin = async (text) => {
        if (! endpoint) {
            return null;
        }

        if (pinyinCache.has(text)) {
            return pinyinCache.get(text);
        }

        try {
            const data = await postJson(endpoint, { text, mode: 'chars', tone: 'symbol', separator: '' });
            const items = Array.isArray(data.items) ? data.items : [];
            const expected = Array.from(text).length;

            // 数量对不上就宁可不标，避免拼音串位
            if (items.length !== expected) {
                return null;
            }

            if (pinyinCache.size > 20) {
                pinyinCache.clear();
            }

            pinyinCache.set(text, items);

            return items;
        } catch {
            return null;
        }
    };

    /* ---------------- 绘制 ---------------- */

    const drawGrid = (context, x, y, size, style, color) => {
        context.save();
        context.strokeStyle = color;

        context.lineWidth = 1;
        context.strokeRect(x + 0.5, y + 0.5, size - 1, size - 1);

        if (style !== 'plain') {
            context.beginPath();
            context.setLineDash([4, 3]);
            context.moveTo(x + size / 2, y + 1);
            context.lineTo(x + size / 2, y + size - 1);
            context.moveTo(x + 1, y + size / 2);
            context.lineTo(x + size - 1, y + size / 2);
            context.stroke();
        }

        if (style === 'mi') {
            context.beginPath();
            context.setLineDash([4, 3]);
            context.moveTo(x + 1, y + 1);
            context.lineTo(x + size - 1, y + size - 1);
            context.moveTo(x + size - 1, y + 1);
            context.lineTo(x + 1, y + size - 1);
            context.stroke();
        }

        if (style === 'hui') {
            // 回宫格：内框落在格子四分之一处
            const inset = size / 4;

            context.beginPath();
            context.setLineDash([]);
            context.strokeRect(x + inset + 0.5, y + inset + 0.5, size - inset * 2 - 1, size - inset * 2 - 1);
            context.stroke();
        }

        context.restore();
    };

    const drawGlyph = (context, char, x, y, size, options, pinyin) => {
        const centerX = x + size / 2;
        const charY = y + size / 2 + (pinyin ? size * 0.06 : 0);

        if (pinyin) {
            context.save();
            context.fillStyle = '#64748b';
            context.font = `${Math.max(9, Math.round(size * 0.16))}px ui-sans-serif, system-ui, sans-serif`;
            context.textAlign = 'center';
            context.textBaseline = 'middle';
            context.fillText(pinyin, centerX, y + size * 0.16);
            context.restore();
        }

        context.save();
        context.font = `${Math.round(size * 0.78)}px ${options.fontStack}`;
        context.textAlign = 'center';
        context.textBaseline = 'middle';
        context.lineJoin = 'round';

        if (options.trace === 'hollow') {
            context.strokeStyle = TRACE_COLORS.hollow;
            context.lineWidth = 1.2;
            context.strokeText(char, centerX, charY);
        } else {
            context.fillStyle = TRACE_COLORS[options.trace] ?? TRACE_COLORS.trace;
            context.fillText(char, centerX, charY);
        }

        context.restore();
    };

    const renderPage = (pageChars, layout, options, pinyinMap, pageIndex, totalPages) => {
        const canvas = document.createElement('canvas');

        canvas.width = PAGE_WIDTH * SCALE;
        canvas.height = PAGE_HEIGHT * SCALE;
        canvas.className = 'block w-full rounded-lg border border-slate-200 bg-white';

        const context = canvas.getContext('2d');

        context.scale(SCALE, SCALE);
        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, PAGE_WIDTH, PAGE_HEIGHT);

        // 页眉：左边标题，右边页码
        context.fillStyle = '#0f172a';
        context.font = 'bold 24px ui-sans-serif, system-ui, -apple-system, sans-serif';
        context.textAlign = 'left';
        context.textBaseline = 'alphabetic';
        context.fillText(options.title || '练字', layout.margin, layout.margin + 22);

        context.fillStyle = '#94a3b8';
        context.font = '13px ui-sans-serif, system-ui, sans-serif';
        context.textAlign = 'right';
        context.fillText(`第 ${pageIndex + 1} / ${totalPages} 页`, PAGE_WIDTH - layout.margin, layout.margin + 22);

        pageChars.forEach((char, index) => {
            const col = index % layout.cols;
            const row = Math.floor(index / layout.cols);
            const x = layout.originX + col * options.cell;
            const y = layout.originY + row * options.cell;

            drawGrid(context, x, y, options.cell, options.grid, options.gridColor);
            drawGlyph(context, char, x, y, options.cell, options, pinyinMap.get(char) ?? null);
        });

        return canvas;
    };

    /* ---------------- 生成 ---------------- */

    const render = (pageData, layout, options, pinyinMap) => {
        pages = [];
        pagesBox.replaceChildren();
        empty.classList.toggle('hidden', pageData.length > 0);

        pageData.forEach((pageChars, index) => {
            const canvas = renderPage(pageChars, layout, options, pinyinMap, index, pageData.length);

            pages.push(canvas);

            const card = document.createElement('div');
            card.className = 'space-y-2';

            const toolbar = document.createElement('div');
            toolbar.className = 'flex items-center justify-between gap-2';

            const caption = document.createElement('span');
            caption.className = 'text-xs text-slate-400';
            caption.textContent = `第 ${index + 1} 页 · ${pageChars.length} 格`;

            const save = document.createElement('button');
            save.type = 'button';
            save.className = 'tool-chip';
            save.textContent = '下载本页 PNG';
            save.addEventListener('click', () => {
                canvas.toBlob((blob) => {
                    if (! blob) {
                        toast('导出失败，请重试', 'error');

                        return;
                    }

                    download(`${options.title || '字帖'}-第${index + 1}页.png`, blob, 'image/png');
                }, 'image/png');
            });

            toolbar.append(caption, save);
            card.append(canvas, toolbar);
            pagesBox.append(card);
        });
    };

    const generate = async () => {
        const characters = toCharacters(textInput.value);

        if (characters.length === 0) {
            pages = [];
            pagesBox.replaceChildren();
            empty.classList.remove('hidden');
            meta.textContent = '';
            printButton.disabled = true;
            showFeedback(status, '请先输入要练的汉字（标点与空格会自动忽略）。');

            return;
        }

        const current = ++job;
        const cell = resolveCellSize(cellSelect.value);
        const layout = { ...computeLayout({ cell }), cell, margin: MARGIN };
        const repeat = repeatInput.value;
        const times = resolveRepeat(repeat, layout.cols);
        const sequence = buildSequence(characters, repeat, layout.cols);
        const pageData = paginate(sequence, layout.perPage);
        const options = {
            title: titleInput.value.trim(),
            cell,
            grid: gridSelect.value,
            trace: traceSelect.value,
            fontStack: FONTS.find((font) => font.id === fontSelect.value)?.stack ?? FONTS[0].stack,
            gridColor: GRID_COLORS[colorSelect.value] ?? GRID_COLORS.red,
        };

        let pinyinMap = new Map();

        if (pinyinInput.checked) {
            showFeedback(status, '正在生成拼音…', 'ok');

            const items = await fetchPinyin(characters.join(''));

            if (current !== job) {
                return;
            }

            if (items) {
                // 同一个字在字帖里复用同一个读音（取首次出现的），避免后出现的多音字覆盖前面的
                characters.forEach((char, index) => {
                    if (! pinyinMap.has(char)) {
                        pinyinMap.set(char, items[index]);
                    }
                });
            } else {
                toast('拼音获取失败，已生成不带拼音的字帖', 'error');
            }
        }

        render(pageData, layout, options, pinyinMap);

        const repeatLabel = repeat === 'row' ? `每字占满一行（${times} 遍）` : `每字 ${times} 遍`;
        meta.textContent = `${pageData.length} 页 · ${sequence.length} 格 · ${characters.length} 个字 · ${repeatLabel}`;
        printButton.disabled = pages.length === 0;
        showFeedback(status, `已生成 ${pageData.length} 页字帖`, 'ok');
    };

    const schedule = () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(generate, 400);
    };

    generateButton.addEventListener('click', generate);

    // 按年级选字：只填字表，不动其它设置；重复出现的字只留一次，避免同一页反复练同一个字
    gradeFillButton?.addEventListener('click', () => {
        const book = GRADE_BOOKS.find((item) => item.id === gradeSelect?.value);
        const characters = Array.from(new Set(toCharacters(findBookChars(gradeSelect?.value ?? ''))));

        if (characters.length === 0) {
            showFeedback(status, '这一册暂时没有字表，请直接在输入框里输入要练的字。', 'error');

            return;
        }

        textInput.value = characters.join('');
        generate();
        showFeedback(status, `已填入${book?.label ?? ''}写字表 ${characters.length} 个字，可以继续增删。`, 'ok');
    });

    [textInput, titleInput].forEach((element) => element.addEventListener('input', schedule));
    [repeatInput, cellSelect, gridSelect, fontSelect, traceSelect, colorSelect, pinyinInput].forEach((element) =>
        element.addEventListener('change', schedule),
    );

    printButton.addEventListener('click', () => {
        if (pages.length === 0) {
            return;
        }

        const win = window.open('', '_blank');

        if (! win) {
            toast('浏览器拦截了打印窗口，请允许弹窗后重试', 'error');

            return;
        }

        const images = pages
            .map((canvas) => `<img src="${canvas.toDataURL('image/png')}" alt="">`)
            .join('');

        win.document.write(
            `<!doctype html><html lang="zh-CN"><head><meta charset="utf-8"><title>${(titleInput.value.trim() || '字帖')}</title>` +
                '<style>@page{size:A4;margin:0}html,body{margin:0;padding:0}img{display:block;width:100%;page-break-after:always}img:last-child{page-break-after:auto}</style>' +
                `</head><body>${images}</body></html>`,
        );
        win.document.close();
        win.focus();
        win.setTimeout(() => win.print(), 400);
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
