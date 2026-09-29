import {
    buildTree,
    convertPunctuation,
    diffByLine,
    diffByWord,
    escapeText,
    filterByLineLength,
    joinLines,
    kvToCode,
    regexReplace,
    regexTest,
    repeatStats,
    splitText,
    textDetail,
    unescapeText,
} from './lib/text-extra-utils.js';
import { copyText, debounce, initSamples, initTabs, initToolkit, showFeedback } from './shared.js';

const SAMPLE_LINES = `apple
banana
apple
cherry
banana
apple
这是一个非常长的测试行，用来演示行长度过滤功能是否按预期保留或剔除内容
ok`;

const SAMPLE_TREE = `resources/views/tools/index.blade.php
resources/views/tools/number.blade.php
resources/js/tools/number.js
resources/js/tools/lib/number-utils.js
app/Http/Controllers/Api/Tools/ImageController.php
app/Services/ImageToolService.php`;

const SAMPLE_KV = `app_name=XML Blog
app_debug=true
cache_driver=redis
queue_timeout=30
page_size=20`;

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

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();
    initTabs();
    initSamples({ lines: SAMPLE_LINES, tree: SAMPLE_TREE, kv: SAMPLE_KV });

    const find = (id) => root.querySelector(`#${id}`);

    /* ------------------------------ 文本对比 ------------------------------ */
    const formatDate = () => '';

    const runDiff = () => {
        const left = find('diff-left').value;
        const right = find('diff-right').value;
        const rows = find('diff-rows');
        const statsBox = find('diff-stats');

        if (! left && ! right) {
            rows.replaceChildren();
            statsBox.replaceChildren();
            find('diff-output').textContent = '';
            find('diff-status').classList.add('hidden');

            return;
        }

        const wordMode = find('diff-mode').value === 'word';

        if (wordMode) {
            const parts = diffByWord(left, right);
            const line = document.createElement('div');
            line.className = 'whitespace-pre-wrap wrap-break-word rounded-xl bg-slate-50 p-3.5 leading-relaxed';

            parts.forEach((part) => {
                const span = document.createElement('span');
                span.textContent = part.text;
                span.className = part.type === 'added'
                    ? 'rounded bg-emerald-100 text-emerald-700'
                    : part.type === 'removed'
                        ? 'rounded bg-rose-100 text-rose-700 line-through'
                        : 'text-slate-600';
                line.append(span);
            });

            rows.replaceChildren(line);

            const added = parts.filter((part) => part.type === 'added').reduce((sum, part) => sum + [...part.text].length, 0);
            const removed = parts.filter((part) => part.type === 'removed').reduce((sum, part) => sum + [...part.text].length, 0);

            statsBox.replaceChildren(
                statCard('新增字符', String(added)),
                statCard('删除字符', String(removed)),
                statCard('对比粒度', '按词'),
                statCard('结论', added === 0 && removed === 0 ? '完全一致' : '存在差异'),
            );

            find('diff-output').textContent = parts
                .map((part) => `${part.type === 'added' ? '+' : part.type === 'removed' ? '-' : ' '}${part.text}`)
                .join('');
            showFeedback(find('diff-status'), '已按词完成对比。', 'ok');

            return;
        }

        const result = diffByLine(left, right, {
            ignoreCase: find('diff-ignore-case').checked,
            ignoreWhitespace: find('diff-ignore-space').checked,
        });

        rows.replaceChildren();

        result.rows.slice(0, 800).forEach((row) => {
            const line = document.createElement('div');
            line.className = row.type === 'added'
                ? 'flex gap-2 rounded bg-emerald-50 px-2 py-0.5 text-emerald-700'
                : row.type === 'removed'
                    ? 'flex gap-2 rounded bg-rose-50 px-2 py-0.5 text-rose-700'
                    : 'flex gap-2 rounded px-2 py-0.5 text-slate-500';

            const sign = document.createElement('span');
            sign.className = 'shrink-0 select-none';
            sign.textContent = row.type === 'added' ? '+' : row.type === 'removed' ? '-' : ' ';

            const content = document.createElement('span');
            content.className = 'min-w-0 whitespace-pre-wrap break-all';
            content.textContent = row.text || ' ';

            line.append(sign, content);
            rows.append(line);
        });

        if (result.rows.length > 800) {
            const more = document.createElement('p');
            more.className = 'px-2 py-1 text-xs text-slate-400';
            more.textContent = `…… 共 ${result.rows.length} 行，仅展示前 800 行`;
            rows.append(more);
        }

        statsBox.replaceChildren(
            statCard('新增行', String(result.stats.added)),
            statCard('删除行', String(result.stats.removed)),
            statCard('未变化', String(result.stats.unchanged)),
            statCard('相似度', `${result.stats.similarity}%`),
        );

        find('diff-output').textContent = result.unified;
        showFeedback(find('diff-status'), `共对比 ${result.stats.total} 行，相似度 ${result.stats.similarity}%。`, 'ok');
    };

    ['diff-left', 'diff-right'].forEach((id) => {
        find(id).addEventListener('input', debounce(runDiff, 300));
    });

    ['diff-ignore-case', 'diff-ignore-space', 'diff-mode'].forEach((id) => {
        find(id).addEventListener('change', runDiff);
    });

    /* ------------------------------- 行处理 ------------------------------- */
    const writeLinesOutput = (text, message) => {
        find('lines-output').textContent = text;

        if (message) {
            showFeedback(find('lines-status'), message, message.startsWith('没有') || message.startsWith('无法') ? 'error' : 'ok');
        }
    };

    find('repeat-run').addEventListener('click', () => {
        try {
            const result = repeatStats(find('lines-input').value, {
                ignoreCase: find('repeat-case').checked,
                trim: true,
                minCount: find('repeat-min').value,
            });

            writeLinesOutput(
                result.text,
                `共 ${result.total} 行，去重后 ${result.unique} 行，其中 ${result.duplicated} 个内容重复出现。`,
            );
        } catch (error) {
            writeLinesOutput('', error.message);
        }
    });

    find('length-run').addEventListener('click', () => {
        try {
            const result = filterByLineLength(find('lines-input').value, {
                min: find('length-min').value,
                max: find('length-max').value,
                mode: find('length-mode').value,
            });

            const longest = result.longest.map((row) => `第 ${row.index} 行 ${row.length} 字符`).join('，');
            writeLinesOutput(result.text, `命中 ${result.matched} 行，其余 ${result.dropped} 行。最长：${longest || '无'}`);
        } catch (error) {
            writeLinesOutput('', error.message);
        }
    });

    find('split-run').addEventListener('click', () => {
        try {
            const result = splitText(find('lines-input').value, {
                mode: find('split-mode').value,
                size: find('split-size').value,
                delimiter: find('split-delimiter').value,
                prefix: find('split-prefix').value,
                suffix: find('split-suffix').value,
            });

            writeLinesOutput(result.text, `已切分为 ${result.count} 段，长度分别为 ${result.sizes.slice(0, 20).join('、')}${result.sizes.length > 20 ? ' …' : ''} 个字符。`);
        } catch (error) {
            writeLinesOutput('', error.message);
        }
    });

    find('join-run').addEventListener('click', () => {
        try {
            const result = joinLines(find('lines-input').value, {
                mode: find('join-mode').value,
                quote: find('join-quote').value,
                table: find('join-table').value.trim() || 'table_name',
                column: find('join-column').value.trim() || 'name',
            });

            writeLinesOutput(result, '已按所选格式拼接，可直接复制使用。');
        } catch (error) {
            writeLinesOutput('', error.message);
        }
    });

    /* ----------------------------- 统计与转换 ----------------------------- */
    const runDetail = () => {
        const info = textDetail(find('detail-input').value);
        const rows = [
            ['字符总数', String(info.total)],
            ['不含空白', String(info.noSpace)],
            ['中文字数', String(info.cjk)],
            ['英文单词', String(info.words)],
            ['数字个数', String(info.numbers)],
            ['标点符号', String(info.punctuation)],
            ['字母 / 数字', `${info.letters} / ${info.digits}`],
            ['空白字符', String(info.spaces)],
            ['行数 / 非空行', `${info.lines} / ${info.nonEmptyLines}`],
            ['段落数', String(info.paragraphs)],
            ['句子数', String(info.sentences)],
            ['UTF-8 字节', String(info.bytes)],
        ];

        find('detail-stats').replaceChildren(...rows.map(([label, value]) => statCard(label, value)));
        find('detail-time').textContent = `最长行 ${info.maxLine} 字符（第 ${info.longestLine.index} 行）· 预计阅读 ${info.readingMinutes} 分钟 · 朗读约 ${info.speakingMinutes} 分钟`;
    };

    find('detail-input').addEventListener('input', debounce(runDetail, 250));

    const runEscape = (mode) => {
        try {
            const text = find('escape-input').value;
            const output = mode === 'escape'
                ? escapeText(text, { style: find('escape-style').value, unicode: find('escape-unicode').checked })
                : unescapeText(text);

            find('escape-output').textContent = output;
            showFeedback(find('escape-status'), mode === 'escape' ? '转义完成。' : '反转义完成。', 'ok');
        } catch (error) {
            find('escape-output').textContent = '';
            showFeedback(find('escape-status'), error.message);
        }
    };

    find('escape-run').addEventListener('click', () => runEscape('escape'));
    find('unescape-run').addEventListener('click', () => runEscape('unescape'));
    find('escape-input').addEventListener('input', debounce(() => runEscape('escape'), 300));

    root.querySelectorAll('[data-punct]').forEach((button) => {
        button.addEventListener('click', () => {
            const target = button.dataset.punct;
            const result = convertPunctuation(find('punct-input').value, target);

            find('punct-output').textContent = result;
            copyText(result, '已转换并复制');
        });
    });

    find('punct-input').addEventListener('input', debounce(() => {
        find('punct-output').textContent = '';
    }, 300));

    /* ---------------------------- 目录树 / 键值对 ---------------------------- */
    const runTree = () => {
        try {
            const result = buildTree(find('tree-input').value, {
                sort: find('tree-sort').checked,
                showFiles: find('tree-files').checked,
            });

            find('tree-output').textContent = result.tree;
            showFeedback(
                find('tree-status'),
                `共 ${result.count} 条路径，${result.directories} 个目录、${result.files} 个文件，最大深度 ${result.depth} 层。`,
                'ok',
            );
        } catch (error) {
            find('tree-output').textContent = '';
            showFeedback(find('tree-status'), error.message);
        }
    };

    find('tree-run').addEventListener('click', runTree);
    find('tree-input').addEventListener('input', debounce(runTree, 350));
    ['tree-sort', 'tree-files'].forEach((id) => find(id).addEventListener('change', runTree));

    const runKv = () => {
        try {
            const result = kvToCode(find('kv-input').value, {
                format: find('kv-format').value,
                separator: find('kv-separator').value || '=',
                indent: find('kv-indent').value,
            });

            find('kv-output').textContent = result.code;

            if (result.invalid.length) {
                showFeedback(
                    find('kv-status'),
                    `已转换 ${result.count} 组键值对，${result.invalid.length} 行未识别：${result.invalid.slice(0, 3).join(' / ')}`,
                    'ok',
                );
            } else {
                showFeedback(find('kv-status'), `已转换 ${result.count} 组键值对。`, 'ok');
            }
        } catch (error) {
            find('kv-output').textContent = '';
            showFeedback(find('kv-status'), error.message);
        }
    };

    find('kv-run').addEventListener('click', runKv);
    ['kv-input', 'kv-separator'].forEach((id) => find(id).addEventListener('input', debounce(runKv, 350)));
    ['kv-format', 'kv-indent'].forEach((id) => find(id).addEventListener('change', runKv));

    /* ------------------------------ 正则测试 ------------------------------ */
    const runRegex = () => {
        const pattern = find('regex-pattern').value;
        const flags = find('regex-flags').value;
        const text = find('regex-input').value;
        const highlight = find('regex-highlight');

        try {
            const result = regexTest(pattern, flags, text);

            find('regex-output').textContent = result.count
                ? `共匹配 ${result.count} 处（标志 ${result.flags || '无'}）\n\n${result.text}`
                : `没有匹配到内容（标志 ${result.flags || '无'}）。`;

            highlight.replaceChildren();

            if (! flags.includes('g')) {
                const hint = document.createElement('span');
                hint.className = 'text-slate-400';
                hint.textContent = '（未使用 g 标志，只匹配第一处）';
                highlight.append(hint);
            }

            let cursor = 0;

            result.matches.forEach((match) => {
                if (match.index > cursor) {
                    highlight.append(document.createTextNode(text.slice(cursor, match.index)));
                }

                const mark = document.createElement('mark');
                mark.className = 'rounded bg-amber-200 px-0.5 text-slate-900';
                mark.textContent = match.value;
                highlight.append(mark);
                cursor = match.index + match.value.length;
            });

            if (cursor < text.length) {
                highlight.append(document.createTextNode(text.slice(cursor)));
            }

            const replacement = find('regex-swap').checked
                ? find('regex-replacement').value.replace(/\$(\d)/g, '\\$1')
                : find('regex-replacement').value;

            find('regex-replaced').textContent = regexReplace(pattern, flags, text, replacement);

            showFeedback(find('regex-status'), result.count ? `命中 ${result.count} 处。` : '没有匹配到内容，可检查表达式或标志。', result.count ? 'ok' : 'error');
        } catch (error) {
            find('regex-output').textContent = '';
            find('regex-replaced').textContent = '';
            highlight.replaceChildren();
            showFeedback(find('regex-status'), error.message);
        }
    };

    ['regex-pattern', 'regex-flags', 'regex-input', 'regex-replacement'].forEach((id) => {
        find(id).addEventListener('input', debounce(runRegex, 300));
    });

    ['regex-swap'].forEach((id) => find(id).addEventListener('change', runRegex));

    runDiff();
    runDetail();
    runEscape('escape');
    runTree();
    runKv();
    runRegex();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
