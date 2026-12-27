(function () {
    'use strict';
    const wrap = document.querySelector('.aitmt-ui');
    if (!wrap) return;
    const languageMenu = wrap.querySelector('.au-locale');
    if (languageMenu) {
        document.addEventListener('click', e => { if (!languageMenu.contains(e.target)) languageMenu.open = false; });
        languageMenu.addEventListener('keydown', e => {
            if (e.key === 'Escape') {languageMenu.open = false; languageMenu.querySelector('summary').focus();}
        });
    }
    function diagnostics() {
        const tools = wrap.querySelector('.au-diagnostic-tools');
        if (!tools) return;
        tools.hidden = false;
        const search = tools.querySelector('[data-find-check]');
        const failed = tools.querySelector('[data-failed-only]');
        const groups = Array.from(wrap.querySelectorAll('.au-diagnostics details'));
        const opened = new Set();
        function filter() {
            const query = search.value.toLowerCase().trim();
            const active = Boolean(query || failed.checked);
            let total = 0;
            groups.forEach(group => {
                const rows = Array.from(group.querySelectorAll('tr'));
                let count = 0;
                rows.forEach(row => {
                    row.hidden = (failed.checked && !row.classList.contains('is-bad')) ||
                        !row.textContent.toLowerCase().includes(query);
                    if (!row.hidden) count++;
                });
                total += count;
                group.hidden = count === 0;
                group.open = active ? count > 0 : opened.has(group);
            });
            tools.querySelector('[data-check-count]').textContent = String(total);
        }
        groups.forEach(group => {
            if (group.querySelector('tr.is-bad')) {
                group.classList.add('au-warning');
                group.open = true;
            }
            if (group.open) opened.add(group);
            group.addEventListener('toggle', () => {
                if (!search.value && !failed.checked) {
                    if (group.open) opened.add(group);
                    else opened.delete(group);
                }
            });
        });
        search.addEventListener('input',filter);
        failed.addEventListener('change',filter);
        filter();
    }
    function languages() {
        let names;
        try { names = new Intl.DisplayNames([wrap.dataset.uiLocale.replace(/_/g,'-')],{type:'language',fallback:'none'}); }
        catch (_) { return; }
        function local(code,fallback) {
            try {
                const key = code.replace(/_/g,'-');
                const name = names.of(key);
                return name ? name.slice(0,1).toLocaleUpperCase() + name.slice(1) : fallback;
            } catch (_) { return fallback; }
        }
        const source = wrap.querySelector('[data-au-source]');
        if (source) source.textContent = source.textContent.replace(source.dataset.auName,local(source.dataset.auSource,source.dataset.auName));
        wrap.querySelectorAll('[data-au-language]').forEach(el => {
            el.textContent = local(el.dataset.auLanguage,el.textContent);
        });
        wrap.querySelectorAll('select[name=matrix_language],#aw-open select[name=target],select[name=target_language],select[data-aitmt-provider-test-language],select[name="aitmt_options[source_language]"],select[name="aitmt_options[default_frontend_language]"]').forEach(select => {
            Array.from(select.options).forEach(opt => {
                if (!opt.value || opt.value === 'auto') return;
                const code = opt.value.toUpperCase();
                opt.textContent = local(opt.value,opt.textContent.trim().replace(/ \([^)]+\)$/,'')) + ' (' + code + ')';
            });
        });
        wrap.querySelectorAll('.aitmt-fallback-language-grid').forEach(grid => {
            const options = Array.from(grid.querySelectorAll('label input[type=checkbox]'));
            if (!options.length) return;
            const chips = document.createElement('div');
            chips.className = 'au-chips';
            const search = grid.previousElementSibling;
            grid.before(chips);
            options.forEach(input => {
                const label = input.closest('label'), title = label.querySelector('span');
                if (!title) return;
                label.dataset.english = title.textContent;
                title.textContent = local(input.value,title.textContent);
            });
            function update() {
                chips.textContent = '';
                options.filter(input=>input.checked).forEach(input => {
                    const chip = document.createElement('button');
                    chip.type = 'button';
                    chip.textContent = input.closest('label').querySelector('span').textContent + ' · ' + input.value.toUpperCase();
                    chip.addEventListener('click', () => {
                        if (search && search.type === 'search') {
                            search.value = '';
                            search.dispatchEvent(new Event('input'));
                        }
                        input.focus();
                        input.scrollIntoView({block:'nearest'});
                    });
                    chips.appendChild(chip);
                });
            }
            update();
            grid.addEventListener('change',update);
        });
    }

    function settings() {
        const section = wrap.querySelector('[name=aitmt_section]');
        if (!section) return;
        const form = section.form;
        const dirty = form.querySelector('[data-dirty]');
        let submitting = false;
        const sync = () => {
            const current = wrap.querySelector('[data-aitmt-tab][aria-current]');
            if (current) section.value = current.hash.slice(7);
            describe();
        };
        const fields = Array.from(form.elements).filter(el =>
            el.name.startsWith('aitmt_options[') && el.name !== 'aitmt_options[admin_mode]');
        const value = el => /^(radio|checkbox)$/.test(el.type) ? el.checked : el.value;
        const original = fields.map(value);
        function edited() {
            dirty.hidden = !fields.some((el,i) => value(el) !== original[i]);
        }
        form.addEventListener('change', edited);
        form.addEventListener('input', edited);
        form.addEventListener('aitmt:provider-restored', edited);
        const help = wrap.querySelector('[data-mode-help]');
        const messages = {
            ru: {
                languages:'язык сайта по умолчанию', provider:'сравнение цен, другие сервисы и стиль для ИИ',
                budget:'скорость, повторы, автоматизация, кеш и модели', switcher:'свой CSS и редактор на сайте',
                advanced:'статус сборки, адреса и SEO, диагностика и обслуживание',
                basic:'Расширенный режим', extra:'Показаны дополнительные настройки'
            },
            ka: {
                languages:'საიტის ნაგულისხმევი ენა', provider:'ფასები, სხვა სერვისები და AI სტილი',
                budget:'სიჩქარე, გამეორებები, ავტომატიზაცია, ქეში და მოდელები', switcher:'CSS და რედაქტორი',
                advanced:'ვერსია, URL, SEO და დიაგნოსტიკა', basic:'გაფართოებულ რეჟიმში ხელმისაწვდომია', extra:'დამატებით ხელმისაწვდომია'
            },
            en: {
                languages:'default site language', provider:'price comparison, other services and AI style',
                budget:'speed, retries, automation, cache and models', switcher:'custom CSS and front-end editor',
                advanced:'build status, URLs, SEO and diagnostics', basic:'Advanced mode adds', extra:'Also shown'
            }
        };
        const msg = messages[(wrap.dataset.uiLocale || 'en').slice(0,2)] || messages.en;
        function describe() {
            const tab = wrap.querySelector('[data-aitmt-tab][aria-current]');
            if (help && tab) help.textContent = (wrap.classList.contains('aitmt-mode-basic') ? msg.basic : msg.extra) + ' · ' + msg[tab.dataset.aitmtTab] + '.';
        }
        wrap.addEventListener('aitmt:view',describe);
        describe();
        form.addEventListener('submit', e => {
            sync();
            edited();
            if (e.submitter && e.submitter.name === 'aitmt_apply_preset' && !dirty.hidden) {
                if (!window.confirm(dirty.textContent + " — " + dirty.dataset.presetWarning)) {
                    e.preventDefault();
                    return;
                }
            }
            submitting = !e.defaultPrevented;
        });
        window.addEventListener('beforeunload', e => {
            edited();
            if (!dirty.hidden && !submitting) { e.preventDefault(); e.returnValue = ''; }
        });
        window.addEventListener('pageshow', () => { submitting = false; });
        // Native validation may point to a setting in another tab or closed section.
        form.addEventListener('invalid', e => {
            const pane = e.target.closest('[data-aitmt-pane]');
            if (pane) {
                const tab = wrap.querySelector('[data-aitmt-tab="' + pane.dataset.aitmtPane + '"]');
                if (tab && pane.hidden) tab.click();
            }
            if (e.target.closest('.aitmt-advanced-only')) {
                wrap.classList.remove('aitmt-mode-basic');
                wrap.classList.add('aitmt-mode-advanced');
            }
            let node = e.target;
            while (node && node !== form) {
                if (node.tagName === 'DETAILS') node.open = true;
                node = node.parentNode;
            }
        }, true);
        wrap.querySelectorAll('[data-aitmt-tab]').forEach(a => a.addEventListener('click', sync));
        window.addEventListener('hashchange', sync);
        window.addEventListener('popstate', sync);
        sync();
    }

    function workspace() {
        const form = wrap.querySelector('[data-aitmt-matrix]');
        if (!form || !window.fetch || !window.ajaxurl) return;
        const rows = Array.from(form.querySelectorAll('tbody tr'));
        const list = form.querySelector('.au-list');
        const views = wrap.querySelector('.au-views');
        if (!rows.length || !list || !views) return;
        const buttons = [];
        let selected = 0;
        const key = 'aitmt-editor-view';
        function refresh(row, i) {
            const cells = Array.from(row.querySelectorAll('[data-snapshot]'));
            const status = cells.map(c => c.querySelector('[data-status]').textContent.trim().split(' ')[0]);
            cells.forEach((c,n) => {
                const raw = c.querySelector('[data-status]');
                const value = status[n];
                const tag = c.querySelector('.au-label') || document.createElement('span');
                const state = value === 'draft' ? 'draft' : value === 'missing' ? 'missing' :
                    ['import','published','manual'].includes(value) ? 'live' : '';
                if (!state) { tag.remove(); raw.hidden = false; return; }
                tag.textContent = form.dataset[state+'Label'];
                tag.className = 'au-label au-' + state;
                tag.title = raw.textContent;
                raw.hidden = !wrap.classList.contains('aitmt-mode-advanced');
                tag.hidden = !raw.hidden;
                raw.after(tag);
            });
            const changed = cells.some(c => {
                const input = c.querySelector('textarea');
                return input.value !== input.defaultValue || Boolean(c.querySelector('[data-publish]:checked,[data-keep-original]:checked'));
            });
            const state = status.includes('draft') ? 'draft' :
                (status.every(s => ['import','published','manual'].includes(s)) ? 'live' : 'missing');
            const btn = buttons[i];
            btn.dataset.state = state;
            btn.querySelector('small').textContent = (changed ? '● ' : '') + form.dataset[state + 'Label'];
            btn.classList.toggle('is-error', Boolean(row.querySelector('[aria-invalid=true]')));
        }
        function choose(i) {
            if (selected !== i) form.querySelector('.au-table-scroll').scrollTop = 0;
            selected = i;
            buttons.forEach((b,n) => {
                b.setAttribute('aria-pressed', String(n === i));
                rows[n].classList.toggle('au-current', i === n);
            });
        }
        rows.forEach((row,i) => {
            const b = document.createElement('button');
            b.type = 'button';
            const label = document.createElement('span');
            label.dir = 'auto';
            label.textContent = row.querySelector('.au-original').textContent;
            b.append(label, document.createElement('small'));
            b.addEventListener('click', () => choose(i));
            b.addEventListener('keydown', e => {
                if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
                e.preventDefault();
                choose(Math.min(rows.length - 1,Math.max(0,i + (e.key === 'ArrowDown' ? 1 : -1))));
                buttons[selected].focus();
            });
            list.appendChild(b);
            buttons.push(b);
            row.addEventListener('input', () => refresh(row,i));
            row.addEventListener('change', () => refresh(row,i));
            refresh(row,i);
        });
        const viewButtons = Array.from(views.querySelectorAll('button'));
        function show(mode) {
            const focus = mode === 'focus';
            form.classList.toggle('au-focus',focus);
            list.hidden = !focus;
            viewButtons.forEach(b => b.setAttribute('aria-pressed',String(mode === b.dataset.view)));
            choose(selected);
            if (focus) list.scrollTop = buttons[selected].offsetTop - buttons[0].offsetTop;
        }
        viewButtons.forEach(b => b.addEventListener('click', () => {
            show(b.dataset.view);
            try { sessionStorage.setItem(key,b.dataset.view); } catch (_) {}
        }));
        form.addEventListener('aitmt-reveal', e => {
            const i = rows.indexOf(e.target.closest('tr'));
            if (i < 0) return;
            choose(i);
            list.scrollTop = buttons[i].offsetTop - buttons[0].offsetTop;
        });
        form.addEventListener('aitmt-saved', () => rows.forEach(refresh));
        let mode = 'focus';
        try { if (sessionStorage.getItem(key) === 'grid') mode = 'grid'; } catch (_) {}
        views.hidden = false;
        show(mode);
    }
    function notices() {
        const box = document.querySelector('.ac-notices');
        if (!box) return;
        const badge = box.querySelector('summary b'), flag = box.querySelector('summary span');
        let ready = false;
        function sync() {
            const list = Array.from(box.children).filter(n => n.matches('.updated,.error,.notice'));
            const important = list.some(n => n.matches('.error,.notice-error,.notice-warning'));
            if (!ready && list.length) {
                box.open = list.some(n => n.matches('.error,.notice-error'));
                ready = true;
            }
            box.hidden = !list.length;
            badge.textContent = list.length;
            flag.hidden = !important;
        }
        new MutationObserver(sync).observe(box,{childList:true});
        sync();
    }

    function setupSteps() {
        const setup = wrap.querySelector('.ac-start');
        if (!setup) return;
        const tabs = setup.querySelectorAll('[data-ac-step]');
        const back = setup.querySelector('[data-ac-back]'), next = setup.querySelector('[data-ac-forward]');
        const form = setup.querySelector('form');
        let current = 0, dirty = false;
        const show = (step, focus) => {
            current = Math.max(0,Math.min(tabs.length-1,step));
            tabs.forEach((tab,i) => {
                if (i === current) tab.setAttribute('aria-current','step');
                else tab.removeAttribute('aria-current');
            });
            setup.querySelectorAll('[data-ac-pane]').forEach(el => {el.hidden = Number(el.dataset.acPane) !== current;});
            back.hidden = current === 0;
            next.hidden = current === tabs.length - 1;
            if (focus) {
                tabs[current].focus({preventScroll:true});
                setup.scrollIntoView({block:'start'});
            }
        };
        setup.querySelector('nav').hidden = false;
        tabs.forEach((tab,i) => tab.addEventListener('click',() => show(i,true)));
        next.onclick = () => show(current+1,true);
        back.onclick = () => show(current-1,true);
        form.addEventListener('invalid',e => {
            const pane = e.target.closest('[data-ac-pane]');
            if (pane) show(Number(pane.dataset.acPane),false);
        },true);
        function edit(e) {
            if (!e.target.name) return;
            dirty = true;
            wrap.querySelectorAll('.ac-scan [type=submit]').forEach(btn => {btn.disabled = true;});
            wrap.querySelector('.ac-safe').classList.add('ac-warn');
        }
        form.addEventListener('input',edit);
        form.addEventListener('change',edit);
        form.addEventListener('submit',() => {dirty = false;});
        window.addEventListener('beforeunload',e => {
            if (dirty) {e.preventDefault();e.returnValue = '';}
        });
        show(location.hash === '#aitmt-provider' ? 1 : 0,false);
    }

    function requestLog() {
        const bar = wrap.querySelector('.ac-logbar');
        if (!bar) return;
        const rows = Array.from(wrap.querySelectorAll('[data-ac-status]'));
        const search = bar.querySelector('[data-ac-search]'), issues = bar.querySelector('[data-ac-issues]');
        const next = bar.querySelector('[data-ac-next]'), prev = bar.querySelector('[data-ac-prev]');
        let page = 0;
        function draw() {
            const q = search.value.trim().toLowerCase();
            const first = page*10;
            let total = 0;
            rows.forEach(row => {
                const ok = (!issues.checked || row.dataset.acStatus !== 'success') && (!q || (row.textContent+' '+row.dataset.acStatus).toLowerCase().includes(q));
                row.hidden = !ok || total < first || total >= first+10;
                if (ok) total++;
            });
            bar.querySelector('[data-ac-count]').textContent = (total ? (first+1)+'–'+Math.min(first+10,total) : '0')+' / '+total;
            prev.disabled = !page;
            next.disabled = (first+10 >= total);
        }
        search.oninput = issues.onchange = () => { page = 0; draw(); };
        prev.onclick = () => {page--;draw();};
        next.onclick = () => {page++;draw();};
        bar.hidden = false;
        draw();
    }


    function init() {
        notices();
        setupSteps();
        requestLog();
        languages();
        diagnostics();
        settings();
        workspace();
        // A summary is a link target even if its details are initially collapsed.
        wrap.querySelectorAll('.au-flow a, .au-editor-head a[href^="#"]').forEach(a => a.addEventListener('click', () => {
            const el = document.getElementById(a.hash.slice(1));
            if (el && el.tagName === 'DETAILS') el.open = true;
        }));
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
}());

// Normal links and native disclosures still work when scripting is unavailable.
(function () {
    'use strict';
    function initScanner() {
        const root = document.getElementById('aitmt-compact-scanner');
        if (!root) return;
        root.querySelectorAll('.ax-source').forEach(group => {
            const summary = group.querySelector('summary');
            const title = summary.textContent.split(' · ')[0];
            function count() {
                const fields = group.querySelectorAll('input[type=checkbox]');
                summary.textContent = title + ' · ' + Array.from(fields).filter(f => f.checked).length + ' / ' + fields.length;
            }
            group.addEventListener('change',count);
            count();
        });
        const links = Array.from(root.querySelectorAll('.au-flow a'));
        const panels = links.map(a => document.getElementById(a.hash === '#aitmt-deep' ? 'aitmt-public-tab' : a.hash.slice(1)));
        if (!panels.length || panels.some(p => !p)) return;
        function sync() {
            const params = new URLSearchParams(location.search);
            const target = document.getElementById(location.hash.slice(1));
            let active = panels.find(p => p.contains(target));
            if (!active) {
                let id = 'aitmt-worker';
                if (root.querySelector('#aitmt-confirm-budget [role="alert"]') || params.has('front_run')) id = 'aitmt-confirm-budget';
                else if (Array.from(params.keys()).some(k => k.startsWith('scanner_'))) id = 'aitmt-preview';
                else if (params.has('aitmt_find') || params.has('aitmt_domain')) id = 'aitmt-public-tab';
                active = document.getElementById(id);
            }
            panels.forEach((panel,i) => {
                panel.hidden = panel !== active;
                if (panel.hidden) links[i].removeAttribute('aria-current');
                else links[i].setAttribute('aria-current','location');
            });
            if (active.tagName === 'DETAILS') active.open = true;
            if (active.id === 'aitmt-advanced-scan' && active.firstElementChild) active.firstElementChild.open = true;
            if (active.contains(target)) {
                for (let el = target; el && el !== active; el = el.parentElement) {
                    if (el.tagName === 'DETAILS') el.open = true;
                }
            }
        }
        links.forEach(a => a.addEventListener('click', e => {
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            e.preventDefault();
            if (location.hash !== a.hash) history.pushState(null,'',a.hash);
            sync();
        }));
        window.addEventListener('hashchange',sync);
        window.addEventListener('popstate',sync);
        sync();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',initScanner);
    else initScanner();
}());
