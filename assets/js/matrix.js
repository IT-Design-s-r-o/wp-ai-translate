(function () {
    'use strict';
    const form = document.querySelector('[data-aitmt-matrix]');
    if (!form || !window.fetch || !window.ajaxurl) return;
    const cells = Array.from(form.querySelectorAll('[data-snapshot]'));
    const submit = Array.from(form.querySelectorAll('button[type=submit]'));
    const notices = Array.from(form.querySelectorAll('[data-save-status]'));
    const text = c => c.querySelector('textarea');
    const publish = c => c.querySelector('[data-publish]');
    const keep = c => c.querySelector('[data-keep-original]');
    cells.forEach(c => {
        const box = keep(c);
        if (box) text(c).addEventListener('input', () => {
            box.checked = false;
            box.disabled = sending || text(c).value !== text(c).defaultValue;
        });
    });
    const dirty = c => text(c).value !== text(c).defaultValue || (keep(c) && keep(c).checked) || (publish(c) && publish(c).checked);
    const say = (msg, bad) => notices.forEach(el => {
        el.textContent = msg;
        el.style.color = bad ? '#b32d2e' : '';
    });
    const busy = yes => {
        submit.forEach(b => { b.disabled = yes; });
        cells.forEach(c => { text(c).readOnly = yes; if (keep(c)) keep(c).disabled = yes || text(c).value !== text(c).defaultValue; if (publish(c)) publish(c).disabled = yes; });
    };
    let sending = false;
    form.addEventListener('click', async e => {
        const trigger=e.target.closest('[data-suggest]');
        if (!trigger || sending || !window.confirm(trigger.dataset.confirm)) return;
        const cell=trigger.closest('[data-snapshot]'), out=cell.querySelector('[data-suggestion]');
        const snapshot=cell.dataset.snapshot;
        trigger.disabled=true;
        out.textContent='…';
        try {
            const body=new URLSearchParams({action:'aitmt_suggest_text',snapshot,service:trigger.dataset.suggest,
                _ajax_nonce:form.querySelector('[name="_wpnonce"]').value});
            const response=await fetch(window.ajaxurl,{method:'POST',credentials:'same-origin',body});
            const result=await response.json();
            if (!response.ok || !result.success || !result.data.text || cell.dataset.snapshot!==snapshot) throw Error();
            const suggestion=result.data.text;
            const use=document.createElement('button');
            use.type='button';
            use.className='button button-small';
            use.textContent=trigger.dataset.use;
            use.addEventListener('click',()=>{
                if (sending || cell.dataset.snapshot!==snapshot) return;
                text(cell).value=suggestion;
                text(cell).dispatchEvent(new Event('input',{bubbles:true}));
                text(cell).focus();
                out.replaceChildren();
            });
            out.textContent=suggestion+' ';
            out.appendChild(use);
        } catch (_) { out.textContent=trigger.dataset.error; }
        finally { trigger.disabled=false; }
    });

    window.addEventListener('beforeunload', e => {
        if (sending || cells.some(dirty)) { e.preventDefault(); e.returnValue = ''; }
    });
    form.addEventListener('submit', async e => {
        e.preventDefault();
        if (sending) return;
        const changed = cells.filter(dirty);
        if (!changed.length) return say(form.dataset.unchanged);
        const empty = changed.find(c => !text(c).value.trim());
        if (empty) { text(empty).dispatchEvent(new Event("aitmt-reveal",{bubbles:true})); text(empty).focus(); return say(form.dataset.empty, true); }
        sending = true;
        busy(true);
        let saved = 0, failed = 0;
        const progress = () => form.dataset.saved + ' ' + saved + ' / ' + changed.length;
        try {
            for (let i = 0; i < changed.length; i += 25) {
                say(progress());
                const chunk = changed.slice(i, i + 25);
                const body = new URLSearchParams({
                    action: 'aitmt_save_translation_matrix',
                    _ajax_nonce: form.querySelector('[name="_wpnonce"]').value,
                    changes: JSON.stringify(chunk.map(c => ({
                        snapshot: c.dataset.snapshot, text: text(c).value,
                        keep_original: Boolean(keep(c) && keep(c).checked),
                        publish: Boolean(publish(c) && publish(c).checked)
                    })))
                });
                const res = await fetch(window.ajaxurl, {method:'POST',credentials:'same-origin',body});
                if (!res.ok) throw Error('http');
                const json = await res.json();
                if (!json.success || !json.data || !json.data.accepted) throw Error('response');
                chunk.forEach((c,k) => {
                    const out = json.data.accepted[k];
                    if (!out || !out.snapshot) {
                        failed++;
                        text(c).setAttribute('aria-invalid','true');
                        text(c).style.borderColor = '#b32d2e';
                        return;
                    }
                    c.dataset.snapshot = out.snapshot;
                    if(out.changed) {
                        if (keep(c)) keep(c).closest('label').remove();
                        c.querySelector('[data-suggest]')?.remove();
                        c.querySelector('[data-suggestion]')?.replaceChildren();
                    }
                    text(c).value = text(c).defaultValue = out.text;
                    text(c).removeAttribute('aria-invalid');
                    text(c).style.borderColor = '';
                    if (publish(c)) publish(c).checked = false;
                    if (out.status !== 'draft' && publish(c)) publish(c).closest('label').remove();
                    c.querySelector('[data-status]').textContent = out.status;
                    if (out.changed) saved++;
                });
            }
            say(progress() + (failed ? ' · ' + form.dataset.conflict : ''), failed);
            if (failed) { const bad = form.querySelector("[aria-invalid=true]"); bad.dispatchEvent(new Event("aitmt-reveal",{bubbles:true})); bad.focus(); }
        } catch (error) {
            say(progress() + ' · ' + form.dataset.network, true);
        } finally { sending = false; busy(false); form.dispatchEvent(new Event("aitmt-saved")); }
    });
    busy(false);
}());
