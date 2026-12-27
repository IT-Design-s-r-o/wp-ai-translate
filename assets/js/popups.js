// Elementor may inject its dialog after WordPress has already sent the page.
(function (cfg) {
    'use strict';
    if (!cfg || !window.crypto || !crypto.subtle || !window.TextEncoder || !window.MutationObserver) return;
    const selector = '[data-elementor-type="popup"][data-elementor-id],.elementor-location-popup[data-elementor-id]';
    const queued = new Set(), done = new WeakMap(), requests = new Map();
    const ignore = 'script,style,code,pre,template,noscript,svg,iframe,object,.aitmt-editable,.aitmt-switcher,.aitmt-fallback-switcher,[data-no-translate],[data-aitmt-no-translate],[data-ai-translate-ignore],[translate=no],.notranslate,[contenteditable],.elementor-message,.elementor-error';
    const exclude = cfg.exclude.split(/[,\n]/).map(x=>x.trim()).filter(Boolean);
    const encoder = new TextEncoder();
    async function key(x) {
        const data = await crypto.subtle.digest('SHA-256',encoder.encode(x));
        return Array.from(new Uint8Array(data),b=>b.toString(16).padStart(2,'0')).join('');
    }
    function permitted(el) {
        if (!el || el.closest(ignore)) return false;
        const hidden=el.closest('[hidden],[inert]');
        if (hidden && !hidden.matches(selector)) return false;
        for (const s of exclude) { try { if (el.closest(s)) return false; } catch (_) { return false; } }
        return true;
    }
    async function apply(root, pending=null) {
        const id = root.dataset.elementorId;
        if (!/^\d+$/.test(id) || !root.isConnected || !permitted(root)) return;
        const refs = [];
        function add(node,attr) {
            const raw = attr ? node.getAttribute(attr) : node.nodeValue;
            if (!raw || raw.length>1600 || (!pending && (done.get(node)||{})[attr]===raw)) return;
            const text = raw.normalize('NFC').replace(/[\u200B-\u200D\u2060\uFEFF]/g,'').trim().replace(/\s+/gu,' ');
            if(text.length<3 || text.length>1200 || !/\p{L}/u.test(text)) return;
            const fields=done.get(node)||{}; fields[attr]=raw; done.set(node,fields);
            refs.push({node,attr,raw,text});
        }
        const tree = document.createTreeWalker(root,NodeFilter.SHOW_TEXT);
        let n;
        while((n=tree.nextNode())) {
            const e=n.parentElement;
            if (!permitted(e) || e.closest(selector)!==root || e.closest('textarea,input')) continue;
            if(e.closest('form') && !(e.closest('form.elementor-form') && e.closest('label,option,button[type=submit],button.e-form__buttons__wrapper__button,button.e-form__buttons__wrapper__button-next,button.e-form__buttons__wrapper__button-previous,.elementor-field-type-html'))) continue;
            add(n,'');
        }
        root.querySelectorAll('input[placeholder],textarea[placeholder],[title],[alt],[aria-label]').forEach(el=>{
            if (!permitted(el) || el.closest(selector)!==root) return;
            if (el.closest('form')) {
                if(el.closest('form.elementor-form') && el.matches('textarea,input:not([type]),input[type=text],input[type=tel],input[type=url],input[type=email],input[type=number],input[type=search],input[type=date],input[type=time]')) add(el,'placeholder');
            } else if (cfg.attrs) ['alt','title','aria-label'].forEach(k=>add(el,k));
        });
        await Promise.all(refs.map(async r=>{r.h=await key(r.text);}));
        const hashes=Array.from(new Set(refs.map(x=>x.h).filter(h=>!pending || pending.has(h))));
        for(let i=0;i<hashes.length;i+=100) {
            const batch=hashes.slice(i,i+100), cache=id+':'+batch.join(',');
            if(!requests.has(cache)) {
                const data=new URLSearchParams({action:'aitmt_popup_read',nonce:cfg.nonce,doc:id,target:cfg.target});
                batch.forEach(h=>data.append('hashes[]',h));
                requests.set(cache,fetch(cfg.url,{method:'POST',credentials:'same-origin',body:data}).then(async r=>{
                    const reply=await r.json();
                    if (!r.ok || !reply.success || !reply.data) throw Error('popup');
                    return reply.data;
                }));
            }
            let map;
            try { map=await requests.get(cache); }
            catch (_) {
                requests.delete(cache);
                if (pending) refreshed.delete(root);
                for (const r of refs) if (batch.includes(r.h)) delete done.get(r.node)[r.attr];
                continue;
            }
            for(const r of refs) {
                const {node,raw,attr,h}=r;
                if(!batch.includes(h) || !root.contains(node) || typeof map[h]!=='string' || (attr?node.getAttribute(attr):node.nodeValue)!==raw) continue;
                const translated=raw.replace(/\S[\s\S]*\S|\S/u,()=>map[h]);
                done.get(node)[attr]=translated;
                if(attr) node.setAttribute(attr,translated);
                else {
                    const el=node.parentElement;
                    if(el.matches('option:not([value])')) el.setAttribute('value',el.value);
                    node.nodeValue=translated;
                }
            }
        }
    }
    function schedule(el) {
        if(!el || queued.has(el)) return;
        queued.add(el); Promise.resolve().then(()=>{queued.delete(el);apply(el).catch(()=>{});});
    }
    const refreshed=new WeakSet();
    function opened(root) {
        if (!root || refreshed.has(root) || root.dataset.aitmtRendered!==cfg.target || !root.dataset.aitmtPending) return;
        if (!root.isConnected || !permitted(root)) return;
        refreshed.add(root);
        const pending=new Set(root.dataset.aitmtPending.split(','));
        apply(root,pending).catch(()=>refreshed.delete(root));
    }
    function scan(el) {
        if(el.nodeType!==1) return;
        const parent=el.closest(selector);
        if (parent===el && el.closest('.elementor-popup-modal,[role=dialog]')) opened(el);
        schedule(parent); el.querySelectorAll(selector).forEach(root=>{
            if (root.closest('.elementor-popup-modal,[role=dialog]')) opened(root);
            schedule(root);
        });
    }
    new MutationObserver(records=>records.forEach(r=>{
        if(r.type==='characterData') { schedule(r.target.parentElement?.closest(selector)); return; }
        if(r.type==='attributes') {
            if (['hidden','inert','aria-hidden'].includes(r.attributeName)) {
                if (!r.target.matches('[hidden],[inert],[aria-hidden=true]')) {
                    opened(r.target.closest(selector));
                    r.target.querySelectorAll(selector).forEach(opened);
                }
                if (r.attributeName!=='aria-hidden') scan(r.target);
            }
            else schedule(r.target.closest(selector));
            return;
        }
        if(r.target.nodeType===1 && r.addedNodes.length) schedule(r.target.closest(selector));
        r.addedNodes.forEach(scan);
    })).observe(document.documentElement,{subtree:true,childList:true,characterData:true,attributes:true,attributeFilter:['hidden','inert','aria-hidden','placeholder','aria-label','alt','title']});
    // Server-rendered dialogs were translated before output. Mark their existing
    // text as seen so a translation cannot become another source on page load.
    document.querySelectorAll(selector).forEach(root=>{
        if(root.getAttribute('data-aitmt-rendered')!==cfg.target){schedule(root);return;}
        const tree=document.createTreeWalker(root,NodeFilter.SHOW_TEXT);
        let node;
        while((node=tree.nextNode())) {
            if (!node.parentElement.closest('textarea,script,style,code,pre,template,noscript')) done.set(node,{'':node.nodeValue});
        }
        root.querySelectorAll('[placeholder],[alt],[title],[aria-label]').forEach(el=>{
            const seen={};
            ['placeholder','alt','title','aria-label'].forEach(attr=>{ if(el.hasAttribute(attr)) seen[attr]=el.getAttribute(attr); });
            done.set(el,seen);
        });
    });
    // Elementor can reparent a hidden template rather than inserting new nodes.
    if(window.jQuery) window.jQuery(document).on('elementor/popup/show',(_,id)=>{
        document.querySelectorAll(selector).forEach(root=>{
            if (id && String(id)!==root.dataset.elementorId) return;
            opened(root);
            schedule(root);
        });
    });
}(window.AITMTPopup));
