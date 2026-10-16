import { debounce, initSamples, initToolkit, postJson, showFeedback, toast } from './shared.js';

const RECORD_TOOL = 'weather';
const HISTORY_LIMIT = 6;

const samples = {
    beijing: '北京',
    shanghai: '上海',
    hangzhou: '杭州',
    shenzhen: '深圳',
    chengdu: '成都',
    harbin: '哈尔滨',
};

/** 和风天气图标编号 → emoji（编号见官方图标表；夜间只在晴/云量上换号）。 */
function weatherEmoji(code) {
    const value = Number(code);

    if (!value) {
        return '🌤️';
    }

    if (value === 100 || value === 150) {
        return '☀️';
    }

    if ([101, 102, 103, 151, 152, 153].includes(value)) {
        return '⛅';
    }

    if (value === 104) {
        return '☁️';
    }

    if ((value >= 300 && value <= 318) || value === 399) {
        return [302, 303, 304].includes(value) ? '⛈️' : '🌧️';
    }

    if ((value >= 400 && value <= 410) || value === 499) {
        return [404, 405, 406].includes(value) ? '🌨️' : '❄️';
    }

    if (value >= 500 && value <= 515) {
        return '🌫️';
    }

    if (value === 900) {
        return '🥵';
    }

    if (value === 901) {
        return '🥶';
    }

    return '🌤️';
}

/** '2026-10-16T08:00+08:00' → '08:00' */
const timeOf = (value) => (String(value ?? '').match(/T(\d{2}:\d{2})/) ?? [])[1] ?? '';

/** '2026-10-16' → '10-16' */
const monthDayOf = (value) => (String(value ?? '').match(/^\d{4}-(\d{2}-\d{2})$/) ?? [])[1] ?? String(value ?? '');

const text = (tag, className, content) => {
    const element = document.createElement(tag);
    element.className = className;

    if (content !== undefined && content !== null) {
        element.textContent = content;
    }

    return element;
};

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();
    initSamples(samples);

    const find = (id) => root.querySelector(`#${id}`);
    const input = find('weather-input');
    const status = find('weather-status');
    const result = find('weather-result');
    const skeleton = find('weather-skeleton');
    const overlay = find('weather-loading');
    const quotaElement = find('weather-quota');
    const runButton = find('weather-run');
    const runLabel = find('weather-run-label');
    const runSpinner = find('weather-run-spinner');
    const runText = runButton.dataset.label || '查询天气';
    const endpoint = root.dataset.endpoint;
    const recordsEndpoint = root.dataset.recordsEndpoint;
    // 后台配置的默认城市：首屏按 IP 定位的城市查不到时回落到它
    const fallbackLocation = (root.dataset.defaultLocation ?? '').trim();
    const configured = root.dataset.configured === '1';

    let busy = false;
    let cooling = false;
    // 被限流过（含「今日上限」这类要等很久的）：首屏定位失败时不要再白白补一次查询
    let limited = false;
    let cooldownTimer = null;
    let historyItems = [];

    /** 指标小格：浅色块里一行「名称 / 数值」，用于 hero 卡下方的数据带。 */
    const metricTile = (label, value) => {
        const tile = text('div', 'rounded-xl bg-white/10 px-3 py-2');

        tile.append(
            text('p', 'text-[11px] text-white/60', label),
            text('p', 'mt-0.5 text-sm font-medium', value ?? '—'),
        );

        return tile;
    };

    /** 结果块里的一行「名称 / 数值」，沿用其他工具页的浅灰行样式。 */
    const row = (label, value) => {
        const wrapper = text('div', 'flex items-baseline justify-between gap-4 rounded-lg bg-slate-50 px-3.5 py-2.5');

        wrapper.append(
            text('span', 'shrink-0 text-xs text-slate-400', label),
            text('span', 'break-all text-right text-sm text-slate-700', value ?? '—'),
        );

        return wrapper;
    };

    const renderHero = (data) => {
        const now = data.now ?? {};
        const location = data.location ?? {};

        find('weather-city').textContent = location.name || '未知城市';
        find('weather-city-sub').textContent = [location.label, location.tz].filter(Boolean).join(' · ');
        find('weather-temp').textContent = now.temp ?? '--';
        find('weather-text').textContent = `${weatherEmoji(now.icon)} ${now.text || '—'}`;
        find('weather-feels').textContent = now.feels_like === null || now.feels_like === undefined
            ? ''
            : `体感 ${now.feels_like}℃`;

        find('weather-updated').textContent = data.update_time
            ? `${timeOf(data.update_time)} 更新`
            : '';

        const air = data.air;
        find('weather-air-summary').textContent = air
            ? `空气 ${air.aqi} ${air.category}`
            : '';

        const warningBadge = find('weather-warning-badge');
        const warnings = Array.isArray(data.warnings) ? data.warnings : [];

        if (warnings.length > 0) {
            warningBadge.textContent = `${warnings.length} 条天气预警`;
            warningBadge.classList.remove('hidden');
        } else {
            warningBadge.classList.add('hidden');
        }

        const fxLink = find('weather-fx-link');

        if (data.fx_link) {
            fxLink.href = data.fx_link;
            fxLink.classList.remove('hidden');
        } else {
            fxLink.classList.add('hidden');
        }

        find('weather-metrics').replaceChildren(
            metricTile('体感温度', now.feels_like === null ? '—' : `${now.feels_like}℃`),
            metricTile('相对湿度', now.humidity === null ? '—' : `${now.humidity}%`),
            metricTile('风向', now.wind_dir),
            metricTile('风力', now.wind_scale === '' ? '—' : `${now.wind_scale} 级`),
            metricTile('气压', now.pressure === null ? '—' : `${now.pressure} hPa`),
            metricTile('能见度', now.vis === null ? '—' : `${now.vis} km`),
        );
    };

    const renderWarnings = (data) => {
        const card = find('weather-warning-card');
        const container = find('weather-warnings');
        const warnings = Array.isArray(data.warnings) ? data.warnings : [];

        if (warnings.length === 0) {
            card.classList.add('hidden');

            return;
        }

        container.replaceChildren(
            ...warnings.map((warning) => {
                const box = text('div', 'rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3');

                box.append(
                    text('p', 'text-sm font-semibold text-rose-700', warning.title || warning.type || '天气预警'),
                    text('p', 'mt-1 text-xs leading-relaxed text-rose-600', warning.text || ''),
                );

                return box;
            }),
        );

        card.classList.remove('hidden');
    };

    const renderDaily = (data) => {
        const container = find('weather-daily');
        const daily = Array.isArray(data.daily) ? data.daily : [];

        if (daily.length === 0) {
            container.replaceChildren(text('p', 'tool-hint', '没有取到逐天预报。'));

            return;
        }

        // 温度条按这几天的整体区间换算，方便一眼看出升降
        const lows = daily.map((day) => Number(day.temp_min)).filter(Number.isFinite);
        const highs = daily.map((day) => Number(day.temp_max)).filter(Number.isFinite);
        const floor = Math.min(...lows);
        const ceiling = Math.max(...highs);
        const span = Math.max(1, ceiling - floor);

        container.replaceChildren(
            ...daily.map((day) => {
                const line = text('div', 'flex flex-wrap items-center gap-3 rounded-xl bg-slate-50 px-3.5 py-3');

                const date = text('div', 'w-20 shrink-0');
                date.append(
                    text('p', 'text-sm font-medium text-slate-700', day.week || monthDayOf(day.date)),
                    text('p', 'text-xs text-slate-400', monthDayOf(day.date)),
                );

                const condition = text('div', 'w-40 shrink-0 text-sm');
                condition.append(
                    text('p', 'text-slate-700', `${weatherEmoji(day.icon_day)} ${day.text_day || '—'}`),
                    text('p', 'text-xs text-slate-400', `夜间 ${day.text_night || '—'}`),
                );

                const min = Number(day.temp_min);
                const max = Number(day.temp_max);
                const bar = text('div', 'min-w-[8rem] flex-1');

                if (Number.isFinite(min) && Number.isFinite(max)) {
                    const track = text('div', 'relative h-1.5 w-full rounded-full bg-slate-200');
                    const fill = text('div', 'absolute h-1.5 rounded-full bg-gradient-to-r from-sky-400 to-indigo-500');
                    fill.style.left = `${((min - floor) / span) * 100}%`;
                    fill.style.width = `${Math.max(6, ((max - min) / span) * 100)}%`;
                    track.append(fill);

                    const labels = text('div', 'mt-1.5 flex justify-between text-xs text-slate-500');
                    labels.append(
                        text('span', '', `${Math.round(min)}℃`),
                        text('span', '', `${Math.round(max)}℃`),
                    );

                    bar.append(track, labels);
                }

                const extra = text('div', 'w-32 shrink-0 text-right text-xs text-slate-400');
                extra.append(
                    text('p', '', day.wind_dir ? `${day.wind_dir} ${day.wind_scale} 级` : ''),
                    text('p', '', day.precip === null ? '' : `降水 ${day.precip} mm`),
                );

                line.append(date, condition, bar, extra);

                return line;
            }),
        );
    };

    const renderHourly = (data) => {
        const container = find('weather-hourly');
        const hourly = Array.isArray(data.hourly) ? data.hourly : [];

        if (hourly.length === 0) {
            container.replaceChildren(text('p', 'tool-hint', '没有取到逐小时预报。'));

            return;
        }

        container.replaceChildren(
            ...hourly.map((hour) => {
                const cell = text('div', 'w-20 shrink-0 rounded-xl border border-slate-100 bg-slate-50 px-2 py-3 text-center');

                cell.append(
                    text('p', 'text-xs text-slate-400', timeOf(hour.time)),
                    text('p', 'mt-1.5 text-xl', weatherEmoji(hour.icon)),
                    text('p', 'mt-1 text-sm font-medium text-slate-700', hour.temp === null ? '—' : `${hour.temp}℃`),
                    text('p', 'mt-1 text-[11px] text-slate-400', hour.text || ''),
                    text('p', 'mt-1 text-[11px] text-sky-500', hour.pop === null ? '' : `降水 ${hour.pop}%`),
                );

                return cell;
            }),
        );
    };

    const renderAir = (data) => {
        const card = find('weather-air-card');
        const air = data.air;

        if (!air) {
            card.classList.add('hidden');

            return;
        }

        find('weather-air').replaceChildren(
            row('AQI', air.aqi === null ? '—' : String(air.aqi)),
            row('等级', [air.level, air.category].filter(Boolean).join(' ')),
            row('首要污染物', air.primary || '无'),
            row('发布时间', air.pub_time ? `${air.pub_time.slice(0, 10)} ${timeOf(air.pub_time)}` : null),
        );

        const pollutants = [
            ['PM2.5', air.pm2p5],
            ['PM10', air.pm10],
            ['NO₂', air.no2],
            ['SO₂', air.so2],
            ['CO', air.co],
            ['O₃', air.o3],
        ];

        find('weather-air-extra').replaceChildren(
            ...pollutants.map(([label, value]) => {
                const tile = text('div', 'rounded-lg bg-slate-50 px-3 py-2 text-center');
                tile.append(
                    text('p', 'text-[11px] text-slate-400', label),
                    text('p', 'mt-0.5 text-sm font-medium text-slate-700', value === null ? '—' : String(value)),
                );

                return tile;
            }),
        );

        card.classList.remove('hidden');
    };

    const renderCandidates = (data) => {
        const card = find('weather-candidates-card');
        const container = find('weather-candidates');
        const candidates = Array.isArray(data.candidates) ? data.candidates : [];

        if (candidates.length === 0) {
            card.classList.add('hidden');

            return;
        }

        container.replaceChildren(
            ...candidates.map((candidate) => {
                const chip = text('button', 'tool-chip', candidate.label);
                chip.type = 'button';
                chip.addEventListener('click', () => {
                    input.value = candidate.id;
                    run();
                });

                return chip;
            }),
        );

        card.classList.remove('hidden');
    };

    const renderIndices = (data) => {
        const card = find('weather-indices-card');
        const container = find('weather-indices');
        const indices = Array.isArray(data.indices) ? data.indices : [];

        if (indices.length === 0) {
            card.classList.add('hidden');

            return;
        }

        container.replaceChildren(
            ...indices.map((index) => {
                const tile = text('div', 'rounded-xl bg-slate-50 px-3.5 py-3');

                const head = text('div', 'flex items-baseline justify-between gap-2');
                head.append(
                    text('span', 'text-sm font-medium text-slate-700', index.name || '指数'),
                    text('span', 'text-xs text-sky-600', index.category || ''),
                );

                tile.append(head, text('p', 'mt-1.5 text-xs leading-relaxed text-slate-500', index.text || ''));

                return tile;
            }),
        );

        card.classList.remove('hidden');
    };

    const renderNotes = (data) => {
        const card = find('weather-notes-card');
        const notes = Array.isArray(data.notes) ? data.notes : [];

        if (notes.length === 0) {
            card.classList.add('hidden');

            return;
        }

        find('weather-notes').replaceChildren(
            ...notes.map((note) => text('li', '', `· ${note}`)),
        );

        card.classList.remove('hidden');
    };

    const renderLicense = (data) => {
        const holder = find('weather-license-info');
        const license = Array.isArray(data.license) ? data.license.join('、') : '';

        if (!license) {
            holder.classList.add('hidden');

            return;
        }

        find('weather-license').textContent = license;
        holder.classList.remove('hidden');
    };

    const render = (data) => {
        result.classList.remove('hidden');
        renderHero(data);
        renderWarnings(data);
        renderDaily(data);
        renderHourly(data);
        renderAir(data);
        renderCandidates(data);
        renderIndices(data);
        renderNotes(data);
        renderLicense(data);
    };

    const renderHistory = () => {
        const card = find('weather-history-card');
        const container = find('weather-history');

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
            chip.textContent = item.title || item.input;
            chip.title = [item.summary, item.created_at_text].filter(Boolean).join('\n');
            chip.addEventListener('click', () => {
                // 记录里存了完整返回结果，直接回放，不必再查一次上游
                if (item.result) {
                    render(item.result);
                    showFeedback(status, `已载入 ${item.created_at_text ?? ''} 的查询结果 · ${item.title || item.input}`, 'ok');

                    return;
                }

                input.value = item.input ?? '';
                run(true);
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

    /** 剩余次数文案：首屏由服务端渲染，之后用接口返回的最新配额覆盖。 */
    const renderQuota = (quota) => {
        if (!quota) {
            return;
        }

        quotaElement.textContent = `今日剩余 ${quota.day_left} / ${quota.day_limit} 次 · 每分钟上限 ${quota.minute_limit} 次`;
    };

    /** 进入查询中：首次查询铺骨架屏，已有结果时叠半透明遮罩，内容不跳变。 */
    const enterLoading = () => {
        runButton.disabled = true;
        runLabel.textContent = '查询中…';
        runSpinner.classList.remove('hidden');

        if (result.classList.contains('hidden')) {
            skeleton.classList.remove('hidden');
        } else {
            overlay.classList.remove('opacity-0');
            overlay.classList.add('opacity-100');
        }
    };

    /** 退出查询中：收掉骨架屏与遮罩，按钮恢复原样（倒计时中除外）。 */
    const exitLoading = () => {
        skeleton.classList.add('hidden');
        overlay.classList.add('opacity-0');
        overlay.classList.remove('opacity-100');

        if (cooling) {
            return;
        }

        runButton.disabled = false;
        runLabel.textContent = runText;
        runSpinner.classList.add('hidden');
    };

    /**
     * 被限流时按钮切倒计时，倒计时结束前不再发起请求。
     * 只对短等待（冷却间隔、每分钟上限）倒计时；每日上限要等几小时到一天，
     * 按钮锁那么久没有意义，只保留上面的提示文案。
     */
    const startCooldown = (seconds) => {
        const wait = Math.floor(Number(seconds) || 0);

        if (wait === 0 || wait > 180) {
            return;
        }

        let left = wait;

        clearInterval(cooldownTimer);
        cooling = true;
        runButton.disabled = true;
        runSpinner.classList.add('hidden');
        runLabel.textContent = `请等待 ${left}s`;

        cooldownTimer = setInterval(() => {
            left -= 1;

            if (left <= 0) {
                clearInterval(cooldownTimer);
                cooldownTimer = null;
                cooling = false;
                runButton.disabled = false;
                runLabel.textContent = runText;

                return;
            }

            runLabel.textContent = `请等待 ${left}s`;
        }, 1000);
    };

    /** 查询一个城市；返回是否成功，供首屏定位失败时的回落判断使用。 */
    const run = async (silent = false) => {
        if (busy || cooling) {
            return false;
        }

        const value = input.value.trim();

        if (value === '') {
            result.classList.add('hidden');
            status.classList.add('hidden');
            skeleton.classList.add('hidden');

            return false;
        }

        if (!configured) {
            showFeedback(status, '天气服务还没有配置完成（需要和风天气的 API Key 与专属 API Host），请联系站长。');

            return false;
        }

        busy = true;
        enterLoading();

        if (!silent) {
            showFeedback(status, '正在查询天气…', 'ok');
        }

        try {
            const data = await postJson(endpoint, { location: value });
            renderQuota(data.quota);
            render(data);
            await loadHistory();

            showFeedback(
                status,
                `查询完成 · ${data.location.name} ${data.now.text || ''} ${data.now.temp ?? '--'}℃ · ${timeOf(data.update_time)} 更新`,
                'ok',
            );

            return true;
        } catch (error) {
            // 限流（429）会带上下一次可查询的秒数与最新配额，按钮据此走倒计时
            if (error.status === 429) {
                limited = true;
                renderQuota(error.payload?.quota);
                startCooldown(error.payload?.retry_after);
            }

            result.classList.add('hidden');
            showFeedback(status, error.message);

            return false;
        } finally {
            busy = false;
            exitLoading();
        }
    };

    // 城市名可能有多个字，用防抖避免每敲一个字就查一次；两个字以上才自动查
    const schedule = debounce(() => {
        if (input.value.trim().length >= 2) {
            run(true);
        }
    }, 700);

    input.addEventListener('input', schedule);

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            run();
        }
    });

    find('weather-run').addEventListener('click', () => run());
    find('weather-history-clear')?.addEventListener('click', clearHistory);

    loadHistory();

    // 首屏自动查询：服务端已按访客 IP 归属地把城市填进输入框。
    // 离线库偶尔会给出和风不认识的名称，这种情况下回落到后台默认城市再查一次
    const autoRun = async () => {
        const located = input.value.trim();

        if (!configured || located === '') {
            return;
        }

        if (await run(true)) {
            return;
        }

        // 被限流、期间用户改了输入框，或者定位到的就是默认城市，就不再插手
        if (limited || fallbackLocation === '' || fallbackLocation === located || input.value.trim() !== located) {
            return;
        }

        input.value = fallbackLocation;
        find('weather-located-hint')?.classList.add('hidden');
        await run(true);
    };

    autoRun();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
