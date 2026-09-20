import Quill from 'quill';
import 'quill/dist/quill.snow.css';

const TOOLBAR = [
    [{ header: [1, 2, 3, false] }],
    ['bold', 'italic', 'underline', 'strike'],
    [{ list: 'ordered' }, { list: 'bullet' }],
    ['blockquote', 'code-block'],
    [{ color: [] }, { background: [] }],
    ['link', 'image'],
    [{ align: [] }],
    ['clean'],
];

const EMPTY_HTML = '<p><br></p>';

function escapeHtml(value) {
    return value
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

/**
 * 把历史遗留的纯文本内容转换成 HTML 段落，避免旧文章失去换行。
 */
function plainTextToHtml(value) {
    return value
        .split(/\n{2,}/)
        .map((block) => `<p>${escapeHtml(block).replace(/\n/g, '<br>')}</p>`)
        .join('');
}

function initRichEditor() {
    const input = document.querySelector('[data-rich-editor]');
    if (!input) {
        return;
    }

    const container = document.querySelector(input.dataset.richEditor);
    if (!container) {
        return;
    }

    const quill = new Quill(container, {
        theme: 'snow',
        placeholder: container.dataset.placeholder || '开始写作…',
        modules: {
            toolbar: TOOLBAR,
        },
    });

    const initial = input.value.trim();
    if (initial) {
        try {
            quill.clipboard.dangerouslyPasteHTML(
                initial.includes('<') ? initial : plainTextToHtml(initial),
                'silent',
            );
        } catch (error) {
            console.warn('加载正文内容失败，已回退为纯文本。', error);
            quill.clipboard.dangerouslyPasteHTML(plainTextToHtml(initial), 'silent');
        }
    }

    const sync = () => {
        const html = quill.root.innerHTML;
        input.value = html === EMPTY_HTML ? '' : html;
    };

    quill.on('text-change', sync);

    input.closest('form')?.addEventListener('submit', sync);

    sync();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initRichEditor);
} else {
    initRichEditor();
}
