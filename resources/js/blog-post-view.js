/**
 * 文章列表展示：列表 / 卡片网格，偏好写入 localStorage，全站共用。
 */

const STORAGE_KEY = 'blog.postListView';
const DEFAULT_MODE = 'list';

function readMode() {
    try {
        const value = window.localStorage.getItem(STORAGE_KEY);

        if (value === 'grid' || value === 'list') {
            return value;
        }
    } catch {
        // 隐私模式等忽略
    }

    return DEFAULT_MODE;
}

function paintToggleButtons(mode) {
    document.querySelectorAll('[data-post-list-mode]').forEach((button) => {
        if (! (button instanceof HTMLButtonElement)) {
            return;
        }

        const active = button.dataset.postListMode === mode;
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
}

export function applyPostListView(mode = readMode()) {
    const resolved = mode === 'grid' ? 'grid' : 'list';
    document.documentElement.dataset.postListView = resolved;
    paintToggleButtons(resolved);
}

export function setPostListView(mode) {
    const resolved = mode === 'grid' ? 'grid' : 'list';

    try {
        window.localStorage.setItem(STORAGE_KEY, resolved);
    } catch {
        // 忽略
    }

    applyPostListView(resolved);
}

function onClick(event) {
    const button = event.target.closest('[data-post-list-mode]');

    if (! (button instanceof HTMLButtonElement)) {
        return;
    }

    setPostListView(button.dataset.postListMode);
}

let initialized = false;

export function initPostListView() {
    applyPostListView();

    if (initialized) {
        return;
    }

    initialized = true;
    document.addEventListener('click', onClick);
    document.addEventListener('pjax:loaded', () => applyPostListView());
}