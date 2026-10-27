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
 * 资源分片上传：把文件切成分片逐片提交，成功后把 upload_id 交给表单。
 *
 * 未启用 JS 时表单仍可按整包上传（受 php.ini 限制）；启用后单次请求只有一片，
 * 因此 60 MB 的文件也能稳定传完。
 */
function initChunkUpload() {
    const root = document.querySelector('[data-chunk-upload]');

    if (! root) {
        return;
    }

    const input = root.querySelector('[data-file-input]');
    const tokenInput = root.querySelector('[data-upload-id]');
    const progress = root.querySelector('[data-upload-progress]');
    const bar = root.querySelector('[data-upload-bar]');
    const text = root.querySelector('[data-upload-text]');
    const cancelButton = root.querySelector('[data-upload-cancel]');
    const nameLabel = document.querySelector('[data-file-name]');
    const form = root.closest('form');
    const submit = form?.querySelector('button[type="submit"]');
    const csrf = form?.querySelector('input[name="_token"]')?.value || '';
    const initUrl = root.dataset.initUrl;
    const maxBytes = Number(root.dataset.maxBytes || 0);

    if (! input || ! tokenInput || ! progress || ! bar || ! text || ! initUrl) {
        return;
    }

    const describe = (bytes) => {
        if (! Number.isFinite(bytes) || bytes <= 0) {
            return '0 B';
        }

        if (bytes < 1024) {
            return `${bytes} B`;
        }

        return bytes < 1024 * 1024
            ? `${(bytes / 1024).toFixed(1)} KB`
            : `${(bytes / 1024 / 1024).toFixed(2)} MB`;
    };

    let running = false;
    let canceled = false;
    let uploadId = '';

    const setProgress = (percent, message, isError = false) => {
        bar.style.width = `${percent}%`;
        bar.classList.toggle('bg-rose-500', isError);
        bar.classList.toggle('bg-indigo-600', ! isError);
        text.textContent = message;
        text.classList.toggle('text-rose-500', isError);
        text.classList.toggle('text-slate-500', ! isError);
    };

    const request = async (url, options) => {
        const response = await fetch(url, options);
        const data = await response.json().catch(() => ({}));

        if (! response.ok) {
            const firstError = data.errors ? Object.values(data.errors).flat()[0] : '';

            throw new Error(data.message || firstError || `请求失败（HTTP ${response.status}）`);
        }

        return data;
    };

    const abortOnServer = (id) => request(`${initUrl}/${id}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
    }).catch(() => {});

    input.addEventListener('change', async () => {
        const file = input.files?.[0];

        if (! file) {
            return;
        }

        if (running) {
            input.value = '';

            return;
        }

        if (maxBytes > 0 && file.size > maxBytes) {
            window.alert(`文件超过 ${Math.round(maxBytes / 1024 / 1024)} MB 的上限，请压缩后再上传。`);
            input.value = '';

            return;
        }

        // 交给分片流程，不让表单再整包提交这个文件
        input.value = '';
        tokenInput.value = '';
        uploadId = '';
        running = true;
        canceled = false;
        progress.classList.remove('hidden');
        cancelButton?.classList.remove('hidden');

        if (submit) {
            submit.disabled = true;
        }

        setProgress(0, `准备上传：${file.name} · ${describe(file.size)}`);

        try {
            const init = await request(initUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    Accept: 'application/json',
                },
                body: JSON.stringify({ filename: file.name, size: file.size }),
            });

            uploadId = init.id;
            const chunkBytes = Number(init.chunk_bytes) || 2 * 1024 * 1024;
            const total = Math.max(1, Math.ceil(file.size / chunkBytes));

            for (let index = 0; index < total; index++) {
                if (canceled) {
                    throw new Error('已取消上传');
                }

                const start = index * chunkBytes;
                const blob = file.slice(start, Math.min(file.size, start + chunkBytes));
                const body = new FormData();

                body.append('index', String(index));
                body.append('chunk', blob, `${index}.part`);

                await request(`${initUrl}/${uploadId}/chunks`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                    body,
                });

                setProgress(
                    Math.round(((index + 1) / total) * 100),
                    `上传中 ${index + 1}/${total} 片 · ${describe(Math.min(file.size, start + chunkBytes))} / ${describe(file.size)}`,
                );
            }

            const done = await request(`${initUrl}/${uploadId}/complete`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    Accept: 'application/json',
                },
                body: JSON.stringify({ chunks: total }),
            });

            tokenInput.value = uploadId;
            setProgress(100, `已上传：${done.filename} · ${describe(done.size)}，保存后写入资源库`);

            if (nameLabel) {
                nameLabel.textContent = `已上传：${done.filename} · ${describe(done.size)}`;
                nameLabel.classList.remove('hidden');
            }
        } catch (error) {
            const failedId = uploadId;

            tokenInput.value = '';
            uploadId = '';

            if (failedId) {
                abortOnServer(failedId);
            }

            setProgress(0, error.message || '上传失败，请重新选择文件', true);
        } finally {
            running = false;
            canceled = false;
            cancelButton?.classList.add('hidden');

            if (submit) {
                submit.disabled = false;
            }
        }
    });

    cancelButton?.addEventListener('click', () => {
        canceled = true;
    });

    // 切到网盘链接：已选/已上传的文件不再提交，顺手清掉服务端临时分片
    document.querySelector('[data-source-select]')?.addEventListener('change', (event) => {
        if (event.target.value === 'file') {
            return;
        }

        if (running) {
            canceled = true;
        }

        if (uploadId) {
            abortOnServer(uploadId);
            uploadId = '';
        }

        tokenInput.value = '';
        progress.classList.add('hidden');
        bar.style.width = '0%';
        nameLabel?.classList.add('hidden');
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

/**
 * 后台侧边栏折叠：状态记在浏览器本地，刷新 / 换页后保持。
 * 只在 lg 以上生效 —— 移动端侧边栏是顶部的普通块，由 CSS 决定。
 */
function initAdminSidebar() {
    const toggle = document.querySelector('[data-admin-sidebar-toggle]');

    if (! toggle) {
        return;
    }

    const STORAGE_KEY = 'admin:sidebar-collapsed';
    const root = document.documentElement;

    const apply = (collapsed) => {
        root.dataset.adminCollapsed = collapsed ? 'true' : 'false';
        toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        toggle.title = collapsed ? '展开侧边栏' : '收起侧边栏';
    };

    // 首屏的 data-admin-collapsed 已由 head 里的内联脚本设好（避免闪一下），这里同步按钮文案
    let collapsed = root.dataset.adminCollapsed === 'true';
    apply(collapsed);

    toggle.addEventListener('click', () => {
        collapsed = ! collapsed;
        apply(collapsed);

        try {
            window.localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0');
        } catch (error) {
            /* 无痕模式下忽略 */
        }
    });
}

/**
 * 菜单搜索：Ctrl / Cmd + K 或点顶栏按钮唤起，输入即过滤，上下键选择、回车打开、Esc 关闭。
 *
 * 菜单项直接从侧边栏的链接上读，侧边栏以后加菜单这里不用跟着改。
 */
function initAdminSearch() {
    const overlay = document.querySelector('[data-admin-search]');
    const input = document.querySelector('[data-admin-search-input]');
    const list = document.querySelector('[data-admin-search-results]');
    const empty = document.querySelector('[data-admin-search-empty]');

    if (! overlay || ! input || ! list) {
        return;
    }

    const menus = Array.from(document.querySelectorAll('.admin-sidebar-link')).map((link) => {
        const svg = link.querySelector('svg');
        const label = link.querySelector('.admin-sidebar-label')?.textContent.trim() ?? link.textContent.trim();

        return {
            href: link.getAttribute('href'),
            label,
            // 中文名 + 全拼 + 首字母缩写（由服务端写在 data 属性里），三种输入都能命中
            keywords: `${link.dataset.menuKeywords ?? label} ${label}`.toLowerCase(),
            // 克隆一份图标并换掉类名，避免沿用侧边栏那套尺寸
            icon: svg ? (() => {
                const clone = svg.cloneNode(true);
                clone.setAttribute('class', 'admin-search-icon');

                return clone.outerHTML;
            })() : '',
            blank: link.target === '_blank',
        };
    });

    let matches = menus;
    let active = 0;

    const paint = () => {
        list.innerHTML = matches.map((menu, index) => `
            <li>
                <a href="${menu.href}"
                   data-search-item="${index}"
                   ${menu.blank ? 'target="_blank" rel="noopener"' : ''}
                   class="admin-search-item${index === active ? ' admin-search-item-active' : ''}">
                    ${menu.icon}
                    <span class="truncate">${menu.label}</span>
                </a>
            </li>
        `).join('');

        empty?.classList.toggle('hidden', matches.length > 0);
    };

    const filter = () => {
        const needle = input.value.trim().toLowerCase();

        matches = needle === ''
            ? menus
            : menus.filter((menu) => menu.keywords.includes(needle));

        active = 0;
        paint();
    };

    const open = () => {
        overlay.hidden = false;
        input.value = '';
        filter();
        input.focus();
    };

    const close = () => {
        overlay.hidden = true;
    };

    const move = (step) => {
        if (matches.length === 0) {
            return;
        }

        active = (active + step + matches.length) % matches.length;
        paint();
        list.querySelector('.admin-search-item-active')?.scrollIntoView({ block: 'nearest' });
    };

    const openActive = () => {
        const menu = matches[active];

        if (! menu) {
            return;
        }

        if (menu.blank) {
            window.open(menu.href, '_blank', 'noopener');
            close();

            return;
        }

        window.location.href = menu.href;
    };

    document.querySelectorAll('[data-admin-search-open]').forEach((button) => {
        button.addEventListener('click', open);
    });

    input.addEventListener('input', filter);

    // 鼠标划过时同步高亮，避免键盘选中项和鼠标位置对不上
    list.addEventListener('mousemove', (event) => {
        const item = event.target.closest('[data-search-item]');

        if (! item) {
            return;
        }

        const index = Number(item.dataset.searchItem);

        if (index !== active) {
            active = index;
            paint();
        }
    });

    // 点面板外关闭
    overlay.addEventListener('mousedown', (event) => {
        if (event.target === overlay) {
            close();
        }
    });

    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            overlay.hidden ? open() : close();

            return;
        }

        if (overlay.hidden) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            close();
        } else if (event.key === 'ArrowDown') {
            event.preventDefault();
            move(1);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            move(-1);
        } else if (event.key === 'Enter') {
            event.preventDefault();
            openActive();
        }
    });
}

/**
 * 全屏切换：图标与提示随状态同步；浏览器不支持全屏时按钮保持隐藏。
 */
function initAdminFullscreen() {
    const button = document.querySelector('[data-admin-fullscreen]');

    if (! button || ! document.fullscreenEnabled) {
        return;
    }

    button.classList.remove('hidden');
    button.classList.add('sm:grid');

    const enterIcon = button.querySelector('[data-fullscreen-icon="enter"]');
    const exitIcon = button.querySelector('[data-fullscreen-icon="exit"]');

    const sync = () => {
        const active = Boolean(document.fullscreenElement);

        enterIcon?.classList.toggle('hidden', active);
        exitIcon?.classList.toggle('hidden', ! active);

        const label = active ? '退出全屏' : '进入全屏';
        button.title = label;
        button.setAttribute('aria-label', label);
    };

    button.addEventListener('click', () => {
        if (document.fullscreenElement) {
            document.exitFullscreen();

            return;
        }

        document.documentElement.requestFullscreen().catch(() => {
            /* 浏览器策略或用户拒绝时忽略 */
        });
    });

    document.addEventListener('fullscreenchange', sync);
    sync();
}

if (typeof document !== 'undefined') {
    const start = () => {
        initCoverPreview();
        initFileInput();
        initChunkUpload();
        initSourceToggle();
        initAdminSidebar();
        initAdminSearch();
        initAdminFullscreen();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
}
