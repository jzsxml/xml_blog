import CryptoJS from 'crypto-js';
import { download, formatSize, initToolkit, toast } from './shared.js';

/**
 * 网易云 NCM 转 MP3 / FLAC：完全在浏览器本地解密，音频文件不会离开本机。
 *
 * NCM 的结构（公开格式，与 ncmdump 等开源实现一致）：
 *   1. 8 字节魔术字 CTENFDAM + 2 字节保留
 *   2. 4 字节（小端）元信息长度 + 元信息：每字节异或 0x64 后做 AES-128-ECB 解密，
 *      明文前 17 字节是固定前缀 neteasecloudmusic，其后是歌曲信息的 JSON
 *   3. 2 字节保留 + 4 字节（小端）封面长度 + 封面数据
 *   4. 4 字节（小端）密钥盒长度 + 密钥盒：同样异或 0x64 后 AES 解密，前缀之后是 RC4 密钥
 *   5. 剩下的是音频：第 i 字节异或密钥盒的第 (i % 256) 字节
 */
const MAGIC = 'CTENFDAM';
const PREFIX = 'neteasecloudmusic';

// 客户端内置的两把固定密钥（hex 形式，与各开源实现一致）
const META_KEY = CryptoJS.enc.Hex.parse('687A4852416D736F356B496E62617857');
const BOX_KEY = CryptoJS.enc.Hex.parse('2331346C6A6B5F215C5D2630553C2728');

const FORMATS = {
    mp3: { ext: 'mp3', label: 'MP3', mime: 'audio/mpeg' },
    flac: { ext: 'flac', label: 'FLAC', mime: 'audio/flac' },
    unknown: { ext: 'mp3', label: '未知', mime: 'application/octet-stream' },
};

const decoder = new TextDecoder();

/** WordArray → Uint8Array */
function toBytes(wordArray) {
    const { words, sigBytes } = wordArray;
    const bytes = new Uint8Array(sigBytes);

    for (let i = 0; i < sigBytes; i += 1) {
        bytes[i] = (words[i >>> 2] >>> (24 - (i % 4) * 8)) & 0xff;
    }

    return bytes;
}

/** 每字节异或 0x64 后做 AES-128-ECB 解密，并去掉固定前缀 */
function decryptBlock(data, key) {
    const xored = Uint8Array.from(data, (byte) => byte ^ 0x64);
    const plain = toBytes(CryptoJS.AES.decrypt(
        { ciphertext: CryptoJS.lib.WordArray.create(xored) },
        key,
        { mode: CryptoJS.mode.ECB, padding: CryptoJS.pad.Pkcs7 },
    ));

    const prefix = new TextEncoder().encode(PREFIX);
    const hasPrefix = prefix.every((byte, index) => plain[index] === byte);

    return hasPrefix ? plain.subarray(prefix.length) : plain;
}

/** 识别解密后音频的真实格式（NCM 里可能是 MP3，也可能是无损的 FLAC） */
function detectFormat(bytes) {
    if (bytes[0] === 0x49 && bytes[1] === 0x44 && bytes[2] === 0x33) {
        return FORMATS.mp3;
    }

    // MP3 帧同步字：11 个 1
    if (bytes[0] === 0xff && (bytes[1] & 0xe0) === 0xe0) {
        return FORMATS.mp3;
    }

    if (bytes[0] === 0x66 && bytes[1] === 0x4c && bytes[2] === 0x61 && bytes[3] === 0x43) {
        return FORMATS.flac;
    }

    return FORMATS.unknown;
}

/** 解密单个 NCM 文件 */
function decryptNcm(buffer) {
    const bytes = new Uint8Array(buffer);
    const view = new DataView(buffer);

    if (decoder.decode(bytes.subarray(0, 8)) !== MAGIC) {
        throw new Error('不是有效的 NCM 文件（文件头不匹配）');
    }

    let offset = 10;

    // 歌曲信息
    const metaLength = view.getUint32(offset, true);
    offset += 4;

    if (metaLength === 0 || offset + metaLength > bytes.length) {
        throw new Error('文件已损坏（歌曲信息长度异常）');
    }

    const metaRaw = decryptBlock(bytes.subarray(offset, offset + metaLength), META_KEY);
    offset += metaLength;

    let meta = {};

    try {
        meta = JSON.parse(decoder.decode(metaRaw));
    } catch (error) {
        /* 歌曲信息坏了不影响音频，继续解密 */
    }

    // 封面
    offset += 5;
    offset += 4 + view.getUint32(offset, true);

    // 密钥盒
    const boxLength = view.getUint32(offset, true);
    offset += 4;

    if (boxLength === 0 || offset + boxLength > bytes.length) {
        throw new Error('文件已损坏（密钥长度异常）');
    }

    const rc4Key = decryptBlock(bytes.subarray(offset, offset + boxLength), BOX_KEY);
    offset += boxLength;

    // 由 RC4 密钥生成 256 字节密钥盒
    const keyBox = new Uint8Array(256);

    for (let i = 0; i < 256; i += 1) {
        keyBox[i] = i;
    }

    let last = 0;

    for (let i = 0; i < 256; i += 1) {
        const swap = keyBox[i];
        last = (last + swap + rc4Key[i % rc4Key.length]) & 0xff;
        keyBox[i] = keyBox[last];
        keyBox[last] = swap;
    }

    // 音频：逐字节异或密钥盒
    const audio = bytes.slice(offset);

    for (let i = 0; i < audio.length; i += 1) {
        audio[i] ^= keyBox[i & 0xff];
    }

    return { audio, format: detectFormat(audio), meta };
}

/** 从歌曲信息里拼出文件名：「歌手 - 歌名.mp3」 */
function buildFilename(meta, sourceName, ext) {
    const title = String(meta.musicName || '').trim()
        || sourceName.replace(/\.ncm$/i, '');

    // artist 形如 [["歌手", id], ...]，个别文件是字符串数组
    const artists = (Array.isArray(meta.artist) ? meta.artist : [])
        .map((item) => (Array.isArray(item) ? item[0] : item))
        .filter((item) => typeof item === 'string' && item.trim() !== '')
        .join('、');

    const base = artists === '' ? title : `${artists} - ${title}`;

    return `${base.replace(/[\\/:*?"<>|]/g, '_').slice(0, 120)}.${ext}`;
}

/** 把解密结果包装成一条可下载的记录 */
async function convertFile(file) {
    const buffer = await file.arrayBuffer();
    const { audio, format, meta } = decryptNcm(buffer);

    if (audio.length === 0) {
        throw new Error('解密后没有音频数据');
    }

    return {
        name: buildFilename(meta, file.name, format.ext),
        size: audio.length,
        format: format.label,
        meta: {
            title: String(meta.musicName || file.name.replace(/\.ncm$/i, '')),
            album: String(meta.album || ''),
            bitrate: Number(meta.bitrate) || 0,
        },
        blob: new Blob([audio], { type: format.mime }),
    };
}

function init() {
    // 已并入「视频处理」页面，同页还有视频区块，用属性值精确定位
    const root = document.querySelector('[data-tool="ncm"]');

    if (! root) {
        return;
    }

    initToolkit();

    const input = root.querySelector('#ncm-file');
    const dropZone = root.querySelector('#ncm-drop');
    const list = root.querySelector('#ncm-list');
    const empty = root.querySelector('#ncm-empty');
    const actions = root.querySelector('#ncm-actions');
    const clearButton = root.querySelector('#ncm-clear');
    const downloadAll = root.querySelector('#ncm-download-all');
    const summary = root.querySelector('#ncm-summary');

    if (! input || ! list) {
        return;
    }

    let records = [];

    const render = () => {
        empty?.classList.toggle('hidden', records.length > 0);

        if (actions) {
            // 按钮区本身是 flex 布局，显隐要连同 flex 一起切换
            actions.classList.toggle('hidden', records.length === 0);
            actions.classList.toggle('flex', records.length > 0);
        }

        if (records.length === 0) {
            list.innerHTML = '';
            summary.textContent = '';

            return;
        }

        list.innerHTML = records.map((record, index) => {
            const status = record.status === 'done'
                ? `<span class="text-xs text-emerald-600">${record.format} · ${formatSize(record.size)}</span>`
                : record.status === 'error'
                    ? `<span class="text-xs text-rose-500">${record.error}</span>`
                    : '<span class="text-xs text-slate-400">转换中…</span>';

            const detail = record.meta?.album
                ? `<span class="text-xs text-slate-400">专辑：${record.meta.album}</span>`
                : '';

            const button = record.status === 'done'
                ? `<button type="button" class="tool-chip shrink-0" data-ncm-save="${index}">下载</button>`
                : '';

            return `
                <li class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-slate-700">${record.name}</p>
                        <div class="mt-0.5 flex flex-wrap items-center gap-2">${status}${detail}</div>
                    </div>
                    ${button}
                </li>
            `;
        }).join('');

        const done = records.filter((record) => record.status === 'done');
        const failed = records.filter((record) => record.status === 'error');

        summary.textContent = `共 ${records.length} 个文件：成功 ${done.length} 个`
            + (failed.length > 0 ? `，失败 ${failed.length} 个` : '');
    };

    const run = async (files) => {
        const ncmFiles = files.filter((file) => /\.ncm$/i.test(file.name));

        if (ncmFiles.length === 0) {
            toast('请选择 .ncm 文件', 'error');

            return;
        }

        records = ncmFiles.map((file) => ({ name: file.name, status: 'pending', size: 0 }));
        render();

        for (let index = 0; index < ncmFiles.length; index += 1) {
            try {
                const result = await convertFile(ncmFiles[index]);

                records[index] = { ...result, status: 'done' };
            } catch (error) {
                records[index] = {
                    ...records[index],
                    status: 'error',
                    error: error instanceof Error ? error.message : '转换失败',
                };
            }

            render();
        }

        const done = records.filter((record) => record.status === 'done').length;

        if (done > 0) {
            toast(`已转换 ${done} 个文件`);
        }
    };

    input.addEventListener('change', () => {
        run(Array.from(input.files ?? []));
        input.value = '';
    });

    // 拖拽上传
    if (dropZone) {
        ['dragenter', 'dragover'].forEach((type) => {
            dropZone.addEventListener(type, (event) => {
                event.preventDefault();
                dropZone.classList.add('border-indigo-400', 'bg-indigo-50/60');
            });
        });

        ['dragleave', 'drop'].forEach((type) => {
            dropZone.addEventListener(type, (event) => {
                event.preventDefault();
                dropZone.classList.remove('border-indigo-400', 'bg-indigo-50/60');
            });
        });

        dropZone.addEventListener('drop', (event) => {
            run(Array.from(event.dataTransfer?.files ?? []));
        });
    }

    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-ncm-save]');

        if (! button) {
            return;
        }

        const record = records[Number(button.dataset.ncmSave)];

        if (record?.status === 'done') {
            download(record.name, record.blob, record.blob.type);
        }
    });

    downloadAll?.addEventListener('click', () => {
        records
            .filter((record) => record.status === 'done')
            .forEach((record, index) => {
                // 浏览器会拦截同一时刻的密集下载，逐个错开
                window.setTimeout(() => download(record.name, record.blob, record.blob.type), index * 400);
            });
    });

    clearButton?.addEventListener('click', () => {
        records = [];
        render();

        if (input) {
            input.value = '';
        }
    });

    render();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
