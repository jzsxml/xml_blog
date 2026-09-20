import { initSamples, initToolkit, postJson, showFeedback, toast } from './shared.js';

const RECORD_TOOL = 'ip';
const HISTORY_LIMIT = 6;

const samples = {
    google: '8.8.8.8',
    dns: '114.114.114.114',
    cloudflare: '1.1.1.1',
    private: '192.168.1.1',
    cidr: '192.168.1.10/24',
    v6: '2001:db8::1',
};

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();
    initSamples(samples);

    const find = (id) => root.querySelector(`#${id}`);
    const input = find('ip-input');
    const status = find('ip-status');
    const result = find('ip-result');
    const endpoint = root.dataset.endpoint;
    const recordsEndpoint = root.dataset.recordsEndpoint;

    let busy = false;
    let historyItems = [];

    const renderRows = (container, rows) => {
        if (!container) {
            return;
        }

        container.replaceChildren(
            ...rows.map(([label, value]) => {
                const row = document.createElement('div');
                row.className = 'flex items-baseline justify-between gap-4 rounded-lg bg-slate-50 px-3.5 py-2.5';

                const name = document.createElement('span');
                name.className = 'shrink-0 text-xs text-slate-400';
                name.textContent = label;

                const text = document.createElement('span');
                text.className = 'break-all text-right font-mono text-sm text-slate-700';
                text.textContent = value ?? '—';

                row.append(name, text);

                return row;
            }),
        );
    };

    const render = (data) => {
        result.classList.remove('hidden');

        find('ip-location').textContent = data.location?.text ?? '暂无归属地信息';
        find('ip-address').textContent = data.ip;
        find('ip-version').textContent = data.version;

        const badge = find('ip-scope');
        badge.textContent = data.scope;
        badge.className = 'rounded-full px-3 py-1 text-xs font-medium '.concat(
            data.is_public ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600',
        );

        const notice = find('ip-notice');

        if (data.notice) {
            notice.textContent = data.notice;
            notice.classList.remove('hidden');
        } else {
            notice.classList.add('hidden');
        }

        renderRows(find('ip-fields'), [
            ['国家 / 地区', data.location?.country],
            ['省份 / 州', data.location?.province],
            ['城市', data.location?.city],
            ['运营商', data.location?.isp],
            ['国家代码', data.location?.country_code],
            ['地址类型', data.scope],
            ['是否公网', data.is_public ? '是' : '否'],
        ]);

        renderRows(find('ip-format'), Object.entries(data.format ?? {}));

        const networkCard = find('ip-network-card');

        if (data.network) {
            networkCard.classList.remove('hidden');
            renderRows(find('ip-network'), [
                ['网络地址', `${data.network.network}/${data.network.prefix}`],
                ['子网掩码', data.network.mask],
                ['广播地址', data.network.broadcast],
                ['地址范围', data.network.range],
                ['可用主机数', data.network.hosts],
            ]);
        } else {
            networkCard.classList.add('hidden');
        }
    };

    const renderHistory = () => {
        const card = find('ip-history-card');
        const container = find('ip-history');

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
            chip.title = [item.input, item.status === 'failed' ? `失败：${item.message ?? ''}` : item.summary, item.created_at_text]
                .filter(Boolean)
                .join('\n');
            chip.addEventListener('click', () => {
                // 记录里存了完整返回结果，直接回放，不必再查一次
                if (item.result) {
                    render(item.result);
                    showFeedback(status, `已载入 ${item.created_at_text ?? ''} 的查询结果 · ${item.input}`, 'ok');

                    return;
                }

                input.value = item.input;
                run();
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

    const run = async () => {
        if (busy) {
            return;
        }

        busy = true;
        showFeedback(status, '正在查询…', 'ok');

        try {
            const data = await postJson(endpoint, { ip: input.value.trim() });
            render(data);
            await loadHistory();

            showFeedback(
                status,
                data.queried_self
                    ? `已查询当前访问者 IP · 离线库 IPv4${data.database?.ipv4 ? '已就绪' : '不可用'}`
                    : `查询完成 · ${data.ip}`,
                'ok',
            );
        } catch (error) {
            showFeedback(status, error.message);
        } finally {
            busy = false;
        }
    };

    find('ip-run').addEventListener('click', run);

    find('ip-self').addEventListener('click', () => {
        input.value = '';
        run();
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            run();
        }
    });

    find('ip-history-clear')?.addEventListener('click', clearHistory);

    loadHistory();
    run();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
