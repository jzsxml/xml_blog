import {
    EMOJI_GROUPS,
    SYMBOL_GROUPS,
    asciiTable,
    batchUrls,
    buildUrl,
    describeChar,
    gbkTable,
    jsonToParams,
    parseUrl,
    searchChar,
    unicodeTable,
} from './lib/webcodec-utils.js';
import { copyText, debounce, initSamples, initTabs, initToolkit, showFeedback } from './shared.js';

const SAMPLE_URL = 'https://example.com/search?q=%E5%9C%A8%E7%BA%BF%E5%B7%A5%E5%85%B7&page=2&tag=php&tag=laravel&debug=';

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

function renderTable(container, headers, rows, { empty = '没有数据' } = {}) {
    container.replaceChildren();

    if (! rows.length) {
        const tip = document.createElement('p');
        tip.className = 'text-sm text-slate-400';
        tip.textContent = empty;
        container.append(tip);

        return;
    }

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

        row.forEach((value, index) => {
            const cell = document.createElement('td');
            cell.className = index <= 1
                ? 'border-b border-slate-100 px-3 py-1.5 font-mono text-slate-700'
                : 'border-b border-slate-100 px-3 py-1.5 text-slate-600';
            cell.textContent = value;
            line.append(cell);
        });

        tbody.append(line);
    });

    table.append(tbody);
    container.append(table);
}

function renderGroups(container, groups) {
    container.replaceChildren();

    groups.forEach((group) => {
        const block = document.createElement('div');

        const title = document.createElement('p');
        title.className = 'text-xs font-semibold text-slate-500';
        title.textContent = group.title;

        const list = document.createElement('div');
        list.className = 'mt-2 flex flex-wrap gap-1.5';

        group.items.forEach((item) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'grid h-9 min-w-9 place-items-center rounded-lg border border-slate-200 bg-white px-2 text-base transition hover:border-indigo-300 hover:text-indigo-600';
            button.textContent = item;
            button.addEventListener('click', () => copyText(item, `已复制 ${item}`));
            list.append(button);
        });

        block.append(title, list);
        container.append(block);
    });
}

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();
    initTabs();
    initSamples({ url: SAMPLE_URL });

    const find = (id) => root.querySelector(`#${id}`);

    /* ---------------------------- URL 参数解析 ---------------------------- */
    const runUrlParse = () => {
        const text = find('url-input').value.trim();

        if (! text) {
            find('url-summary').replaceChildren();
            find('url-params').replaceChildren();
            find('url-json').textContent = '';
            find('url-status').classList.add('hidden');

            return;
        }

        try {
            const result = parseUrl(text);

            const summary = [];

            if (result.base) {
                summary.push(
                    statCard('协议', `${result.base.protocol}://`),
                    statCard('主机', result.base.host),
                    statCard('端口', result.base.port),
                    statCard('路径', result.base.path || '/'),
                );

                if (result.base.hash) {
                    summary.push(statCard('锚点', result.base.hash));
                }
            }

            summary.push(
                statCard('参数个数', String(result.count)),
                statCard('重复键', result.duplicates.length ? result.duplicates.join('、') : '无'),
            );

            find('url-summary').replaceChildren(...summary);

            renderTable(
                find('url-params'),
                ['#', '参数名', '参数值（已解码）', '编码形式'],
                result.params.map((param) => [String(param.index), param.key, param.decoded, param.encoded]),
                { empty: '没有查询参数' },
            );

            find('url-json').textContent = result.json;
            showFeedback(find('url-status'), result.summary, 'ok');
        } catch (error) {
            find('url-summary').replaceChildren();
            find('url-params').replaceChildren();
            find('url-json').textContent = '';
            showFeedback(find('url-status'), error.message);
        }
    };

    find('url-input').addEventListener('input', debounce(runUrlParse, 250));

    /* --------------------------- JSON ↔ 参数 --------------------------- */
    const runToQuery = () => {
        try {
            const options = { encode: find('param-encode').checked, sort: find('param-sort').checked };
            const built = buildUrl(find('param-base').value, find('param-json').value, options);

            find('param-query').value = built.query;
            find('param-link').textContent = built.url;
            showFeedback(find('param-status'), `已转换为 ${built.count} 个查询参数。`, 'ok');
        } catch (error) {
            find('param-link').textContent = '';
            showFeedback(find('param-status'), error.message);
        }
    };

    const runToJson = () => {
        try {
            const result = parseUrl(find('param-query').value);
            find('param-json').value = result.json;
            showFeedback(find('param-status'), `已从 ${result.count} 个查询参数还原 JSON。`, 'ok');
        } catch (error) {
            showFeedback(find('param-status'), error.message);
        }
    };

    find('param-to-query').addEventListener('click', runToQuery);
    find('param-to-json').addEventListener('click', runToJson);
    ['param-json', 'param-base'].forEach((id) => find(id).addEventListener('input', debounce(runToQuery, 350)));
    ['param-encode', 'param-sort'].forEach((id) => find(id).addEventListener('change', runToQuery));
    find('param-query').addEventListener('input', debounce(() => {
        find('param-link').textContent = '';
    }, 250));

    /* ---------------------------- 批量生成链接 ---------------------------- */
    const runBatch = () => {
        try {
            const result = batchUrls(find('batch-template').value, {
                values: find('batch-values').value,
                start: find('batch-start').value,
                end: find('batch-end').value,
                pad: find('batch-pad').value,
            });

            find('batch-output').textContent = result.text;
            showFeedback(find('batch-status'), `共生成 ${result.count} 条链接。`, 'ok');
        } catch (error) {
            find('batch-output').textContent = '';
            showFeedback(find('batch-status'), error.message);
        }
    };

    find('batch-run').addEventListener('click', runBatch);
    ['batch-template', 'batch-values'].forEach((id) => find(id).addEventListener('input', debounce(runBatch, 350)));
    ['batch-start', 'batch-end', 'batch-pad'].forEach((id) => find(id).addEventListener('change', runBatch));

    /* ---------------------------- 字符编码详情 ---------------------------- */
    const runChar = () => {
        const text = find('char-input').value.trim();

        if (! text) {
            find('char-result').replaceChildren();

            return;
        }

        try {
            const result = searchChar(text);

            renderTable(
                find('char-result'),
                ['字符', '码点', '十进制', 'UTF-8', 'UTF-16', 'GBK'],
                result.rows.map((row) => [row.char, row.codePoint, row.decimal, row.utf8, row.utf16, row.gbk]),
            );

            const detail = text.length === 1 ? describeChar(text) : null;

            find('char-status').classList.add('hidden');

            if (detail) {
                const tags = [
                    detail.isCjk ? 'CJK 汉字' : null,
                    detail.isEmoji ? 'Emoji / 符号区' : null,
                    `HTML 实体 ${detail.html}`,
                    `HTML 十六进制 ${detail.htmlHex}`,
                    `JS 转义 ${detail.js}`,
                ].filter(Boolean);

                const box = document.createElement('div');
                box.className = 'mt-3 flex flex-wrap gap-2';
                tags.forEach((tag) => {
                    const span = document.createElement('span');
                    span.className = 'rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-500';
                    span.textContent = tag;
                    box.append(span);
                });

                find('char-result').append(box);
            }
        } catch (error) {
            find('char-result').replaceChildren();
            showFeedback(find('char-status'), error.message);
        }
    };

    find('char-input').addEventListener('input', debounce(runChar, 250));

    /* ------------------------------ ASCII 表 ------------------------------ */
    const runAscii = () => {
        try {
            const result = asciiTable(find('ascii-from').value, find('ascii-to').value);

            renderTable(
                find('ascii-table'),
                ['字符', '十进制', '十六进制', '二进制', '八进制', 'HTML', '说明'],
                result.rows.map((row) => [row.char || '（控制符）', String(row.decimal), row.hex, row.binary, row.octal, row.html, row.name]),
            );

            find('ascii-output').textContent = result.rows
                .map((row) => `${row.char}\t${row.decimal}\t${row.hex}\t${row.binary}\t${row.html}\t${row.name}`)
                .join('\n');
        } catch (error) {
            renderTable(find('ascii-table'), [], [], { empty: error.message });
        }
    };

    find('ascii-run').addEventListener('click', runAscii);
    ['ascii-from', 'ascii-to'].forEach((id) => find(id).addEventListener('change', runAscii));

    /* ----------------------------- Unicode 表 ----------------------------- */
    const runUnicode = () => {
        try {
            const result = unicodeTable(find('unicode-start').value, find('unicode-count').value);

            renderTable(
                find('unicode-table'),
                ['字符', '码点', '十进制', 'UTF-8', 'HTML', 'JS 转义'],
                result.rows.map((row) => [row.char, row.codePoint, String(row.decimal), row.utf8, row.html, row.js]),
            );

            find('unicode-output').textContent = result.rows
                .map((row) => `${row.char}\t${row.codePoint}\t${row.decimal}\t${row.utf8}\t${row.js}`)
                .join('\n');

            showFeedback(find('unicode-status'), `从 ${result.start.toString(16).toUpperCase()} 起共 ${result.count} 个码点。`, 'ok');
        } catch (error) {
            renderTable(find('unicode-table'), [], [], { empty: error.message });
            showFeedback(find('unicode-status'), error.message);
        }
    };

    find('unicode-run').addEventListener('click', runUnicode);
    ['unicode-start', 'unicode-count'].forEach((id) => find(id).addEventListener('change', runUnicode));

    /* ------------------------------- GBK 表 ------------------------------- */
    const runGbk = () => {
        try {
            const parseByte = (value, fallback) => {
                const raw = String(value ?? '').trim().replace(/^0x/i, '');
                const parsed = /^[0-9a-f]{2}$/i.test(raw) ? Number.parseInt(raw, 16) : Number.parseInt(raw, 10);

                return Number.isFinite(parsed) ? parsed : fallback;
            };

            const result = gbkTable(parseByte(find('gbk-from').value, 0xb0), parseByte(find('gbk-to').value, 0xb0));

            renderTable(
                find('gbk-table'),
                ['汉字', 'GBK 字节', '字节十进制', 'UTF-8', 'Unicode'],
                result.rows.map((row) => [row.char, row.hex, row.decimal, row.utf8, row.codePoint]),
            );

            showFeedback(find('gbk-status'), `区间 0x${result.from.toString(16).toUpperCase()} - 0x${result.to.toString(16).toUpperCase()} 共 ${result.count} 个汉字。`, 'ok');
        } catch (error) {
            renderTable(find('gbk-table'), [], [], { empty: error.message });
            showFeedback(find('gbk-status'), error.message);
        }
    };

    find('gbk-run').addEventListener('click', runGbk);
    ['gbk-from', 'gbk-to'].forEach((id) => find(id).addEventListener('change', runGbk));

    /* --------------------------- Emoji 与符号 --------------------------- */
    renderGroups(find('emoji-groups'), EMOJI_GROUPS);
    renderGroups(find('symbol-groups'), SYMBOL_GROUPS);

    runUrlParse();
    runToQuery();
    runBatch();
    runChar();
    runAscii();
    runUnicode();
    runGbk();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
