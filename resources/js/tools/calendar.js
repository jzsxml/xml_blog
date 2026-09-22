import { initTabs, initToolkit, toast } from './shared.js';
import {
    LUNAR_MONTHS,
    addUnit,
    dayInfo,
    diffDays,
    format,
    jieQiOfYear,
    leapMonthOf,
    lunarToSolar,
    monthCells,
    nextWorkday,
    parse,
    solarToLunar,
    today,
    weekOfYear,
    workdaysBetween,
    yearsBetween,
    zodiacRange,
} from './lib/calendar-utils.js';

/**
 * 万年历：公历农历对照日历 + 日期查询 + 日期计算。
 *
 * 所有计算都在浏览器本地完成（lunar-javascript），不请求后端。
 */

const esc = (value) => String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;');

const WEEK_CLASSES = ['text-rose-500', 'text-slate-700', 'text-slate-700', 'text-slate-700', 'text-slate-700', 'text-slate-700', 'text-indigo-500'];

const rows = (items) => (items ?? []).map(([label, value]) => `
    <div class="flex gap-2">
        <span class="shrink-0 text-slate-400">${esc(label)}</span>
        <span class="min-w-0 flex-1 text-right text-slate-700">${esc(value || '—')}</span>
    </div>
`).join('');

const chips = (items, tone) => {
    const list = items ?? [];

    if (list.length === 0) {
        return '<span class="text-xs text-slate-400">无</span>';
    }

    const color = tone === 'good'
        ? 'bg-emerald-50 text-emerald-700'
        : 'bg-rose-50 text-rose-600';

    return list.map((item) => `<span class="rounded-lg ${color} px-2 py-0.5 text-[11px]">${esc(item)}</span>`).join(' ');
};

/**
 * 渲染单日详情。
 */
function detailHtml(info) {
    const lunar = info.lunar;
    const badges = [];

    if (info.holiday) {
        badges.push(`<span class="rounded-lg bg-rose-50 px-2 py-0.5 text-[11px] text-rose-600">${esc(info.holiday.name)}${info.holiday.work ? '（调休上班）' : '（休）'}</span>`);
    }

    if (lunar.jieQi) {
        badges.push(`<span class="rounded-lg bg-emerald-50 px-2 py-0.5 text-[11px] text-emerald-700">${esc(lunar.jieQi)}</span>`);
    }

    [...lunar.festivals, ...lunar.otherFestivals].forEach((festival) => {
        badges.push(`<span class="rounded-lg bg-indigo-50 px-2 py-0.5 text-[11px] text-indigo-600">${esc(festival)}</span>`);
    });

    return `
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="text-lg font-semibold text-slate-900">${esc(info.month)} 月 ${esc(info.day)} 日</span>
            <span class="text-xs text-slate-500">星期${esc(info.weekLabel)}</span>
            ${info.isToday ? '<span class="rounded-lg bg-indigo-600 px-2 py-0.5 text-[11px] text-white">今天</span>' : ''}
        </div>

        ${badges.length > 0 ? `<div class="mt-2 flex flex-wrap gap-1.5">${badges.join('')}</div>` : ''}

        <p class="mt-2 text-sm text-slate-700">
            ${esc(lunar.yearInGanZhi)}年 ${esc(lunar.monthInChinese)}月${esc(lunar.dayInChinese)} · 属${esc(lunar.shengXiao)}
        </p>

        <div class="mt-3 space-y-1.5 text-xs">
            ${rows([
                ['公历', `${info.ymd}（第 ${info.weekOfYear} 周 · 第 ${info.dayOfYear} 天）`],
                ['干支', `${lunar.yearInGanZhi}年 ${lunar.monthInGanZhi}月 ${lunar.dayInGanZhi}日`],
                ['时辰', `${lunar.timeZhi}时 ${lunar.timeInGanZhi}（${info.hour}:00 前后）`],
                ['星座', `${info.xingZuo}座（${zodiacRange(info.xingZuo)}）`],
                ['节气', lunar.jieQi || '无'],
                ['纳音 / 值星', `${lunar.naYin} · ${lunar.zhiXing}日`],
                ['星宿', `${lunar.xiu}（${lunar.xiuLuck}）`],
                ['冲煞', `${lunar.chongDesc} · 煞${lunar.sha}方`],
                ['胎神', lunar.taiShen],
                ['儒略日', String(info.julianDay)],
            ])}
        </div>

        <div class="mt-4 space-y-2">
            <div>
                <p class="tool-label mb-1">宜</p>
                <div class="flex flex-wrap gap-1">${chips(lunar.yi, 'good')}</div>
            </div>
            <div>
                <p class="tool-label mb-1">忌</p>
                <div class="flex flex-wrap gap-1">${chips(lunar.ji, 'bad')}</div>
            </div>
        </div>

        <div class="mt-4 space-y-1.5 text-xs">
            ${rows([
                ['吉神宜趋', lunar.jiShen.slice(0, 10).join('、')],
                ['凶煞宜忌', lunar.xiongSha.slice(0, 10).join('、')],
            ])}
        </div>

        <div class="mt-3 flex flex-wrap gap-1.5">
            ${lunar.positions.map(([label, value]) => `<span class="rounded-lg bg-slate-100 px-2 py-0.5 text-[11px] text-slate-600">${esc(label)} ${esc(value)}</span>`).join('')}
        </div>

        <p class="mt-3 text-[11px] leading-relaxed text-slate-400">
            彭祖百忌：${esc(lunar.pengZu[0])}；${esc(lunar.pengZu[1])}
        </p>

        ${lunar.timeYi.length > 0 ? `
            <div class="mt-3 border-t border-slate-100 pt-3">
                <p class="tool-label mb-1">${esc(lunar.timeZhi)}时 宜 / 忌</p>
                <div class="flex flex-wrap gap-1">${chips(lunar.timeYi.slice(0, 8), 'good')}</div>
                <div class="mt-1 flex flex-wrap gap-1">${chips((lunar.timeJi ?? []).slice(0, 8), 'bad')}</div>
            </div>
        ` : ''}
    `;
}

function init() {
    const root = document.querySelector('[data-tool]');

    if (! root) {
        return;
    }

    initToolkit();
    initTabs();

    const el = (selector) => root.querySelector(selector);

    /* ------------------------------- 日历 ------------------------------- */

    const grid = el('[data-cal-grid]');
    const yearSelect = el('[data-cal-year]');
    const monthSelect = el('[data-cal-month]');
    const summary = el('[data-cal-summary]');
    const detail = el('[data-day-detail]');
    const detailBadge = el('[data-cal-badge]');
    const jieQiList = el('[data-jieqi-list]');
    const jieQiYear = el('[data-jieqi-year]');

    const current = today();
    let viewYear = current.getYear();
    let viewMonth = current.getMonth();
    let selected = format(current);

    for (let year = 1901; year <= 2099; year += 1) {
        yearSelect.insertAdjacentHTML('beforeend', `<option value="${year}">${year} 年</option>`);
    }

    for (let month = 1; month <= 12; month += 1) {
        monthSelect.insertAdjacentHTML('beforeend', `<option value="${month}">${month} 月</option>`);
    }

    const showDetail = (target, info, badge) => {
        target.innerHTML = detailHtml(info);

        if (badge) {
            badge.textContent = info.holiday ? info.holiday.name : (info.lunar.jieQi || '');
        }
    };

    const selectDate = (year, month, day) => {
        selected = `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;

        const hour = selected === format(current) ? new Date().getHours() : 12;

        showDetail(detail, dayInfo(year, month, day, hour), detailBadge);
        renderGrid();
    };

    const renderGrid = () => {
        const cells = monthCells(viewYear, viewMonth);

        grid.innerHTML = cells.map((cell) => {
            const isSelected = cell.solarText === selected;
            const outside = ! cell.current;
            const tone = outside ? 'text-slate-300' : WEEK_CLASSES[cell.week];
            const holidayMark = cell.holiday
                ? (cell.holiday.work
                    ? '<span class="rounded bg-slate-100 px-1 text-[10px] text-slate-500">班</span>'
                    : '<span class="rounded bg-rose-50 px-1 text-[10px] text-rose-500">休</span>')
                : '';

            const badgeTone = cell.jieQi ? 'text-emerald-600' : 'text-indigo-500';
            const numberTone = outside
                ? 'text-slate-300'
                : (cell.week === 0 ? 'text-rose-500' : (cell.week === 6 ? 'text-indigo-500' : 'text-slate-700'));

            return `
                <button type="button"
                        data-cal-day="${cell.year}-${cell.month}-${cell.day}"
                        class="flex h-[4.6rem] flex-col items-center justify-start rounded-xl border px-1 py-1.5 transition
                            ${isSelected ? 'border-indigo-500 bg-indigo-50' : 'border-transparent hover:border-indigo-200 hover:bg-slate-50'}">
                    <span class="flex items-center gap-1 text-sm font-semibold ${numberTone}">
                        ${cell.day}
                        ${cell.isToday ? '<span class="inline-block h-1.5 w-1.5 rounded-full bg-indigo-500"></span>' : ''}
                        ${holidayMark}
                    </span>
                    <span class="mt-0.5 text-[10px] leading-tight ${tone}">${esc(cell.lunarDay)}</span>
                    ${cell.badge ? `<span class="mt-0.5 text-[10px] leading-tight ${badgeTone}">${esc(cell.badge)}</span>` : ''}
                </button>
            `;
        }).join('');

        const monthInfo = dayInfo(viewYear, viewMonth, 1, 12);

        summary.textContent = `${monthInfo.lunar.yearInGanZhi}年 · 属${monthInfo.lunar.shengXiao} · 本月 ${monthInfo.daysOfMonth} 天`
            + ` · ${viewYear} 年${monthInfo.isLeapYear ? '闰' : '平'}年 · 第 ${weekOfYear(viewYear, viewMonth, 1)} 周起`;
    };

    // 节气按年缓存，避免每次点击日期都重算 365 天
    const jieQiCache = new Map();

    const renderJieQi = () => {
        if (! jieQiCache.has(viewYear)) {
            jieQiCache.set(viewYear, jieQiOfYear(viewYear));
        }

        const list = jieQiCache.get(viewYear);

        jieQiYear.textContent = `${viewYear} 年 · ${list.length} 个`;
        jieQiList.innerHTML = list.map((item) => `
            <button type="button" data-cal-day="${viewYear}-${item.month}-${item.day}"
                    class="flex items-center justify-between rounded-lg bg-slate-50 px-2 py-1 text-slate-600 transition hover:bg-indigo-50">
                <span class="text-emerald-600">${esc(item.name)}</span>
                <span class="text-slate-400">${esc(item.text)}</span>
            </button>
        `).join('');
    };

    const render = () => {
        yearSelect.value = String(viewYear);
        monthSelect.value = String(viewMonth);
        renderGrid();
        renderJieQi();

        const [year, month, day] = selected.split('-').map(Number);

        showDetail(detail, dayInfo(year, month, day, selected === format(current) ? new Date().getHours() : 12), detailBadge);
    };

    const shiftMonth = (delta) => {
        let month = viewMonth + delta;
        let year = viewYear;

        if (month < 1) {
            month = 12;
            year -= 1;
        } else if (month > 12) {
            month = 1;
            year += 1;
        }

        if (year < 1901 || year > 2099) {
            toast('超出支持范围（1901—2099 年）', 'error');

            return;
        }

        viewYear = year;
        viewMonth = month;
        render();
    };

    grid.addEventListener('click', (event) => {
        const button = event.target.closest('[data-cal-day]');

        if (! button) {
            return;
        }

        const [year, month, day] = button.dataset.calDay.split('-').map(Number);

        if (year !== viewYear || month !== viewMonth) {
            viewYear = year;
            viewMonth = month;
        }

        selectDate(year, month, day);
        render();
    });

    jieQiList.addEventListener('click', (event) => {
        const button = event.target.closest('[data-cal-day]');

        if (! button) {
            return;
        }

        const [year, month, day] = button.dataset.calDay.split('-').map(Number);
        viewYear = year;
        viewMonth = month;
        selectDate(year, month, day);
        render();
    });

    el('[data-cal-prev]').addEventListener('click', () => shiftMonth(-1));
    el('[data-cal-next]').addEventListener('click', () => shiftMonth(1));

    el('[data-cal-today]').addEventListener('click', () => {
        viewYear = current.getYear();
        viewMonth = current.getMonth();
        selectDate(viewYear, viewMonth, current.getDay());
        render();
    });

    yearSelect.addEventListener('change', () => {
        viewYear = Number(yearSelect.value);
        render();
    });

    monthSelect.addEventListener('change', () => {
        viewMonth = Number(monthSelect.value);
        render();
    });

    /* ----------------------------- 日期查询 ----------------------------- */

    const queryDate = el('#cq-date');
    const queryTime = el('#cq-time');
    const queryDetail = el('[data-query-detail]');
    const queryBadge = el('[data-query-badge]');

    const runQuery = () => {
        const solar = parse(queryDate.value);

        if (! solar) {
            toast('请选择有效的日期', 'error');

            return;
        }

        const hour = Number((queryTime.value || '12:00').split(':')[0]);
        const info = dayInfo(solar.getYear(), solar.getMonth(), solar.getDay(), hour);

        showDetail(queryDetail, info, queryBadge);
    };

    el('[data-query-run]').addEventListener('click', runQuery);

    el('[data-query-today]').addEventListener('click', () => {
        const solar = today();

        queryDate.value = format(solar);
        queryTime.value = `${String(new Date().getHours()).padStart(2, '0')}:00`;
        runQuery();
    });

    root.querySelectorAll('[data-query-shift]').forEach((button) => {
        button.addEventListener('click', () => {
            const solar = parse(queryDate.value) ?? today();
            const shifted = solar.next(Number(button.dataset.queryShift));

            queryDate.value = format(shifted);
            runQuery();
        });
    });

    queryDate.addEventListener('change', runQuery);
    queryTime.addEventListener('change', runQuery);

    /* ----------------------------- 日期计算 ----------------------------- */

    const fromInput = el('#cc-from');
    const toInput = el('#cc-to');
    const diffResult = el('[data-calc-diff-result]');

    el('[data-calc-diff]').addEventListener('click', () => {
        const from = parse(fromInput.value);
        const to = parse(toInput.value);

        if (! from || ! to) {
            toast('请选择两个有效日期', 'error');

            return;
        }

        const days = diffDays(from, to);
        const weeks = (days / 7).toFixed(2);
        const workdays = workdaysBetween(from, to);
        const years = yearsBetween(from, to);
        const nextWork = nextWorkday(from, 1);

        diffResult.classList.remove('hidden');
        diffResult.innerHTML = `
            <p class="text-sm font-medium text-slate-700">${esc(format(from))} → ${esc(format(to))}（${days >= 0 ? '向后' : '向前'} ${Math.abs(days)} 天）</p>
            <div class="mt-2 space-y-1">
                ${rows([
                    ['相差天数', `${Math.abs(days)} 天`],
                    ['相差周数', `${Math.abs(weeks)} 周`],
                    ['相差整年', `${Math.abs(years)} 年`],
                    ['其中工作日', `${workdays} 天`],
                    ['起始日之后首个工作日', format(nextWork)],
                ])}
            </div>
        `;
    });

    const addBase = el('#ca-base');
    const addAmount = el('#ca-amount');
    const addUnitSelect = el('#ca-unit');
    const addResult = el('[data-calc-add-result]');

    el('[data-calc-add]').addEventListener('click', () => {
        const base = parse(addBase.value);

        if (! base) {
            toast('请选择起始日期', 'error');

            return;
        }

        const unit = addUnitSelect.value;
        const amount = Number(addAmount.value) || 0;
        const target = addUnit(base, unit, amount);
        const unitLabel = { day: '天', week: '周', month: '月', year: '年' }[unit];
        const lunar = solarToLunar(target);

        addResult.classList.remove('hidden');
        addResult.innerHTML = `
            <p class="text-sm font-medium text-slate-700">${esc(format(base))} ${amount >= 0 ? '+' : '-'} ${Math.abs(amount)} ${unitLabel} = ${esc(format(target))}</p>
            <div class="mt-2 space-y-1">
                ${rows([
                    ['星期', `星期${['日', '一', '二', '三', '四', '五', '六'][target.getWeek()]}`],
                    ['农历', lunar.text],
                    ['是否周末', target.getWeek() === 0 || target.getWeek() === 6 ? '是' : '否'],
                    ['之后首个工作日', format(nextWorkday(target, 1))],
                ])}
            </div>
        `;
    });

    const lunarYearInput = el('#cl-year');
    const lunarMonthSelect = el('#cl-month');
    const lunarDayInput = el('#cl-day');
    const leapCheckbox = el('#cl-leap');
    const leapHint = el('[data-leap-hint]');
    const lunarResult = el('[data-cal-lunar-result]');

    const renderLunarMonths = () => {
        lunarMonthSelect.innerHTML = LUNAR_MONTHS
            .map((label, index) => `<option value="${index + 1}">${label}</option>`)
            .join('');

        const leap = leapMonthOf(Number(lunarYearInput.value));

        if (leap > 0) {
            leapCheckbox.disabled = false;
            leapHint.textContent = `该年闰${LUNAR_MONTHS[leap - 1]}`;
            leapHint.className = 'text-indigo-600';
        } else {
            leapCheckbox.disabled = true;
            leapCheckbox.checked = false;
            leapHint.textContent = '该年无闰月';
            leapHint.className = 'text-slate-400';
        }
    };

    lunarYearInput.addEventListener('change', renderLunarMonths);

    el('[data-calc-lunar]').addEventListener('click', () => {
        const year = Number(lunarYearInput.value);
        const month = Number(lunarMonthSelect.value);
        const day = Number(lunarDayInput.value);

        if (year < 1901 || year > 2099 || day < 1 || day > 30) {
            toast('请填写有效日期（1901—2099 年）', 'error');

            return;
        }

        try {
            const solar = lunarToSolar(year, month, day, leapCheckbox.checked);
            const info = dayInfo(solar.getYear(), solar.getMonth(), solar.getDay(), 12);

            lunarResult.classList.remove('hidden');
            lunarResult.innerHTML = `
                <p class="text-sm font-medium text-slate-700">农历 ${esc(LUNAR_MONTHS[month - 1])}${leapCheckbox.checked ? '（闰）' : ''}${day} 日 → 公历 ${esc(format(solar))}</p>
                <div class="mt-2 space-y-1">
                    ${rows([
                        ['星期', `星期${info.weekLabel}`],
                        ['农历', `${info.lunar.monthInChinese}月${info.lunar.dayInChinese}`],
                        ['干支', `${info.lunar.yearInGanZhi}年 ${info.lunar.dayInGanZhi}日`],
                        ['生肖 / 星座', `${info.lunar.shengXiao} · ${info.xingZuo}座`],
                        ['距今天', `${diffDays(today(), solar)} 天`],
                    ])}
                </div>
            `;
        } catch (error) {
            toast(`转换失败：${error.message}`, 'error');
        }
    });

    const solarDateInput = el('#cs-date');
    const solarResult = el('[data-cal-solar-result]');

    el('[data-calc-solar]').addEventListener('click', () => {
        const solar = parse(solarDateInput.value);

        if (! solar) {
            toast('请选择有效日期', 'error');

            return;
        }

        const info = dayInfo(solar.getYear(), solar.getMonth(), solar.getDay(), 12);

        solarResult.classList.remove('hidden');
        solarResult.innerHTML = `
            <p class="text-sm font-medium text-slate-700">${esc(format(solar))} → 农历 ${esc(info.lunar.monthInChinese)}月${esc(info.lunar.dayInChinese)}</p>
            <div class="mt-2 space-y-1">
                ${rows([
                    ['干支', `${info.lunar.yearInGanZhi}年 ${info.lunar.monthInGanZhi}月 ${info.lunar.dayInGanZhi}日`],
                    ['生肖', info.lunar.shengXiao],
                    ['星期', `星期${info.weekLabel}`],
                    ['星座', `${info.xingZuo}座`],
                    ['是否闰月', info.lunar.isLeapMonth ? '是' : '否'],
                    ['节气', info.lunar.jieQi || '无'],
                ])}
            </div>
        `;
    });

    /* ------------------------------- 初始化 ------------------------------- */

    const todayText = format(current);

    queryDate.value = todayText;
    solarDateInput.value = todayText;
    fromInput.value = todayText;
    toInput.value = format(current.next(30));
    addBase.value = todayText;
    lunarYearInput.value = String(current.getYear());
    lunarDayInput.value = '1';
    renderLunarMonths();

    render();
    runQuery();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
