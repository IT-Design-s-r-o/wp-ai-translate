(function () {
    if (window.AITMT_ADMIN_READY) {
        return;
    }

    window.AITMT_ADMIN_READY = true;

    function initLanguageSearch() {
        var searches = Array.prototype.slice.call(document.querySelectorAll('.aitmt-language-search, .aitmt-fallback-language-search'));

        searches.forEach(function (search) {
            var scope = search.closest ? search.closest('td, .aitmt-onboarding-step, .aitmt-wide-card, .aitmt-fallback-card, .form-table') : document;
            var grid = search.nextElementSibling && search.nextElementSibling.matches && search.nextElementSibling.matches('.aitmt-fallback-language-grid, .aitmt-language-list') ? search.nextElementSibling : null;
            var options = Array.prototype.slice.call((grid || scope || document).querySelectorAll('.aitmt-language-option, .aitmt-fallback-language-grid label'));

            if (!options.length) {
                options = Array.prototype.slice.call(document.querySelectorAll('.aitmt-language-option, .aitmt-fallback-language-grid label'));
            }

            function optionSearchText(option) {
                var input = option.querySelector ? option.querySelector('input[value]') : null;
                var code = option.querySelector ? option.querySelector('code') : null;
                var parts = [
                    option.textContent || '',
                    input ? input.value : '', option.dataset.english || '',
                    code ? code.textContent : ''
                ];

                return parts.join(' ').toLowerCase();
            }

            function filterOptions() {
                var needle = search.value.trim().toLowerCase();

                options.forEach(function (option) {
                    var text = optionSearchText(option);
                    option.classList.toggle('is-hidden', !!needle && text.indexOf(needle) === -1);
                });
            }

            ['input', 'keyup', 'change', 'search'].forEach(function (eventName) {
                search.addEventListener(eventName, filterOptions);
            });
            filterOptions();
        });
    }

    function initProviderPricingNotice() {
        var config = window.AITMT_ADMIN || {};
        var providerSelects = Array.prototype.slice.call(document.querySelectorAll('select[name="aitmt_options[provider]"]'));

        if (!providerSelects.length || !config.providers) {
            return;
        }

        var previousValues = new WeakMap();

        function dismissProvider(provider) {
            if (!config.ajaxUrl || !config.nonce || !window.fetch) {
                if (config.providers[provider]) {
                    config.providers[provider].dismissed = true;
                }
                return Promise.resolve();
            }

            var body = new window.URLSearchParams();
            body.append('action', 'aitmt_dismiss_provider_pricing_notice');
            body.append('nonce', config.nonce);
            body.append('provider', provider);

            return window.fetch(config.ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
                body: body.toString()
            }).then(function () {
                if (config.providers[provider]) {
                    config.providers[provider].dismissed = true;
                }
            }).catch(function () {
                if (config.providers[provider]) {
                    config.providers[provider].dismissed = true;
                }
            });
        }

        function ensureModal() {
            var existing = document.querySelector('.aitmt-provider-modal');

            if (existing) {
                return existing;
            }

            var modal = document.createElement('div');
            modal.className = 'aitmt-provider-modal';
            modal.innerHTML = '<div class="aitmt-provider-modal-backdrop" data-aitmt-provider-cancel></div>' +
                '<div class="aitmt-provider-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="aitmt-provider-modal-title">' +
                '<h2 id="aitmt-provider-modal-title"></h2>' +
                '<p class="aitmt-provider-modal-body"></p>' +
                '<ul class="aitmt-provider-modal-list"></ul>' +
                '<div class="aitmt-provider-modal-actions">' +
                '<button type="button" class="button" data-aitmt-provider-cancel></button>' +
                '<button type="button" class="button button-primary" data-aitmt-provider-continue></button>' +
                '</div>' +
                '</div>';
            document.body.appendChild(modal);

            return modal;
        }

        function showProviderModal(provider, onContinue, onCancel) {
            var profile = config.providers[provider] || {};
            var modal = ensureModal();
            var title = modal.querySelector('#aitmt-provider-modal-title');
            var body = modal.querySelector('.aitmt-provider-modal-body');
            var list = modal.querySelector('.aitmt-provider-modal-list');
            var continueButton = modal.querySelector('[data-aitmt-provider-continue]');
            var cancelButtons = Array.prototype.slice.call(modal.querySelectorAll('[data-aitmt-provider-cancel]'));

            title.textContent = (config.modalTitle || 'Provider Pricing Notice') + ': ' + (profile.label || provider);
            body.textContent = provider === 'mymemory' ? profile.summary : (config.modalBody || '');
            continueButton.textContent = config.continueText || 'Continue';
            cancelButtons.forEach(function (button) {
                button.textContent = config.cancelText || 'Cancel';
            });

            list.innerHTML = '';
            (profile.recommendations || []).slice(0, 6).forEach(function (item) {
                var li = document.createElement('li');
                li.textContent = item;
                list.appendChild(li);
            });

            function close() {
                modal.classList.remove('is-open');
                continueButton.onclick = null;
                cancelButtons.forEach(function (button) {
                    button.onclick = null;
                });
            }

            continueButton.onclick = function () {
                continueButton.disabled = true;
                dismissProvider(provider).then(function () {
                    continueButton.disabled = false;
                    close();
                    onContinue();
                });
            };

            cancelButtons.forEach(function (button) {
                button.onclick = function () {
                    close();
                    onCancel();
                };
            });

            modal.classList.add('is-open');
        }

        providerSelects.forEach(function (select) {
            previousValues.set(select, select.value);

            select.addEventListener('focus', function () {
                previousValues.set(select, select.value);
            });

            select.addEventListener('change', function () {
                var provider = select.value;
                var previous = previousValues.get(select) || '';
                var profile = config.providers[provider];

                if (!profile || profile.dismissed) {
                    previousValues.set(select, provider);
                    return;
                }

                showProviderModal(provider, function () {
                    previousValues.set(select, provider);
                }, function () {
                    select.value = previous;
                    previousValues.set(select, previous);
                    select.dispatchEvent(new CustomEvent('aitmt:provider-restored', {
                        bubbles: true,
                        detail: {provider: previous}
                    }));
                });
            });
        });
    }

    function initProviderSettings() {
        var config = window.AITMT_ADMIN || {};
        var providerSelects = Array.prototype.slice.call(document.querySelectorAll('select[name="aitmt_options[provider]"]'));
        var panels = Array.prototype.slice.call(document.querySelectorAll('[data-aitmt-provider-panel]'));
        var testButtons = Array.prototype.slice.call(document.querySelectorAll('[data-aitmt-provider-test]'));

        var all = document.querySelector('[data-ac-all]');
        if (all && providerSelects.length) {
            all.parentElement.hidden = false;
            all.addEventListener('change',function(){showProvider(providerSelects[0].value);});
        }
        function showProvider(provider) {
            document.querySelectorAll('[data-ac-safety]').forEach(function (block) {
                block.hidden = block.dataset.acSafety !== provider;
            });
            document.querySelectorAll('[data-aitmt-tokens]').forEach(function (item) {
                item.hidden = provider === 'google_translate' || provider === 'mymemory';
            });
            document.querySelectorAll('[data-aitmt-tone]').forEach(function (item) {
                item.hidden = ['google_translate', 'deepl', 'yandex_translate', 'mymemory'].indexOf(provider) !== -1;
            });
            panels.forEach(function (panel) {
                var selected = panel.getAttribute('data-aitmt-provider-panel') === provider;
                panel.classList.toggle('is-selected', selected);
                panel.hidden = !selected && !(all && all.checked);
                if (selected) panel.open = true;
                else if (panel.hidden) panel.open = false;
            });
        }

        providerSelects.forEach(function (select) {
            select.addEventListener('change', function () {
                showProvider(select.value);
            });
            select.addEventListener('aitmt:provider-restored', function () {
                showProvider(select.value);
            });
            showProvider(select.value);
        });

        testButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                var provider = button.getAttribute('data-aitmt-provider-test') || '';
                var panel = button.closest('[data-aitmt-provider-panel]');
                var form = button.closest('form');
                var result = panel ? panel.querySelector('.aitmt-provider-test-result') : null;
                var language = panel ? panel.querySelector('[data-aitmt-provider-test-language]') : null;

                if (!form || !config.ajaxUrl || !config.providerTestNonce || !window.fetch) {
                    if (result) {
                        result.textContent = config.testFailedText || 'Provider test failed.';
                        result.className = 'aitmt-provider-test-result is-error';
                    }
                    return;
                }

                // Only the tested provider and relevant common options belong in this request.
                var body = new window.FormData();
                var fields = panel.querySelectorAll('input[name],select[name]');
                var common = form.querySelectorAll('[name="aitmt_options[source_language]"],[name="aitmt_options[translation_mode]"],[name="aitmt_options[custom_translation_instruction]"]');
                Array.from(fields).concat(Array.from(common)).forEach(function (field) {
                    if (!field.disabled && (field.type !== 'checkbox' && field.type !== 'radio' || field.checked)) {
                        body.set(field.name,field.value);
                    }
                });
                body.set('action', 'aitmt_test_provider_settings');
                body.set('nonce', config.providerTestNonce);
                body.set('provider', provider);
                body.set('target_language', language ? language.value : '');

                button.disabled = true;
                if (result) {
                    result.textContent = config.testingText || 'Testing connection...';
                    result.className = 'aitmt-provider-test-result is-loading';
                }

                window.fetch(config.ajaxUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: body
                }).then(function (response) {
                    return response.json();
                }).then(function (payload) {
                    var data = payload && payload.data ? payload.data : {};
                    if (!payload || !payload.success) {
                        throw new Error(data.message || config.testFailedText || 'Provider test failed.');
                    }
                    if (result) {
                        result.textContent = data.message + (data.translation ? ' · ' + data.translation : '');
                        result.className = 'aitmt-provider-test-result is-success';
                    }
                }).catch(function (error) {
                    if (result) {
                        result.textContent = error && error.message ? error.message : (config.testFailedText || 'Provider test failed.');
                        result.className = 'aitmt-provider-test-result is-error';
                    }
                }).then(function () {
                    button.disabled = false;
                });
            });
        });
    }

    function initMenuSwitcherMetabox() {
        var box = document.querySelector('#aitmt-language-switcher-menu');

        if (!box) {
            return;
        }

        var optionInputs = Array.prototype.slice.call(box.querySelectorAll('[data-aitmt-menu-option], [data-aitmt-menu-display]'));
        var classInputs = Array.prototype.slice.call(box.querySelectorAll('.aitmt-menu-item-classes'));

        function selectedDisplay() {
            var checked = box.querySelector('[data-aitmt-menu-display]:checked');

            return checked && checked.value === 'dropdown' ? 'dropdown' : 'list';
        }

        function optionEnabled(name) {
            var input = box.querySelector('[data-aitmt-menu-option="' + name + '"]');

            return !!(input && input.checked);
        }

        function updateClasses() {
            var suffixes = [];
            var display = selectedDisplay();

            suffixes.push(display === 'dropdown' ? 'aitmt-menu-display-dropdown' : 'aitmt-menu-display-list');

            if (optionEnabled('show-flag')) {
                suffixes.push('aitmt-menu-show-flag');
            }

            if (optionEnabled('show-name')) {
                suffixes.push('aitmt-menu-show-name');
            }

            if (optionEnabled('show-code')) {
                suffixes.push('aitmt-menu-show-code');
            }

            if (optionEnabled('hide-current')) {
                suffixes.push('aitmt-menu-hide-current');
            }

            classInputs.forEach(function (input) {
                var base = input.getAttribute('data-aitmt-base-classes') || '';
                input.value = (base + ' ' + suffixes.join(' ')).trim().replace(/\s+/g, ' ');
            });
        }

        optionInputs.forEach(function (input) {
            input.addEventListener('change', updateClasses);
        });
        updateClasses();
    }

    function initAdminMode() {
        var wrap = document.querySelector('.aitmt-admin-page');
        var radios = Array.prototype.slice.call(document.querySelectorAll('input[name="aitmt_options[admin_mode]"]'));

        if (!wrap || !wrap.dataset.viewKey) return;
        var key = wrap.dataset.viewKey;
        var label = wrap.querySelector('[data-mode-label]');
        var info = wrap.querySelector('[data-view-info]');
        var temp = wrap.querySelector('[data-view-temp]');
        function applyMode(mode) {
            wrap.classList.toggle('aitmt-mode-basic', mode === 'basic');
            wrap.classList.toggle('aitmt-mode-advanced', mode === 'advanced');
            if (label) label.textContent = label.dataset[mode];
            radios.forEach(function (radio) {radio.checked = radio.value === mode;});
            if (mode === 'basic') {
                var all = wrap.querySelector('[data-ac-all]');
                if (all && all.checked) { all.checked = false; all.dispatchEvent(new Event('change')); }
            }
            wrap.dispatchEvent(new Event('aitmt:view'));
        }
        function remember(mode) {
            var saved = false;
            try { localStorage.setItem(key, mode); saved = true; } catch (_) {}
            if (info) info.hidden = !saved;
            if (temp) temp.hidden = saved;
            applyMode(mode);
        }
        var mode = wrap.classList.contains('aitmt-mode-advanced') ? 'advanced' : 'basic';
        try {
            var pref = localStorage.getItem(key);
            if (pref === 'basic' || pref === 'advanced') mode = pref;
            if (info) info.hidden = false;
        } catch (_) { if (temp) temp.hidden = false; }
        radios.forEach(function (radio) {
            radio.name = 'aitmt_view';
            radio.addEventListener('change', function () {if (radio.checked) remember(radio.value);});
        });
        applyMode(mode);
        // Reveal the specific advanced setting linked to by a shortcut or a validation error.
        function reveal(target) {
            if (radios.length && target && target.closest('.aitmt-advanced-only')) applyMode('advanced');
        }
        function revealHash() {reveal(document.getElementById(location.hash.slice(1)));}
        revealHash();
        window.addEventListener('hashchange',revealHash);
        wrap.addEventListener('invalid',function(e){reveal(e.target);},true);
    }

    function initScannerPreviewFilters() {
        var form = document.querySelector('[data-aitmt-preview-management]');
        if (!form) { return; }
        var rows = Array.prototype.slice.call(form.querySelectorAll('[data-aitmt-preview-row]'));
        form.querySelector('[data-aitmt-select-visible]').addEventListener('click', function () {
            rows.forEach(function (row) {
                if (!row.hidden) { row.querySelector('input[type="checkbox"]').checked = true; }
            });
        });
        form.querySelector('[data-aitmt-select-none]').addEventListener('click', function () {
            rows.forEach(function (row) { row.querySelector('input[type="checkbox"]').checked = false; });
        });
        form.addEventListener('submit', function (event) {
            var action = event.submitter ? event.submitter.value.split('|')[0] : '';
            if (action === 'bulk') { action = form.querySelector('[name="bulk_operation"]').value; }
            if (action === 'remove' && !window.confirm(form.getAttribute('data-remove-confirm'))) {
                event.preventDefault();
            }
        });
    }

    function initSettingsNavigation() {
        var tabs = Array.from(document.querySelectorAll('[data-aitmt-tab]'));
        var panels = Array.from(document.querySelectorAll('[data-aitmt-pane]'));
        function selectSection() {
            var target = document.getElementById(location.hash.slice(1));
            for (var parent = target; parent; parent = parent.parentElement) {
                if (parent.tagName === 'DETAILS') { parent.open = true; }
            }
            if (!tabs.length) { return; }
            var panel = target && target.closest('[data-aitmt-pane]');
            var key = panel ? panel.dataset.aitmtPane : (location.hash === '#aitmt-mode' ? 'advanced' : 'languages');
            panels.forEach(function (el) { el.hidden = el.dataset.aitmtPane !== key; });
            tabs.forEach(function (a) {
                var current = a.dataset.aitmtTab === key;
                a.classList.toggle('nav-tab-active', current);
                if (current) { a.setAttribute('aria-current', 'page'); } else { a.removeAttribute('aria-current'); }
            });
        }
        tabs.forEach(function (a) {
            a.addEventListener('click', function (e) {
                if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) { return; }
                e.preventDefault();
                history.pushState(null, '', a.hash);
                selectSection();
                a.focus();
            });
        });
        window.addEventListener('hashchange', selectSection);
        window.addEventListener('popstate', selectSection);
        selectSection();
    }

    function initAdmin() {
        initSettingsNavigation();
        initLanguageSearch();
        initProviderPricingNotice();
        initProviderSettings();
        initAdminMode();
        initMenuSwitcherMetabox();
        initScannerPreviewFilters();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAdmin);
    } else {
        initAdmin();
    }
})();
