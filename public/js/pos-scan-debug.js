(function () {
    const input = document.getElementById('barcode');
    if (!input) return;
    const logEl = document.getElementById('log');
    const statsEl = document.getElementById('stats');
    const focusInfo = document.getElementById('focusInfo');
    let events = [];
    let lastTs = null;

    document.getElementById('ua').textContent = navigator.userAgent.slice(0, 120);
    document.getElementById('bd').textContent = ('BarcodeDetector' in window) ? 'didukung' : 'tidak ada';

    function activeLabel() {
        const a = document.activeElement;
        if (!a) return '-';
        return a.tagName + (a.id ? '#' + a.id : '') + (a.dataset && a.dataset.barcodeInput ? '[barcode]' : '');
    }

    function record(type, e) {
        const ts = performance.now();
        events.push({
            t: ts,
            delta: lastTs === null ? 0 : Math.round(ts - lastTs),
            type: type,
            key: e.key || '',
            code: e.code || '',
            keyCode: e.keyCode || e.which || 0,
            repeat: !!e.repeat,
            active: activeLabel(),
            value: input.value.length + ' char'
        });
        lastTs = ts;
        if (events.length > 400) events = events.slice(-400);
        render();
    }

    function render() {
        if (!events.length) {
            logEl.innerHTML = '<tr><td colspan="9" style="color:#64748b">Belum ada event.</td></tr>';
            statsEl.innerHTML = '';
            return;
        }
        logEl.innerHTML = events.map(function (x, i) {
            const cls = x.key === 'Enter' ? ' class="enter"' : (x.type === 'blur' ? ' class="blur"' : '');
            return '<tr' + cls + '><td>' + (i + 1) + '</td><td>' + x.delta + '</td><td>' + x.type + '</td><td>' +
                (x.key || '-') + '</td><td>' + (x.code || '-') + '</td><td>' + x.keyCode + '</td><td>' +
                (x.repeat ? 'ya' : '-') + '</td><td>' + x.active + '</td><td>' + x.value + '</td></tr>';
        }).join('');

        const chars = events.filter(function (x) { return x.type === 'keydown' && x.key.length === 1; }).length;
        const enters = events.filter(function (x) { return x.type === 'keydown' && x.key === 'Enter'; }).length;
        const blurs = events.filter(function (x) { return x.type === 'blur'; }).length;
        const gaps = events.filter(function (x) { return x.type === 'keydown' && x.delta > 0; }).map(function (x) { return x.delta; });
        const avg = gaps.length ? Math.round(gaps.reduce(function (a, b) { return a + b; }, 0) / gaps.length) : 0;
        const max = gaps.length ? Math.max.apply(null, gaps) : 0;
        const dur = events.length > 1 ? Math.round(events[events.length - 1].t - events[0].t) : 0;
        statsEl.innerHTML = [
            ['Karakter', chars], ['Enter', enters], ['Blur', blurs],
            ['Rata-rata gap', avg + ' ms'], ['Gap maks', max + ' ms'], ['Durasi', dur + ' ms']
        ].map(function (s) { return '<div class="stat"><b>' + s[1] + '</b><span>' + s[0] + '</span></div>'; }).join('');
    }

    ['keydown', 'keyup', 'input', 'paste', 'beforeinput', 'focus', 'blur'].forEach(function (type) {
        document.addEventListener(type, function (e) {
            if (e.target === input || type === 'focus' || type === 'blur') record(type, e);
        }, true);
    });

    document.addEventListener('focusin', function () { focusInfo.textContent = activeLabel(); }, true);
    document.addEventListener('focusout', function () { focusInfo.textContent = activeLabel(); }, true);

    document.getElementById('focusBtn').onclick = function () { input.focus(); input.select(); };
    document.getElementById('clearBtn').onclick = function () { events = []; lastTs = null; render(); input.value = ''; input.focus(); };
    document.getElementById('copyBtn').onclick = function () {
        const text = events.map(function (x) {
            return [x.delta, x.type, x.key, x.code, x.keyCode, x.repeat ? 'repeat' : '', x.active, x.value].join('\t');
        }).join('\n');
        navigator.clipboard.writeText(text).then(function () { alert('Log disalin.'); });
    };

    document.getElementById('simBtn').onclick = function () {
        events = []; lastTs = null; render();
        input.value = ''; input.focus();
        const text = document.getElementById('simText').value;
        const delay = parseInt(document.getElementById('simDelay').value, 10);
        let i = 0;
        const tick = function () {
            if (i < text.length) {
                const ch = text.charAt(i++);
                input.value += ch;
                input.dispatchEvent(new KeyboardEvent('keydown', { key: ch, code: 'Digit' + ch, keyCode: ch.charCodeAt(0), bubbles: true }));
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new KeyboardEvent('keyup', { key: ch, code: 'Digit' + ch, keyCode: ch.charCodeAt(0), bubbles: true }));
                setTimeout(tick, delay);
            } else {
                input.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', code: 'Enter', keyCode: 13, bubbles: true }));
                input.dispatchEvent(new KeyboardEvent('keyup', { key: 'Enter', code: 'Enter', keyCode: 13, bubbles: true }));
            }
        };
        tick();
    };

    document.getElementById('pasteBtn').onclick = function () {
        input.value = document.getElementById('simText').value;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.focus();
    };

    window.__scanDebugEvents = function () { return events; };
    input.focus();
})();
