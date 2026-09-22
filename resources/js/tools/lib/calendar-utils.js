/**
 * 万年历数据与计算：农历、干支、生肖、节气、宜忌、法定节假日等。
 *
 * 数据与算法由 lunar-javascript 提供（公历 / 农历 / 老黄历），
 * 这里只做统一封装：单日详情、月历网格、节气列表、日期计算与互转。
 */
import lunarLib from 'lunar-javascript';

const { Solar, Lunar, HolidayUtil, SolarUtil, LunarYear } = lunarLib;

export const WEEK_LABELS = ['日', '一', '二', '三', '四', '五', '六'];

/** 农历月的中文名（用于闰月下拉） */
export const LUNAR_MONTHS = ['正月', '二月', '三月', '四月', '五月', '六月', '七月', '八月', '九月', '十月', '冬月', '腊月'];

const pad = (value) => String(value).padStart(2, '0');

/** Date → Solar */
export function fromDate(date) {
    return Solar.fromYmd(date.getFullYear(), date.getMonth() + 1, date.getDate());
}

/** 今天（本地时区） */
export function today() {
    return fromDate(new Date());
}

/** Solar → YYYY-MM-DD */
export function format(solar) {
    return `${solar.getYear()}-${pad(solar.getMonth())}-${pad(solar.getDay())}`;
}

/** Solar → YYYY-MM-DD HH:mm */
export function formatTime(solar) {
    return `${format(solar)} ${pad(solar.getHour())}:${pad(solar.getMinute())}`;
}

/**
 * 由 YYYY-MM-DD 字符串创建 Solar（无效时返回 null）。
 */
export function parse(value) {
    const matched = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(value ?? '').trim());

    if (!matched) {
        return null;
    }

    const [, year, month, day] = matched.map(Number);

    if (month < 1 || month > 12 || day < 1 || day > SolarUtil.getDaysOfMonth(year, month)) {
        return null;
    }

    return Solar.fromYmd(year, month, day);
}

/** 当年的第几周（ISO 周，周一为一周起点） */
export function weekOfYear(year, month, day) {
    const target = Date.UTC(year, month - 1, day);
    const firstDay = Date.UTC(year, 0, 1);
    const passed = Math.floor((target - firstDay) / 86400000);
    const offset = (new Date(firstDay).getUTCDay() + 6) % 7;

    return Math.ceil((passed + offset + 1) / 7);
}

/** 当年的第几天 */
export function dayOfYear(year, month, day) {
    let days = day;

    for (let m = 1; m < month; m += 1) {
        days += SolarUtil.getDaysOfMonth(year, m);
    }

    return days;
}

/** 法定节假日 / 调休信息（数据未覆盖的年份返回 null） */
export function holidayOf(year, month, day) {
    const holiday = HolidayUtil.getHoliday(year, month, day);

    return holiday ? { name: holiday.getName(), work: holiday.isWork() } : null;
}

/**
 * 单日详情（含黄历信息）。
 *
 * @param {number} year
 * @param {number} month
 * @param {number} day
 * @param {number} hour 0-23，用于时辰干支与时辰宜忌
 */
export function dayInfo(year, month, day, hour = 12) {
    const solar = Solar.fromYmdHms(year, month, day, hour, 0, 0);
    const lunar = solar.getLunar();
    const holiday = holidayOf(year, month, day);

    return {
        year,
        month,
        day,
        hour,
        solarText: `${year} 年 ${month} 月 ${day} 日`,
        ymd: format(solar),
        week: solar.getWeek(),
        weekLabel: WEEK_LABELS[solar.getWeek()],
        xingZuo: solar.getXingZuo(),
        julianDay: solar.getJulianDay(),
        weekOfYear: weekOfYear(year, month, day),
        dayOfYear: dayOfYear(year, month, day),
        isToday: format(solar) === format(today()),
        isLeapYear: SolarUtil.isLeapYear(year),
        daysOfMonth: SolarUtil.getDaysOfMonth(year, month),
        holiday,
        lunar: {
            yearInChinese: lunar.getYearInChinese(),
            yearInGanZhi: lunar.getYearInGanZhi(),
            monthInChinese: lunar.getMonthInChinese(),
            dayInChinese: lunar.getDayInChinese(),
            isLeapMonth: lunar.getMonth() < 0,
            shengXiao: lunar.getYearShengXiao(),
            monthInGanZhi: lunar.getMonthInGanZhi(),
            dayInGanZhi: lunar.getDayInGanZhi(),
            timeInGanZhi: lunar.getTimeInGanZhi(),
            timeZhi: lunar.getTimeZhi(),
            jieQi: lunar.getJieQi(),
            season: lunar.getSeason(),
            festivals: [...(lunar.getFestivals() ?? []), ...(solar.getFestivals() ?? [])],
            otherFestivals: [...(lunar.getOtherFestivals() ?? []), ...(solar.getOtherFestivals() ?? [])],
            yi: lunar.getDayYi() ?? [],
            ji: lunar.getDayJi() ?? [],
            jiShen: lunar.getDayJiShen() ?? [],
            xiongSha: lunar.getDayXiongSha() ?? [],
            timeYi: lunar.getTimeYi() ?? [],
            timeJi: lunar.getTimeJi() ?? [],
            chongDesc: lunar.getDayChongDesc(),
            sha: lunar.getDaySha(),
            taiShen: lunar.getDayPositionTai(),
            zhiXing: lunar.getZhiXing(),
            naYin: lunar.getDayNaYin(),
            xiu: lunar.getXiu(),
            xiuLuck: lunar.getXiuLuck(),
            pengZu: [lunar.getPengZuGan(), lunar.getPengZuZhi()],
            positions: [
                ['喜神', lunar.getPositionXiDesc()],
                ['福神', lunar.getPositionFuDesc()],
                ['财神', lunar.getPositionCaiDesc()],
                ['阳贵神', lunar.getPositionYangGuiDesc()],
                ['阴贵神', lunar.getPositionYinGuiDesc()],
            ],
        },
    };
}

/**
 * 月历网格（固定 6 行 × 7 列，周日起）。
 *
 * @returns {Array<{year:number, month:number, day:number, current:boolean, solarText:string,
 *   week:number, lunarDay:string, jieQi:string, festival:string, holiday:object|null, isToday:boolean}>}
 */
export function monthCells(year, month) {
    const todayText = format(today());
    const cells = [];

    const push = (y, m, d, current) => {
        const solar = Solar.fromYmd(y, m, d);
        const lunar = solar.getLunar();
        const holiday = holidayOf(y, m, d);
        const festivals = [...(lunar.getFestivals() ?? []), ...(solar.getFestivals() ?? [])];
        const jieQi = lunar.getJieQi();

        cells.push({
            year: y,
            month: m,
            day: d,
            current,
            week: solar.getWeek(),
            solarText: format(solar),
            isToday: format(solar) === todayText,
            lunarDay: lunar.getDayInChinese(),
            lunarMonth: lunar.getMonthInChinese(),
            jieQi,
            // 优先显示节气，其次节日
            badge: jieQi || festivals[0] || '',
            festival: festivals[0] ?? '',
            holiday,
        });
    };

    const firstWeekday = Solar.fromYmd(year, month, 1).getWeek();

    if (firstWeekday > 0) {
        const prevMonth = month === 1 ? 12 : month - 1;
        const prevYear = month === 1 ? year - 1 : year;
        const prevDays = SolarUtil.getDaysOfMonth(prevYear, prevMonth);

        for (let i = firstWeekday - 1; i >= 0; i -= 1) {
            push(prevYear, prevMonth, prevDays - i, false);
        }
    }

    const days = SolarUtil.getDaysOfMonth(year, month);

    for (let d = 1; d <= days; d += 1) {
        push(year, month, d, true);
    }

    let nextDay = 1;
    const nextMonth = month === 12 ? 1 : month + 1;
    const nextYear = month === 12 ? year + 1 : year;

    while (cells.length < 42) {
        push(nextYear, nextMonth, nextDay, false);
        nextDay += 1;
    }

    return cells;
}

/** 某年二十四节气（按日期排序） */
export function jieQiOfYear(year) {
    const list = [];

    for (let month = 1; month <= 12; month += 1) {
        const days = SolarUtil.getDaysOfMonth(year, month);

        for (let day = 1; day <= days; day += 1) {
            const name = Solar.fromYmd(year, month, day).getLunar().getJieQi();

            if (name) {
                list.push({ month, day, name, text: `${month}月${day}日` });
            }
        }
    }

    return list;
}

/** 闰月月份（0 表示当年无闰月） */
export function leapMonthOf(year) {
    try {
        return LunarYear.fromYear(year).getLeapMonth() || 0;
    } catch {
        return 0;
    }
}

/** 农历 → 公历（isLeap 为 true 时取闰月） */
export function lunarToSolar(year, month, day, isLeap = false) {
    const lunar = Lunar.fromYmd(year, isLeap ? -Math.abs(month) : Math.abs(month), day);

    return lunar.getSolar();
}

/** 公历 → 农历（带闰月标记） */
export function solarToLunar(solar) {
    const lunar = solar.getLunar();

    return {
        text: `${lunar.getYearInGanZhi()}年 ${lunar.getMonthInChinese()}月${lunar.getDayInChinese()}`,
        isLeapMonth: lunar.getMonth() < 0,
        month: Math.abs(lunar.getMonth()),
        day: lunar.getDay(),
    };
}

/** 相差天数（b - a，带符号） */
export function diffDays(a, b) {
    return b.subtract(a);
}

/** 按单位加减日期：day / week / month / year */
export function addUnit(solar, unit, amount) {
    const value = Math.trunc(Number(amount) || 0);

    return {
        day: () => solar.next(value),
        week: () => solar.next(value * 7),
        month: () => solar.nextMonth(value),
        year: () => solar.nextYear(value),
    }[unit]?.() ?? solar;
}

/**
 * 区间内工作日天数（不含节假日与周末；法定调休上班日计入工作日）。
 */
export function workdaysBetween(a, b) {
    const start = a.isAfter(b) ? b : a;
    const end = a.isAfter(b) ? a : b;
    const total = end.subtract(start);
    let days = 0;

    for (let i = 0; i <= total; i += 1) {
        const current = start.next(i);
        const holiday = holidayOf(current.getYear(), current.getMonth(), current.getDay());
        const weekend = current.getWeek() === 0 || current.getWeek() === 6;

        if (holiday) {
            if (!holiday.work) {
                days += 1;
            }

            continue;
        }

        if (!weekend) {
            days += 1;
        }
    }

    return days;
}

/** 下一个工作日（offset 为跳过的工作日数量，默认 1） */
export function nextWorkday(solar, offset = 1) {
    try {
        return solar.nextWorkday(offset, 0);
    } catch {
        return solar.next(offset);
    }
}

/** 年龄 / 周年：从起始日期到目标日期的年数 */
export function yearsBetween(from, to) {
    let years = to.getYear() - from.getYear();

    if (to.getMonth() < from.getMonth() || (to.getMonth() === from.getMonth() && to.getDay() < from.getDay())) {
        years -= 1;
    }

    return years;
}

/** 星座范围说明（传入星座名，如「处女」） */
export function zodiacRange(name) {
    const ranges = {
        水瓶: '1.20 - 2.18',
        双鱼: '2.19 - 3.20',
        白羊: '3.21 - 4.19',
        金牛: '4.20 - 5.20',
        双子: '5.21 - 6.21',
        巨蟹: '6.22 - 7.22',
        狮子: '7.23 - 8.22',
        处女: '8.23 - 9.22',
        天秤: '9.23 - 10.23',
        天蝎: '10.24 - 11.22',
        射手: '11.23 - 12.21',
        摩羯: '12.22 - 1.19',
    };

    return ranges[name] ?? '';
}
