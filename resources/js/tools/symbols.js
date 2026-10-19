import { KAOMOJI_GROUPS, SYMBOL_GROUPS } from './lib/symbols-data.js';
import { copyText, initToolkit, toast } from './shared.js';

/**
 * 颜文字与特殊符号大全：按分组浏览、搜索、点击复制。
 *
 * 全部数据都打包在本地，不请求接口；按钮用 textContent 渲染，
 * 颜文字里的括号和符号不会被当成 HTML 解析。
 */

const ALL_GROUPS = [
    ...KAOMOJI_GROUPS.map((group) => ({ ...group, type: 'kaomoji', typeLabel: '颜文字' })),
    ...SYMBOL_GROUPS.map((group) => ({ ...group, type: 'symbol', typeLabel: '特殊符号' })),
];

function init() {
    const root = document.querySelector('[data-tool]');

    if (! root) {
        return;
    }

    initToolkit();

    const search = root.querySelector('#sym-search');
    const chips = root.querySelector('#sym-chips');
    const list = root.querySelector('#sym-groups');
    const empty = root.querySelector('#sym-empty');
    const count = root.querySelector('#sym-count');
    const clear = root.querySelector('#sym-clear');

    let active = 'all';
    let keyword = '';

    const matches = (group, item) => {
        if (active !== 'all' && group.id !== active) {
            return false;
        }

        const term = keyword.trim().toLowerCase();

        return term === '' || item.toLowerCase().includes(term) || group.label.includes(term);
    };

    const createChip = (id, label, total) => {
        const button = document.createElement('button');

        button.type = 'button';
        button.dataset.group = id;
        button.className = `tool-chip ${id === active ? 'border-indigo-300 bg-indigo-50 text-indigo-600' : ''}`;
        button.textContent = `${label} ${total}`;
        button.addEventListener('click', () => {
            active = id;
            render();
        });

        return button;
    };

    const copyGroup = async (group) => {
        const items = group.items.filter((item) => matches(group, item));
        const text = items.join(group.type === 'kaomoji' ? '\n' : ' ');

        if (! text) {
            toast('当前分组没有可复制的内容', 'error');

            return;
        }

        await copyText(text, `已复制「${group.label}」${items.length} 个符号`);
    };

    const render = () => {
        chips.replaceChildren(
            createChip('all', '全部', ALL_GROUPS.reduce((sum, group) => sum + group.items.length, 0)),
            ...ALL_GROUPS.map((group) => createChip(group.id, group.label, group.items.length)),
        );

        const visible = [];
        let total = 0;

        ALL_GROUPS.forEach((group) => {
            const items = group.items.filter((item) => matches(group, item));

            total += items.length;

            if (items.length === 0) {
                return;
            }

            visible.push({ group, items });
        });

        list.replaceChildren(...visible.map(({ group, items }) => {
            const section = document.createElement('section');
            section.className = 'tool-card';

            const header = document.createElement('div');
            header.className = 'mb-3 flex flex-wrap items-center justify-between gap-2';

            const title = document.createElement('h2');
            title.className = 'text-base font-semibold text-slate-900';
            title.textContent = group.label;

            const meta = document.createElement('div');
            meta.className = 'flex items-center gap-2';

            const badge = document.createElement('span');
            badge.className = 'text-xs text-slate-400';
            badge.textContent = `${group.typeLabel} · ${items.length} 个`;

            const copyButton = document.createElement('button');
            copyButton.type = 'button';
            copyButton.className = 'tool-chip tool-btn-sm';
            copyButton.textContent = '复制本类';
            copyButton.addEventListener('click', () => copyGroup(group));

            meta.append(badge, copyButton);
            header.append(title, meta);

            const grid = document.createElement('div');
            grid.className = group.type === 'kaomoji'
                ? 'grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5'
                : 'grid grid-cols-4 gap-2 sm:grid-cols-6 md:grid-cols-8 xl:grid-cols-10';

            items.forEach((item) => {
                const button = document.createElement('button');

                button.type = 'button';
                button.title = '点击复制';
                button.textContent = item;
                button.className = group.type === 'kaomoji'
                    ? 'sym-kaomoji min-h-11 rounded-xl border border-slate-200 bg-white px-2 py-2 text-center text-sm leading-snug text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-600'
                    : 'sym-symbol grid min-h-11 place-items-center rounded-xl border border-slate-200 bg-white text-xl text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-600';
                button.addEventListener('click', () => copyText(item, `已复制 ${item}`));

                grid.append(button);
            });

            section.append(header, grid);

            return section;
        }));

        empty.classList.toggle('hidden', visible.length > 0);
        count.textContent = `共 ${total} 个`;
        clear.classList.toggle('hidden', keyword === '');
    };

    search.addEventListener('input', () => {
        keyword = search.value;
        render();
    });

    clear.addEventListener('click', () => {
        search.value = '';
        keyword = '';
        render();
        search.focus();
    });

    render();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
