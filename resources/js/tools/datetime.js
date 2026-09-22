import {
    CRON_PRESETS,
    WORLD_ZONES,
    convertZone,
    formatDateTime,
    leapYearInfo,
    lunarLeapInfo,
    parseCron,
    worldClock,
} from './lib/datetime-utils.js';
import { debounce, initTabs, initToolkit, showFeedback, toast } from './shared.js';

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

function renderTable(container, headers, rows) {
    container.replaceChildren();

    const table = document.createElement('table');
    table.className = 'min-w-full border-collapse text-sm';

    const thead = document.createElement('thead');
    const headRow = document.createElement('tr');

    headers.forEach((header) => {
        const cell = document.createElement('th');
        cell.className = 'border-b border-slate-200 bg-slate-50 px-3 py-2 text-left text-xs font-semibold text-slate-500';
        cell.textContent = header;
        headRow.append(cell);
    });

    thead.append(headRow);
    table.append(thead);

    const tbody = document.createElement('tbody');

    rows.forEach((row) => {
        const line = document.createElement('tr');
        line.className = 'odd:bg-white even:bg-slate-50/60';

        row.forEach((value) => {
            const cell = document.createElement('td');
            cell.className = 'border-b border-slate-100 px-3 py-1.5 text-slate-600';
            cell.textContent = value;
            line.append(cell);
        });

        tbody.append(line);
    });

    table.append(tbody);
    container.append(table);
}

function relativeText(date) {
    const diff = date.getTime() - Date.now();
    const minutes = Math.round(diff / 60000);

    if (minutes < 60) {
        return `${minutes} 分钟后`;
    }

    if (minutes < 60 * 24) {
        return `${Math.round(minutes / 60)} 小时后`;
    }

    return `${Math.round(minutes / 1440)} 天后`;
}

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();
    initTabs();

    const find = (id) => root.querySelector(`#${id}`);

    /* -------------------------------- Cron -------------------------------- */
    const runCron = () => {
        try {
            const result = parseCron(find('cron-input').value);

            find('cron-summary').replaceChildren(
                ...[
                    ['执行规则', result.description],
                    ['标准化', result.normalized],
                    ['宏定义', result.macro ? `${result.macro} → ${result.normalized}` : '未使用宏'],
                ].map(([label, value]) => statCard(label, value)),
            );

            renderTable(
                find('cron-fields'),
                ['字段', '原始写法', '解析结果'],
                [
                    ['分钟 minute', result.segments.minute, `${result.fields.minute.size} 个取值`],
                    ['小时 hour', result.segments.hour, `${result.fields.hour.size} 个取值`],
                    ['日 day', result.segments.dom, `${result.fields.dom.size} 个取值`],
                    ['月 month', result.segments.month, `${result.fields.month.size} 个取值`],
                    ['周 weekday', result.segments.dow, `${result.fields.dow.size} 个取值`],
                ],
            );

            const list = find('cron-next');
            list.replaceChildren();

            result.next.forEach((date, index) => {
                const row = document.createElement('div');
                row.className = 'flex flex-wrap items-center gap-2 rounded-xl bg-slate-50 px-3 py-2';

                const order = document.createElement('span');
                order.className = 'text-[11px] text-slate-400';
                order.textContent = String(index + 1).padStart(2, '0');

                const time = document.createElement('span');
                time.className = 'font-mono text-sm text-slate-700';
                time.textContent = formatDateTime(date);

                const relative = document.createElement('span');
                relative.className = 'text-xs text-slate-400';
                relative.textContent = relativeText(date);

                row.append(order, time, relative);
                list.append(row);
            });

            find('cron-output').textContent = result.next.map((date) => formatDateTime(date)).join('\n');
            showFeedback(find('cron-status'), `解析成功：${result.description}`, 'ok');
        } catch (error) {
            find('cron-summary').replaceChildren();
            find('cron-fields').replaceChildren();
            find('cron-next').replaceChildren();
            find('cron-output').textContent = '';
            showFeedback(find('cron-status'), error.message);
        }
    };

    const presetBox = find('cron-presets');
    CRON_PRESETS.forEach(([expression, label]) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'tool-chip';
        button.textContent = `${label}（${expression}）`;
        button.addEventListener('click', () => {
            find('cron-input').value = expression;
            runCron();
        });
        presetBox.append(button);
    });

    find('cron-input').addEventListener('input', debounce(runCron, 300));

    /* ------------------------------ 世界时间 ------------------------------ */
    const fromSelect = find('zone-from');
    const toSelect = find('zone-to');

    WORLD_ZONES.forEach(([zone, city]) => {
        fromSelect.add(new Option(`${city}（${zone}）`, zone));
        toSelect.add(new Option(`${city}（${zone}）`, zone));
    });

    fromSelect.value = 'Asia/Shanghai';
    toSelect.value = 'America/New_York';

    const pad = (value) => String(value).padStart(2, '0');

    const tickClock = () => {
        const now = new Date();
        const rows = worldClock(now).map((item) => [
            `${item.isDay ? '☀' : '☾'} ${item.city}`,
            item.zone,
            item.time,
            item.offsetText,
            item.diffHours === 0 ? '与本地相同' : `${item.diffHours > 0 ? '快' : '慢'} ${Math.abs(item.diffHours)} 小时`,
        ]);

        renderTable(find('zone-table'), ['城市', '时区', '当地时间', 'UTC 偏移', '与本地时差'], rows);
        find('zone-local').textContent = `本地时间 ${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())} · 本机时区 ${Intl.DateTimeFormat().resolvedOptions().timeZone}`;
    };

    const runZoneConvert = () => {
        const value = find('zone-time').value;

        if (! value) {
            find('zone-result').replaceChildren();

            return;
        }

        try {
            const date = new Date(value);

            if (Number.isNaN(date.getTime())) {
                throw new Error('时间格式不正确');
            }

            const result = convertZone(date, fromSelect.value, toSelect.value);

            find('zone-result').replaceChildren(
                statCard('源时间', result.from),
                statCard('换算结果', result.to),
                statCard('时间差', result.diff),
                statCard('目标时区偏移', result.toOffset),
            );
        } catch (error) {
            find('zone-result').replaceChildren();
            showFeedback(find('zone-status'), error.message);
        }
    };

    ['zone-from', 'zone-to', 'zone-time'].forEach((id) => find(id).addEventListener('change', runZoneConvert));

    /* -------------------------------- 秒表 -------------------------------- */
    const display = find('sw-display');
    const lapsBox = find('sw-laps');
    const toggle = find('sw-toggle');

    let startedAt = 0;
    let elapsed = 0;
    let running = false;
    let timer = null;
    const laps = [];

    const formatElapsed = (milliseconds) => {
        const total = Math.max(0, milliseconds);
        const minutes = Math.floor(total / 60000);
        const seconds = Math.floor((total % 60000) / 1000);
        const hundredths = Math.floor((total % 1000) / 10);

        return `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}.${String(hundredths).padStart(2, '0')}`;
    };

    const current = () => elapsed + (running ? Date.now() - startedAt : 0);

    const paint = () => {
        display.textContent = formatElapsed(current());
    };

    const stopTimer = () => {
        if (timer) {
            clearInterval(timer);
            timer = null;
        }
    };

    toggle.addEventListener('click', () => {
        if (running) {
            elapsed = current();
            running = false;
            stopTimer();
            toggle.textContent = '继续';
            find('sw-hint').textContent = `已暂停于 ${formatElapsed(elapsed)}`;
        } else {
            startedAt = Date.now();
            running = true;
            timer = setInterval(paint, 30);
            toggle.textContent = '暂停';
            find('sw-hint').textContent = '计时中…按空格键也可以暂停';
        }

        paint();
    });

    find('sw-lap').addEventListener('click', () => {
        if (! running && elapsed === 0) {
            toast('请先开始计时', 'error');

            return;
        }

        const value = current();
        const previous = laps.length ? laps[laps.length - 1].value : 0;
        laps.push({ value, split: value - previous });

        const row = document.createElement('div');
        row.className = 'flex flex-wrap items-center gap-3 rounded-xl bg-slate-50 px-3 py-2';

        const index = document.createElement('span');
        index.className = 'text-[11px] text-slate-400';
        index.textContent = `第 ${laps.length} 次`;

        const total = document.createElement('span');
        total.className = 'font-mono text-sm text-slate-700';
        total.textContent = formatElapsed(value);

        const split = document.createElement('span');
        split.className = 'text-xs text-slate-400';
        split.textContent = `本次 +${formatElapsed(value - previous)}`;

        row.append(index, total, split);
        lapsBox.prepend(row);

        find('sw-output').textContent = laps
            .map((lap, position) => `第 ${position + 1} 次\t${formatElapsed(lap.value)}\t+${formatElapsed(lap.split)}`)
            .join('\n');
    });

    find('sw-reset').addEventListener('click', () => {
        running = false;
        elapsed = 0;
        laps.length = 0;
        stopTimer();
        toggle.textContent = '开始';
        lapsBox.replaceChildren();
        find('sw-output').textContent = '';
        find('sw-hint').textContent = '按空格键也可以开始 / 暂停';
        paint();
    });

    const stopwatchPanel = root.querySelector('[data-panel="stopwatch"]');

    document.addEventListener('keydown', (event) => {
        const active = stopwatchPanel && ! stopwatchPanel.classList.contains('hidden');

        if (event.code === 'Space' && active && ['BODY', 'BUTTON'].includes(event.target.tagName)) {
            event.preventDefault();
            toggle.click();
        }
    });

    paint();

    /* ---------------------------- 闰年与闰月 ---------------------------- */
    const runLeap = () => {
        try {
            const info = leapYearInfo(find('leap-year').value);

            find('leap-result').replaceChildren(
                statCard('是否闰年', info.isLeap ? '是（闰年）' : '否（平年）'),
                statCard('全年天数', `${info.days} 天`),
                statCard('二月天数', `${info.februaryDays} 天`),
                statCard('判定条件', info.rule),
                statCard('上一个闰年', String(info.previous)),
                statCard('下一个闰年', String(info.next)),
            );

            find('leap-status').classList.add('hidden');
        } catch (error) {
            find('leap-result').replaceChildren();
            showFeedback(find('leap-status'), error.message);
        }
    };

    const runLunar = () => {
        try {
            const info = lunarLeapInfo(find('lunar-year').value, find('lunar-span').value);

            const rows = info.months.map((item) => [
                `${item.year} 年`,
                item.label,
                item.days ? `${item.days} 天` : '—',
                item.month ? `农历第 ${item.month} 个月之后的闰月` : '—',
            ]);

            renderTable(
                find('lunar-result'),
                ['年份', '闰月', '闰月天数', '说明'],
                rows.length ? rows : [['—', '该区间内没有闰月', '—', '—']],
            );

            showFeedback(
                find('lunar-status'),
                `${info.year} 年：${info.label}；向后 ${find('lunar-span').value} 年内共 ${info.months.length} 个闰月。`,
                'ok',
            );
        } catch (error) {
            find('lunar-result').replaceChildren();
            showFeedback(find('lunar-status'), error.message);
        }
    };

    find('leap-run').addEventListener('click', runLeap);
    find('lunar-run').addEventListener('click', runLunar);
    ['leap-year'].forEach((id) => find(id).addEventListener('input', debounce(runLeap, 300)));
    ['lunar-year', 'lunar-span'].forEach((id) => find(id).addEventListener('input', debounce(runLunar, 400)));

    /* -------------------------------- 初始化 -------------------------------- */
    const now = new Date();

    find('zone-time').value = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}T${pad(now.getHours())}:${pad(now.getMinutes())}`;
    find('leap-year').value = String(now.getFullYear());
    find('lunar-year').value = String(now.getFullYear());

    runCron();
    tickClock();
    setInterval(tickClock, 1000);
    runZoneConvert();
    runLeap();
    runLunar();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
