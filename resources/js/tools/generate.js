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
import { debounce, initTabs, initToolkit, showFeedback } from './shared.js';

const WEEKDAYS = ['日', '一', '二', '三', '四', '五', '六'];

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

    const generatePasswordList = () => {
        try {
            const list = generatePasswords({
                length: Number(passwordLength.value),
                count: Number(find('pwd-count').value),
                lower: find('pwd-lower').checked,
                upper: find('pwd-upper').checked,
                digits: find('pwd-digits').checked,
                symbols: find('pwd-symbols').checked,
                excludeAmbiguous: find('pwd-exclude').checked,
            });

            find('pwd-output').textContent = list.join('\n');

            const strength = passwordStrength(list[0]);
            const label = find('pwd-strength');
            label.textContent = `强度：${strength.label}`;
            label.className = `text-xs font-medium ${strength.tone}`;

            showFeedback(find('pwd-status'), `已生成 ${list.length} 个密码，每类所选字符至少出现一次。`, 'ok');
        } catch (error) {
            showFeedback(find('pwd-status'), error.message);
        }
    };

    passwordLength.addEventListener('input', () => {
        find('pwd-length-label').textContent = `${passwordLength.value} 位`;
    });

    find('pwd-generate').addEventListener('click', generatePasswordList);
    ['pwd-count', 'pwd-lower', 'pwd-upper', 'pwd-digits', 'pwd-symbols', 'pwd-exclude'].forEach((id) => {
        find(id).addEventListener('change', generatePasswordList);
    });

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

    // 初始状态
    syncLoremLabel();
    generateUuid();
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
