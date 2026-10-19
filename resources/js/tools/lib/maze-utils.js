/**
 * 迷宫生成与求解（纯逻辑，不碰 DOM）。
 *
 * 每个格子用 4 位掩码记录「哪几面是通的」：1=北 2=东 4=南 8=西。
 * 三种算法都生成「完美迷宫」（任意两点只有一条路径、无环），
 * 打通死胡同（braid）会额外敲掉一部分墙，让迷宫更松散、更好走。
 */

export const NORTH = 1;
export const EAST = 2;
export const SOUTH = 4;
export const WEST = 8;

/** 方向表：掩码、对应的反向掩码、坐标偏移 */
export const DIRECTIONS = [
    { mask: NORTH, opposite: SOUTH, dx: 0, dy: -1 },
    { mask: EAST, opposite: WEST, dx: 1, dy: 0 },
    { mask: SOUTH, opposite: NORTH, dx: 0, dy: 1 },
    { mask: WEST, opposite: EAST, dx: -1, dy: 0 },
];

export const ALGORITHMS = [
    { id: 'backtracker', label: '递归回溯（走廊长）' },
    { id: 'prim', label: 'Prim（分叉多）' },
    { id: 'kruskal', label: 'Kruskal（分布均匀）' },
];

/**
 * 可复现的伪随机数（mulberry32）。
 *
 * @param {number} seed
 * @returns {() => number} 0 ≤ x < 1
 */
function createRandom(seed) {
    let state = seed >>> 0;

    return () => {
        state = (state + 0x6d2b79f5) >>> 0;

        let value = state;

        value = Math.imul(value ^ (value >>> 15), value | 1);
        value ^= value + Math.imul(value ^ (value >>> 7), value | 61);

        return ((value ^ (value >>> 14)) >>> 0) / 4294967296;
    };
}

const inside = (x, y, width, height) => x >= 0 && y >= 0 && x < width && y < height;

/**
 * 生成迷宫。
 *
 * @param {{width: number, height: number, algorithm?: string, braid?: number, seed?: number}} options
 * @returns {{width: number, height: number, cells: Uint8Array, entrance: number[], exit: number[], links: number, seed: number}}
 */
export function generateMaze({ width, height, algorithm = 'backtracker', braid = 0, seed } = {}) {
    if (! Number.isInteger(width) || ! Number.isInteger(height) || width < 3 || height < 3) {
        throw new Error('迷宫宽高至少为 3');
    }

    if (width * height > 12000) {
        throw new Error('迷宫太大，请把宽 × 高控制在 12000 格以内');
    }

    const actualSeed = Number.isInteger(seed) ? seed >>> 0 : Math.floor(Math.random() * 0xffffffff);
    const random = createRandom(actualSeed);
    const cells = new Uint8Array(width * height);
    const indexOf = (x, y) => y * width + x;

    const carve = (x, y, direction) => {
        cells[indexOf(x, y)] |= direction.mask;
        cells[indexOf(x + direction.dx, y + direction.dy)] |= direction.opposite;
    };

    if (algorithm === 'prim') {
        generatePrim(width, height, cells, carve, random);
    } else if (algorithm === 'kruskal') {
        generateKruskal(width, height, cells, random);
    } else {
        generateBacktracker(width, height, cells, random);
    }

    let links = 0;

    for (let i = 0; i < cells.length; i++) {
        links += bitCount(cells[i]);
    }

    // 每条通路在两个格子里各记一次
    links /= 2;

    if (braid > 0) {
        openDeadEnds(width, height, cells, braid, random);
    }

    return {
        width,
        height,
        cells,
        entrance: [0, 0],
        exit: [width - 1, height - 1],
        links,
        seed: actualSeed,
    };
}

/** 递归回溯：一路挖到底再回退，走廊最长、岔路最少 */
function generateBacktracker(width, height, cells, random) {
    const visited = new Uint8Array(width * height);
    const stack = [[0, 0]];

    visited[0] = 1;

    while (stack.length > 0) {
        const [x, y] = stack[stack.length - 1];
        const candidates = DIRECTIONS.filter((direction) => {
            const nx = x + direction.dx;
            const ny = y + direction.dy;

            return inside(nx, ny, width, height) && ! visited[ny * width + nx];
        });

        if (candidates.length === 0) {
            stack.pop();

            continue;
        }

        const direction = candidates[Math.floor(random() * candidates.length)];
        const nx = x + direction.dx;
        const ny = y + direction.dy;

        cells[y * width + x] |= direction.mask;
        cells[ny * width + nx] |= direction.opposite;
        visited[ny * width + nx] = 1;
        stack.push([nx, ny]);
    }
}

/** 随机 Prim：从已访问区域向外长墙，分叉多、没有明显的长走廊 */
function generatePrim(width, height, cells, carve, random) {
    const visited = new Uint8Array(width * height);
    const frontier = [];
    const seedX = Math.floor(random() * width);
    const seedY = Math.floor(random() * height);

    visited[seedY * width + seedX] = 1;

    const pushWalls = (x, y) => {
        DIRECTIONS.forEach((direction) => {
            const nx = x + direction.dx;
            const ny = y + direction.dy;

            if (inside(nx, ny, width, height) && ! visited[ny * width + nx]) {
                frontier.push([x, y, direction]);
            }
        });
    };

    pushWalls(seedX, seedY);

    while (frontier.length > 0) {
        const pick = Math.floor(random() * frontier.length);
        const [x, y, direction] = frontier[pick];
        const nx = x + direction.dx;
        const ny = y + direction.dy;

        frontier.splice(pick, 1);

        if (visited[ny * width + nx]) {
            continue;
        }

        carve(x, y, direction);
        visited[ny * width + nx] = 1;
        pushWalls(nx, ny);
    }
}

/** 随机 Kruskal：把所有墙打乱后依次打通，等价于随机生成树，分叉最均匀 */
function generateKruskal(width, height, cells, random) {
    const parent = new Int32Array(width * height);

    for (let i = 0; i < parent.length; i++) {
        parent[i] = i;
    }

    const find = (node) => {
        let current = node;

        while (parent[current] !== current) {
            parent[current] = parent[parent[current]];
            current = parent[current];
        }

        return current;
    };

    const union = (a, b) => {
        const rootA = find(a);
        const rootB = find(b);

        if (rootA === rootB) {
            return false;
        }

        parent[rootB] = rootA;

        return true;
    };

    const walls = [];

    for (let y = 0; y < height; y++) {
        for (let x = 0; x < width; x++) {
            if (x + 1 < width) {
                walls.push([x, y, DIRECTIONS[1]]);
            }

            if (y + 1 < height) {
                walls.push([x, y, DIRECTIONS[2]]);
            }
        }
    }

    for (let i = walls.length - 1; i > 0; i--) {
        const j = Math.floor(random() * (i + 1));
        const temp = walls[i];

        walls[i] = walls[j];
        walls[j] = temp;
    }

    walls.forEach(([x, y, direction]) => {
        const nx = x + direction.dx;
        const ny = y + direction.dy;

        if (union(y * width + x, ny * width + nx)) {
            cells[y * width + x] |= direction.mask;
            cells[ny * width + nx] |= direction.opposite;
        }
    });
}

/** 以一定概率敲掉死胡同的隔墙，让迷宫不再到处是死角 */
function openDeadEnds(width, height, cells, probability, random) {
    for (let y = 0; y < height; y++) {
        for (let x = 0; x < width; x++) {
            const index = y * width + x;

            if (bitCount(cells[index]) !== 1 || random() > probability) {
                continue;
            }

            const closed = DIRECTIONS.filter((direction) => {
                const nx = x + direction.dx;
                const ny = y + direction.dy;

                return inside(nx, ny, width, height) && (cells[index] & direction.mask) === 0;
            });

            if (closed.length === 0) {
                continue;
            }

            const direction = closed[Math.floor(random() * closed.length)];

            cells[index] |= direction.mask;
            cells[(y + direction.dy) * width + (x + direction.dx)] |= direction.opposite;
        }
    }
}

function bitCount(value) {
    let count = 0;
    let rest = value & 0xf;

    while (rest) {
        count += rest & 1;
        rest >>= 1;
    }

    return count;
}

/**
 * BFS 求最短路径（完美迷宫下也是唯一路径）。
 *
 * @param {{width: number, height: number, cells: Uint8Array}} maze
 * @returns {Array<[number, number]>} 从入口到出口的坐标序列
 */
export function solveMaze(maze) {
    const { width, height, cells } = maze;
    const start = 0;
    const goal = height * width - 1;
    const previous = new Int32Array(width * height).fill(-1);
    const queue = [start];

    previous[start] = start;

    for (let head = 0; head < queue.length; head++) {
        const current = queue[head];

        if (current === goal) {
            break;
        }

        const x = current % width;
        const y = Math.floor(current / width);

        DIRECTIONS.forEach((direction) => {
            if ((cells[current] & direction.mask) === 0) {
                return;
            }

            const nx = x + direction.dx;
            const ny = y + direction.dy;

            if (! inside(nx, ny, width, height)) {
                return;
            }

            const next = ny * width + nx;

            if (previous[next] !== -1) {
                return;
            }

            previous[next] = current;
            queue.push(next);
        });
    }

    if (previous[goal] === -1) {
        return null;
    }

    const path = [];

    for (let node = goal; node !== start; node = previous[node]) {
        path.push([node % width, Math.floor(node / width)]);
    }

    path.push([0, 0]);
    path.reverse();

    return path;
}
