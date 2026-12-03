(function () {
    'use strict';
    const live = document.getElementById('aitmt-live');
    if (!live || !window.fetch || !window.ajaxurl) return;
    const note = document.getElementById('aitmt-live-message');
    const controls = () => document.getElementById('aitmt-scan-controls');
    let active = false, busy = false, pending = '', timer, failed = false;
    function input(op) {
        return controls() && controls().querySelector('input[name="scan_op"][value="' + op + '"]');
    }
    async function request(data) {
        const r = await fetch(window.ajaxurl, {method: 'POST', credentials: 'same-origin', cache: 'no-store', body: new URLSearchParams(data)});
        if (!r.ok) throw Error(String(r.status));
        const json = await r.json();
        if (!json.success || !json.data.html) throw Error('response');
        return json.data.html;
    }
    function retry() {
        const button = document.createElement('button');
        button.type = 'button'; button.className = 'button'; button.textContent = live.dataset.retry;
        button.onclick = () => { failed = false; step('status'); };
        note.replaceChildren(button);
    }
    async function step(op) {
        clearTimeout(timer);
        if (busy) {
            if (op === 'pause' || op === 'stop') { active = false; pending = op; }
            return;
        }
        const panel = controls();
        if (!panel) return;
        const item = input(op) || panel.querySelector('input[name="scan_op"]');
        if (!item) return;
        busy = true;
        const data = new FormData(item.form);
        data.set('scan_op',op); data.set('revision',panel.dataset.revision);
        const buttons = Array.from(panel.querySelectorAll('[type=submit]')).filter(b=>!['pause','stop'].includes(b.form.elements.scan_op.value));
        if(op !== 'status') buttons.forEach(b=>{ b.disabled = true; });
        if (op !== 'status') note.textContent = live.dataset.busy;
        try {
            const html = await request(data);
            const next = new DOMParser().parseFromString(html,'text/html').getElementById('aitmt-scan-controls');
            if (!next) throw Error('response');
            if (op !== 'status' || panel.dataset.revision !== next.dataset.revision) panel.replaceWith(next);
            note.replaceChildren(); failed = false;
        } catch (e) {
            active = false; pending = ''; failed = true; retry();
        } finally { busy = false; buttons.forEach(b=>{ b.disabled = false; }); }
        if (failed) return;
        if (pending) { const action = pending; pending = ''; if (input(action)) step(action); return; }
        if (active && !document.hidden) {
            const follow = input('continue') || input('next');
            if (follow) timer = setTimeout(() => step(follow.value),350);
            else active = false;
        }
    }
    document.addEventListener('submit',e => {
        const f = e.target;
        if (!f.closest('#aitmt-scan-controls')) return;
        const op = f.elements.scan_op.value;
        e.preventDefault(); active = !['stop','pause'].includes(op); step(op);
    });
    async function poll() {
        if (!document.hidden) {
            try { live.innerHTML = await request({action:'aitmt_live_status',_ajax_nonce:live.dataset.nonce}); }
            catch (e) { if (!failed && !busy) note.textContent = live.dataset.retry; }
            if (!active && !busy && !failed && controls()) await step('status');
            else if (active && !busy && !failed && !timer) await step('status');
        }
        setTimeout(poll,6500);
    }
    document.addEventListener('visibilitychange',() => {
        if (!document.hidden && active && !busy && !failed) step('status');
    });
    setTimeout(poll,1500);
}());
