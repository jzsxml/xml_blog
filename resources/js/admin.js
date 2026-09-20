/**
 * 后台表单增强脚本：封面图预览等。
 */

function initCoverPreview() {
    const input = document.querySelector('[data-cover-input]');
    const preview = document.querySelector('[data-cover-preview]');
    const placeholder = document.querySelector('[data-cover-placeholder]');
    const filename = document.querySelector('[data-cover-filename]');
    const remove = document.querySelector('[data-cover-remove]');

    if (! input || ! preview) {
        return;
    }

    input.addEventListener('change', () => {
        const file = input.files?.[0];

        if (! file) {
            return;
        }

        preview.src = URL.createObjectURL(file);
        preview.classList.remove('hidden');
        placeholder?.classList.add('hidden');

        if (filename) {
            filename.textContent = `${file.name} · ${(file.size / 1024).toFixed(0)} KB`;
            filename.classList.remove('hidden');
        }

        if (remove) {
            remove.checked = false;
        }
    });

    remove?.addEventListener('change', () => {
        if (remove.checked) {
            preview.classList.add('hidden');
            placeholder?.classList.remove('hidden');
            input.value = '';
            filename?.classList.add('hidden');
        }
    });
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCoverPreview);
    } else {
        initCoverPreview();
    }
}
