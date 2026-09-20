import { CASE_GROUPS, CASE_OPERATIONS, applyCase, describeChange } from './lib/case-utils.js';
import { initToolkit, showFeedback } from './shared.js';

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();

    const input = root.querySelector('#case-input');
    const output = root.querySelector('#case-output');
    const status = root.querySelector('#case-status');
    const stats = root.querySelector('#case-stats');
    const container = root.querySelector('#case-operations');

    const apply = (key) => {
        if (!input.value) {
            showFeedback(status, '请先输入需要转换的内容。');

            return;
        }

        try {
            const result = applyCase(key, input.value);
            const change = describeChange(input.value, result);

            output.textContent = result;
            stats.textContent = change.changed
                ? `${change.beforeLength} 字符 → ${change.afterLength} 字符`
                : '内容没有变化';

            showFeedback(
                status,
                change.changed ? `${CASE_OPERATIONS[key].label}完成。` : '转换后与原内容一致。',
                change.changed ? 'ok' : 'error',
            );
        } catch (error) {
            showFeedback(status, error.message);
        }
    };

    CASE_GROUPS.forEach((group) => {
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
            button.textContent = CASE_OPERATIONS[key].label;
            button.addEventListener('click', () => apply(key));

            row.append(button);
        });

        section.append(title, row);
        container.append(section);
    });

    input.addEventListener('input', () => {
        status.classList.add('hidden');
        stats.textContent = '';
    });
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
