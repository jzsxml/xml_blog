import {
    CHARSETS,
    AMBIGUOUS,
    drawLots,
    nanoid,
    objectId,
    randomNumbers,
    randomString,
    rollDice,
    shortId,
    ulid,
    uuidV4,
    uuidV7,
} from './lib/random-utils.js';
import { copyText, debounce, initTabs, initToolkit, showFeedback, toast } from './shared.js';

const LETTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

/** 字符集大小 → 密码熵（bit），用于粗略评估强度 */
function entropyOf(charsetSize, length) {
    if (charsetSize <= 1) {
        return 0;
    }

    return length * Math.log2(charsetSize);
}

function strengthOf(bits) {
    if (bits < 40) {
        return { label: '弱', className: 'text-rose-600', bar: 'w-1/4 bg-rose-400' };
    }

    if (bits < 60) {
        return { label: '一般', className: 'text-amber-600', bar: 'w-2/4 bg-amber-400' };
    }

    if (bits < 90) {
        return { label: '强', className: 'text-emerald-600', bar: 'w-3/4 bg-emerald-500' };
    }

    return { label: '非常强', className: 'text-emerald-700', bar: 'w-full bg-emerald-500' };
}

function chip(text) {
    const element = document.createElement('span');
    element.className = 'rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs text-slate-600';
    element.textContent = text;

    return element;
}

function row(value) {
    const wrapper = document.createElement('div');
    wrapper.className = 'flex items-center gap-2 rounded-xl bg-slate-50 px-3 py-2';

    const code = document.createElement('code');
    code.className = 'min-w-0 flex-1 break-all font-mono text-sm text-slate-700';
    code.textContent = value;

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'tool-chip shrink-0';
    button.textContent = '复制';
    button.addEventListener('click', () => copyText(value, '已复制'));

    wrapper.append(code, button);

    return wrapper;
}

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();
    initTabs();

    const find = (id) => root.querySelector(`#${id}`);

    /* --------------------------- 随机数生成器 --------------------------- */
    const runNumbers = () => {
        try {
            const values = randomNumbers({
                min: find('rn-min').value,
                max: find('rn-max').value,
                count: find('rn-count').value,
                decimals: find('rn-decimals').value,
                unique: find('rn-unique').checked,
                sort: find('rn-sort').value,
            });

            find('rn-output').textContent = values.join('\n');

            const list = find('rn-list');
            list.replaceChildren();

            values.slice(0, 200).forEach((value, index) => {
                const label = find('rn-letter').checked ? `${LETTERS[index % 26]}${index >= 26 ? Math.floor(index / 26) : ''}: ` : '';

                list.append(chip(`${label}${value}`));
            });

            if (values.length > 200) {
                list.append(chip(`…… 共 ${values.length} 个，仅预览前 200 个`));
            }

            showFeedback(
                find('rn-status'),
                `已生成 ${values.length} 个随机数（范围 ${find('rn-min').value} ~ ${find('rn-max').value}${find('rn-unique').checked ? '，不重复' : ''}）。`,
                'ok',
            );
        } catch (error) {
            find('rn-output').textContent = '';
            find('rn-list').replaceChildren();
            showFeedback(find('rn-status'), error.message);
        }
    };

    find('rn-generate').addEventListener('click', runNumbers);
    ['rn-min', 'rn-max', 'rn-count', 'rn-decimals', 'rn-unique', 'rn-letter', 'rn-sort'].forEach((id) => {
        find(id).addEventListener('change', runNumbers);
    });

    /* ------------------------- 随机字符串 / 密码 ------------------------- */
    const currentCharset = () => {
        const sets = ['rs-lower', 'rs-upper', 'rs-digits', 'rs-symbol']
            .filter((id) => find(id).checked)
            .map((id) => ({ 'rs-lower': 'lower', 'rs-upper': 'upper', 'rs-digits': 'digits', 'rs-symbol': 'symbol' }[id]));
        const custom = find('rs-custom').value.trim();
        let charset = sets.map((key) => CHARSETS[key]).join('') + custom;

        if (find('rs-ambiguous').checked) {
            charset = charset.replace(AMBIGUOUS, '');
        }

        return { sets, charset: [...new Set(charset)].join('') };
    };

    const runStrings = () => {
        try {
            const count = Math.min(Math.max(Number(find('rs-count').value) || 1, 1), 100);
            const length = Number(find('rs-length').value);
            const { sets, charset } = currentCharset();
            const list = Array.from({ length: count }, () => randomString(length, {
                sets,
                custom: find('rs-custom').value,
                excludeAmbiguous: find('rs-ambiguous').checked,
                requireEach: find('rs-require').checked,
            }));

            const container = find('rs-list');
            container.replaceChildren(...list.map((value) => row(value)));
            find('rs-output').textContent = list.join('\n');

            const bits = entropyOf(charset.length, length);
            const strength = strengthOf(bits);
            const box = find('rs-strength');
            box.className = 'mt-3 rounded-xl bg-slate-50 p-3';
            box.replaceChildren();

            const head = document.createElement('p');
            head.className = `text-xs font-medium ${strength.className}`;
            head.textContent = `字符集 ${charset.length} 种 · 熵约 ${bits.toFixed(1)} bit · 强度：${strength.label}`;

            const track = document.createElement('div');
            track.className = 'mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-200';

            const bar = document.createElement('div');
            bar.className = `h-full rounded-full ${strength.bar}`;
            track.append(bar);

            box.append(head, track);
            box.classList.remove('hidden');

            showFeedback(find('rs-status'), `已生成 ${list.length} 条，长度 ${length} 位。`, 'ok');
        } catch (error) {
            find('rs-list').replaceChildren();
            find('rs-output').textContent = '';
            find('rs-strength').classList.add('hidden');
            showFeedback(find('rs-status'), error.message);
        }
    };

    find('rs-length').addEventListener('input', () => {
        find('rs-length-label').textContent = find('rs-length').value;
        runStrings();
    });

    ['rs-count', 'rs-lower', 'rs-upper', 'rs-digits', 'rs-symbol', 'rs-ambiguous', 'rs-require', 'rs-custom'].forEach((id) => {
        find(id).addEventListener('input', debounce(runStrings, 250));
        find(id).addEventListener('change', runStrings);
    });

    find('rs-generate').addEventListener('click', runStrings);

    /* ------------------------------ ID 生成 ------------------------------ */
    const runIds = () => {
        try {
            const type = find('id-type').value;
            const count = Math.min(Math.max(Number(find('id-count').value) || 1, 1), 1000);
            const size = Number(find('id-size').value);
            const upper = find('id-upper').checked;
            const hyphens = find('id-hyphen').checked;

            const list = Array.from({ length: count }, () => {
                switch (type) {
                    case 'uuid7':
                        return uuidV7({ upper });
                    case 'ulid':
                        return upper ? ulid().toUpperCase() : ulid();
                    case 'nanoid':
                        return nanoid(size);
                    case 'objectid':
                        return upper ? objectId().toUpperCase() : objectId();
                    case 'short':
                        return upper ? shortId(size).toUpperCase() : shortId(size);
                    default:
                        return uuidV4({ upper, hyphens });
                }
            });

            find('id-output').textContent = list.join('\n');
            showFeedback(find('id-status'), `已生成 ${list.length} 个 ${find('id-type').selectedOptions[0]?.textContent ?? ''}。`, 'ok');
        } catch (error) {
            find('id-output').textContent = '';
            showFeedback(find('id-status'), error.message);
        }
    };

    find('id-generate').addEventListener('click', runIds);
    ['id-type', 'id-size', 'id-count', 'id-upper', 'id-hyphen'].forEach((id) => {
        find(id).addEventListener('change', runIds);
    });

    /* ---------------------------- 抽签与洗牌 ---------------------------- */
    const runDraw = () => {
        try {
            const result = drawLots(find('draw-list').value, find('draw-count').value);

            find('draw-result').replaceChildren(...result.winners.map((value) => chip(value)));
            find('draw-output').textContent = result.winners.join('\n');

            showFeedback(
                find('draw-status'),
                `从 ${result.total} 个候选中共抽出 ${result.size} 个，抽签结果不重复。`,
                'ok',
            );
        } catch (error) {
            find('draw-result').replaceChildren();
            find('draw-output').textContent = '';
            showFeedback(find('draw-status'), error.message);
        }
    };

    find('draw-run').addEventListener('click', runDraw);

    find('draw-shuffle').addEventListener('click', () => {
        try {
            const result = drawLots(find('draw-list').value, Number.MAX_SAFE_INTEGER);

            find('draw-result').replaceChildren(...result.winners.map((value) => chip(value)));
            find('draw-output').textContent = result.winners.join('\n');
            toast(`已洗牌 ${result.total} 项`);
            showFeedback(find('draw-status'), '洗牌完成，顺序已完全打乱。', 'ok');
        } catch (error) {
            showFeedback(find('draw-status'), error.message);
        }
    });

    const runDice = () => {
        try {
            const result = rollDice({ count: find('dice-count').value, sides: find('dice-sides').value });
            const box = find('dice-result');
            box.className = 'mt-3 space-y-2';

            const line = document.createElement('div');
            line.className = 'flex flex-wrap gap-2';
            result.values.forEach((value) => line.append(chip(String(value))));

            const summary = document.createElement('p');
            summary.className = 'text-sm text-slate-600';
            summary.textContent = `合计 ${result.sum} · 平均 ${result.average.toFixed(2)} · 共 ${result.values.length} 颗`;

            box.replaceChildren(line, summary);
        } catch (error) {
            find('dice-result').replaceChildren();
            toast(error.message, 'error');
        }
    };

    find('dice-run').addEventListener('click', runDice);

    runNumbers();
    runStrings();
    runIds();
    runDice();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
