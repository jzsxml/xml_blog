import { initSamples, initToolkit, postJson, showFeedback, toast } from './shared.js';

const RECORD_TOOL = 'index-check';
const HISTORY_LIMIT = 6;

const samples = {
    qq: 'qq.com',
    cnblogs: 'cnblogs.com',
    baidu: 'baidu.com',
};

/** 各家状态对应的徽章文案与配色。 */
const STATUS = {
    ok: { label: '已取到收录量', tone: 'bg-emerald-50 text-emerald-600' },
    empty: { label: '未被收录', tone: 'bg-slate-100 text-slate-500' },
    blocked: { label: '需人工确认', tone: 'bg-amber-50 text-amber-600' },
    no_count: { label: '未给出数字', tone: 'bg-amber-50 text-amber-600' },
    mismatch: { label: '未取到（引擎降级）', tone: 'bg-amber-50 text-amber-600' },
    error: { label: '请求失败', tone: 'bg-rose-50 text-rose-600' },
};

/** 收录量按千分位展示，大数字也能一眼读出来。 */
const formatCount = (value) => (value === null || value === undefined ? '—' : Number(value).toLocaleString('zh-CN'));

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();

    // 「本站域名」用服务端渲染出来的值；本地调试时拿不到（localhost）就不注册这个示例
    const siteDomain = (root.dataset.siteDomain ?? '').trim();
    initSamples(siteDomain === '' ? samples : { ...samples, self: siteDomain });

    const find = (id) => root.querySelector(`#${id}`);
    const input = find('index-check-input');
    const status = find('index-check-status');
    const result = find('index-check-result');
    const force = find('index-check-force');
    const runButton = find('index-check-run');
    const endpoint = root.dataset.endpoint;
    const recordsEndpoint = root.dataset.recordsEndpoint;

    let busy = false;
    let historyItems = [];

    /** 一张搜索引擎卡片：名称、状态、收录量、原文片段与人工核对入口。 */
    const engineCard = (engine) => {
        const state = STATUS[engine.status] ?? STATUS.error;
        const card = document.createElement('div');
        card.className = 'tool-card';

        const head = document.createElement('div');
        head.className = 'flex flex-wrap items-center justify-between gap-2';

        const name = document.createElement('p');
        name.className = 'text-sm font-semibold text-slate-900';
        name.textContent = engine.name;

        const right = document.createElement('div');
        right.className = 'flex flex-wrap items-center gap-2';

        const badge = document.createElement('span');
        badge.className = `rounded-full px-3 py-1 text-xs font-medium ${state.tone}`;
        badge.textContent = state.label;

        const link = document.createElement('a');
        link.href = engine.url;
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
        link.className = 'tool-chip';
        link.textContent = `去${engine.name}查看`;

        right.append(badge, link);
        head.append(name, right);
        card.append(head);

        const count = document.createElement('p');
        count.className = 'mt-3 break-all text-2xl font-bold text-slate-900';
        count.textContent = formatCount(engine.count);

        if (engine.count !== null) {
            const unit = document.createElement('span');
            unit.className = 'ml-1.5 text-xs font-normal text-slate-400';
            unit.textContent = engine.count === 0 ? '个页面（该引擎没有收录）' : '个页面被收录';
            count.append(unit);
        }

        card.append(count);

        // 原文片段：把结果页上那句话原样贴出来，方便自行判断
        if (engine.raw) {
            const raw = document.createElement('p');
            raw.className = 'line-clamp-3 mt-2 rounded-lg bg-slate-50 px-3 py-2 text-xs leading-relaxed text-slate-500';
            raw.textContent = engine.raw;
            card.append(raw);
        }

        if (engine.message) {
            const message = document.createElement('p');
            message.className = 'mt-2 text-xs leading-relaxed text-slate-500';
            message.textContent = engine.message;
            card.append(message);
        }

        const foot = document.createElement('p');
        foot.className = 'mt-2 text-[11px] text-slate-400';
        foot.textContent = `${engine.fetched_at ?? ''} 抓取${engine.from_cache ? ' · 复用缓存' : ''}`;
        card.append(foot);

        return card;
    };

    const engineLine = (engine) => {
        const value = engine.count === null
            ? (engine.message || '未取到收录量')
            : `${formatCount(engine.count)} 个页面`;

        return `${engine.name}：${value}`;
    };

    const render = (data) => {
        result.classList.remove('hidden');

        find('index-check-domain').textContent = data.domain;
        find('index-check-meta').textContent = `${data.checked_at} 查询 · 服务端实时抓取各家的 site: 结果页`;
        find('index-check-total').textContent = `${data.found} / ${data.total} 家给出收录量`;

        find('index-check-engines').replaceChildren(...(data.engines ?? []).map(engineCard));

        find('index-check-copy').textContent = [
            `${data.domain} 收录查询（${data.checked_at}）`,
            ...(data.engines ?? []).map(engineLine),
            '数据为各搜索引擎结果页给出的估算值，口径不同，仅供参考。',
        ].join('\n');

        const notesCard = find('index-check-notes-card');
        const notes = find('index-check-notes');

        if (Array.isArray(data.notes) && data.notes.length > 0) {
            notes.replaceChildren(
                ...data.notes.map((note) => {
                    const item = document.createElement('li');
                    item.textContent = `· ${note}`;

                    return item;
                }),
            );
            notesCard.classList.remove('hidden');
        } else {
            notesCard.classList.add('hidden');
        }
    };

    const renderHistory = () => {
        const card = find('index-check-history-card');
        const container = find('index-check-history');

        if (!card || !container) {
            return;
        }

        container.replaceChildren();

        if (historyItems.length === 0) {
            card.classList.add('hidden');

            return;
        }

        historyItems.forEach((item) => {
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.className = `tool-chip${item.status === 'failed' ? ' border-rose-200 text-rose-600' : ''}`;
            chip.textContent = item.input || item.title;
            chip.title = [item.summary, item.created_at_text].filter(Boolean).join('\n');
            chip.addEventListener('click', () => {
                // 记录里存了完整返回结果，直接回放，不必再查一次
                if (item.result) {
                    render(item.result);
                    showFeedback(status, `已载入 ${item.created_at_text ?? ''} 的查询结果 · ${item.input}`, 'ok');

                    return;
                }

                input.value = item.input ?? '';
                run();
            });

            container.append(chip);
        });

        card.classList.remove('hidden');
    };

    const loadHistory = async () => {
        if (!recordsEndpoint) {
            return;
        }

        try {
            const response = await fetch(`${recordsEndpoint}?tool=${RECORD_TOOL}&limit=${HISTORY_LIMIT}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });

            historyItems = response.ok ? (await response.json()).records ?? [] : [];
        } catch {
            historyItems = [];
        }

        renderHistory();
    };

    const clearHistory = async () => {
        if (!recordsEndpoint) {
            return;
        }

        try {
            const response = await fetch(`${recordsEndpoint}?tool=${RECORD_TOOL}`, {
                method: 'DELETE',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });

            historyItems = [];
            renderHistory();
            toast(response.ok ? '已清空我的查询记录' : '清空失败，请稍后重试');
        } catch {
            toast('清空失败，请检查网络后重试', 'error');
        }
    };

    const run = async () => {
        if (busy) {
            return;
        }

        const value = input.value.trim();

        if (value === '') {
            result.classList.add('hidden');
            status.classList.add('hidden');

            return;
        }

        busy = true;
        runButton.disabled = true;
        showFeedback(status, '正在并发抓取四家搜索引擎的结果页，通常几秒内返回…', 'ok');

        try {
            const data = await postJson(endpoint, { domain: value, force: force.checked });
            render(data);
            await loadHistory();

            showFeedback(
                status,
                `查询完成 · ${data.domain} · ${data.total} 家中取到 ${data.found} 家的收录量`,
                'ok',
            );
        } catch (error) {
            result.classList.add('hidden');
            showFeedback(status, error.message);
        } finally {
            busy = false;
            runButton.disabled = false;
        }
    };

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            run();
        }
    });

    runButton.addEventListener('click', run);
    find('index-check-history-clear')?.addEventListener('click', clearHistory);

    loadHistory();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
