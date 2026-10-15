/**
 * 音乐搜索边车服务
 *
 * 为什么需要一个独立的 Node 进程：
 *   音乐平台的搜索与播放地址要算各家的加密与签名参数，PHP 侧重新实现一遍成本高、还容易随平台改版失效。
 *   @meting/core（MIT，零外部依赖）已经把这套签名封装好了，覆盖网易云 / QQ / 酷狗 / 酷我 / 百度五家，
 *   因此这里只做一层很薄的 HTTP 包装，由 Laravel 侧调用。
 *
 * 安全约定：
 *   - 只监听回环地址（METING_HOST 默认 127.0.0.1），端口不对外暴露；
 *   - 除 /health 外，所有请求都要带上与 METING_TOKEN 一致的 X-Meting-Token，避免被本机其它程序白嫖。
 *
 * 接口：
 *   GET /health                                      服务与平台状态（无需令牌）
 *   GET /search?site=kugou&keyword=xxx&page=1&limit=30
 *   GET /url?site=kugou&id=xxx&bitrate=320
 *   GET /lyric?site=kugou&id=xxx
 *   GET /pic?site=kugou&id=xxx&size=300
 *   上述接口同时接受 POST + JSON，字段名一致。
 */
import { createServer } from 'node:http';
import { existsSync, readFileSync, writeFileSync } from 'node:fs';
import { randomBytes } from 'node:crypto';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import Meting from '@meting/core';

const ROOT = dirname(fileURLToPath(import.meta.url));

const ENV_FILE = join(ROOT, '.env');

/** 读取同目录的 .env（存在才读，已设置的环境变量优先，便于 PM2 覆盖）。 */
function loadEnvFile() {
    const file = ENV_FILE;

    if (! existsSync(file)) {
        return;
    }

    for (const line of readFileSync(file, 'utf8').split(/\r?\n/)) {
        const text = line.trim();

        if (text === '' || text.startsWith('#')) {
            continue;
        }

        const index = text.indexOf('=');

        if (index < 1) {
            continue;
        }

        const key = text.slice(0, index).trim();
        const value = text.slice(index + 1).trim().replace(/^["']|["']$/g, '');

        if (process.env[key] === undefined) {
            process.env[key] = value;
        }
    }
}

/**
 * 首次启动时把随机生成的令牌写回 .env。
 *
 * 只生成、不落盘的话，每次重启都会换一把新令牌，站点侧会莫名其妙地 401；
 * 写回文件后令牌稳定，运维也只需要把它抄到站点 .env 一次。
 */
function persistToken(token) {
    try {
        const example = join(ROOT, '.env.example');
        const base = existsSync(ENV_FILE)
            ? readFileSync(ENV_FILE, 'utf8')
            : (existsSync(example) ? readFileSync(example, 'utf8') : '');

        const content = /^METING_TOKEN=/m.test(base)
            ? base.replace(/^METING_TOKEN=.*$/m, `METING_TOKEN=${token}`)
            : `METING_TOKEN=${token}\n${base}`;

        writeFileSync(ENV_FILE, content, 'utf8');

        return true;
    } catch {
        return false;
    }
}

loadEnvFile();

const HOST = process.env.METING_HOST || '127.0.0.1';
const PORT = Number(process.env.METING_PORT || 18765);
const TIMEOUT = Math.max(3, Number(process.env.METING_TIMEOUT || 10)) * 1000;
const CACHE_TTL = Math.max(0, Number(process.env.METING_CACHE_TTL || 300)) * 1000;
const MAX_LIMIT = 50;
const MAX_CACHE_ENTRIES = 500;

// 令牌留空时随机生成一把并写回 .env，同时把明文打进启动日志：
// 运维只需要把它抄到站点的 .env，既避免无令牌裸奔，也不会每次重启都换令牌
const TOKEN = String(process.env.METING_TOKEN || '').trim() || randomBytes(16).toString('hex');
const TOKEN_GENERATED = String(process.env.METING_TOKEN || '').trim() === '';
const TOKEN_PERSISTED = TOKEN_GENERATED && persistToken(TOKEN);

const PLATFORMS = ['netease', 'tencent', 'kugou', 'kuwo', 'baidu'];

/** 平台实例只建一次：Meting 内部会缓存平台私有的签名材料。 */
const clients = new Map();

function client(site) {
    if (! PLATFORMS.includes(site)) {
        throw new HttpError(400, `不支持的平台：${site || '(空)'}`);
    }

    if (! clients.has(site)) {
        const instance = new Meting(site);
        instance.format(true);

        clients.set(site, instance);
    }

    return clients.get(site);
}

class HttpError extends Error {
    constructor(status, message) {
        super(message);
        this.status = status;
    }
}

/**
 * 同一平台的请求串行执行。
 *
 * 各平台的接口都有速率限制，Meting 文档也建议「请求之间加延时」；串行比并发更容易通过风控，
 * 而工具页的搜索是人工触发的低频操作，串行带来的等待可以接受。
 */
const queues = new Map();

function enqueue(site, task) {
    const previous = queues.get(site) ?? Promise.resolve();
    const current = previous.then(task, task);

    queues.set(site, current.catch(() => {}));

    return current;
}

/** 上游没有超时参数，这里用竞速兜底，避免请求悬挂把 Node 的事件循环占满。 */
function withTimeout(promise, label) {
    let timer;

    const timeout = new Promise((resolve, reject) => {
        timer = setTimeout(() => reject(new HttpError(504, `${label} 超时`)), TIMEOUT);
    });

    return Promise.race([promise, timeout]).finally(() => clearTimeout(timer));
}

const cache = new Map();

function cacheGet(key) {
    if (CACHE_TTL <= 0) {
        return undefined;
    }

    const hit = cache.get(key);

    if (hit === undefined) {
        return undefined;
    }

    if (hit.expires < Date.now()) {
        cache.delete(key);

        return undefined;
    }

    // 命中后重新插入，让 Map 的迭代顺序近似 LRU
    cache.delete(key);
    cache.set(key, hit);

    return hit.value;
}

function cacheSet(key, value) {
    if (CACHE_TTL <= 0) {
        return value;
    }

    if (cache.size >= MAX_CACHE_ENTRIES) {
        const oldest = cache.keys().next().value;

        cache.delete(oldest);
    }

    cache.set(key, { expires: Date.now() + CACHE_TTL, value });

    return value;
}

/** Meting 的返回值统一是 JSON 字符串，但也可能直接是字符串地址，这里都兜住。 */
function parseMaybeJson(raw) {
    if (typeof raw !== 'string') {
        return raw;
    }

    const text = raw.trim();

    if (text === '') {
        return null;
    }

    if (text.startsWith('{') || text.startsWith('[') || text.startsWith('"')) {
        try {
            return JSON.parse(text);
        } catch {
            return text;
        }
    }

    return text;
}

function normalizeSong(row, site) {
    if (! row || typeof row !== 'object') {
        return null;
    }

    const id = String(row.id ?? row.url_id ?? '');

    if (id === '') {
        return null;
    }

    const rawArtist = Array.isArray(row.artist)
        ? row.artist
        : (row.artist ? [row.artist] : []);

    return {
        id,
        name: String(row.name ?? '未知歌曲'),
        artist: rawArtist.map((item) => String(item)).filter((item) => item !== ''),
        album: String(row.album ?? ''),
        pic_id: String(row.pic_id ?? id),
        url_id: String(row.url_id ?? id),
        lyric_id: String(row.lyric_id ?? id),
        source: String(row.source ?? site),
    };
}

/** 播放地址：正常是 { url, size, br }，个别平台会直接返回地址字符串。 */
function normalizeUrl(raw) {
    const value = parseMaybeJson(raw);

    if (value === null || value === undefined) {
        return null;
    }

    if (typeof value === 'string') {
        return value === '' ? null : { url: value, size: 0, bitrate: 0 };
    }

    if (Array.isArray(value)) {
        return value.length === 0 ? null : normalizeUrl(value[0]);
    }

    if (typeof value === 'object') {
        const url = String(value.url ?? value.src ?? '');

        if (url === '') {
            return null;
        }

        return {
            url,
            size: Number(value.size ?? 0) || 0,
            bitrate: Number(value.br ?? value.bitrate ?? 0) || 0,
        };
    }

    return null;
}

/** 歌词：字符串或 { lyric, tlyric } 两种形态。 */
function normalizeLyric(raw) {
    const value = parseMaybeJson(raw);

    if (value === null || value === undefined) {
        return { lyric: '', tlyric: '' };
    }

    if (typeof value === 'string') {
        return { lyric: value, tlyric: '' };
    }

    if (typeof value === 'object') {
        return {
            lyric: String(value.lyric ?? ''),
            tlyric: String(value.tlyric ?? ''),
        };
    }

    return { lyric: '', tlyric: '' };
}

/** 封面：同样是字符串或 { url } 两种形态；转换失败时交给前端退回占位图。 */
function normalizePic(raw) {
    const value = parseMaybeJson(raw);

    if (typeof value === 'string') {
        return value === '' ? null : value;
    }

    if (value && typeof value === 'object') {
        const url = String(value.url ?? '');

        return url === '' ? null : url;
    }

    return null;
}

async function handleSearch(params) {
    const site = String(params.site ?? 'kugou');
    const keyword = String(params.keyword ?? '').trim();

    if (keyword === '') {
        throw new HttpError(400, '缺少搜索关键词');
    }

    const page = Math.max(1, Number(params.page ?? 1) || 1);
    const limit = Math.min(MAX_LIMIT, Math.max(1, Number(params.limit ?? 30) || 30));
    const key = `search:${site}:${keyword}:${page}:${limit}`;

    if (params.fresh !== '1') {
        const cached = cacheGet(key);

        if (cached !== undefined) {
            return { ...cached, cached: true };
        }
    }

    const instance = client(site);
    const raw = await enqueue(site, () => withTimeout(
        instance.search(keyword, { page, limit, type: 1 }),
        '搜索',
    ));
    const parsed = parseMaybeJson(raw);
    const songs = (Array.isArray(parsed) ? parsed : [])
        .map((row) => normalizeSong(row, site))
        .filter((row) => row !== null);

    return cacheSet(key, { site, keyword, page, limit, songs });
}

/**
 * 酷狗移动端明文接口。
 *
 * @meting/core 的 kugou.url() 先试需要 Cookie 的新签名接口，再回退到 media.store.kugou.com 的旧网关；
 * 实测旧网关对匿名请求已不再返回地址（一律 {"url":"","size":0,"br":-1}），因此这里补一条移动端接口。
 * 它不需要签名，免费曲目能直接拿到直链，付费曲目会明确回「需要付费」。
 */
async function kugouMobileUrl(hash) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), TIMEOUT);

    try {
        const response = await fetch(
            `http://m.kugou.com/app/i/getSongInfo.php?cmd=playInfo&hash=${encodeURIComponent(hash)}`,
            {
                signal: controller.signal,
                headers: { 'User-Agent': 'Mozilla/5.0 (iPhone; CPU iPhone OS 11_4 like Mac OS X)' },
            },
        );

        if (! response.ok) {
            return null;
        }

        const data = await response.json();

        if (data && typeof data.url === 'string' && data.url !== '') {
            return {
                url: data.url,
                size: Number(data.fileSize ?? 0) || 0,
                bitrate: Number(data.bitRate ?? 0) || 0,
            };
        }

        // 平台给出的原因（如「需要付费」）比笼统的失败提示有用，直接透给前端
        const reason = String(data?.error ?? '').trim();

        throw new HttpError(404, reason === '' ? '该曲目没有可播放的地址' : `平台提示：${reason}`);
    } finally {
        clearTimeout(timer);
    }
}

async function handleUrl(params) {
    const site = String(params.site ?? '');
    const id = String(params.id ?? '').trim();

    if (id === '') {
        throw new HttpError(400, '缺少歌曲 id');
    }

    const bitrate = Math.max(0, Number(params.bitrate ?? 320) || 320);
    const key = `url:${site}:${id}:${bitrate}`;
    const cached = cacheGet(key);

    if (cached !== undefined) {
        return { ...cached, cached: true };
    }

    const instance = client(site);
    const raw = await enqueue(site, () => withTimeout(instance.url(id, bitrate), '获取播放地址'));
    let resolved = normalizeUrl(raw);

    if (resolved === null && site === 'kugou') {
        resolved = await kugouMobileUrl(id);
    }

    if (resolved === null) {
        throw new HttpError(404, '该平台没有返回可播放的地址（可能是版权受限或需要登录）');
    }

    return cacheSet(key, { site, id, ...resolved });
}

async function handleLyric(params) {
    const site = String(params.site ?? '');
    const id = String(params.id ?? '').trim();

    if (id === '') {
        throw new HttpError(400, '缺少歌曲 id');
    }

    const instance = client(site);
    const raw = await enqueue(site, () => withTimeout(instance.lyric(id), '获取歌词'));

    return { site, id, ...normalizeLyric(raw) };
}

async function handlePic(params) {
    const site = String(params.site ?? '');
    const id = String(params.id ?? '').trim();

    if (id === '') {
        throw new HttpError(400, '缺少歌曲 id');
    }

    const size = Math.min(1000, Math.max(48, Number(params.size ?? 300) || 300));
    const key = `pic:${site}:${id}:${size}`;
    const cached = cacheGet(key);

    if (cached !== undefined) {
        return { ...cached, cached: true };
    }

    const instance = client(site);
    const raw = await enqueue(site, () => withTimeout(instance.pic(id, size), '获取封面'));
    const url = normalizePic(raw);

    if (url === null) {
        throw new HttpError(404, '该平台没有返回封面地址');
    }

    return cacheSet(key, { site, id, size, url });
}

function readBody(request) {
    return new Promise((resolve, reject) => {
        let text = '';

        request.on('data', (chunk) => {
            text += chunk;

            // 这点体量足够放下所有参数，超出说明请求不正常
            if (text.length > 64 * 1024) {
                reject(new HttpError(413, '请求体过大'));

                request.destroy();
            }
        });

        request.on('end', () => {
            if (text.trim() === '') {
                resolve({});

                return;
            }

            try {
                const parsed = JSON.parse(text);

                resolve(parsed && typeof parsed === 'object' ? parsed : {});
            } catch {
                reject(new HttpError(400, '请求体不是合法的 JSON'));
            }
        });

        request.on('error', reject);
    });
}

function send(response, status, payload) {
    const body = JSON.stringify(payload);

    response.writeHead(status, {
        'Content-Type': 'application/json; charset=utf-8',
        'Content-Length': Buffer.byteLength(body),
        'Cache-Control': 'no-store',
    });
    response.end(body);
}

const server = createServer(async (request, response) => {
    const started = Date.now();
    const url = new URL(request.url ?? '/', `http://${HOST}:${PORT}`);
    const route = url.pathname.replace(/\/+$/, '') || '/';

    try {
        // 健康检查不校验令牌：方便运维用 curl 确认进程与依赖是否正常
        if (route === '/health') {
            send(response, 200, {
                ok: true,
                platforms: PLATFORMS,
                cache_entries: cache.size,
                uptime: Math.round(process.uptime()),
            });

            return;
        }

        if (request.headers['x-meting-token'] !== TOKEN) {
            throw new HttpError(401, '访问令牌不正确');
        }

        const params = { ...Object.fromEntries(url.searchParams) };

        if (request.method === 'POST') {
            Object.assign(params, await readBody(request));
        }

        const payload = await (async () => {
            switch (route) {
                case '/search':
                    return handleSearch(params);
                case '/url':
                    return handleUrl(params);
                case '/lyric':
                    return handleLyric(params);
                case '/pic':
                    return handlePic(params);
                default:
                    throw new HttpError(404, `未知接口：${route}`);
            }
        })();

        send(response, 200, { ok: true, ...payload });
    } catch (error) {
        const status = error instanceof HttpError ? error.status : 502;
        const message = error instanceof Error ? error.message : '未知错误';

        console.error(`[meting] ${route} ${status} ${message}`);
        send(response, status, { ok: false, error: message });
    } finally {
        console.log(`[meting] ${request.method} ${request.url} ${Date.now() - started}ms`);
    }
});

server.headersTimeout = 20000;
server.requestTimeout = Math.max(30000, TIMEOUT + 15000);

server.listen(PORT, HOST, () => {
    console.log(`[meting] 音乐搜索服务已启动：http://${HOST}:${PORT}`);
    console.log(`[meting] 支持平台：${PLATFORMS.join(' / ')}`);

    if (TOKEN_GENERATED) {
        console.log('[meting] 未配置 METING_TOKEN，已随机生成一把。');
        console.log(`[meting]   music-service/.env  ->  METING_TOKEN=${TOKEN}${TOKEN_PERSISTED ? '（已自动写入）' : '（写入失败，请手动添加）'}`);
        console.log('[meting] 请把同一个值填到站点的 .env：');
        console.log(`[meting]   TOOL_MUSIC_TOKEN=${TOKEN}`);
    }
});

for (const signal of ['SIGINT', 'SIGTERM']) {
    process.on(signal, () => {
        console.log(`[meting] 收到 ${signal}，正在退出`);

        server.close(() => process.exit(0));
    });
}
