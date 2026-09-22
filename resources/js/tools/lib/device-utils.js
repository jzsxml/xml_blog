/**
 * 设备与生活计算：单位换算、年龄计算器、房贷计算器与 BMI 计算。
 * 设备检测部分（键盘 / 鼠标 / 麦克风 / 摄像头 / 屏幕）在页面脚本中直接用浏览器 API 实现。
 */

/* ------------------------------ 单位换算 ------------------------------ */

export const UNIT_GROUPS = {
    length: {
        label: '长度',
        base: 'm',
        units: {
            mm: ['毫米', 0.001], cm: ['厘米', 0.01], m: ['米', 1], km: ['千米', 1000],
            in: ['英寸', 0.0254], ft: ['英尺', 0.3048], yd: ['码', 0.9144], mi: ['英里', 1609.344],
            nmi: ['海里', 1852], li: ['里', 500], chi: ['尺', 1 / 3], cun: ['寸', 1 / 30],
        },
    },
    area: {
        label: '面积',
        base: 'm2',
        units: {
            mm2: ['平方毫米', 1e-6], cm2: ['平方厘米', 1e-4], m2: ['平方米', 1], km2: ['平方千米', 1e6],
            ha: ['公顷', 10000], mu: ['亩', 2000 / 3], are: ['公亩', 100],
            ft2: ['平方英尺', 0.09290304], acre: ['英亩', 4046.8564224],
        },
    },
    volume: {
        label: '体积',
        base: 'l',
        units: {
            ml: ['毫升', 0.001], l: ['升', 1], m3: ['立方米', 1000], cm3: ['立方厘米', 0.001],
            gal: ['美制加仑', 3.785411784], qt: ['美制夸脱', 0.946352946],
            floz: ['美制液盎司', 0.0295735295625], ft3: ['立方英尺', 28.316846592],
        },
    },
    mass: {
        label: '质量',
        base: 'kg',
        units: {
            mg: ['毫克', 1e-6], g: ['克', 0.001], kg: ['千克', 1], t: ['吨', 1000],
            jin: ['斤', 0.5], liang: ['两', 0.05], lb: ['磅', 0.45359237], oz: ['盎司', 0.028349523125],
            st: ['英石', 6.35029318],
        },
    },
    speed: {
        label: '速度',
        base: 'm/s',
        units: {
            'm/s': ['米/秒', 1], 'km/h': ['千米/时', 1000 / 3600], mph: ['英里/时', 0.44704],
            kn: ['节', 0.514444444], 'ft/s': ['英尺/秒', 0.3048], mach: ['马赫（海平面）', 340.3],
        },
    },
    data: {
        label: '数据存储',
        base: 'B',
        units: {
            b: ['比特 bit', 0.125], B: ['字节 B', 1], KB: ['KB', 1024], MB: ['MB', 1024 ** 2],
            GB: ['GB', 1024 ** 3], TB: ['TB', 1024 ** 4], PB: ['PB', 1024 ** 5],
        },
    },
    time: {
        label: '时间',
        base: 's',
        units: {
            ms: ['毫秒', 0.001], s: ['秒', 1], min: ['分钟', 60], h: ['小时', 3600],
            d: ['天', 86400], w: ['周', 604800], mon: ['月（30 天）', 2592000], y: ['年（365 天）', 31536000],
        },
    },
    temperature: {
        label: '温度',
        base: 'c',
        units: {
            c: ['摄氏度 ℃', 1], f: ['华氏度 ℉', 1], k: ['开尔文 K', 1],
        },
        special: true,
    },
    pressure: {
        label: '压力',
        base: 'pa',
        units: {
            pa: ['帕斯卡 Pa', 1], kpa: ['千帕 kPa', 1000], mpa: ['兆帕 MPa', 1e6],
            bar: ['巴 bar', 100000], atm: ['标准大气压 atm', 101325], psi: ['磅力/平方英寸 psi', 6894.757293168],
            mmhg: ['毫米汞柱 mmHg', 133.322387415],
        },
    },
};

function convertTemperature(value, from, to) {
    let celsius;

    switch (from) {
        case 'f':
            celsius = (value - 32) * 5 / 9;
            break;
        case 'k':
            celsius = value - 273.15;
            break;
        default:
            celsius = value;
    }

    switch (to) {
        case 'f':
            return celsius * 9 / 5 + 32;
        case 'k':
            return celsius + 273.15;
        default:
            return celsius;
    }
}

/**
 * 单位换算：返回换算结果与其他单位对照表。
 */
export function convertUnit(value, group, from, to) {
    const config = UNIT_GROUPS[group];

    if (! config) {
        throw new Error(`未知的单位分组：${group}`);
    }

    if (! config.units[from] || ! config.units[to]) {
        throw new Error('请选择有效的单位');
    }

    const amount = Number(String(value ?? '').trim());

    if (! Number.isFinite(amount)) {
        throw new Error('请输入需要换算的数值');
    }

    const result = config.special
        ? convertTemperature(amount, from, to)
        : (amount * config.units[from][1]) / config.units[to][1];

    const list = Object.entries(config.units).map(([key, [label, factor]]) => {
        const converted = config.special
            ? convertTemperature(amount, from, key)
            : (amount * config.units[from][1]) / factor;

        return { key, label, value: converted, active: key === to };
    });

    return {
        result,
        group: group,
        groupLabel: config.label,
        from,
        to,
        fromLabel: config.units[from][0],
        toLabel: config.units[to][0],
        amount,
        list,
        formula: config.special
            ? `${config.units[from][0]} → ${config.units[to][0]}`
            : `1 ${config.units[from][0]} = ${(config.units[from][1] / config.units[to][1]).toPrecision(8)} ${config.units[to][0]}`,
    };
}

/**
 * 数值格式化：去掉多余小数位。
 */
export function prettyNumber(value) {
    if (! Number.isFinite(value)) {
        return '—';
    }

    if (Math.abs(value) >= 1e15 || (Math.abs(value) < 1e-6 && value !== 0)) {
        return value.toExponential(6);
    }

    return Number(value.toFixed(8)).toLocaleString('zh-CN', { maximumFractionDigits: 8 });
}

/* ------------------------------ 年龄计算 ------------------------------ */

export function ageInfo(birthInput, targetInput = null) {
    const birth = toDate(birthInput);
    const target = targetInput ? toDate(targetInput) : new Date();

    if (birth > target) {
        throw new Error('出生日期不能晚于计算日期');
    }

    let years = target.getFullYear() - birth.getFullYear();
    let months = target.getMonth() - birth.getMonth();
    let days = target.getDate() - birth.getDate();

    if (days < 0) {
        months -= 1;
        days += new Date(target.getFullYear(), target.getMonth(), 0).getDate();
    }

    if (months < 0) {
        years -= 1;
        months += 12;
    }

    const totalDays = Math.floor((target - birth) / 86400000);
    const next = new Date(target.getFullYear(), birth.getMonth(), birth.getDate());

    if (next < target) {
        next.setFullYear(next.getFullYear() + 1);
    }

    const daysToNext = Math.ceil((next - target) / 86400000);
    const zodiac = ['摩羯座', '水瓶座', '双鱼座', '白羊座', '金牛座', '双子座', '巨蟹座', '狮子座', '处女座', '天秤座', '天蝎座', '射手座'];
    const cutoff = [20, 19, 21, 20, 21, 22, 23, 23, 23, 24, 23, 22];
    const index = birth.getMonth() + (birth.getDate() > cutoff[birth.getMonth()] ? 1 : 0);

    return {
        years,
        months,
        days,
        totalDays,
        totalWeeks: Math.floor(totalDays / 7),
        totalMonths: years * 12 + months,
        totalHours: totalDays * 24,
        nextBirthday: next,
        daysToNext,
        zodiac: zodiac[index % 12],
        label: `${years} 岁 ${months} 个月 ${days} 天`,
    };
}

function toDate(input) {
    if (input instanceof Date) {
        return input;
    }

    const raw = String(input ?? '').trim();

    if (! raw) {
        throw new Error('请选择日期');
    }

    const date = new Date(raw);

    if (Number.isNaN(date.getTime())) {
        throw new Error('日期格式不正确');
    }

    return date;
}

/* ------------------------------ 房贷计算 ------------------------------ */

/**
 * 房贷计算：支持等额本息与等额本金，返回月供、总利息与还款计划表。
 */
export function mortgage({ amount, years, rate, type = 'equal-installment' }) {
    const principal = Number(amount);
    const yearCount = Number(years);
    const annualRate = Number(rate) / 100;

    if (! Number.isFinite(principal) || principal <= 0) {
        throw new Error('请输入正确的贷款金额');
    }

    if (! Number.isFinite(yearCount) || yearCount <= 0) {
        throw new Error('请输入正确的贷款年限');
    }

    if (! Number.isFinite(annualRate) || annualRate < 0) {
        throw new Error('请输入正确的年利率');
    }

    const months = Math.round(yearCount * 12);
    const monthlyRate = annualRate / 12;
    const schedule = [];
    let totalInterest = 0;

    if (type === 'equal-principal') {
        const principalPart = principal / months;
        let balance = principal;

        for (let index = 1; index <= months; index += 1) {
            const interest = balance * monthlyRate;
            const payment = principalPart + interest;
            balance -= principalPart;
            totalInterest += interest;

            schedule.push({ index, payment, principal: principalPart, interest, balance: Math.max(0, balance) });
        }

        return {
            type,
            months,
            firstPayment: schedule[0].payment,
            lastPayment: schedule[schedule.length - 1].payment,
            monthlyDecrease: principalPart * monthlyRate,
            totalPayment: principal + totalInterest,
            totalInterest,
            schedule,
        };
    }

    const monthlyPayment = monthlyRate === 0
        ? principal / months
        : (principal * monthlyRate * (1 + monthlyRate) ** months) / ((1 + monthlyRate) ** months - 1);
    let balance = principal;

    for (let index = 1; index <= months; index += 1) {
        const interest = balance * monthlyRate;
        const principalPart = monthlyPayment - interest;
        balance -= principalPart;
        totalInterest += interest;

        schedule.push({ index, payment: monthlyPayment, principal: principalPart, interest, balance: Math.max(0, balance) });
    }

    return {
        type,
        months,
        firstPayment: monthlyPayment,
        lastPayment: monthlyPayment,
        monthlyDecrease: 0,
        monthlyPayment,
        totalPayment: principal + totalInterest,
        totalInterest,
        schedule,
    };
}

export function formatMoney(value) {
    return Number(value ?? 0).toLocaleString('zh-CN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

/* -------------------------------- BMI -------------------------------- */

export function bmiInfo({ height, weight }) {
    const heightCm = Number(height);
    const weightKg = Number(weight);

    if (! Number.isFinite(heightCm) || heightCm < 50 || heightCm > 260) {
        throw new Error('请输入 50 - 260 厘米之间的身高');
    }

    if (! Number.isFinite(weightKg) || weightKg < 10 || weightKg > 400) {
        throw new Error('请输入 10 - 400 千克之间的体重');
    }

    const meters = heightCm / 100;
    const bmi = weightKg / meters ** 2;
    const levels = [
        { max: 18.5, label: '偏瘦', tone: 'text-sky-600', advice: '可适当增加优质蛋白与主食摄入，并结合力量训练增肌。' },
        { max: 24, label: '正常', tone: 'text-emerald-600', advice: '体重处于健康区间，保持规律饮食与运动即可。' },
        { max: 28, label: '超重', tone: 'text-amber-600', advice: '建议控制精制碳水与油脂摄入，每周 150 分钟中等强度有氧。' },
        { max: 32, label: '肥胖', tone: 'text-rose-600', advice: '建议在医生或营养师指导下制定减重计划。' },
        { max: Infinity, label: '重度肥胖', tone: 'text-rose-700', advice: '建议尽快就医评估，排查代谢相关疾病风险。' },
    ];
    const level = levels.find((item) => bmi < item.max);
    const standard = { min: 18.5 * meters ** 2, max: 24 * meters ** 2 };
    const diff = weightKg - Math.min(Math.max(weightKg, standard.min), standard.max);

    return {
        bmi,
        level: level.label,
        tone: level.tone,
        advice: level.advice,
        standard,
        diff,
        diffLabel: diff > 0 ? `比健康上限高 ${Math.abs(diff).toFixed(1)} kg` : diff < 0 ? `比健康下限低 ${Math.abs(diff).toFixed(1)} kg` : '正处于健康区间中段',
        idealWeight: 21.75 * meters ** 2,
    };
}
