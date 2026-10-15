import { readFileSync, readdirSync, statSync } from "node:fs";
import { join, relative } from "node:path";

/*
 * 构建前守卫：检查 Blade 里所有 @vite("...") 引用是否都在 vite.config.js 的 input 清单里。
 *
 * vite.config.js 的 input 是显式列表：漏登记时本地开发服务器照样能跑（直接按路径供文件），
 * 但 npm run build 生成的 public/build/manifest.json 里不会有这个条目，
 * 线上访问该页面会抛 ViteException「Unable to locate file in Vite manifest」直接 500。
 * 所以在构建前就把它拦住。
 */

const root = process.cwd();

const walk = (dir, files = []) => {
    for (const name of readdirSync(dir)) {
        const full = join(dir, name);

        if (statSync(full).isDirectory()) {
            walk(full, files);
        } else if (full.endsWith(".blade.php")) {
            files.push(full);
        }
    }

    return files;
};

// 从 vite.config.js 里抠出 input 清单里登记的字符串
const config = readFileSync(join(root, "vite.config.js"), "utf8");
const inputBlock = config.match(/input:\s*\[([\s\S]*?)\]/);
const declared = new Set(
    inputBlock ? [...inputBlock[1].matchAll(/[\x27"]([^\x27"]+)[\x27"]/g)].map((m) => m[1]) : []
);

// 扫 Blade：@vite(\x27a\x27) / @vite([\x27a\x27, \x27b\x27]) / @vite([\x27a\x27])
const used = new Map();

for (const file of walk(join(root, "resources", "views"))) {
    const source = readFileSync(file, "utf8");
    const pattern = /@vite\(\s*(\[[^\]]*\]|[\x27"][^\x27"]*[\x27"])/g;

    for (const match of source.matchAll(pattern)) {
        for (const item of match[1].matchAll(/[\x27"]([^\x27"]+)[\x27"]/g)) {
            const asset = item[1];

            if (! asset.startsWith("resources/")) {
                continue;
            }

            if (! used.has(asset)) {
                used.set(asset, relative(root, file));
            }
        }
    }
}

const missing = [...used.keys()].filter((asset) => ! declared.has(asset)).sort();

if (missing.length > 0) {
    console.error("\n[检查失败] 以下 @vite 引用没有登记进 vite.config.js 的 input 清单：\n");

    for (const asset of missing) {
        console.error("  · " + asset + "   ← " + used.get(asset));
    }

    console.error("\n本地开发不会报错，但 npm run build 后线上该页面会 500（Unable to locate file in Vite manifest）。");
    console.error("请把上面这些路径补进 vite.config.js 的 input 数组后重新构建。\n");
    process.exit(1);
}

console.log("[检查通过] Blade 中 " + used.size + " 个 @vite 引用均已登记进 vite.config.js 的 input 清单。");