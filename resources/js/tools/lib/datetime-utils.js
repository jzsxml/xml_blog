/**
 * 日期时间工具：Cron 表达式解析与下次执行时间、世界时间与时区换算、
 * 在线秒表（由页面控制计时）、公历闰年与农历闰月查询。
 */

import lunarLib from 'lunar-javascript';
import { LUNAR_MONTHS, leapMonthOf } from './calendar-utils.js';

const { LunarMonth } = lunarLib;

const MONTH_NAMES = {
    jan: 1, feb: 2, mar: 3, apr: 4, may: 5, jun: 6,
    jul: 7, aug: 8, sep: 9, oct: 10, nov: 11, dec: 12,
};

const WEEK_NAMES = {
    sun: 0, mon: 1, tue: 2, wed: 3, thu: 4, fri: 5, sat: 6,
};

const CRON_MACROS = {
    '@yearly': '0 0 1 1 *',
    '@annually': '0 0 1 1 *',
    '@monthly': '0 0 1 * *',
    '@weekly': '0 0 * * 0',
    '@daily': '0 0 * * *',
    '@midnight': '0 0 * * *',
    '@hourly': '0 * * * *',
    '@reboot': '0 0 1 1 *',
};

export const CRON_PRESETS = [
    ['*/1 * * * *', '每分钟'],
    ['*/5 * * * *', '每 5 分钟'],
    ['0 * * * *', '每小时整点'],
    ['0 9 * * *', '每天 9:00'],
    ['0 9 * * 1-5', '工作日 9:00'],
    ['30 3 * * 0', '每周日凌晨 3:30'],
    ['0 0 1 * *', '每月 1 日零点'],
    ['0 0 1 1 *', '每年 1 月 1 日'],
    ['0 2 * * 6,0', '周末凌晨 2:00'],
];

const FIELD_RANGES = {
    minute: { min: 0, max: 59 },
    hour: { min: 0, max: 23 },
    dom: { min: 1, max: 31 },
    month: { min: 1, max: 12, names: MONTH_NAMES },
    dow: { min: 0, max: 7, names: WEEK_NAMES, wrap: true },
};

/**
 * 解析单个字段为允许值集合。
 */
function parseField(field, key) {
    const range = FIELD_RANGES[key];
    const raw = String(field ?? '').trim();

    if (! raw) {
        throw new Error(`${key} 字段不能为空`);
    }

    if (raw === '*' || raw === '?') {
        return new Set(Array.from({ length: range.max - range.min + 1 }, (item, index) => range.min + index));
    }

    const values = new Set();

    raw.split(',').forEach((part) => {
        const [expression, stepText] = part.split('/');
        const step = stepText ? Number(stepText) : 1;

        if (! Number.isFinite(step) || step <= 0) {
            throw new Error(`步长不合法：${part}`);
        }

        let from;
        let to;

        if (expression === '*' || expression === '') {
            from = range.min;
            to = range.max;
        } else if (expression.includes('-')) {
            const [startText, endText] = expression.split('-');
            from = resolveValue(startText, range, key);
            to = resolveValue(endText, range, key);

            if (from > to) {
                throw new Error(`范围起始值大于结束值：${expression}`);
            }
        } else {
            from = resolveValue(expression, range, key);
            to = stepText ? range.max : from;
        }

        for (let value = from; value <= to; value += step) {
            values.add(value);
        }
    });

    if (key === 'dow' && values.has(7)) {
        values.add(0);
        values.delete(7);
    }

    if (values.size === 0) {
        throw new Error(`${key} 字段没有可用的取值`);
    }

    return values;
}

function resolveValue(text, range, key) {
    const raw = String(text).trim().toLowerCase();
    let value;

    if (range.names && Object.prototype.hasOwnProperty.call(range.names, raw)) {
        value = range.names[raw];
    } else {
        value = Number(raw);
    }

    if (! Number.isInteger(value)) {
        throw new Error(`无法识别的取值「${text}」`);
    }

    if (value < range.min || value > range.max) {
        throw new Error(`${key} 字段取值范围是 ${range.min} - ${range.max}，收到 ${value}`);
    }

    return value;
}

/**
 * 解析 Cron 表达式（支持 5 段标准写法、@daily 等宏与名称别名）。
 */
export function parseCron(expression) {
    const source = String(expression ?? '').trim().replace(/\s+/g, ' ');

    if (! source) {
        throw new Error('请输入 Cron 表达式');
    }

    const normalized = CRON_MACROS[source.toLowerCase()] ?? source;
    const segments = normalized.split(' ');

    if (segments.length !== 5) {
        throw new Error(`Cron 表达式需要 5 段（分 时 日 月 周），当前为 ${segments.length} 段`);
    }

    const [minute, hour, dom, month, dow] = segments;
    const fields = {
        minute: parseField(minute, 'minute'),
        hour: parseField(hour, 'hour'),
        dom: parseField(dom, 'dom'),
        month: parseField(month, 'month'),
        dow: parseField(dow, 'dow'),
    };
    const macro = CRON_MACROS[source.toLowerCase()] ? source.toLowerCase() : null;

    return {
        expression: source,
        normalized,
        macro,
        segments: { minute, hour, dom, month, dow },
        fields,
        description: describeCron(segments, fields),
        next: nextRuns(fields, 8),
    };
}

function listValues(set, formatter = (value) => String(value)) {
    return [...set].sort((a, b) => a - b).map(formatter);
}

function describeCron(segments, fields) {
    const [minute, hour, dom, month, dow] = segments;
    const parts = [];
    const everyMinute = minute.startsWith('*/') && hour === '*' && dom === '*' && month === '*' && dow === '*';

    if (everyMinute) {
        return `每 ${minute.slice(2)} 分钟执行一次`;
    }

    if (minute === '*' && hour === '*') {
        parts.push('每分钟');
    } else if (minute === '0') {
        parts.push('整点');
    } else if (minute.startsWith('*/')) {
        parts.push(`每 ${minute.slice(2)} 分钟`);
    } else {
        parts.push(`第 ${listValues(fields.minute).join('、')} 分`);
    }

    if (hour === '*') {
        parts.push('每小时');
    } else if (hour.startsWith('*/')) {
        parts.push(`每 ${hour.slice(2)} 小时`);
    } else {
        parts.push(`${listValues(fields.hour).map((value) => `${value} 时`).join('、')}`);
    }

    if (month !== '*') {
        parts.push(`${listValues(fields.month).join('、')} 月`);
    }

    if (dom !== '*') {
        parts.push(`${listValues(fields.dom).join('、')} 日`);
    } else if (dow === '*') {
        parts.push('每天');
    }

    if (dow !== '*') {
        const names = ['周日', '周一', '周二', '周三', '周四', '周五', '周六'];
        const label = listValues(fields.dow, (value) => names[value] ?? String(value)).join('、');

        parts.push(`${dom === '*' ? '每' : '，'}${label}`);
    }

    return parts.join(' ').replace(/\s+/g, ' ').trim();
}

/**
 * 计算接下来的执行时间。
 */
export function nextRuns(fields, count = 8, from = new Date()) {
    const hours = listValues(fields.hour).map(Number);
    const minutes = listValues(fields.minute).map(Number);
    const results = [];
    const start = new Date(from.getTime() + 60 * 1000);
    start.setSeconds(0, 0);

    const domRestricted = fields.dom.size < 31;
    const dowRestricted = fields.dow.size < 7;

    for (let offset = 0; offset < 366 * 4 && results.length < count; offset += 1) {
        const day = new Date(start.getFullYear(), start.getMonth(), start.getDate() + offset);

        if (! fields.month.has(day.getMonth() + 1)) {
            continue;
        }

        const dowMatch = fields.dow.has(day.getDay());
        const domMatch = fields.dom.has(day.getDate());
        const match = domRestricted && dowRestricted ? domMatch || dowMatch : domRestricted ? domMatch : dowRestricted ? dowMatch : true;

        if (! match) {
            continue;
        }

        for (const hour of hours) {
            for (const minute of minutes) {
                const candidate = new Date(day.getFullYear(), day.getMonth(), day.getDate(), hour, minute);

                if (candidate < start) {
                    continue;
                }

                results.push(candidate);

                if (results.length >= count) {
                    break;
                }
            }

            if (results.length >= count) {
                break;
            }
        }
    }

    return results;
}

export function formatDateTime(date) {
    const pad = (value) => String(value).padStart(2, '0');
    const week = ['日', '一', '二', '三', '四', '五', '六'][date.getDay()];

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ${pad(date.getHours())}:${pad(date.getMinutes())} 周${week}`;
}

/* ------------------------------ 世界时间 ------------------------------ */

export const WORLD_ZONES = [
    ['Asia/Shanghai', '北京', '中国标准时间'],
    ['Asia/Hong_Kong', '香港', '香港时间'],
    ['Asia/Taipei', '台北', '台北时间'],
    ['Asia/Tokyo', '东京', '日本标准时间'],
    ['Asia/Seoul', '首尔', '韩国标准时间'],
    ['Asia/Singapore', '新加坡', '新加坡时间'],
    ['Asia/Bangkok', '曼谷', '中南半岛时间'],
    ['Asia/Dubai', '迪拜', '海湾标准时间'],
    ['Asia/Kolkata', '新德里', '印度标准时间'],
    ['Europe/Moscow', '莫斯科', '莫斯科时间'],
    ['Europe/Berlin', '柏林', '中欧时间'],
    ['Europe/Paris', '巴黎', '中欧时间'],
    ['Europe/London', '伦敦', '格林尼治时间'],
    ['UTC', 'UTC', '协调世界时'],
    ['America/New_York', '纽约', '美国东部时间'],
    ['America/Chicago', '芝加哥', '美国中部时间'],
    ['America/Los_Angeles', '洛杉矶', '美国太平洋时间'],
    ['America/Sao_Paulo', '圣保罗', '巴西时间'],
    ['Australia/Sydney', '悉尼', '澳大利亚东部时间'],
    ['Pacific/Auckland', '奥克兰', '新西兰时间'],
];

/**
 * 某时区相对 UTC 的偏移分钟数。
 */
export function zoneOffsetMinutes(date, zone) {
    const formatter = new Intl.DateTimeFormat('en-US', {
        timeZone: zone,
        hour12: false,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    });
    const parts = formatter.formatToParts(date).reduce((acc, part) => {
        if (part.type !== 'literal') {
            acc[part.type] = part.value;
        }

        return acc;
    }, {});
    const asUtc = Date.UTC(
        Number(parts.year),
        Number(parts.month) - 1,
        Number(parts.day),
        Number(parts.hour) % 24,
        Number(parts.minute),
        Number(parts.second),
    );

    return Math.round((asUtc - (date.getTime() - date.getMilliseconds())) / 60000);
}

export function offsetText(minutes) {
    const sign = minutes >= 0 ? '+' : '-';
    const absolute = Math.abs(minutes);

    return `UTC${sign}${String(Math.floor(absolute / 60)).padStart(2, '0')}:${String(absolute % 60).padStart(2, '0')}`;
}

export function formatInZone(date, zone, withSeconds = true) {
    return new Intl.DateTimeFormat('zh-CN', {
        timeZone: zone,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        second: withSeconds ? '2-digit' : undefined,
        hour12: false,
        weekday: 'short',
    }).format(date);
}

export function worldClock(date = new Date()) {
    const localOffset = -date.getTimezoneOffset();

    return WORLD_ZONES.map(([zone, city, description]) => {
        const offset = zoneOffsetMinutes(date, zone);

        return {
            zone,
            city,
            description,
            time: formatInZone(date, zone),
            offset,
            offsetText: offsetText(offset),
            diffHours: (offset - localOffset) / 60,
            isDay: (() => {
                const hour = Number(new Intl.DateTimeFormat('en-US', { timeZone: zone, hour: '2-digit', hour12: false }).format(date));

                return hour >= 6 && hour < 18;
            })(),
        };
    });
}

/**
 * 时区换算：把某时区的指定时间换算成其他时区的同一时刻。
 */
export function convertZone(date, fromZone, toZone) {
    const fromOffset = zoneOffsetMinutes(date, fromZone);
    const toOffset = zoneOffsetMinutes(date, toZone);
    const shifted = new Date(date.getTime() + (toOffset - fromOffset) * 60000);

    return {
        from: formatInZone(date, fromZone),
        to: formatInZone(shifted, toZone),
        toOffset: offsetText(toOffset),
        diff: offsetText(toOffset - fromOffset),
    };
}

/* --------------------------- 闰年与闰月 --------------------------- */

export function leapYearInfo(year) {
    const value = Number(year);

    if (! Number.isInteger(value) || value < 1 || value > 9999) {
        throw new Error('请输入 1 - 9999 之间的年份');
    }

    const isLeap = (value % 4 === 0 && value % 100 !== 0) || value % 400 === 0;
    const find = (step) => {
        let target = value + step;

        while (! ((target % 4 === 0 && target % 100 !== 0) || target % 400 === 0)) {
            target += step;
        }

        return target;
    };

    return {
        year: value,
        isLeap,
        days: isLeap ? 366 : 365,
        februaryDays: isLeap ? 29 : 28,
        next: find(1),
        previous: find(-1),
        rule: `${value} % 4 = ${value % 4}，${value} % 100 = ${value % 100}，${value} % 400 = ${value % 400}`,
    };
}

/**
 * 农历闰月查询：某年闰月与一段年份内的闰月列表。
 */
export function lunarLeapInfo(year, span = 12) {
    const value = Number(year);

    if (! Number.isInteger(value) || value < 1900 || value > 2100) {
        throw new Error('农历闰月查询支持 1900 - 2100 年');
    }

    const current = leapMonthOf(value);
    const months = [];

    for (let offset = 0; offset < Math.max(1, Math.min(Number(span) || 12, 100)); offset += 1) {
        const target = value + offset;
        const month = leapMonthOf(target);

        if (month) {
            months.push({ year: target, month, label: `闰${LUNAR_MONTHS[month - 1] ?? `${month}月`}`, days: leapMonthDays(target, month) });
        }
    }

    return {
        year: value,
        leapMonth: current,
        label: current ? `闰${LUNAR_MONTHS[current - 1] ?? `${current}月`}` : '无闰月',
        months,
    };
}

function leapMonthDays(year, month) {
    try {
        return LunarMonth.fromYm(year, -Math.abs(month))?.getDayCount() ?? null;
    } catch {
        return null;
    }
}
