// Hash navigation keeps WordPress redirects, history and no-script anchors working.
(function(){
    'use strict';
    const nav=document.querySelector('.aitmt-ui .ac-nav');
    if(!nav) return;
    const panels=Array.from(nav.parentElement.querySelectorAll('[data-ac-view]'));
    const links=Array.from(nav.querySelectorAll('a'));
    function select(scroll) {
        const hash=location.hash.slice(1);
        const target=document.getElementById(hash);
        const panel=target?.closest('[data-ac-view]') || panels.find(p=>p.dataset.open==='1') || panels[0];
        if(!panels.includes(panel)) return;
        panels.forEach(p=>{p.hidden=p!==panel;});
        links.forEach(link=>{
            if(link.hash==='#'+panel.id) link.setAttribute('aria-current','location');
            else link.removeAttribute('aria-current');
        });
        if(scroll && target) {
            const dest=target===panel?nav:target;
            dest.scrollIntoView({block:'start'});
        }
    }
    window.addEventListener('hashchange',()=>select(true));
    window.addEventListener('pageshow',()=>select(false));
    select(!!location.hash);
}());

(function(){
    'use strict';
    const root=document.getElementById('aitmt-start');
    if (!root) return;
    const form=root.querySelector('.as-form');
    if(!form) return;
    root.addEventListener('submit',e=>{
        if(!e.target.matches('.as-form')) return;
        if(root.querySelector('.as-form[aria-busy=true]')) {e.preventDefault();return;}
        e.target.setAttribute('aria-busy','true');
    });
    window.addEventListener('pageshow',()=>root.querySelectorAll('.as-form').forEach(f=>f.removeAttribute('aria-busy')));
    const provider=form.querySelector('[name=provider]');
    if(!provider) return;
    const get=name=>form.elements.namedItem(name);
    const source=get('source'),scope=get('scope'),budget=get('budget'),search=form.querySelector('[type=search]');
    const list=form.querySelector('.as-list'),languages=Array.from(list.querySelectorAll('label'));
    const chosen=document.createElement('div');
    chosen.className='as-tags';
    search.before(chosen);
    const locale=root.closest('.aitmt-ui').dataset.uiLocale.replace(/_/g,'-');
    const ru=locale.startsWith('ru');
    function show(box,on) {
        if(!box) return;
        box.hidden=!on;
        box.querySelectorAll('input,select').forEach(x=>{x.disabled=!on;if(x.hasAttribute('data-required'))x.required=on;});
    }
    function updateLanguages() {
        chosen.replaceChildren();
        const q=search.value.trim().toLowerCase();
        for(const label of languages){
            const x=label.querySelector('input');
            const orig=source.value===x.value;
            x.disabled=orig;
            label.hidden=orig||!((label.innerText+' '+label.textContent+' '+x.value+' '+label.dataset.eng).toLowerCase().includes(q));
            if(!x.checked || orig) continue;
            const chip=document.createElement('button');
            chip.type='button';
            chip.textContent=label.querySelector('span').textContent+' ×';
            chip.addEventListener('click',()=>{x.checked=false;updateLanguages();search.focus();});
            chosen.appendChild(chip);
        }
        search.setCustomValidity(chosen.childElementCount?'':(ru?'Выберите язык перевода':'Choose a target language'));
    }
    let previous=provider.value;
    function showFields(){
        const google=provider.value==='google_translate';
        if(previous!==provider.value)budget.value=google?'google':'saved';
        previous=provider.value;
        budget.options[0].disabled=!google;
        budget.options[0].hidden=!google;
        form.querySelectorAll('[data-service]').forEach(x=>show(x,x.dataset.service===provider.value));
        form.querySelectorAll('[data-budget]').forEach(x=>show(x,x.dataset.budget===budget.value));
        show(form.querySelector('[data-site]'),scope.value==='site');
        show(form.querySelector('[data-front]'),scope.value==='front');
        form.querySelector('[data-publish]').hidden=get('draft').checked;
        updateLanguages();
    }
    for(const label of languages)label.dataset.eng=label.textContent;
    search.addEventListener('input',updateLanguages);
    search.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();const x=list.querySelector('label:not([hidden]) input');if(x){x.checked=true;search.value='';updateLanguages();}}});
    form.addEventListener('change',showFields);
    function localize(){
        try {
            const names=new Intl.DisplayNames([locale],{type:'language'});
            Array.from(source.options).forEach(opt=>{const n=names.of(opt.value);opt.textContent=n.charAt(0).toUpperCase()+n.slice(1)+' · '+opt.value.toUpperCase();});
        } catch (_) {}
        showFields();
    }
    showFields();
    if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',localize);
    else localize();
}());

(function(){
    'use strict';
    const panel=document.getElementById('aitmt-coverage');
    if(!panel || !window.fetch || !window.ajaxurl) return;
    const trigger=panel.querySelector('.ac-toolbar button'),status=panel.querySelector('.ac-status');
    if(!trigger) return;
    const copy=JSON.parse(panel.dataset.copy);
    const body=panel.querySelector('.ac-body');
    const idleLabel=trigger.textContent;
    let active=null;
    let locked=trigger.disabled;
    function finish(run,message,retry=false) {
        if (run!==active) return;
        clearTimeout(run.timer);
        active=null;
        panel.classList.remove('ac-running');
        body.removeAttribute('aria-busy');
        trigger.textContent=retry ? copy.retry : idleLabel;
        trigger.disabled=locked;
        status.textContent=locked ? copy.blocked : message;
    }
    function stop(message) {
        if (!active) return;
        const run=active;
        finish(run,message);
        if (run.controller) run.controller.abort();
    }
    // Limit each step, including response JSON. A large site can still take many steps.
    async function step(run) {
        if (active!==run) return;
        run.controller=window.AbortController ? new AbortController() : null;
        run.timer=setTimeout(()=>{
            if (active!==run) return;
            finish(run,copy.timeout,true);
            if (run.controller) run.controller.abort();
        },30000);
        try {
            const payload=new URLSearchParams({action:'aitmt_coverage',_ajax_nonce:panel.dataset.nonce,ticket:run.ticket,rev:run.rev});
            const response=await fetch(window.ajaxurl,{method:'POST',body:payload,credentials:'same-origin',cache:'no-store',signal:run.controller?.signal});
            if (run!==active) return;
            if (!response.ok) {
                finish(run,response.status===403 ? copy.refresh : copy.error+' (HTTP '+response.status+')',true);
                return;
            }
            const result=await response.json();
            if (run!==active) return;
            clearTimeout(run.timer);
            const data=result && result.success && result.data;
            if (!data) throw Error();
            if (data.html) {
                const oldForm=body.querySelector('.ac-plan');
                body.innerHTML=data.html;
                const nextForm=body.querySelector('.ac-plan');
                if(oldForm && nextForm) {
                    const choice=oldForm.elements.namedItem('op').value;
                    const select=nextForm.elements.namedItem('op');
                    if(Array.from(select.options).some(o=>o.value===choice)) {
                        select.value=choice;
                        const budget=nextForm.elements.namedItem('budget');
                        const previous=oldForm.elements.namedItem('budget');
                        if(budget && previous) budget.value=previous.value;
                    }
                }
                try {
                    const names=new Intl.DisplayNames([panel.closest('[data-ui-locale]').dataset.uiLocale.replace(/_/g,'-')],{type:'language',fallback:'none'});
                    body.querySelectorAll('[data-au-language]').forEach(el=>{
                        const name=names.of(el.dataset.auLanguage.replace(/_/g,'-'));
                        if (name) el.textContent=name.slice(0,1).toLocaleUpperCase()+name.slice(1);
                    });
                } catch (_) { /* Keep the server label for unsupported locales. */ }
                finish(run,'');
                return;
            }
            if (!data.ticket || !Number.isInteger(data.rev) || data.rev<=run.rev) throw Error();
            run.ticket=data.ticket;
            run.rev=data.rev;
            const parts=[copy.busy,copy.pages+' '+data.pages,copy.versions+' '+data.checked];
            if(data.failed) parts.push(copy.failed+' '+data.failed);
            if(data.next) parts.push(copy.next+' '+data.next.toUpperCase());
            status.textContent=parts.join(' · ');
            run.timer=setTimeout(()=>step(run),400);
        } catch (_) {
            finish(run,copy.error,true);
        }
    }
    function verify() {
        if (active || locked) return;
        active={ticket:'',rev:0};
        panel.classList.add('ac-running');
        body.setAttribute('aria-busy','true');
        trigger.textContent=copy.stop;
        status.textContent=copy.busy+' …';
        step(active);
    }
    trigger.addEventListener('click',()=>active ? stop(copy.stopped) : verify());
    document.addEventListener('aitmt:worker-state',e=>{
        const wasLocked=locked;
        locked=e.detail==='running';
        if (locked) {
            stop(copy.blocked);
            status.textContent=copy.blocked;
        } else if (wasLocked) status.textContent='';
        trigger.disabled=locked;
    });
    document.addEventListener('aitmt:finished',verify);
    window.addEventListener('pagehide',()=>stop(copy.stopped));
    if(panel.dataset.auto==='1') verify();
}());
