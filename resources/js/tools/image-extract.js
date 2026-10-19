import { copyText, initToolkit, postJson, showFeedback, toast } from './shared.js';

/**
 * 网页图片批量提取：服务端代访网页（复用 web-fetch 接口，已做 SSRF 防护），
 * 前端用 DOMParser 解析 HTML，收集 img / source / og:image / 背景图中的图片地址。
 */

const IMAGE_EXTENSIONS = /\.(?:jpe?g|png|gif|webp|svg|avif|bmp|ico)(?:[?#]|$)/i;
const LIMIT = 300;

const absolute = (value, base) => {
    const url = String(value ?? '').trim();

    if (url === '' || url.startsWith('data:') || url.startsWith('blob:')) {
        return null;
    }

    try {
        const resolved = new URL(url, base);

        return resolved.protocol === 'http:' || resolved.protocol === 'https:' ? resolved.href : null;
    } catch {
        return null;
    }
};

const srcsetUrls = (value) => String(value ?? '')
    .split(',')
    .map((part) => part.trim().split(/\s+/)[0])
    .filter(Boolean);

function init() {
    const root = document.querySelector('[data-tool]');

    if (! root) {
        return;
    }

    initToolkit();

    const endpoint = root.dataset.endpoint ?? '';
    const urlInput = root.querySelector('#ie-url');
    const fetchButton = root.querySelector('#ie-fetch');
    const clearButton = root.querySelector('#ie-clear');
    const formatOnly = root.querySelector('#ie-format-only');
    const backgrounds = root.querySelector('#ie-backgrounds');
    const status = root.querySelector('#ie-status');
    const summary = root.querySelector('#ie-summary');
    const grid = root.querySelector('#ie-grid');
    const empty = root.querySelector('#ie-empty');
    const copyAll = root.querySelector('#ie-copy-all');
    const filterInput = root.querySelector('#ie-filter');

    let images = [];
    let loading = false;

    const extract = (html, base, includeBackgrounds) => {
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const found = [];
        const seen = new Set();

        const push = (raw) => {
            const url = absolute(raw, base);

            if (! url || seen.has(url)) {
                return;
            }

            seen.add(url);
            found.push(url);
        };

        doc.querySelectorAll('img[src], img[data-src], img[data-original], img[data-lazy-src]').forEach((img) => {
            push(img.getAttribute('src'));
            push(img.getAttribute('data-src'));
            push(img.getAttribute('data-original'));
            push(img.getAttribute('data-lazy-src'));
        });

        doc.querySelectorAll('source[srcset], img[srcset]').forEach((source) => {
            srcsetUrls(source.getAttribute('srcset')).forEach(push);
        });

        doc.querySelectorAll('meta[property="og:image"], meta[property="og:image:url"], meta[name="twitter:image"]').forEach((meta) => {
            push(meta.getAttribute('content'));
        });

        if (includeBackgrounds) {
            doc.querySelectorAll('[style*="background"]').forEach((element) => {
                const style = element.getAttribute('style') ?? '';
                const matches = style.matchAll(/url\(\s*['"]?([^'")]+)['"]?\s*\)/gi);

                for (const match of matches) {
                    push(match[1]);
                }
            });
        }

        return found;
    };

    const render = () => {
        const keyword = filterInput.value.trim().toLowerCase();
        const visible = images.filter((url) => keyword === '' || url.toLowerCase().includes(keyword));

        grid.replaceChildren();

        visible.forEach((url) => {
            const card = document.createElement('div');
            card.className = 'group overflow-hidden rounded-xl border border-slate-200 bg-white';

            const link = document.createElement('a');
            link.href = url;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.className = 'block aspect-square overflow-hidden bg-slate-100';

            const image = document.createElement('img');
            image.src = url;
            image.alt = '';
            image.loading = 'lazy';
            image.referrerPolicy = 'no-referrer';
            image.className = 'h-full w-full object-cover transition duration-200 group-hover:scale-105';
            image.addEventListener('error', () => {
                image.remove();
                link.classList.add('grid', 'place-items-center');
                link.textContent = '图片无法预览';
                link.classList.add('text-center', 'text-xs', 'text-slate-400');
            });

            link.append(image);

            const footer = document.createElement('div');
            footer.className = 'space-y-2 p-2';

            const caption = document.createElement('p');
            caption.className = 'line-clamp-2 break-all text-[11px] text-slate-400';
            caption.textContent = url.split('/').pop()?.split('?')[0] || url;

            const actions = document.createElement('div');
            actions.className = 'flex items-center gap-1.5';

            const copy = document.createElement('button');
            copy.type = 'button';
            copy.className = 'tool-chip flex-1 justify-center whitespace-nowrap px-2 text-[11px]';
            copy.textContent = '复制地址';
            copy.addEventListener('click', () => copyText(url, '图片地址已复制'));

            const open = document.createElement('a');
            open.href = url;
            open.target = '_blank';
            open.rel = 'noopener noreferrer';
            open.className = 'tool-chip flex-1 justify-center whitespace-nowrap px-2 text-[11px]';
            open.textContent = '打开原图';

            actions.append(copy, open);
            footer.append(caption, actions);
            card.append(link, footer);
            grid.append(card);
        });

        const total = images.length;
        summary.textContent = total === 0 ? '' : `共 ${total} 张${keyword ? ` · 显示 ${visible.length} 张` : ''}`;
        empty.classList.toggle('hidden', visible.length > 0);
        copyAll.disabled = images.length === 0;
    };

    const fetchPage = async () => {
        if (! endpoint || loading) {
            return;
        }

        const url = urlInput.value.trim();

        if (url === '') {
            showFeedback(status, '请填写网页地址。', 'error');

            return;
        }

        loading = true;
        fetchButton.disabled = true;
        fetchButton.textContent = '抓取中…';
        showFeedback(status, '正在抓取网页，请稍候…', 'ok');

        try {
            const payload = await postJson(endpoint, {
                url,
                method: 'GET',
                user_agent_preset: 'browser',
                follow_redirects: true,
                timeout: 20,
            });

            const body = payload.response?.body;
            const kind = payload.response?.kind;

            if (typeof body !== 'string') {
                showFeedback(status, '目标地址返回的不是文本内容，无法提取图片。', 'error');

                return;
            }

            if (kind !== 'html' && kind !== 'xml') {
                showFeedback(status, `目标地址看起来不是 HTML 页面（${payload.response?.content_type ?? '未知类型'}）。`, 'error');

                return;
            }

            const urls = extract(body, payload.url, backgrounds.checked).filter((item) => (formatOnly.checked ? IMAGE_EXTENSIONS.test(item) : true));
            images = urls.slice(0, LIMIT);
            render();
            showFeedback(
                status,
                `抓取成功：找到 ${urls.length} 张图片${urls.length > LIMIT ? `，仅展示前 ${LIMIT} 张` : ''}。`,
                'ok',
            );
        } catch (error) {
            images = [];
            render();
            showFeedback(status, error.message || '抓取失败，请稍后重试。', 'error');
        } finally {
            loading = false;
            fetchButton.disabled = false;
            fetchButton.textContent = '提取图片';
        }
    };

    fetchButton.addEventListener('click', fetchPage);
    urlInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            fetchPage();
        }
    });

    filterInput.addEventListener('input', render);

    [formatOnly, backgrounds].forEach((input) => {
        input.addEventListener('change', () => {
            if (images.length > 0) {
                toast('修改选项后请重新提取，以应用新的过滤条件');
            }
        });
    });

    copyAll.addEventListener('click', () => {
        copyText(images.join('\n'), `已复制 ${images.length} 个图片地址`);
    });

    clearButton.addEventListener('click', () => {
        urlInput.value = '';
        filterInput.value = '';
        images = [];
        render();
        summary.textContent = '';
        status.className = 'hidden';
    });

    empty.classList.remove('hidden');
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
