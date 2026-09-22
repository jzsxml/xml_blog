import { download, initSamples, initTabs, initToolkit, postJson, showFeedback, toast } from './shared.js';

const RECORD_TOOL = 'web-fetch';
const HISTORY_LIMIT = 6;
const DISPLAY_LIMIT = 400 * 1024;

const samples = {
    example: 'https://example.com',
    json: 'https://api.github.com/repos/laravel/laravel',
    robots: 'https://www.baidu.com/robots.txt',
};

/** 抓取时自动带上的默认请求头，回填表单时不显示，避免干扰 */
const DEFAULT_HEADERS = ['user-agent', 'accept', 'accept-language', 'cache-control', 'pragma'];

function statCard(label, value) {
    const box = document.createElement('div');
    box.className = 'rounded-xl bg-slate-50 px-3 py-2';

    const title = document.createElement('p');
    title.className = 'text-[11px] text-slate-400';
    title.textContent = label;

    const content = document.createElement('p');
    content.className = 'mt-0.5 break-all font-mono text-sm text-slate-700';
    content.textContent = value;

    box.append(title, content);

    return box;
}

function renderTable(container, pairs) {
    container.replaceChildren();

    if (!pairs.length) {
        const tip = document.createElement('p');
        tip.className = 'text-sm text-slate-400';
        tip.textContent = '（无）';
        container.append(tip);

        return;
    }

    const table = document.createElement('table');
    table.className = 'min-w-full border-collapse text-[13px]';

    const tbody = document.createElement('tbody');

    pairs.forEach((pair) => {
        const row = document.createElement('tr');
        row.className = 'odd:bg-white even:bg-slate-50/60';

        const name = document.createElement('td');
        name.className = 'w-40 border-b border-slate-100 px-3 py-1.5 align-top font-mono text-slate-500';
        name.textContent = pair.name;

        const value = document.createElement('td');
        value.className = 'break-all border-b border-slate-100 px-3 py-1.5 font-mono text-slate-700';
        value.textContent = pair.value;

        row.append(name, value);
        tbody.append(row);
    });

    table.append(tbody);
    container.append(table);
}

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();
    initTabs();
    initSamples(samples);

    const find = (id) => root.querySelector(`#${id}`);
    const endpoint = root.dataset.endpoint;
    const recordsEndpoint = root.dataset.recordsEndpoint;

    let busy = false;
    let lastPayload = null;

    /* ------------------------------ 结果渲染 ------------------------------ */
    const render = (payload, target) => {
        lastPayload = payload;

        const response = payload.response ?? {};
        const request = payload.request ?? {};

        find('wf-result').classList.remove('hidden');

        const badge = find('wf-status-badge');
        const tone = response.status >= 200 && response.status < 300
            ? 'bg-emerald-50 text-emerald-600'
            : response.status >= 300 && response.status < 400
                ? 'bg-amber-50 text-amber-600'
                : 'bg-rose-50 text-rose-600';

        badge.className = `rounded-full px-3 py-1 text-xs font-medium ${tone}`;
        badge.textContent = `HTTP ${response.status}${response.status_text ? ` ${response.status_text}` : ''}`;

        find('wf-status-text').textContent = response.kind_label ?? '';
        find('wf-elapsed').textContent = `耗时 ${response.elapsed_ms ?? 0} ms · 大小 ${response.size_text ?? '—'}`;
        find('wf-final-url').textContent = payload.url ?? '';

        // 提示条：截断 / 二进制 / 编码转换 / 跳转
        const notices = find('wf-notices');
        notices.replaceChildren();

        const addNotice = (text, tone = 'error') => {
            const box = document.createElement('div');
            box.className = tone === 'ok' ? 'tool-ok' : 'tool-error';
            box.textContent = text;
            notices.append(box);
        };

        if (response.truncated) {
            addNotice(`响应内容超过单次读取上限，服务端只读取了前 ${response.size_text}（已截断），因此统计与正文都不完整。`);
        }

        if (response.kind === 'binary') {
            addNotice(`目标是二进制内容（${response.content_type}），只显示元信息，不展示正文。`);
        }

        if (response.charset_converted) {
            addNotice(`源页面为 ${response.charset} 编码，已转换为 UTF-8 显示。`, 'ok');
        }

        if (response.redirect_count > 0) {
            addNotice(`请求经过 ${response.redirect_count} 次跳转，最终地址见上方。`, 'ok');
        }

        // 元信息
        find('wf-meta').replaceChildren(
            statCard('状态码', String(response.status ?? '—')),
            statCard('内容类型', response.content_type ?? '—'),
            statCard('字符集', response.charset ?? '—'),
            statCard('响应大小', response.size_text ?? '—'),
            statCard('耗时', `${response.elapsed_ms ?? 0} ms`),
            statCard('跳转次数', String(response.redirect_count ?? 0)),
            statCard('请求方法', request.method ?? 'GET'),
            statCard('User-Agent', request.user_agent_label ?? '—'),
        );

        // 结构统计
        const statsCard = find('wf-stats-card');

        if (response.stats) {
            const stats = response.stats;
            const rows = [
                ['行数', stats.lines],
                ['字符数', stats.characters],
                ['标签数', stats.tags],
                ['链接数', stats.links],
                ['脚本数', stats.scripts],
                ['图片数', stats.images],
            ].filter(([, value]) => typeof value === 'number');

            statsCard.classList.toggle('hidden', rows.length === 0);

            find('wf-stats').replaceChildren(...rows.map(([label, value]) => statCard(label, String(value))));
        } else {
            statsCard.classList.add('hidden');
        }

        // 跳转链路
        const redirects = response.redirects ?? [];
        find('wf-redirect-card').classList.toggle('hidden', redirects.length === 0);
        find('wf-redirects').replaceChildren();

        redirects.forEach((hop, index) => {
            const row = document.createElement('div');
            row.className = 'rounded-xl bg-slate-50 px-3 py-2 text-xs';

            const head = document.createElement('p');
            head.className = 'font-medium text-slate-500';
            head.textContent = `第 ${index + 1} 跳 · HTTP ${hop.status}`;

            const from = document.createElement('p');
            from.className = 'mt-1 break-all font-mono text-slate-600';
            from.textContent = hop.from;

            const to = document.createElement('p');
            to.className = 'break-all font-mono text-indigo-600';
            to.textContent = `→ ${hop.to}`;

            row.append(head, from, to);
            find('wf-redirects').append(row);
        });

        // 请求头 / 响应头
        renderTable(find('wf-request-headers'), request.headers ?? []);
        renderTable(find('wf-response-headers'), response.headers ?? []);

        // 正文
        const body = typeof response.body === 'string' ? response.body : '';
        const truncatedForDisplay = body.length > DISPLAY_LIMIT;
        const shown = truncatedForDisplay ? body.slice(0, DISPLAY_LIMIT) : body;

        find('wf-source').textContent = shown === '' ? '（没有正文可显示）' : shown;
        find('wf-source-info').textContent = body === ''
            ? '无正文（HEAD 请求或二进制内容）。'
            : `共 ${body.length.toLocaleString('zh-CN')} 字符${truncatedForDisplay ? `，页面仅渲染前 ${DISPLAY_LIMIT.toLocaleString('zh-CN')} 字符（复制为显示内容，下载为完整响应）` : ''}${response.title ? ` · 页面标题：${response.title}` : ''}`;

        showFeedback(target, `抓取完成：HTTP ${response.status} · ${response.size_text} · ${response.elapsed_ms} ms`, 'ok');
    };

    /* ------------------------------ 抓取请求 ------------------------------ */
    const runFetch = async (payload, target, button) => {
        if (busy) {
            return;
        }

        if (! payload.url || payload.url.trim() === '') {
            showFeedback(target, '请先填写需要抓取的网址。');

            return;
        }

        busy = true;
        const label = button.textContent;
        button.disabled = true;
        button.textContent = '抓取中…';
        showFeedback(target, '正在抓取，请稍候…', 'ok');

        try {
            const data = await postJson(endpoint, payload);

            render(data, target);
            loadHistory();
        } catch (error) {
            showFeedback(target, error.message);
        } finally {
            busy = false;
            button.disabled = false;
            button.textContent = label;
        }
    };

    const sourceRun = find('wf-source-run');
    const crawlRun = find('wf-crawl-run');

    sourceRun.addEventListener('click', () => runFetch({
        url: find('wf-source-url').value.trim(),
        method: 'GET',
        user_agent_preset: 'browser',
        follow_redirects: find('wf-source-follow').checked,
        timeout: Number(find('wf-source-timeout').value),
    }, find('wf-source-status'), sourceRun));

    const crawlPayload = () => ({
        url: find('wf-crawl-url').value.trim(),
        method: find('wf-method').value,
        user_agent_preset: find('wf-preset').value,
        user_agent: find('wf-ua').value.trim(),
        headers: find('wf-headers').value,
        follow_redirects: find('wf-follow').checked,
        timeout: Number(find('wf-timeout').value),
    });

    crawlRun.addEventListener('click', () => runFetch(crawlPayload(), find('wf-crawl-status'), crawlRun));

    // 预设切换时把对应 UA 显示到输入框里，便于微调
    find('wf-preset').addEventListener('change', () => {
        const option = find('wf-preset').selectedOptions[0];

        if (find('wf-ua').value.trim() === '') {
            find('wf-ua').placeholder = option?.dataset.userAgent ?? '';
        }
    });

    /* ---------------------------- 正文的复制 / 下载 ---------------------------- */
    find('wf-download').addEventListener('click', () => {
        const response = lastPayload?.response;

        if (!response || typeof response.body !== 'string') {
            toast('先抓取一次再下载', 'error');

            return;
        }

        const extension = {
            html: 'html', xml: 'xml', json: 'json', css: 'css', javascript: 'js', text: 'txt',
        }[response.kind] ?? 'txt';
        const name = (lastPayload.url ?? 'page').split('?')[0].split('/').filter(Boolean).pop() ?? 'page';

        download(name.includes('.') ? name : `${name}.${extension}`, response.body, 'text/plain;charset=utf-8');
    });

    find('wf-open').addEventListener('click', () => {
        const response = lastPayload?.response;

        if (!response || typeof response.body !== 'string' || response.body === '') {
            toast('先抓取一次再打开', 'error');

            return;
        }

        const url = URL.createObjectURL(new Blob([response.body], { type: 'text/plain;charset=utf-8' }));
        window.open(url, '_blank', 'noopener');

        setTimeout(() => URL.revokeObjectURL(url), 60_000);
    });

    /* ------------------------------ 最近抓取 ------------------------------ */
    const loadHistory = async () => {
        try {
            const response = await fetch(`${recordsEndpoint}?tool=${RECORD_TOOL}&limit=${HISTORY_LIMIT}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await response.json();
            const records = Array.isArray(data.records) ? data.records : [];
            const card = find('wf-history-card');

            if (records.length === 0) {
                card.classList.add('hidden');

                return;
            }

            card.classList.remove('hidden');
            const list = find('wf-history');
            list.replaceChildren();

            records.forEach((record) => {
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'flex w-full flex-wrap items-center gap-2 rounded-xl bg-slate-50 px-3 py-2 text-left transition hover:bg-slate-100';

                const dot = document.createElement('span');
                dot.className = `h-2 w-2 shrink-0 rounded-full ${record.status === 'success' ? 'bg-emerald-500' : 'bg-rose-500'}`;

                const body = document.createElement('span');
                body.className = 'min-w-0 flex-1';

                const title = document.createElement('span');
                title.className = 'block truncate text-sm text-slate-700';
                title.textContent = record.title || record.input;

                const summary = document.createElement('span');
                summary.className = 'mt-0.5 block truncate text-[11px] text-slate-400';
                summary.textContent = record.summary || record.message || '';

                body.append(title, summary);

                const time = document.createElement('span');
                time.className = 'shrink-0 text-[11px] text-slate-400';
                time.textContent = record.created_at_text ?? '';

                item.append(dot, body, time);
                item.addEventListener('click', () => replay(record));
                list.append(item);
            });
        } catch {
            /* 历史记录加载失败不影响主流程 */
        }
    };

    /** 把历史记录填回表单并重新抓取一次 */
    const replay = (record) => {
        const meta = record.result?.request ?? {};

        find('wf-crawl-url').value = meta.url ?? record.input ?? '';
        find('wf-method').value = meta.method === 'HEAD' ? 'HEAD' : 'GET';
        find('wf-follow').checked = meta.follow_redirects !== false;
        find('wf-timeout').value = String(meta.timeout ?? 15);

        const preset = find('wf-preset');

        if (meta.user_agent_label && meta.user_agent_label !== '自定义') {
            const match = [...preset.options].find((option) => option.textContent === meta.user_agent_label);

            if (match) {
                preset.value = match.value;
            }

            find('wf-ua').value = '';
        } else if (meta.user_agent) {
            find('wf-ua').value = meta.user_agent;
        }

        // 只回填访客自定义的请求头，默认头忽略
        find('wf-headers').value = (meta.headers ?? [])
            .filter((header) => ! DEFAULT_HEADERS.includes(header.name.toLowerCase()))
            .map((header) => `${header.name}: ${header.value}`)
            .join('\n');

        // 切到爬虫标签页再抓取，参数一目了然
        root.querySelector('[data-tab="crawler"]')?.click();
        runFetch(crawlPayload(), find('wf-crawl-status'), crawlRun);
    };

    find('wf-history-clear').addEventListener('click', async () => {
        try {
            const response = await fetch(`${recordsEndpoint}?tool=${RECORD_TOOL}`, {
                method: 'DELETE',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await response.json();

            toast(data.message ?? '已清空记录');
            loadHistory();
        } catch {
            toast('清空失败，请稍后重试', 'error');
        }
    });

    loadHistory();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
