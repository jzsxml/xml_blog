import {
    chineseParagraphs,
    convertBase,
    describeColor,
    formatDateTime,
    generatePasswords,
    loremParagraphs,
    parseTimestamp,
    passwordStrength,
    randomString,
    relativeTime,
    toTimestamp,
    uuidList,
} from './lib/convert-utils.js';
import { copyText, debounce, initTabs, initToolkit, showFeedback } from './shared.js';

const WEEKDAYS = ['日', '一', '二', '三', '四', '五', '六'];

/** 随机密码的强度预设：长度与字符集的组合 */
const PASSWORD_PRESETS = [
    { key: 'pin', length: 6, lower: false, upper: false, digits: true, symbols: false },
    { key: 'easy', length: 8, lower: true, upper: true, digits: true, symbols: false },
    { key: 'normal', length: 12, lower: true, upper: true, digits: true, symbols: true },
    { key: 'strong', length: 16, lower: true, upper: true, digits: true, symbols: true },
    { key: 'ultra', length: 24, lower: true, upper: true, digits: true, symbols: true },
];

/** 强度文案色调 → 进度条配色 */
const PASSWORD_STRENGTH_TONES = {
    'text-rose-500': 'bg-rose-400',
    'text-amber-500': 'bg-amber-400',
    'text-emerald-600': 'bg-emerald-500',
    'text-slate-400': 'bg-slate-300',
};

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();
    initTabs();

    const find = (id) => root.querySelector(`#${id}`);

    /* ---------------- UUID ---------------- */
    const uuidOutput = find('uuid-output');

    const generateUuid = () => {
        const list = uuidList(Number(find('uuid-count').value), {
            upper: find('uuid-upper').checked,
            hyphens: !find('uuid-no-hyphens').checked,
        });

        uuidOutput.textContent = list.join('\n');
        showFeedback(find('uuid-status'), `已生成 ${list.length} 个 UUID v4`, 'ok');
    };

    find('uuid-generate').addEventListener('click', generateUuid);
    ['uuid-count', 'uuid-upper', 'uuid-no-hyphens'].forEach((id) => {
        find(id).addEventListener('change', generateUuid);
    });

    /* ---------------- 随机密码 ---------------- */
    const passwordLength = find('pwd-length');
    const passwordListBox = find('pwd-list');

    const passwordOptions = () => ({
        length: Number(passwordLength.value),
        count: Number(find('pwd-count').value),
        lower: find('pwd-lower').checked,
        upper: find('pwd-upper').checked,
        digits: find('pwd-digits').checked,
        symbols: find('pwd-symbols').checked,
        excludeAmbiguous: find('pwd-exclude').checked,
    });

    /** 手动改动任意选项后取消预设高亮 */
    const clearPasswordPreset = () => {
        root.querySelectorAll('[data-preset]').forEach((button) => {
            button.classList.remove('tool-tab-active', 'border-indigo-300', 'text-indigo-600');
        });
    };

    const markPasswordPreset = (key) => {
        root.querySelectorAll('[data-preset]').forEach((button) => {
            const active = button.dataset.preset === key;

            button.classList.toggle('tool-tab-active', active);
            button.classList.toggle('border-indigo-300', active);
            button.classList.toggle('text-indigo-600', active);
        });
    };

    const generatePasswordList = () => {
        try {
            const list = generatePasswords(passwordOptions());

            passwordListBox.replaceChildren();

            list.forEach((password, index) => {
                const row = document.createElement('div');
                row.className = 'flex items-center gap-2 rounded-xl bg-slate-50 px-3 py-2';

                const order = document.createElement('span');
                order.className = 'shrink-0 text-[11px] text-slate-400';
                order.textContent = String(index + 1).padStart(2, '0');

                const code = document.createElement('code');
                code.className = 'min-w-0 flex-1 break-all font-mono text-sm text-slate-700';
                code.textContent = password;

                const copy = document.createElement('button');
                copy.type = 'button';
                copy.className = 'tool-chip shrink-0';
                copy.textContent = '复制';
                copy.addEventListener('click', () => copyText(password, '已复制该密码'));

                row.append(order, code, copy);
                passwordListBox.append(row);
            });

            find('pwd-output').textContent = list.join('\n');

            const strength = passwordStrength(list[0]);
            const label = find('pwd-strength');
            label.textContent = `首条强度：${strength.label}`;
            label.className = `text-xs font-medium ${strength.tone}`;

            const bar = find('pwd-strength-bar');
            bar.className = `h-full rounded-full transition-all duration-300 ${PASSWORD_STRENGTH_TONES[strength.tone] ?? 'bg-slate-300'}`;
            bar.style.width = `${strength.percent}%`;

            showFeedback(find('pwd-status'), `已生成 ${list.length} 个密码，每类所选字符至少出现一次。`, 'ok');
        } catch (error) {
            passwordListBox.replaceChildren();
            find('pwd-output').textContent = '';
            showFeedback(find('pwd-status'), error.message);
        }
    };

    root.querySelectorAll('[data-preset]').forEach((button) => {
        button.addEventListener('click', () => {
            const preset = PASSWORD_PRESETS.find((item) => item.key === button.dataset.preset);

            if (! preset) {
                return;
            }

            passwordLength.value = String(preset.length);
            find('pwd-lower').checked = preset.lower;
            find('pwd-upper').checked = preset.upper;
            find('pwd-digits').checked = preset.digits;
            find('pwd-symbols').checked = preset.symbols;

            find('pwd-length-label').textContent = `${passwordLength.value} 位`;
            markPasswordPreset(preset.key);
            generatePasswordList();
        });
    });

    passwordLength.addEventListener('input', () => {
        find('pwd-length-label').textContent = `${passwordLength.value} 位`;
        clearPasswordPreset();
        generatePasswordList();
    });

    ['pwd-count', 'pwd-lower', 'pwd-upper', 'pwd-digits', 'pwd-symbols', 'pwd-exclude'].forEach((id) => {
        find(id).addEventListener('change', () => {
            clearPasswordPreset();
            generatePasswordList();
        });
    });

    find('pwd-generate').addEventListener('click', generatePasswordList);

    /* ---------------- 随机字符串 ---------------- */
    const generateRandomString = () => {
        try {
            const value = randomString(Number(find('rand-length').value), find('rand-charset').value);
            find('rand-output').textContent = value;
            showFeedback(find('rand-status'), `已生成 ${[...value].length} 位随机字符串。`, 'ok');
        } catch (error) {
            showFeedback(find('rand-status'), error.message);
        }
    };

    find('rand-generate').addEventListener('click', generateRandomString);

    /* ---------------- 占位文本 ---------------- */
    const loremType = find('lorem-type');
    const loremSize = find('lorem-size');

    const syncLoremLabel = () => {
        const english = loremType.value === 'en';
        find('lorem-size-label').textContent = english ? '每段单词数' : '每段句子数';
        loremSize.value = english ? 40 : 4;
        loremSize.min = english ? 10 : 1;
    };

    const generateLorem = () => {
        const paragraphs = Number(find('lorem-paragraphs').value);
        const size = Number(loremSize.value);

        find('lorem-output').textContent =
            loremType.value === 'en' ? loremParagraphs(paragraphs, size) : chineseParagraphs(paragraphs, size);

        showFeedback(find('lorem-status'), `已生成 ${paragraphs} 段占位文本。`, 'ok');
    };

    loremType.addEventListener('change', () => {
        syncLoremLabel();
        generateLorem();
    });

    loremSize.addEventListener('input', generateLorem);
    find('lorem-generate').addEventListener('click', generateLorem);

    /* ---------------- 时间戳 ---------------- */
    const tick = () => {
        const now = new Date();
        find('now-seconds').textContent = String(toTimestamp(now, 'second'));
        find('now-milliseconds').textContent = String(now.getTime());
    };

    tick();
    setInterval(tick, 1000);

    const convertTimestamp = () => {
        const value = find('ts-input').value.trim();
        const output = find('ts-output');

        if (!value) {
            output.textContent = '';

            return;
        }

        try {
            const date = parseTimestamp(value, find('ts-unit').value);

            output.textContent = [
                `本地时间    ${formatDateTime(date)}`,
                `UTC 时间    ${formatDateTime(date, true)}`,
                `ISO 8601    ${date.toISOString()}`,
                `星期        ${WEEKDAYS[date.getDay()]}`,
                `相对现在    ${relativeTime(date)}`,
            ].join('\n');

            showFeedback(find('ts-status'), '转换完成。', 'ok');
        } catch (error) {
            output.textContent = '';
            showFeedback(find('ts-status'), error.message);
        }
    };

    find('ts-input').addEventListener('input', debounce(convertTimestamp, 250));
    find('ts-unit').addEventListener('change', convertTimestamp);

    const dateInput = find('dt-input');
    const convertDate = () => {
        const output = find('dt-output');

        if (!dateInput.value) {
            output.textContent = '';

            return;
        }

        const date = new Date(dateInput.value);

        if (Number.isNaN(date.getTime())) {
            showFeedback(find('dt-status'), '日期格式不正确。');

            return;
        }

        output.textContent = [
            `秒      ${toTimestamp(date, 'second')}`,
            `毫秒    ${date.getTime()}`,
            `UTC     ${formatDateTime(date, true)}`,
        ].join('\n');

        showFeedback(find('dt-status'), '转换完成。', 'ok');
    };

    dateInput.addEventListener('input', convertDate);

    /* ---------------- 颜色 ---------------- */
    const colorText = find('color-text');
    const colorPicker = find('color-picker');
    const colorSwatch = find('color-swatch');

    const applyColor = (source) => {
        try {
            const info = describeColor(source);

            find('color-output').textContent = [
                `HEX    ${info.hex}`,
                `RGB    ${info.rgb}`,
                `HSL    ${info.hsl}`,
            ].join('\n');

            colorPicker.value = info.hex;
            colorSwatch.style.backgroundColor = info.hex;
            find('color-status').classList.add('hidden');
        } catch (error) {
            find('color-output').textContent = '';
            showFeedback(find('color-status'), error.message);
        }
    };

    colorPicker.addEventListener('input', () => {
        colorText.value = colorPicker.value;
        applyColor(colorPicker.value);
    });

    colorText.addEventListener('input', debounce(() => applyColor(colorText.value), 250));

    /* ---------------- 进制 ---------------- */
    const convertBaseValue = () => {
        try {
            find('base-output').textContent = convertBase(
                find('base-value').value,
                find('base-from').value,
                find('base-to').value,
            );
            find('base-status').classList.add('hidden');
        } catch (error) {
            find('base-output').textContent = '';
            showFeedback(find('base-status'), error.message);
        }
    };

    ['base-value', 'base-from', 'base-to'].forEach((id) => {
        find(id).addEventListener('input', debounce(convertBaseValue, 200));
        find(id).addEventListener('change', convertBaseValue);
    });

    // 初始状态（随机密码的默认设置与「强」预设一致）
    syncLoremLabel();
    generateUuid();
    markPasswordPreset('strong');
    generatePasswordList();
    generateRandomString();
    generateLorem();
    convertTimestamp();
    convertDate();
    applyColor(colorPicker.value);
    convertBaseValue();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
