import {
    BASE_OPTIONS,
    binaryReverse,
    chmodFromOctal,
    chmodFromSymbolic,
    complements,
    countDuplicates,
    describeBases,
    endianSwap,
    floatToIeee,
    groupBinary,
    ieeeToFloat,
    modPow,
    processNumberList,
    screenPpi,
    toBase,
} from './lib/number-utils.js';
import { copyText, debounce, initSamples, initTabs, initToolkit, showFeedback } from './shared.js';

/** 数字卡片：标签 + 等宽数值 */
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

/** 一行「标签 — 值」，值可选复制按钮 */
function valueRow(label, value, { copy = false } = {}) {
    const row = document.createElement('div');
    row.className = 'flex flex-wrap items-center gap-2 rounded-xl bg-slate-50 px-3 py-2';

    const title = document.createElement('span');
    title.className = 'w-24 shrink-0 text-xs text-slate-400';
    title.textContent = label;

    const content = document.createElement('code');
    content.className = 'min-w-0 flex-1 break-all font-mono text-[13px] text-slate-700';
    content.textContent = value;

    row.append(title, content);

    if (copy && value) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'tool-chip shrink-0';
        button.textContent = '复制';
        button.addEventListener('click', () => copyText(value));
        row.append(button);
    }

    return row;
}

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();
    initTabs();
    initSamples({
        big: '123456789012345678901234567890123456789',
    });

    const find = (id) => root.querySelector(`#${id}`);

    /* ------------------------------ 进制转换 ------------------------------ */
    const baseFrom = find('base-from');
    const baseTo = find('base-to');

    BASE_OPTIONS.forEach(([value, label]) => {
        baseFrom.add(new Option(label, String(value)));
        baseTo.add(new Option(label, String(value)));
    });

    baseFrom.value = '10';
    baseTo.value = '16';

    const runBase = () => {
        const all = find('base-all');

        try {
            const value = find('base-value').value;
            const from = Number(baseFrom.value);
            const to = Number(baseTo.value);
            const result = describeBases(value, from);
            const hit = result.find((item) => item.base === to);

            find('base-output').textContent = hit ? hit.value : '';

            all.replaceChildren();
            result.forEach((item) => all.append(valueRow(item.label, item.value, { copy: true })));

            find('base-status').classList.add('hidden');
        } catch (error) {
            find('base-output').textContent = '';
            all.replaceChildren();
            showFeedback(find('base-status'), error.message);
        }
    };

    ['base-value', 'base-from', 'base-to'].forEach((id) => {
        find(id).addEventListener('input', debounce(runBase, 200));
        find(id).addEventListener('change', runBase);
    });

    /* ------------------------------ IEEE 754 ------------------------------ */
    const runFloat = () => {
        try {
            const bits = Number(find('float-bits').value);
            const info = floatToIeee(find('float-value').value, bits);

            find('float-layout').replaceChildren(
                ...[
                    ['符号位 sign', info.sign],
                    ['阶码 exponent', `${info.exponent}（十进制 ${info.exponentValue}，实际指数 ${info.unbiased}）`],
                    ['尾数 mantissa', info.mantissa],
                    ['十六进制', info.hex],
                    ['分类', info.kind],
                ].map(([label, value]) => valueRow(label, value, { copy: false })),
            );

            find('float-detail').textContent = [
                `值          ${info.value}`,
                `位宽        ${info.bits} 位`,
                `位布局      ${info.sign} ${info.exponent} ${info.mantissa}`,
                `按 4 位分组 ${groupBinary(info.binary)}`,
                `十六进制    ${info.hex}`,
                `实际指数    ${info.unbiased}`,
                `分类        ${info.kind}`,
                bits === 32 ? `32 位可精确表示  ${info.precise}` : '',
            ].filter(Boolean).join('\n');

            const status = bits === 32 && ! info.precise && Number.isFinite(info.value)
                ? '该十进制数在 32 位单精度下无法精确表示，已按 IEEE 754 就近舍入。'
                : `已按 IEEE 754 ${bits} 位标准编码。`;

            showFeedback(find('float-status'), status, 'ok');
        } catch (error) {
            find('float-layout').replaceChildren();
            find('float-detail').textContent = '';
            showFeedback(find('float-status'), error.message);
        }
    };

    find('float-bits').addEventListener('change', runFloat);
    find('float-value').addEventListener('input', debounce(runFloat, 250));

    const runFloatReverse = () => {
        const box = find('float-reverse-result');
        const text = find('float-reverse').value.trim();

        if (! text) {
            box.replaceChildren();

            return;
        }

        try {
            const bits = Number(find('float-bits').value);
            const info = ieeeToFloat(text, bits);

            box.replaceChildren(
                valueRow('十进制', Number.isFinite(info.value) ? String(info.value) : String(info.value)),
                valueRow('JavaScript', String(info.value)),
            );
        } catch (error) {
            box.replaceChildren();
            showFeedback(find('float-status'), error.message);
        }
    };

    find('float-reverse').addEventListener('input', debounce(runFloatReverse, 250));

    /* --------------------------- 原码 / 反码 / 补码 --------------------------- */
    const runComplements = () => {
        try {
            const info = complements(find('comp-value').value, Number(find('comp-bits').value));

            find('comp-result').replaceChildren(
                valueRow('原码', groupBinary(info.source)),
                valueRow('反码', groupBinary(info.ones)),
                valueRow('补码', groupBinary(info.twos)),
                valueRow('无符号值', info.unsigned.toString()),
                valueRow('取值范围', info.range),
            );

            find('comp-status').classList.add('hidden');
        } catch (error) {
            find('comp-result').replaceChildren();
            showFeedback(find('comp-status'), error.message);
        }
    };

    ['comp-value', 'comp-bits'].forEach((id) => {
        find(id).addEventListener('input', debounce(runComplements, 200));
        find(id).addEventListener('change', runComplements);
    });

    /* -------------------------------- chmod -------------------------------- */
    const runChmod = () => {
        const box = find('chmod-result');

        try {
            const octal = chmodFromOctal(find('chmod-octal').value);
            const symbolic = chmodFromSymbolic(find('chmod-symbolic').value);

            box.replaceChildren(
                valueRow('符号表示', octal.symbolic),
                valueRow('八进制', octal.octal),
                valueRow('十进制', octal.short),
                valueRow('命令示例', octal.command),
                valueRow('特殊位', octal.special),
                valueRow('符号 → 八进制', symbolic.normalized),
            );

            octal.items.forEach((item) => {
                box.append(valueRow(item.who, `${item.symbol} · ${item.desc}`));
            });

            find('chmod-status').classList.add('hidden');
        } catch (error) {
            box.replaceChildren();
            showFeedback(find('chmod-status'), error.message);
        }
    };

    ['chmod-octal', 'chmod-symbolic'].forEach((id) => {
        find(id).addEventListener('input', debounce(runChmod, 250));
    });

    /* ------------------------------- 屏幕 PPI ------------------------------- */
    const runPpi = () => {
        try {
            const info = screenPpi({
                width: find('ppi-width').value,
                height: find('ppi-height').value,
                diagonal: find('ppi-diagonal').value,
            });

            const box = find('ppi-result');
            box.className = 'mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4';
            box.replaceChildren(
                statCard('PPI', info.ppi.toFixed(1)),
                statCard('点距', `${info.dotPitch.toFixed(3)} mm`),
                statCard('宽高比', info.ratio),
                statCard('对角线', `${info.diagonalPx.toFixed(0)} px`),
                statCard('总像素', `${info.megapixels.toFixed(2)} MP`),
                statCard('物理宽度', `${info.physical.width} in`),
                statCard('物理高度', `${info.physical.height} in`),
            );

            find('ppi-status').classList.add('hidden');
        } catch (error) {
            find('ppi-result').replaceChildren();
            showFeedback(find('ppi-status'), error.message);
        }
    };

    ['ppi-width', 'ppi-height', 'ppi-diagonal'].forEach((id) => {
        find(id).addEventListener('input', debounce(runPpi, 250));
    });

    /* ------------------------------- 大小端 ------------------------------- */
    const runEndian = () => {
        try {
            const info = endianSwap(find('endian-value').value, { unit: Number(find('endian-unit').value) });

            find('endian-result').replaceChildren(
                valueRow('原始字节', info.bytes),
                valueRow('大端（高位在前）', info.bigEndian),
                valueRow('小端（低位在前）', info.littleEndian),
                valueRow('按单位整体交换', info.unitSwapped),
                valueRow('字节数', `${info.byteCount} 字节`),
            );

            find('endian-status').classList.add('hidden');
        } catch (error) {
            find('endian-result').replaceChildren();
            showFeedback(find('endian-status'), error.message);
        }
    };

    ['endian-value', 'endian-unit'].forEach((id) => {
        find(id).addEventListener('input', debounce(runEndian, 200));
        find(id).addEventListener('change', runEndian);
    });

    /* ------------------------------ 二进制逆序 ------------------------------ */
    const runReverse = () => {
        try {
            const info = binaryReverse(find('reverse-value').value, Number(find('reverse-bits').value));

            find('reverse-result').replaceChildren(
                valueRow('原始（补足位宽）', info.source),
                valueRow('逆序结果', info.reversed),
                valueRow('按字节', info.bytes),
                valueRow('原十进制', info.decimal),
                valueRow('逆序十进制', info.reversedDecimal),
                valueRow('十六进制', `${info.hex} → ${info.reversedHex}`),
                valueRow('1 的个数', String(info.onesCount)),
            );

            find('reverse-status').classList.add('hidden');
        } catch (error) {
            find('reverse-result').replaceChildren();
            showFeedback(find('reverse-status'), error.message);
        }
    };

    ['reverse-value', 'reverse-bits'].forEach((id) => {
        find(id).addEventListener('input', debounce(runReverse, 200));
        find(id).addEventListener('change', runReverse);
    });

    /* -------------------------------- 模幂 -------------------------------- */
    const runPow = () => {
        try {
            const info = modPow(find('pow-base').value, find('pow-exponent').value, find('pow-modulus').value);

            find('pow-output').textContent = info.result;
            showFeedback(
                find('pow-status'),
                `${info.base} ^ ${info.exponent} mod ${info.modulus} = ${info.result}（快速幂计算，指数可为超大整数）`,
                'ok',
            );
        } catch (error) {
            find('pow-output').textContent = '';
            showFeedback(find('pow-status'), error.message);
        }
    };

    ['pow-base', 'pow-exponent', 'pow-modulus'].forEach((id) => {
        find(id).addEventListener('input', debounce(runPow, 250));
    });

    /* ------------------------------ 数字排序 ------------------------------ */
    const runList = () => {
        const options = {
            numeric: find('list-numeric').checked,
            desc: find('list-desc').checked,
            unique: find('list-unique').checked,
            trim: find('list-trim').checked,
        };

        const result = processNumberList(find('list-input').value, options);
        find('list-output').textContent = result.text;

        const stats = find('list-stats');
        const rows = [
            ['行数', String(result.count)],
            ['重复行', String(result.duplicates)],
            ['去重后', String(new Set(result.lines).size)],
        ];

        if (result.stats) {
            rows.push(
                ['最小', String(result.stats.min)],
                ['最大', String(result.stats.max)],
                ['总和', String(result.stats.sum)],
                ['平均', String(Number(result.stats.average.toFixed(6)))],
                ['中位数', String(result.stats.median)],
            );
        }

        stats.replaceChildren(...rows.map(([label, value]) => statCard(label, value)));

        const duplicates = countDuplicates(find('list-input').value, { trim: options.trim });

        if (duplicates.duplicated) {
            showFeedback(
                find('list-status'),
                `共 ${duplicates.total} 行，有 ${duplicates.duplicated} 个内容出现了多次，最高频：${duplicates.rows[0].value}（${duplicates.rows[0].count} 次）`,
                'ok',
            );
        } else {
            find('list-status').classList.add('hidden');
        }
    };

    ['list-input', 'list-numeric', 'list-desc', 'list-unique', 'list-trim'].forEach((id) => {
        find(id).addEventListener('input', debounce(runList, 200));
        find(id).addEventListener('change', runList);
    });

    runBase();
    runFloat();
    runFloatReverse();
    runComplements();
    runChmod();
    runPpi();
    runEndian();
    runReverse();
    runPow();
    runList();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
