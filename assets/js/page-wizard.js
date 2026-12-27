/* Local preview, server quote and explicit draft creation. No background dispatch. */
(() => {
    'use strict';
    const root = document.getElementById('aw-config');
    if (!root) return;
    const cfg = JSON.parse(root.dataset.setup);
    const get = key => document.getElementById('aw-' + key);
    const rows = [...root.querySelectorAll('[data-state]')].map(el => ({
        el, box: el.querySelector('input'), input: el.querySelector('textarea'),
        n: Number(el.dataset.n), weight: Number(el.dataset.weight)
    }));
    const byHash = new Map(rows.map(row => [row.box.value, row]));
    const manual = () => get('mode').value === 'manual';
    const tokens = () => get('unit').value === 'tokens';
    const rate = k => /^\d{1,7}([.,]\d{1,8})?$/.test(get(k).value.trim()) ? Number(get(k).value.trim().replace(',', '.')) : 0;
    const selected = () => rows.filter(row => row.input && row.box.checked);
    let state = 2, pending = false, ticket, selection, stopped = false, wake;
    function warning(text) {
        get('warning').textContent = text;
        get('warning').hidden = !text;
    }
    let averageMs = 0;
    let waitUntil = Date.now() + cfg.estimateWait * 1000;
    function estimate(count, blocked = false) {
        const box = get('eta');
        box.hidden = !cfg.free || manual() || blocked || !count || (!cfg.rpm && !averageMs);
        if (box.hidden) return;
        const waiting = Math.max(0,waitUntil-Date.now())/1000;
        const slotSeconds = cfg.rpm ? 60/cfg.rpm : 0;
        const seconds = waiting + Math.max(count*averageMs/1000, (count-(waiting ? 1 : 0))*slotSeconds);
        const minutes = Math.max(1,Math.ceil(seconds/60));
        box.textContent = cfg.eta + ' · ' + cfg.minutes.replace('%d',String(minutes));
    }
    function draw(count, s) {
        if (typeof s.wait === 'number') waitUntil = Date.now()+s.wait*1000;
        estimate(count,!!s.warning);
        get('num').textContent = count;
        ['chars','requests','in','out'].forEach(key => {
            get(key).textContent = s[key].toLocaleString();
            get(key).parentElement.hidden = (key === 'in' || key === 'out') && (!tokens() || manual());
        });
        get('cost').textContent = s.cost == null ? '—' :
            (s.cost > 0 && s.cost < 0.000001 ? '< $0.000001' : '$' + s.cost.toFixed(6).replace(/(\.\d\d\d*?)0+$/, '$1'));
        const formula = get('formula');
        formula.hidden = cfg.free || manual() || s.cost == null || !count;
        formula.textContent = tokens() ? '(' + s.in + ' × $' + rate('price') + ' + ' + s.out + ' × $' + rate('output') + ') / 1 000 000'
            : s.chars + ' × $' + rate('price') + ' / 1 000 000';
        get('assume').hidden = !tokens();
        get('jump').querySelector('span').textContent = get('cost').textContent;
        warning(s.warning);
    }
    function update() {
        if (state !== 2 || pending) return;
        const list = selected(), byHand = manual(), ai = !byHand && tokens();
        let chars = 0, n = 0, size = 0, weight = 0, requests = 0, problem = '';
        rows.forEach(row => {
            if (row.input) row.input.hidden = !(byHand && row.box.checked);
        });
        get('rates').hidden = cfg.free || byHand;
        get('output').parentElement.hidden = !ai;
        get('caption').textContent = ai ? get('caption').dataset.input : get('unit').options[0].text;
        for (const row of list) {
            if (byHand && !row.input.value.trim()) problem = cfg.blank;
            if (!byHand && row.el.dataset.mmLimit === '1') problem = cfg.mmLimit;
            if (!byHand && cfg.cap && row.n > cfg.cap) problem = cfg.long;
            if (!byHand && (!n || n >= cfg.max || (cfg.cap && size + row.n > cfg.cap))) {
                requests++; n = 0; size = 0;
            }
            n++; size += row.n; chars += row.n; weight += row.weight;
        }
        const input = ai ? weight + requests * cfg.fixed : 0, output = ai ? weight + requests * 8 : 0;
        const known = cfg.free || byHand || (rate('price') && (!ai || rate('output')));
        if (!known) problem = cfg.unknown;
        const cost = cfg.free || byHand ? 0 : !known ? null : ((ai ? input : chars) * rate('price') + output * rate('output')) / 1000000;
        draw(list.length, {chars, in:input, out:output, requests, cost, warning:problem});
        get('quote').disabled = !list.length || !!problem;
    }
    function stage(step) {
        state = step;
        document.querySelectorAll('#aitmt-wizard .aw-steps li').forEach((el,i) => {
            if (i + 1 === step) el.setAttribute('aria-current','step');
            else el.removeAttribute('aria-current');
        });
        root.querySelectorAll('[data-edit]').forEach(el => {el.hidden = step !== 2;});
        get('confirm').hidden = step !== 3;
        get('consent').hidden = step !== 3;
        get('results').hidden = step !== 4;
        root.querySelector('dl').hidden = root.querySelector('.aw-price').hidden = step === 4;
        get('rates').hidden = cfg.free || step === 4 || manual();
        get('rates').querySelectorAll('input, select').forEach(el => {el.disabled = step !== 2;});
        rows.forEach(row => {
            row.el.hidden = step !== 2 && !row.box.checked;
            row.box.disabled = !row.input || step !== 2;
            if (row.input) row.input.readOnly = step !== 2;
        });
        get('heading').textContent = get('heading').dataset.title + ' · ' + (step === 2 ? rows.length : selection.selected.length);
        get('agree').checked = false;
        get('agree').parentElement.hidden = manual() || !ticket;
        get('run').disabled = !ticket || !manual();
        warning('');
        const focus = step === 4 ? get('result') : get('heading');
        focus.focus({preventScroll:true});
        document.querySelector('#aitmt-wizard .aw-steps').scrollIntoView({block:'start'});
    }
    async function send(d) {
        const body = new URLSearchParams({action:'aitmt_page_wizard',_ajax_nonce:cfg.nonce,selection:JSON.stringify(d)});
        let response;
        try {
            response = await (await fetch(window.ajaxurl,{method:'POST',body,credentials:'same-origin'})).json();
        } catch (_) { throw new Error(cfg.error); }
        if (!response || !response.success) throw new Error(typeof response.data === 'string' ? response.data : cfg.error);
        return response.data;
    }
    function collect() {
        const list = selected(), texts = {};
        if (manual()) list.forEach(row => {texts[row.box.value] = row.input.value.trim();});
        return {id:cfg.id,target:cfg.target,version:cfg.version,mode:get('mode').value,
            unit:get('unit').value,price:get('price').value.trim(),output:get('output').value.trim(),
            pending:list.filter(row => row.el.dataset.state === "pending").map(row => row.box.value),
            selected:list.map(row => row.box.value),texts};
    }
    get('heading').dataset.title = get('heading').textContent.split(' · ')[0];
    get('caption').dataset.input = get('caption').textContent;
    get('unit').addEventListener('change', () => {
        get('price').value = ''; get('output').value = ''; update();
    });
    root.addEventListener('input',update);
    root.addEventListener('change',update);
    ['new','none'].forEach(key => get(key).onclick = () => {
        rows.forEach(row => {row.box.checked = key === 'new' && row.el.dataset.state === 'new' && (manual() || row.el.dataset.mmLimit !== '1');});
        update();
    });
    get('jump').onclick = () => {
        (get('quote').disabled ? get('mode') : get('quote')).focus({preventScroll:true});
        root.querySelector('.aw-side').scrollIntoView({block:'start'});
    };
    get('quote').onclick = async () => {
        if (pending || state !== 2) return;
        pending = true; get('quote').disabled = true;
        selection = collect();
        root.setAttribute('aria-busy','true');
        try {
            const result = await send({...selection,op:'quote'});
            if (JSON.stringify(selection) !== JSON.stringify(collect())) {pending = false; update(); return;}
            ticket = result.ticket;
            get('service').textContent = get('mode').selectedOptions[0].text;
            stage(3);
            draw(selection.selected.length,result.summary);
        } catch (err) {
            warning(err.message);
            get('quote').disabled = false;
        } finally {
            pending = false; root.removeAttribute('aria-busy');
        }
    };
    get('agree').onchange = () => {get('run').disabled = !ticket || (!manual() && !get('agree').checked);};
    get('back').onclick = () => {ticket = null; stage(2); update();};
    get('stop').onclick = () => {stopped = true; get('stop').disabled = true; if (wake) wake();};
    get('run').onclick = async () => {
        if (state !== 3 || pending || !ticket || (!manual() && !get('agree').checked)) return;
        pending = true;
        get('run').disabled = true;
        get('result').textContent = cfg.working;
        stage(4);
        const bar = root.querySelector('progress'), remaining = new Set(selection.selected), times = [];
        const report = () => {
            bar.max = selection.selected.length; bar.value = bar.max - remaining.size;
            get('count').textContent = bar.value + ' / ' + bar.max;
            estimate(remaining.size);
        };
        report();
        try {
            while (ticket && !stopped) {
                if (!manual() && cfg.rpm && (cfg.free || times.length >= cfg.rpm)) {
                    const wait = cfg.free ? waitUntil-Date.now() : times.shift() + 62000 - Date.now();
                    if (wait > 0) {
                        const until = Date.now() + wait;
                        const countdown = () => {if (cfg.free) estimate(remaining.size); get('result').textContent = cfg.wait.replace('%d',String(Math.max(0,Math.ceil((until-Date.now())/1000))));};
                        countdown();
                        const clock = setInterval(countdown,1000);
                        await new Promise(resolve => {
                            const timeout = setTimeout(resolve,wait);
                            wake = () => {clearTimeout(timeout); resolve();};
                        });
                        clearInterval(clock);
                        wake = null;
                        get('result').textContent = cfg.working;
                    }
                    if (stopped) break;
                }
                if (!cfg.free) times.push(Date.now());
                const started = Date.now();
                const result = await send({...selection,selected:[...remaining],op:'run',consent:true,...ticket});
                ticket = result.next;
                if (cfg.free) {
                    if (result.saved.length) {
                        const elapsed = Math.max(1,Date.now()-started)/result.saved.length;
                        averageMs = averageMs ? averageMs*0.7 + elapsed*0.3 : elapsed;
                    }
                    waitUntil = Date.now() + (result.wait || 0)*1000;
                    if (ticket && result.wait && !result.saved.length) {report(); continue;}
                }
                for (const entry of result.saved) {
                    const row = byHash.get(entry.hash);
                    row.input.hidden = true;
                    const link = document.createElement('a');
                    link.href = entry.url;
                    link.textContent = entry.text + ' →';
                    link.className = 'aw-saved';
                    row.input.after(link);
                    row.el.querySelector('em').textContent = '✓';
                    remaining.delete(entry.hash);
                }
                report();
                if (result.partial || !result.saved.length) break;
            }
            get('result').textContent = remaining.size ? cfg.partial : cfg.done;
        } catch (err) { get('result').textContent = err.message; }
        finally {get('eta').hidden = true; ticket = null; get('stop').hidden = true; pending = false;}
    };
    update();
})();
