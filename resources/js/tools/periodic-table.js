import { CATEGORIES, ELEMENTS } from './lib/periodic-data.js';
import { initToolkit } from './shared.js';

/**
 * 化学元素周期表：经典 18 族布局 + 镧系 / 锕系单独两行。
 *
 * 手机端不压缩 18 列，而是让表格横向滚动，保证元素卡片仍可点按；
 * 搜索与类别筛选只做淡化，不改变布局，避免卡片跳来跳去。
 */

const categoryLabel = (id) => CATEGORIES.find((item) => item.id === id)?.label ?? '未知';

function init() {
    const root = document.querySelector('[data-tool]');

    if (! root) {
        return;
    }

    initToolkit();

    const board = root.querySelector('#pt-board');
    const search = root.querySelector('#pt-search');
    const chips = root.querySelector('#pt-chips');
    const reset = root.querySelector('#pt-reset');
    const count = root.querySelector('#pt-count');
    const detail = root.querySelector('#pt-detail');
    const empty = root.querySelector('#pt-empty');

    // 容器缺失时直接退出，避免整段脚本抛错（历史上被其它带 data-tool 的元素抢过根节点）
    if (! board || ! detail) {
        return;
    }

    let active = 'all';
    let keyword = '';
    const cells = new Map();

    const matches = (element) => {
        if (active !== 'all' && element.cat !== active) {
            return false;
        }

        const term = keyword.trim().toLowerCase();

        if (term === '') {
            return true;
        }

        return String(element.number) === term
            || element.symbol.toLowerCase().includes(term)
            || element.name.includes(term)
            || categoryLabel(element.cat).includes(term);
    };

    const createCell = (element) => {
        const cell = document.createElement('button');

        cell.type = 'button';
        cell.className = 'pt-cell';
        cell.dataset.cat = element.cat;
        cell.dataset.number = String(element.number);
        cell.title = `${element.number} ${element.symbol} ${element.name}`;

        if (element.group > 0) {
            cell.style.gridColumn = String(element.group);
            cell.style.gridRow = String(element.period);
        } else {
            cell.style.gridColumn = String(3 + (element.number - (element.cat === 'lanthanide' ? 57 : 89)));
            cell.style.gridRow = element.cat === 'lanthanide' ? '8' : '9';
        }

        const number = document.createElement('span');
        number.className = 'pt-number';
        number.textContent = String(element.number);

        const symbol = document.createElement('span');
        symbol.className = 'pt-symbol';
        symbol.textContent = element.symbol;

        const name = document.createElement('span');
        name.className = 'pt-name';
        name.textContent = element.name;

        cell.append(number, symbol, name);
        cell.addEventListener('click', () => select(element));

        return cell;
    };

    const select = (element) => {
        cells.forEach((cell, number) => {
            cell.classList.toggle('is-active', number === element.number);
        });

        detail.replaceChildren();

        const head = document.createElement('div');
        head.className = 'flex items-start justify-between gap-3';

        const symbol = document.createElement('span');
        symbol.className = 'pt-detail-symbol';
        symbol.dataset.cat = element.cat;
        symbol.textContent = element.symbol;

        const title = document.createElement('div');
        title.className = 'min-w-0 text-right';

        const name = document.createElement('p');
        name.className = 'text-lg font-semibold text-slate-900';
        name.textContent = element.name;

        const sub = document.createElement('p');
        sub.className = 'text-xs text-slate-400';
        sub.textContent = `原子序数 ${element.number} · ${categoryLabel(element.cat)}`;

        title.append(name, sub);
        head.append(symbol, title);

        const rows = [
            ['相对原子质量', element.mass],
            ['周期', `第 ${element.period} 周期`],
            ['族', element.group === 0 ? (element.cat === 'lanthanide' ? '镧系' : '锕系') : `第 ${element.group} 族`],
            ['类别', categoryLabel(element.cat)],
        ];

        const list = document.createElement('dl');
        list.className = 'mt-4 space-y-2 text-sm';

        rows.forEach(([label, value]) => {
            const row = document.createElement('div');
            row.className = 'flex items-center justify-between gap-3 border-b border-slate-100 pb-2 last:border-0 last:pb-0';

            const key = document.createElement('dt');
            key.className = 'text-slate-400';
            key.textContent = label;

            const content = document.createElement('dd');
            content.className = 'font-medium text-slate-700';
            content.textContent = value;

            row.append(key, content);
            list.append(row);
        });

        detail.append(head, list);
    };

    const render = () => {
        let visible = 0;

        cells.forEach((cell, number) => {
            const element = ELEMENTS[number - 1];
            const ok = matches(element);

            cell.classList.toggle('is-dim', ! ok);

            if (ok) {
                visible += 1;
            }
        });

        count.textContent = `匹配 ${visible} / 118 个元素`;
        empty.classList.toggle('hidden', visible > 0);
        reset.classList.toggle('hidden', active === 'all' && keyword === '');
    };

    const createChip = (id, label) => {
        const button = document.createElement('button');

        button.type = 'button';
        button.className = `tool-chip ${active === id ? 'border-indigo-300 bg-indigo-50 text-indigo-600' : ''}`;
        button.textContent = label;
        button.addEventListener('click', () => {
            active = id;
            renderChips();
            render();
        });

        return button;
    };

    const renderChips = () => {
        chips.replaceChildren(
            createChip('all', '全部'),
            ...CATEGORIES.map((item) => createChip(item.id, item.label)),
        );
    };

    // 主表
    ELEMENTS.filter((element) => element.group > 0).forEach((element) => {
        const cell = createCell(element);
        board.append(cell);
        cells.set(element.number, cell);
    });

    // 镧系 / 锕系单独两行
    const addSeriesLabel = (row, text) => {
        const label = document.createElement('div');
        label.className = 'pt-series-label';
        label.style.gridColumn = '1 / span 2';
        label.style.gridRow = String(row);
        label.textContent = text;
        board.append(label);
    };

    addSeriesLabel(8, '镧系');
    addSeriesLabel(9, '锕系');

    ELEMENTS.filter((element) => element.group === 0).forEach((element) => {
        const cell = createCell(element);
        board.append(cell);
        cells.set(element.number, cell);
    });

    renderChips();
    select(ELEMENTS[0]);
    render();

    search.addEventListener('input', () => {
        keyword = search.value;
        render();
    });

    reset.addEventListener('click', () => {
        active = 'all';
        keyword = '';
        search.value = '';
        renderChips();
        render();
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
