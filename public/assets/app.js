(() => {
    'use strict';
    let busy = false;
    let timer = null;
    let toastTimer = null;
    let filter = 'all';
    let history = [];
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const storage = {
        get(key, fallback = '') { try { return sessionStorage.getItem(key) ?? fallback; } catch { return fallback; } },
        set(key, value) { try { sessionStorage.setItem(key, value); } catch { /* Storage is optional. */ } },
    };
    try {
        const theme = localStorage.getItem('netscope-theme');
        if (theme === 'light' || theme === 'dark') document.documentElement.dataset.theme = theme;
    } catch { /* Default dark theme remains available. */ }

    function toast(message) {
        const element = document.querySelector('#toast');
        element.textContent = message;
        element.classList.add('visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => element.classList.remove('visible'), 3500);
    }

    function applyFilter() {
        const input = document.querySelector('#object-search');
        if (!input) return;
        const query = input.value.toLowerCase().trim();
        let visible = 0;
        document.querySelectorAll('.tcp-row').forEach((row) => {
            row.hidden = !((filter === 'all' || row.dataset.group === filter) && row.textContent.toLowerCase().includes(query));
            if (!row.hidden) visible++;
        });
        document.querySelector('#visible-count').textContent = `Showing ${visible} of 14 objects`;
        document.querySelector('.table-empty').hidden = visible !== 0;
        document.querySelectorAll('[data-filter]').forEach((button) => {
            const active = button.dataset.filter === filter;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', String(active));
        });
    }

    function drawChart() {
        const canvas = document.querySelector('#connection-chart');
        if (!canvas) return;
        const container = canvas.parentElement;
        const width = container.clientWidth;
        const height = container.clientHeight;
        const ratio = devicePixelRatio || 1;
        canvas.width = width * ratio;
        canvas.height = height * ratio;
        const ctx = canvas.getContext('2d');
        ctx.scale(ratio, ratio);
        const styles = getComputedStyle(document.documentElement);
        const color = styles.getPropertyValue('--accent').trim();
        const line = styles.getPropertyValue('--line').trim();
        const muted = styles.getPropertyValue('--subtle').trim();
        const left = 30, right = width - 8, top = 14, bottom = height - 25;
        const max = Math.max(4, ...history.map((sample) => sample.value));
        const ceiling = Math.ceil(max / 4) * 4;
        ctx.font = '8px Consolas, monospace';
        for (let step = 0; step <= 4; step++) {
            const y = bottom - (bottom - top) * step / 4;
            ctx.strokeStyle = line;
            ctx.setLineDash([3, 5]);
            ctx.beginPath(); ctx.moveTo(left, y); ctx.lineTo(right, y); ctx.stroke();
            ctx.fillStyle = muted; ctx.textAlign = 'right';
            ctx.fillText(String(ceiling * step / 4), left - 7, y + 3);
        }
        ctx.setLineDash([]);
        container.querySelector('.chart-empty').hidden = history.length > 1;
        if (!history.length) return;
        const firstTime = history[0].time;
        const lastTime = history.at(-1).time;
        const range = Math.max(1000, lastTime - firstTime);
        const points = history.map((sample) => ({x: history.length === 1 ? left : left + (sample.time - firstTime) / range * (right - left), y: bottom - sample.value / ceiling * (bottom - top)}));
        const gradient = ctx.createLinearGradient(0, top, 0, bottom);
        gradient.addColorStop(0, color + '27'); gradient.addColorStop(1, color + '00');
        ctx.beginPath(); ctx.moveTo(points[0].x, bottom);
        points.forEach((point) => ctx.lineTo(point.x, point.y));
        ctx.lineTo(points.at(-1).x, bottom); ctx.closePath(); ctx.fillStyle = gradient; ctx.fill();
        ctx.beginPath(); ctx.moveTo(points[0].x, points[0].y);
        points.slice(1).forEach((point) => ctx.lineTo(point.x, point.y));
        ctx.strokeStyle = color; ctx.lineWidth = 2; ctx.stroke();
        points.forEach((point) => { ctx.beginPath(); ctx.arc(point.x, point.y, 2.5, 0, Math.PI * 2); ctx.fillStyle = color; ctx.fill(); });
        const format = (time) => new Date(time).toLocaleTimeString('en-GB', {hour:'2-digit', minute:'2-digit', second:'2-digit'});
        ctx.fillStyle = muted; ctx.textAlign = 'left'; ctx.fillText(format(firstTime), left, height - 4);
        if (history.length > 1) { ctx.textAlign = 'right'; ctx.fillText(format(lastTime), right, height - 4); }
        document.querySelector('#chart-description').textContent = history.map((sample) => `${format(sample.time)}: ${sample.value} established connections`).join('; ');
    }

    function collectSnapshot() {
        const panel = document.querySelector('[data-tcp-snapshot]');
        history = [];
        if (!panel) return;
        const snapshot = JSON.parse(panel.dataset.tcpSnapshot);
        const key = `netscope-connections-${snapshot.target}`;
        try {
            history = JSON.parse(storage.get(key, '[]')).filter((sample) => Number.isFinite(sample.time) && Number.isInteger(sample.value) && sample.value >= 0).slice(-29);
        } catch { history = []; }
        const time = Date.parse(snapshot.time);
        if (Number.isInteger(snapshot.established) && snapshot.established >= 0 && Number.isFinite(time) && history.at(-1)?.time !== time) {
            history.push({time, value: snapshot.established});
            storage.set(key, JSON.stringify(history));
        }
        panel.querySelector('.sample-count').textContent = `${history.length} observed sample${history.length === 1 ? '' : 's'}`;
        drawChart();
    }

    function startTimer() {
        clearInterval(timer);
        const seconds = Number(storage.get('netscope-refresh', '0'));
        const select = document.querySelector('#refresh-interval');
        if (select) select.value = String(seconds);
        if (![10, 30, 60].includes(seconds)) return;
        timer = setInterval(() => {
            if (busy || document.hidden || document.querySelector('.edit-form[data-dirty="true"]') || document.querySelector('.editor[open]')) return;
            requestPage(location.pathname, {}, false);
        }, seconds * 1000);
    }

    function enhance() {
        window.lucide?.createIcons();
        document.querySelectorAll('[data-local-time]').forEach((time) => {
            time.textContent = new Date(time.dateTime).toLocaleTimeString('en-GB', {hour:'2-digit', minute:'2-digit', second:'2-digit'});
            time.title = new Date(time.dateTime).toLocaleString('en-GB');
        });
        const page = document.querySelector('#workspace').dataset.page;
        document.documentElement.dataset.page = page;
        document.querySelectorAll('.nav-link').forEach((link) => {
            const active = new URL(link.href).pathname === (page === 'system' ? '/' : '/tcp.php');
            link.classList.toggle('active', active);
            if (active) link.setAttribute('aria-current', 'page'); else link.removeAttribute('aria-current');
        });
        collectSnapshot();
        const bars = [...document.querySelectorAll('[data-count]')];
        const maximum = Math.max(1, ...bars.map((bar) => Number(bar.dataset.count) || 0));
        requestAnimationFrame(() => bars.forEach((bar) => bar.querySelector('.bar-fill').style.width = `${Math.max(0, Number(bar.dataset.count) || 0) / maximum * 100}%`));
        const search = document.querySelector('#object-search');
        if (search) search.value = storage.get('netscope-search');
        filter = storage.get('netscope-filter', 'all');
        if (!['all', 'traffic', 'connections', 'configuration'].includes(filter)) filter = 'all';
        applyFilter(); startTimer();
    }

    async function requestPage(url, options = {}, userInitiated = true, changeLocation = false) {
        if (busy) return;
        busy = true;
        document.body.classList.add('busy');
        document.querySelector('#workspace').setAttribute('aria-busy', 'true');
        const status = document.querySelector('.snapshot-status');
        if (status) status.textContent = options.method === 'POST' ? 'Saving and verifying…' : 'Reading agent…';
        try {
            const response = await fetch(url, {credentials: 'same-origin', ...options});
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const documentNext = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = documentNext.querySelector('#workspace');
            if (!next) throw new Error('Invalid response');
            document.querySelector('#workspace').replaceWith(next);
            document.title = documentNext.title;
            if (changeLocation) { historyAPI.pushState({}, '', url); scrollTo({top: 0, behavior: reducedMotion ? 'instant' : 'smooth'}); }
            enhance();
            const valid = next.dataset.success;
            const total = next.dataset.total;
            if (userInitiated && options.method !== 'POST') toast(`Snapshot refreshed · ${valid}/${total} objects received`);
            if (options.method === 'POST') document.querySelector('.notice')?.scrollIntoView({block:'center', behavior: reducedMotion ? 'instant' : 'smooth'});
        } catch {
            toast(options.method === 'POST' ? 'Update not confirmed. Refresh and check the value before retrying.' : 'Refresh failed. Your previous snapshot is still displayed.');
            if (status) status.textContent = 'Request failed · previous snapshot';
            document.querySelectorAll('button[aria-busy="true"]').forEach((button) => { button.disabled = false; button.removeAttribute('aria-busy'); const label = button.querySelector('[data-button-label]'); if (label) label.textContent = options.method === 'POST' ? 'Save & verify' : 'Refresh data'; });
        } finally {
            busy = false;
            document.body.classList.remove('busy');
            document.querySelector('#workspace').removeAttribute('aria-busy');
        }
    }
    const historyAPI = window.history;

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (!form.matches('.refresh-form, .edit-form')) return;
        event.preventDefault();
        if (busy) return;
        if (form.matches('.edit-form')) {
            const body = new FormData(form);
            const button = form.querySelector('button');
            button.disabled = true; button.setAttribute('aria-busy', 'true');
            button.querySelector('[data-button-label]').textContent = 'Saving…';
            form.querySelector('.edit-status').textContent = 'Sending SET and verifying the response…';
            requestPage(form.action, {method:'POST', body});
        } else requestPage(location.pathname);
    });
    document.addEventListener('input', (event) => {
        if (event.target.matches('.edit-form input[type="text"]')) event.target.form.dataset.dirty = 'true';
        if (event.target.id === 'object-search') { storage.set('netscope-search', event.target.value); applyFilter(); }
    });
    document.addEventListener('change', (event) => {
        if (event.target.id === 'refresh-interval') { storage.set('netscope-refresh', event.target.value); startTimer(); }
    });
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('button');
        if (button?.matches('.theme-toggle')) {
            const theme = document.documentElement.dataset.theme === 'light' ? 'dark' : 'light';
            document.documentElement.dataset.theme = theme;
            try { localStorage.setItem('netscope-theme', theme); } catch { /* Optional preference. */ }
            drawChart();
        }
        if (button?.matches('[data-filter]')) { filter = button.dataset.filter; storage.set('netscope-filter', filter); applyFilter(); }
        if (button?.matches('[data-copy]')) {
            const text = document.getElementById(button.dataset.copy)?.textContent;
            if (text == null) return;
            try { await navigator.clipboard.writeText(text.trim()); toast('Copied to clipboard'); } catch { toast('Clipboard unavailable. Select the value to copy it.'); }
        }
        const link = event.target.closest('.nav-link:not([data-full-navigation])');
        if (link && !event.ctrlKey && !event.metaKey && !event.shiftKey && event.button === 0) {
            event.preventDefault();
            requestPage(link.href, {}, false, true);
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === '/' && !event.target.matches('input, textarea, select')) {
            const search = document.querySelector('#object-search');
            if (search) { event.preventDefault(); search.focus(); }
        }
    });
    addEventListener('popstate', () => requestPage(location.pathname, {}, false));
    let resizeTimer;
    addEventListener('resize', () => { clearTimeout(resizeTimer); resizeTimer = setTimeout(drawChart, 100); });
    enhance();
})();
