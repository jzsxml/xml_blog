import { debounce, initSamples, initToolkit, postJson, showFeedback, toast } from './shared.js';

const RECORD_TOOL = 'id-card';
const HISTORY_LIMIT = 6;

const samples = {
    beijing: '110101199601249935',
    hefei: '340102199001011236',
    shenzhen: '44030519900101123X',
    revoked: '11010319900101123X',
    direct: '429004199001011231',
    legacy: '110101960124993',
    invalid: '11010119960124993X',
};

/** 一位号码的位数：15 位是旧号码，18 位是现行号码。 */
const digitsOf = (value) => value.replace(/[\s\-—–·]/g, '');

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();
    initSamples(samples);

    const find = (id) => root.querySelector(`#${id}`);
    const input = find('id-card-input');
    const status = find('id-card-status');
    const result = find('id-card-result');
    const endpoint = root.dataset.endpoint;
    const recordsEndpoint = root.dataset.recordsEndpoint;

    let busy = false;
    let historyItems = [];

    const renderRows = (container, rows) => {
        if (!container) {
            return;
        }

        container.replaceChildren(
            ...rows
                .filter(([, value]) => value !== null && value !== undefined && value !== '')
                .map(([label, value]) => {
                    const row = document.createElement('div');
                    row.className = 'flex items-baseline justify-between gap-4 rounded-lg bg-slate-50 px-3.5 py-2.5';

                    const name = document.createElement('span');
                    name.className = 'shrink-0 text-xs text-slate-400';
                    name.textContent = label;

                    const text = document.createElement('span');
                    text.className = 'break-all text-right font-mono text-sm text-slate-700';
                    text.textContent = value;

                    row.append(name, text);

                    return row;
                }),
        );
    };

    const setBadge = (element, text, tone) => {
        const tones = {
            ok: 'bg-emerald-50 text-emerald-600',
            warn: 'bg-amber-50 text-amber-600',
            bad: 'bg-rose-50 text-rose-600',
            plain: 'bg-slate-100 text-slate-600',
        };

        element.textContent = text;
        element.className = 'rounded-full px-3 py-1 text-xs font-medium '.concat(tones[tone] ?? tones.plain);
    };

    const render = (data) => {
        result.classList.remove('hidden');

        find('id-card-region').textContent = data.region_text ?? '未能识别归属地';
        find('id-card-masked').textContent = data.id_masked;
        find('id-card-code').textContent = `区划代码 ${data.code}`;

        const valid = find('id-card-valid');

        if (!data.checksum.applicable) {
            setBadge(valid, '15 位旧号码 · 无校验位', 'warn');
        } else if (data.checksum.valid) {
            setBadge(valid, '号码校验通过', 'ok');
        } else {
            setBadge(valid, '校验位错误', 'bad');
        }

        setBadge(
            find('id-card-region-status'),
            data.region_status_label,
            data.region_status === 'current' ? 'ok' : (data.region_status === 'history' ? 'warn' : 'bad'),
        );

        renderRows(find('id-card-fields'), [
            ['号码位数', `${data.length} 位${data.is_legacy ? '（15 位旧号码）' : ''}`],
            ['省 / 直辖市', data.province],
            ['市 / 地区', data.city ?? (data.area ? '省直辖（无地级市）' : null)],
            ['区 / 县', data.area],
            ['性别', data.gender],
            ['出生日期', `${data.birthday}（${data.birthday_text}）`],
            ['周岁', data.age === null || data.age === undefined ? null : `${data.age} 岁`],
        ]);

        renderRows(find('id-card-checks'), [
            ['区划代码', data.code],
            ['区划状态', data.region_status_label],
            ['校验位', data.checksum.valid ? '正确' : '不正确'],
            ['应为', data.checksum.expected],
            ['实际', data.checksum.actual],
            ['区划库数据量', data.database ? `${data.database.divisions} 条现行 / ${data.database.history} 条含历史` : null],
        ]);

        const changedCard = find('id-card-changed-card');
        const changed = find('id-card-changed');

        if (Array.isArray(data.changed_to) && data.changed_to.length > 0) {
            changed.replaceChildren(
                ...data.changed_to.map((item) => {
                    const chip = document.createElement('span');
                    chip.className = 'tool-chip cursor-default';
                    chip.textContent = `${item.code}${item.name ? ` ${item.name}` : ''}`;

                    return chip;
                }),
            );
            changedCard.classList.remove('hidden');
        } else {
            changedCard.classList.add('hidden');
        }

        const notesCard = find('id-card-notes-card');
        const notes = find('id-card-notes');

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
        const card = find('id-card-history-card');
        const container = find('id-card-history');

        if (! card || ! container) {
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
            chip.textContent = item.title || item.input;
            chip.title = [item.summary, item.created_at_text]
                .filter(Boolean)
                .join('\n');
            chip.addEventListener('click', () => {
                // 记录里存了完整解析结果，直接回放，不必再算一次
                if (item.result) {
                    render(item.result);
                    showFeedback(status, `已载入 ${item.created_at_text ?? ''} 的解析结果 · ${item.title || item.input}`, 'ok');

                    return;
                }

                // 失败的记录只留下了脱敏号码，没法回放，直接把当时的报错提示出来
                showFeedback(status, item.message ? `上次解析失败：${item.message}` : '这条记录无法回放，请重新输入号码。');
            });

            container.append(chip);
        });

        card.classList.remove('hidden');
    };

    /** 读取服务端记录（只返回当前访问者 IP 自己的记录）。 */
    const loadHistory = async () => {
        if (! recordsEndpoint) {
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

    /** 清空自己在该工具下的记录。 */
    const clearHistory = async () => {
        if (! recordsEndpoint) {
            return;
        }

        try {
            const response = await fetch(`${recordsEndpoint}?tool=${RECORD_TOOL}`, {
                method: 'DELETE',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });

            historyItems = [];
            renderHistory();
            toast(response.ok ? '已清空我的解析记录' : '清空失败，请稍后重试');
        } catch {
            toast('清空失败，请检查网络后重试', 'error');
        }
    };

    const run = async (silent = false) => {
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

        if (! silent) {
            showFeedback(status, '正在解析…', 'ok');
        }

        try {
            const data = await postJson(endpoint, { id: value });
            render(data);
            await loadHistory();

            showFeedback(status, `解析完成 · ${data.region_text ?? data.code}`, 'ok');
        } catch (error) {
            result.classList.add('hidden');
            showFeedback(status, error.message);
        } finally {
            busy = false;
        }
    };

    // 号码长度固定，位数够了（15 / 18）再自动解析，省一次点击
    const schedule = debounce(() => {
        const digits = digitsOf(input.value);

        if ([15, 18].includes(digits.length)) {
            run(true);
        }
    }, 450);

    input.addEventListener('input', schedule);

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            run();
        }
    });

    find('id-card-run').addEventListener('click', () => run());
    find('id-card-history-clear')?.addEventListener('click', clearHistory);

    loadHistory();

    if (digitsOf(input.value).length > 0) {
        run(true);
    }
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
