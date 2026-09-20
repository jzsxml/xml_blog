/**
 * 后台表单增强脚本：封面图预览、上传文件信息提示等。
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

/**
 * 通用文件上传：显示所选文件的名称与大小。
 */
function initFileInput() {
    const input = document.querySelector('[data-file-input]');
    const label = document.querySelector('[data-file-name]');

    if (! input || ! label) {
        return;
    }

    const describe = (bytes) => {
        if (bytes < 1024) {
            return `${bytes} B`;
        }

        return bytes < 1024 * 1024
            ? `${(bytes / 1024).toFixed(1)} KB`
            : `${(bytes / 1024 / 1024).toFixed(2)} MB`;
    };

    input.addEventListener('change', () => {
        const file = input.files?.[0];

        if (! file) {
            label.classList.add('hidden');

            return;
        }

        label.textContent = `已选择：${file.name} · ${describe(file.size)}`;
        label.classList.remove('hidden');
    });
}

/**
 * 资源来源切换：本地文件上传 / 网盘链接面板互斥显示。
 */
function initSourceToggle() {
    const select = document.querySelector('[data-source-select]');
    const panels = document.querySelectorAll('[data-source-panel]');

    if (! select || panels.length === 0) {
        return;
    }

    const sync = () => {
        panels.forEach((panel) => {
            const active = panel.dataset.sourcePanel === select.value;
            panel.classList.toggle('hidden', ! active);

            if (! active && panel.dataset.sourcePanel === 'file') {
                // 切换到网盘时清空已选择的文件，避免误提交
                const fileInput = panel.querySelector('input[type="file"]');

                if (fileInput) {
                    fileInput.value = '';
                }
            }
        });
    };

    select.addEventListener('change', sync);
    sync();
}

if (typeof document !== 'undefined') {
    const start = () => {
        initCoverPreview();
        initFileInput();
        initSourceToggle();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
}
