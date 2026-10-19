// 临时测试：模拟修改「每字重复」并触发 input 事件，确认会重新生成。
const drawn = [];

const makeContext = () => ({
    fillStyle: '',
    strokeStyle: '',
    lineWidth: 1,
    lineJoin: '',
    lineCap: '',
    font: '',
    textAlign: '',
    textBaseline: '',
    setLineDash() {},
    save() {},
    restore() {},
    scale() {},
    translate() {},
    beginPath() {},
    closePath() {},
    moveTo() {},
    lineTo() {},
    stroke() {},
    fill() {},
    arc() {},
    fillRect() {},
    strokeRect() {},
    setTransform() {},
    fillText(text) {
        drawn.push(String(text));
    },
    strokeText(text) {
        drawn.push(String(text));
    },
});

const makeElement = (tag) => {
    const listeners = {};
    const element = {
        tagName: tag.toUpperCase(),
        children: [],
        style: {},
        dataset: {},
        className: '',
        textContent: '',
        value: '',
        checked: false,
        selected: false,
        disabled: false,
        type: '',
        classList: { add() {}, remove() {}, toggle() {}, contains: () => false },
        append(...children) {
            this.children.push(...children);
        },
        replaceChildren(...children) {
            this.children = children;
        },
        addEventListener(type, handler) {
            (listeners[type] ??= []).push(handler);
        },
        dispatch(type) {
            (listeners[type] ?? []).forEach((handler) => handler({ type, target: element }));
        },
        get childElementCount() {
            return this.children.length;
        },
    };

    if (tag === 'canvas') {
        const context = makeContext();
        element.width = 0;
        element.height = 0;
        element.getContext = () => context;
    }

    return element;
};

const makeSelect = () => {
    const select = makeElement('select');
    const options = [];

    Object.defineProperty(select, 'value', {
        get() {
            return options.find((option) => option.selected)?.value ?? options[0]?.value ?? '';
        },
        set(next) {
            options.forEach((option) => {
                option.selected = option.value === next;
            });
        },
    });

    select.append = (option) => options.push(option);

    return select;
};

const root = makeElement('div');
root.dataset.endpoint = '';

const elements = {
    '#cb-text': Object.assign(makeElement('textarea'), { value: '天地玄黄' }),
    '#cb-title': Object.assign(makeElement('input'), { value: '练字' }),
    '#cb-repeat': Object.assign(makeElement('input'), { value: '3' }),
    '#cb-cell': makeSelect(),
    '#cb-grid': makeSelect(),
    '#cb-font': makeSelect(),
    '#cb-trace': makeSelect(),
    '#cb-color': makeSelect(),
    '#cb-pinyin': makeElement('input'),
    '#cb-generate': makeElement('button'),
    '#cb-print': makeElement('button'),
    '#cb-status': makeElement('p'),
    '#cb-meta': makeElement('span'),
    '#cb-pages': makeElement('div'),
    '#cb-empty': makeElement('p'),
};

root.querySelector = (selector) => elements[selector] ?? null;

globalThis.window = globalThis;
globalThis.document = {
    readyState: 'complete',
    querySelector: (selector) => (selector === '[data-tool]' ? root : null),
    querySelectorAll: () => [],
    addEventListener(type, handler) {
        (globalThis.__docListeners ??= {});
        (globalThis.__docListeners[type] ??= []).push(handler);
    },
    createElement: (tag) => makeElement(tag),
};

await import('./resources/js/tools/copybook.js');
await new Promise((resolve) => setTimeout(resolve, 80));

const count = () => drawn.filter((text) => /^\p{Script=Han}$/u.test(text)).length;

console.log('初始 glyphs=' + count());

drawn.length = 0;
elements['#cb-repeat'].value = '6';
elements['#cb-repeat'].dispatch('input');
await new Promise((resolve) => setTimeout(resolve, 600));

console.log('改成 6 后 glyphs=' + count() + ' meta=' + elements['#cb-meta'].textContent);
