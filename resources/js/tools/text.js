import { OPERATION_GROUPS, OPERATIONS, STAT_LABELS, applyOperation, measureText } from './lib/text-utils.js';
import { debounce, initToolkit, showFeedback } from './shared.js';

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();

    const input = root.querySelector('#text-input');
    const output = root.querySelector('#text-output');
    const status = root.querySelector('#text-status');
    const statsContainer = root.querySelector('#text-stats');
    const operationsContainer = root.querySelector('#text-operations');

    const renderStats = () => {
        const stats = measureText(input.value);

        statsContainer.replaceChildren(
            ...STAT_LABELS.map(([key, label]) => {
                const box = document.createElement('div');
                box.className = 'rounded-xl bg-slate-50 px-3 py-2.5';

                const value = document.createElement('p');
                value.className = 'text-lg font-semibold text-slate-800';
                value.textContent = String(stats[key]);

                const caption = document.createElement('p');
                caption.className = 'text-xs text-slate-400';
                caption.textContent = label;

                box.append(value, caption);

                return box;
            }),
        );
    };

    const apply = (key) => {
        if (!input.value) {
            showFeedback(status, '请先输入需要处理的文本。');

            return;
        }

        try {
            const result = applyOperation(key, input.value);
            output.textContent = result;
            showFeedback(status, `${OPERATIONS[key].label}完成 · ${input.value.length} 字 → ${result.length} 字`, 'ok');
        } catch (error) {
            showFeedback(status, `处理失败：${error.message}`);
        }
    };

    OPERATION_GROUPS.forEach((group) => {
        const section = document.createElement('div');
        section.className = 'space-y-2';

        const title = document.createElement('p');
        title.className = 'tool-label mb-0';
        title.textContent = group.title;

        const row = document.createElement('div');
        row.className = 'flex flex-wrap gap-2';

        group.items.forEach((key) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'tool-chip';
            button.textContent = OPERATIONS[key].label;
            button.addEventListener('click', () => apply(key));

            row.append(button);
        });

        section.append(title, row);
        operationsContainer.append(section);
    });

    input.addEventListener(
        'input',
        debounce(() => {
            renderStats();
            status.classList.add('hidden');
        }, 200),
    );

    renderStats();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
