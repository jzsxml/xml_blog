/**
 * 轻量 HTML 压缩：去除注释与多余空白，保护 pre / textarea / script / style 内容。
 */

const PROTECTED = /<(pre|textarea|script|style)\b[^>]*>[\s\S]*?<\/\1>/gi;

export function minifyHtml(source) {
    const blocks = [];

    let output = String(source ?? '').replace(/<!--(?!\[if)[\s\S]*?-->/g, '');

    output = output.replace(PROTECTED, (match) => {
        blocks.push(match);

        return `\u0000${blocks.length - 1}\u0000`;
    });

    output = output
        .replace(/\s+/g, ' ')
        .replace(/\s*\u0000(\d+)\u0000\s*/g, '\u0000$1\u0000')
        .replace(/>\s+</g, '><')
        .replace(/^\s+|\s+$/g, '');

    return output.replace(/\u0000(\d+)\u0000/g, (match, index) => blocks[Number(index)]);
}

/**
 * 简易 SQL 压缩：去除注释并折叠空白。
 */
export function minifySql(source) {
    return String(source ?? '')
        .replace(/\/\*[\s\S]*?\*\//g, ' ')
        .replace(/--[^\n]*/g, ' ')
        .replace(/\s+/g, ' ')
        .replace(/\s*([(),;])\s*/g, '$1')
        .trim();
}
