import {
    UNIT_GROUPS,
    ageInfo,
    bmiInfo,
    convertUnit,
    formatMoney,
    mortgage,
    prettyNumber,
} from './lib/device-utils.js';
import { debounce, initTabs, initToolkit, showFeedback, toast } from './shared.js';

function statCard(label, value) {
    const box = document.createElement('div');
    box.className = 'rounded-xl bg-slate-50 px-3 py-2';

    const title = document.createElement('p');
    title.className = 'text-[11px] text-slate-400';
    title.textContent = label;

    const content = document.createElement('p');
    content.className = 'mt-0.5 break-all font-mono text-sm text-slate-700';
    content.textContent = value;

    box.append(title, content);

    return box;
}

function renderTable(container, headers, rows, { empty = '没有数据' } = {}) {
    container.replaceChildren();

    if (! rows.length) {
        const tip = document.createElement('p');
        tip.className = 'text-sm text-slate-400';
        tip.textContent = empty;
        container.append(tip);

        return;
    }

    const table = document.createElement('table');
    table.className = 'min-w-full border-collapse text-sm';

    const thead = document.createElement('thead');
    const headRow = document.createElement('tr');

    headers.forEach((header) => {
        const cell = document.createElement('th');
        cell.className = 'border-b border-slate-200 bg-slate-50 px-3 py-2 text-left text-xs font-semibold text-slate-500';
        cell.textContent = header;
        headRow.append(cell);
    });

    thead.append(headRow);
    table.append(thead);

    const tbody = document.createElement('tbody');

    rows.forEach((row) => {
        const line = document.createElement('tr');
        line.className = 'odd:bg-white even:bg-slate-50/60';

        row.forEach((value, index) => {
            const cell = document.createElement('td');
            cell.className = index === 1
                ? 'border-b border-slate-100 px-3 py-1.5 font-mono text-[13px] text-slate-700'
                : 'border-b border-slate-100 px-3 py-1.5 text-slate-600';
            cell.textContent = value;
            line.append(cell);
        });

        tbody.append(line);
    });

    table.append(tbody);
    container.append(table);
}

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();
    initTabs();

    const find = (id) => root.querySelector(`#${id}`);

    /* ------------------------------ 键盘测试 ------------------------------ */
    const history = [];

    const paintHistory = () => {
        const box = find('key-history');
        box.replaceChildren();

        history.slice(-16).reverse().forEach((item) => {
            const chip = document.createElement('span');
            chip.className = 'rounded-lg bg-slate-100 px-2 py-1 font-mono text-[11px] text-slate-600';
            chip.textContent = `${item.key} · ${item.code}`;
            box.append(chip);
        });
    };

    find('keyboard-zone').addEventListener('keydown', (event) => {
        event.preventDefault();

        const modifiers = [
            event.ctrlKey ? 'Ctrl' : null,
            event.altKey ? 'Alt' : null,
            event.shiftKey ? 'Shift' : null,
            event.metaKey ? 'Meta' : null,
        ].filter(Boolean);

        find('key-main').textContent = event.key === ' ' ? 'Space' : event.key;
        find('key-detail').textContent = `code: ${event.code} · keyCode: ${event.keyCode} · which: ${event.which}${modifiers.length ? ` · 组合键: ${modifiers.join(' + ')}` : ''}`;

        history.push({ key: event.key === ' ' ? 'Space' : event.key, code: event.code });
        paintHistory();
    });

    find('keyboard-zone').addEventListener('keyup', () => {
        find('key-main').textContent = '—';
        find('key-detail').textContent = 'key / code / keyCode 会实时显示';
    });

    find('key-clear').addEventListener('click', () => {
        history.length = 0;
        paintHistory();
        toast('已清空按键记录');
    });

    /* ------------------------------ 鼠标测试 ------------------------------ */
    const mouseState = find('mouse-state');
    const pressed = { left: false, middle: false, right: false };
    let moveCount = 0;

    const paintMouse = (position = { x: 0, y: 0 }) => {
        const order = ['left', 'middle', 'right'];
        const labels = { left: '左键', middle: '中键', right: '右键' };

        mouseState.replaceChildren(
            statCard('坐标', `${position.x}, ${position.y}`),
            statCard('移动次数', String(moveCount)),
            ...order.map((key) => statCard(labels[key], pressed[key] ? '按下' : '抬起')),
        );
    };

    const zone = find('mouse-zone');
    let last = { x: 0, y: 0 };

    zone.addEventListener('mousemove', (event) => {
        const rect = zone.getBoundingClientRect();
        last = { x: Math.round(event.clientX - rect.left), y: Math.round(event.clientY - rect.top) };
        moveCount += 1;
        zone.textContent = `坐标 ${last.x}, ${last.y} · 区域 ${Math.round(rect.width)} × ${Math.round(rect.height)}`;
        paintMouse(last);
    });

    zone.addEventListener('mouseleave', () => {
        zone.textContent = '在此区域移动鼠标并点击任意按键';
    });

    zone.addEventListener('mousedown', (event) => {
        event.preventDefault();
        pressed.left = (event.buttons & 1) === 1;
        pressed.middle = (event.buttons & 4) === 4;
        pressed.right = (event.buttons & 2) === 2;
        paintMouse(last);
    });

    zone.addEventListener('mouseup', (event) => {
        pressed.left = (event.buttons & 1) === 1;
        pressed.middle = (event.buttons & 4) === 4;
        pressed.right = (event.buttons & 2) === 2;
        paintMouse(last);
    });

    zone.addEventListener('contextmenu', (event) => {
        event.preventDefault();
        toast('已捕获右键，并阻止了默认菜单');
    });

    zone.addEventListener('wheel', (event) => {
        event.preventDefault();
        toast(`滚轮 ${event.deltaY > 0 ? '向下' : '向上'} ${Math.abs(Math.round(event.deltaY))}`);
    }, { passive: false });

    paintMouse();

    /* ------------------------------ 麦克风测试 ------------------------------ */
    let audioContext = null;
    let micStream = null;
    let micFrame = null;

    find('mic-start').addEventListener('click', async () => {
        try {
            micStream = await navigator.mediaDevices.getUserMedia({ audio: true });
            audioContext = new (window.AudioContext ?? window.webkitAudioContext)();
            const source = audioContext.createMediaStreamSource(micStream);
            const analyser = audioContext.createAnalyser();
            analyser.fftSize = 1024;
            source.connect(analyser);
            const data = new Uint8Array(analyser.fftSize);

            showFeedback(find('mic-status'), '正在检测麦克风电平，说话或播放声音可以看到音量变化。', 'ok');

            const tick = () => {
                analyser.getByteTimeDomainData(data);
                let sum = 0;

                data.forEach((value) => {
                    const centered = (value - 128) / 128;
                    sum += centered * centered;
                });

                const rms = Math.sqrt(sum / data.length);
                const level = Math.min(100, Math.round(rms * 320));

                find('mic-level').style.width = `${level}%`;
                find('mic-level').className = `h-full rounded-full transition-[width] duration-75 ${level > 70 ? 'bg-rose-500' : level > 35 ? 'bg-amber-500' : 'bg-emerald-500'}`;
                micFrame = requestAnimationFrame(tick);
            };

            tick();
        } catch (error) {
            showFeedback(find('mic-status'), `无法访问麦克风：${error.message}（请检查权限设置）`);
        }
    });

    find('mic-stop').addEventListener('click', () => {
        if (micFrame) {
            cancelAnimationFrame(micFrame);
            micFrame = null;
        }

        micStream?.getTracks().forEach((track) => track.stop());
        audioContext?.close();
        micStream = null;
        audioContext = null;
        find('mic-level').style.width = '0%';

        if (find('mic-status').classList.contains('tool-ok')) {
            showFeedback(find('mic-status'), '麦克风检测已停止。', 'ok');
        }
    });

    /* ------------------------------ 摄像头测试 ------------------------------ */
    let cameraStream = null;

    find('camera-start').addEventListener('click', async () => {
        try {
            cameraStream = await navigator.mediaDevices.getUserMedia({ video: { width: { ideal: 1280 }, height: { ideal: 720 } } });
            const video = find('camera-preview');
            video.srcObject = cameraStream;
            await video.play();

            const track = cameraStream.getVideoTracks()[0];
            const settings = track.getSettings?.() ?? {};

            showFeedback(
                find('camera-status'),
                `摄像头已开启：${track.label || '未知设备'} · ${settings.width ?? '?'} × ${settings.height ?? '?'}`,
                'ok',
            );
        } catch (error) {
            showFeedback(find('camera-status'), `无法访问摄像头：${error.message}（请检查权限设置）`);
        }
    });

    find('camera-stop').addEventListener('click', () => {
        cameraStream?.getTracks().forEach((track) => track.stop());
        cameraStream = null;
        find('camera-preview').srcObject = null;

        if (find('camera-status').classList.contains('tool-ok')) {
            showFeedback(find('camera-status'), '摄像头已关闭。', 'ok');
        }
    });

    /* -------------------------------- 屏幕 -------------------------------- */
    let screenToken = 0;

    const runScreen = () => {
        const info = find('screen-info');
        const ratio = window.devicePixelRatio || 1;
        const token = (screenToken += 1);

        info.replaceChildren(
            statCard('屏幕分辨率', `${screen.width} × ${screen.height}`),
            statCard('物理像素', `${Math.round(screen.width * ratio)} × ${Math.round(screen.height * ratio)}`),
            statCard('可用区域', `${screen.availWidth} × ${screen.availHeight}`),
            statCard('像素比 DPR', String(ratio)),
            statCard('颜色深度', `${screen.colorDepth} bit`),
            statCard('窗口内尺寸', `${window.innerWidth} × ${window.innerHeight}`),
            statCard('视口（不含滚动条）', `${document.documentElement.clientWidth} × ${document.documentElement.clientHeight}`),
            statCard('触摸支持', 'ontouchstart' in window || navigator.maxTouchPoints > 0 ? `支持（${navigator.maxTouchPoints} 点）` : '不支持'),
            statCard('在线状态', navigator.onLine ? '在线' : '离线'),
            statCard('平台', navigator.platform || '未知'),
            statCard('CPU 核心', navigator.hardwareConcurrency ? `${navigator.hardwareConcurrency} 核` : '未知'),
            statCard('设备内存', navigator.deviceMemory ? `${navigator.deviceMemory} GB` : '未知'),
        );

        // 通过 requestAnimationFrame 估算刷新率
        let frames = 0;
        const started = performance.now();

        const count = () => {
            frames += 1;

            if (performance.now() - started >= 1000) {
                if (token !== screenToken) {
                    return;
                }

                const fps = Math.round((frames * 1000) / (performance.now() - started));

                info.append(statCard('估算刷新率', `${fps} Hz`));

                return;
            }

            requestAnimationFrame(count);
        };

        requestAnimationFrame(count);
    };

    find('screen-run').addEventListener('click', runScreen);

    root.querySelectorAll('[data-screen-color]').forEach((button) => {
        button.addEventListener('click', () => {
            const box = find('screen-color');
            const color = button.dataset.screenColor;

            if (color === 'off') {
                box.classList.add('hidden');
                box.style.backgroundColor = '';

                return;
            }

            box.classList.remove('hidden');
            box.style.backgroundColor = color;
            box.textContent = '';
        });
    });

    /* ------------------------------ 单位换算 ------------------------------ */
    const groupSelect = find('unit-group');
    const fromSelect = find('unit-from');
    const toSelect = find('unit-to');

    Object.entries(UNIT_GROUPS).forEach(([key, config]) => groupSelect.add(new Option(config.label, key)));

    const fillUnits = () => {
        const config = UNIT_GROUPS[groupSelect.value];
        const previousFrom = fromSelect.value;
        const previousTo = toSelect.value;

        fromSelect.replaceChildren();
        toSelect.replaceChildren();

        Object.entries(config.units).forEach(([key, [label]]) => {
            fromSelect.add(new Option(label, key));
            toSelect.add(new Option(label, key));
        });

        const keys = Object.keys(config.units);
        fromSelect.value = keys.includes(previousFrom) ? previousFrom : keys[0];
        toSelect.value = keys.includes(previousTo) && previousTo !== fromSelect.value ? previousTo : keys[1] ?? keys[0];
    };

    const runUnit = () => {
        try {
            const result = convertUnit(find('unit-value').value, groupSelect.value, fromSelect.value, toSelect.value);
            const main = statCard('换算结果', `${prettyNumber(result.result)} ${result.toLabel}`);

            main.lastElementChild.id = 'unit-result-value';

            find('unit-result').replaceChildren(
                main,
                statCard('原始值', `${prettyNumber(result.amount)} ${result.fromLabel}`),
                statCard('换算关系', result.formula),
            );

            renderTable(
                find('unit-table'),
                ['单位', '数值', '说明'],
                result.list.map((item) => [item.label, prettyNumber(item.value), item.active ? '当前目标单位' : '']),
            );

            find('unit-table-output').textContent = result.list
                .map((item) => `${item.label}\t${prettyNumber(item.value)}`)
                .join('\n');

            showFeedback(find('unit-status'), `${result.groupLabel}：${prettyNumber(result.amount)} ${result.fromLabel} = ${prettyNumber(result.result)} ${result.toLabel}`, 'ok');
        } catch (error) {
            find('unit-result').replaceChildren();
            find('unit-table').replaceChildren();
            showFeedback(find('unit-status'), error.message);
        }
    };

    groupSelect.addEventListener('change', () => {
        fillUnits();
        runUnit();
    });

    ['unit-value'].forEach((id) => find(id).addEventListener('input', debounce(runUnit, 250)));
    ['unit-from', 'unit-to'].forEach((id) => find(id).addEventListener('change', runUnit));

    find('unit-run').addEventListener('click', runUnit);
    find('unit-swap-units').addEventListener('click', () => {
        const from = fromSelect.value;

        fromSelect.value = toSelect.value;
        toSelect.value = from;
        runUnit();
    });

    /* ------------------------------ 生活计算 ------------------------------ */
    const today = new Date();
    const pad = (value) => String(value).padStart(2, '0');

    find('age-target').value = `${today.getFullYear()}-${pad(today.getMonth() + 1)}-${pad(today.getDate())}`;
    find('age-birth').value = '1995-06-15';

    const runAge = () => {
        try {
            const info = ageInfo(find('age-birth').value, find('age-target').value);

            find('age-result').replaceChildren(
                statCard('周岁', `${info.years} 岁`),
                statCard('精确年龄', info.label),
                statCard('总月数', String(info.totalMonths)),
                statCard('总周数', String(info.totalWeeks)),
                statCard('总天数', String(info.totalDays)),
                statCard('总小时', String(info.totalHours)),
                statCard('下次生日', `${info.nextBirthday.getFullYear()}-${pad(info.nextBirthday.getMonth() + 1)}-${pad(info.nextBirthday.getDate())}`),
                statCard('距生日', `${info.daysToNext} 天`),
                statCard('星座', info.zodiac),
            );

            find('age-status').classList.add('hidden');
        } catch (error) {
            find('age-result').replaceChildren();
            showFeedback(find('age-status'), error.message);
        }
    };

    const runLoan = () => {
        try {
            const result = mortgage({
                amount: find('loan-amount').value,
                years: find('loan-years').value,
                rate: find('loan-rate').value,
                type: find('loan-type').value,
            });

            const isEqualPrincipal = result.type === 'equal-principal';

            find('loan-result').replaceChildren(
                statCard(isEqualPrincipal ? '首月月供' : '每月月供', `${formatMoney(result.firstPayment)} 元`),
                isEqualPrincipal ? statCard('末月月供', `${formatMoney(result.lastPayment)} 元`) : statCard('还款月数', `${result.months} 期`),
                isEqualPrincipal ? statCard('每月递减', `${formatMoney(result.monthlyDecrease)} 元`) : statCard('还款方式', '等额本息'),
                statCard('支付利息', `${formatMoney(result.totalInterest)} 元`),
                statCard('本息合计', `${formatMoney(result.totalPayment)} 元`),
                statCard('利息占比', `${((result.totalInterest / result.totalPayment) * 100).toFixed(1)}%`),
            );

            renderTable(
                find('loan-table'),
                ['期数', '月供（元）', '本金（元）', '利息（元）', '剩余本金（元）'],
                result.schedule.slice(0, 12).map((item) => [
                    `第 ${item.index} 期`,
                    formatMoney(item.payment),
                    formatMoney(item.principal),
                    formatMoney(item.interest),
                    formatMoney(item.balance),
                ]),
            );

            const more = result.schedule.length > 12 ? `（仅展示前 12 期，共 ${result.schedule.length} 期）` : '';

            showFeedback(find('loan-status'), `${isEqualPrincipal ? '等额本金' : '等额本息'} · 共 ${result.months} 期，总利息 ${formatMoney(result.totalInterest)} 元 ${more}`, 'ok');
        } catch (error) {
            find('loan-result').replaceChildren();
            find('loan-table').replaceChildren();
            showFeedback(find('loan-status'), error.message);
        }
    };

    const runBmi = () => {
        try {
            const info = bmiInfo({ height: find('bmi-height').value, weight: find('bmi-weight').value });
            const label = document.createElement('p');
            label.className = `text-sm font-medium ${info.tone}`;
            label.textContent = `评估结果：${info.level}`;

            find('bmi-result').replaceChildren(
                statCard('BMI', info.bmi.toFixed(2)),
                statCard('健康区间', `${info.standard.min.toFixed(1)} ~ ${info.standard.max.toFixed(1)}`),
                statCard('理想体重', `${info.idealWeight.toFixed(1)} kg`),
                statCard('与区间差距', info.diffLabel),
            );

            find('bmi-advice').replaceChildren(label);
            const advice = document.createElement('p');
            advice.className = 'mt-1 text-sm leading-relaxed text-slate-500';
            advice.textContent = info.advice;
            find('bmi-advice').append(advice);

            find('bmi-status').classList.add('hidden');
        } catch (error) {
            find('bmi-result').replaceChildren();
            find('bmi-advice').replaceChildren();
            showFeedback(find('bmi-status'), error.message);
        }
    };

    find('age-run').addEventListener('click', runAge);
    ['age-birth', 'age-target'].forEach((id) => find(id).addEventListener('change', runAge));
    find('loan-run').addEventListener('click', runLoan);
    ['loan-amount', 'loan-years', 'loan-rate'].forEach((id) => find(id).addEventListener('input', debounce(runLoan, 350)));
    find('loan-type').addEventListener('change', runLoan);
    find('bmi-run').addEventListener('click', runBmi);
    ['bmi-height', 'bmi-weight'].forEach((id) => find(id).addEventListener('input', debounce(runBmi, 300)));

    /* -------------------------------- 初始化 -------------------------------- */
    fillUnits();
    runUnit();
    runScreen();
    runAge();
    runLoan();
    runBmi();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
