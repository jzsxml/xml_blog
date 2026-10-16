import { debounce, initSamples, initToolkit, postJson, showFeedback, toast } from './shared.js';

const RECORD_TOOL = 'phone';
const HISTORY_LIMIT = 6;

const samples = {
    beijing: '13800138000',
    shanghai: '18621281566',
    jiangsu: '18912345678',
    first: '13000000000',
    broadnet: '19212345678',
    virtual: '16512345678',
    missing: '18412345678',
};

/** 只看数字：用于判断位数是否已经够 11 位，可以自动查询。 */
const digitsOf = (value) => value.replace(/\D+/g, '');

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();
    initSamples(samples);

    const find = (id) => root.querySelector(`#${id}`);
    const input = find('phone-input');
    const status = find('phone-status');
    const result = find('phone-result');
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
            plain: 'bg-indigo-50 text-indigo-600',
        };

        element.textContent = text;
        element.className = 'rounded-full px-3 py-1 text-xs font-medium '.concat(tones[tone] ?? tones.plain);
    };

    const render = (data) => {
        result.classList.remove('hidden');

        find('phone-region').textContent = data.found ? (data.region_text ?? '未知归属地') : '号段库未收录';
        find('phone-number').textContent = data.phone;
        find('phone-prefix').textContent = `号段 ${data.prefix}`;

        if (! data.found) {
            setBadge(find('phone-carrier'), '未收录该号段', 'bad');
        } else if (data.carrier_virtual) {
            setBadge(find('phone-carrier'), data.carrier ?? '虚拟运营商', 'warn');
        } else {
            setBadge(find('phone-carrier'), data.carrier ?? '运营商未知', 'plain');
        }

        const notice = find('phone-notice');

        if (data.found) {
            notice.classList.add('hidden');
        } else {
            notice.textContent = `${data.prefix} 这个号段不在离线号段库里，可能是较新的号段或虚拟号段，暂时查不到归属地。`;
            notice.classList.remove('hidden');
        }

        renderRows(find('phone-fields'), [
            ['归属地', data.region_text],
            ['省 / 直辖市', data.province],
            ['市 / 地区', data.city],
            ['邮政编码', data.postcode],
            ['电话区号', data.area_code],
            ['运营商', data.carrier],
            ['号段类型', data.found ? (data.carrier_virtual ? '虚拟运营商号段' : '基础运营商号段') : '未收录'],
        ]);

        renderRows(find('phone-numbers'), [
            ['完整号码', data.phone],
            ['号段（前 7 位）', data.prefix],
            ['号码位数', `${String(data.phone).length} 位`],
            ['号段库规模', data.database ? `${data.database.prefixes} 条号段` : null],
        ]);

        const notesCard = find('phone-notes-card');
        const notes = find('phone-notes');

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
        const card = find('phone-history-card');
        const container = find('phone-history');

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
            chip.textContent = item.input || item.title;
            chip.title = [item.summary, item.created_at_text]
                .filter(Boolean)
                .join('\n');
            chip.addEventListener('click', () => {
                // 记录里存了完整返回结果，直接回放，不必再查一次
                if (item.result) {
                    render(item.result);
                    showFeedback(status, `已载入 ${item.created_at_text ?? ''} 的查询结果 · ${item.input}`, 'ok');

                    return;
                }

                // 失败的记录只留有当时输入的号码，直接重查一次
                input.value = item.input ?? '';
                run(true);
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
            toast(response.ok ? '已清空我的查询记录' : '清空失败，请稍后重试');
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
            showFeedback(status, '正在查询…', 'ok');
        }

        try {
            const data = await postJson(endpoint, { phone: value });
            render(data);
            await loadHistory();

            showFeedback(
                status,
                data.found
                    ? `查询完成 · ${data.region_text} · ${data.carrier ?? '运营商未知'}`
                    : `号段 ${data.prefix} 未收录在离线号段库中`,
                'ok',
            );
        } catch (error) {
            result.classList.add('hidden');
            showFeedback(status, error.message);
        } finally {
            busy = false;
        }
    };

    // 号码位数固定，够 11 位就自动查一次，省一次点击
    const schedule = debounce(() => {
        if (digitsOf(input.value).length === 11) {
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

    find('phone-run').addEventListener('click', () => run());
    find('phone-history-clear')?.addEventListener('click', clearHistory);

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
