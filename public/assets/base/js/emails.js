/* global fieldErrors, showToast */
(() => {
    const root = document.getElementById('email-settings');
    if (!root) return;
    const config = JSON.parse(document.getElementById('email-page-config').textContent);
    const { labels, signatures } = config;
    const form = document.getElementById('email-sender-form');
    const submit = root.querySelector('[data-email-save]');
    const slots = [...root.querySelectorAll('[data-signature]')];
    let token = config.csrfToken,
        locale = config.locale;

    // The theme only labels its insert dialog in English.
    const dialog = document.getElementById('rich-editor-insert');
    const url = document.getElementById('rich-editor-url');
    dialog.addEventListener('show.bs.modal', () => {
        const image = !dialog.querySelector('[data-editor-image-details]').hidden;
        document.getElementById('rich-editor-insert-title').textContent = labels.tools[image ? 'image' : 'link'];
    });
    // The theme asks the browser to show the error: write it under the field instead.
    url.addEventListener('invalid', event => {
        event.preventDefault();
        fieldErrors.show(url.form, { [url.name]: labels.invalid_url });
    });
    dialog.addEventListener('hidden.bs.modal', () => fieldErrors.clearAll(url.form));

    const emailDocument = body =>
        '<meta http-equiv="Content-Security-Policy" content="default-src \'none\'; style-src \'unsafe-inline\'; img-src data: https: http:"><body style="font:14px Arial,sans-serif;color:#222;margin:16px">' +
        body;
    const preview = () => {
        root.querySelector('[data-preview-name]').textContent = form.elements.sender_name.value;
        root.querySelector('[data-preview-email]').textContent =
            form.elements.sender_email.value || config.defaultEmail;
        const text = document.createElement('p');
        text.textContent = labels.preview_text;
        root.querySelector('[data-preview-body]').srcdoc = emailDocument(
            text.outerHTML + '<div>' + signatures[locale] + '</div>',
        );
    };
    form.addEventListener('input', preview);

    async function request(address, payload) {
        const options = {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        };
        if (payload) {
            options.method = 'POST';
            Object.assign(options.headers, { 'Content-Type': 'application/json', [config.csrfHeader]: token });
            options.body = JSON.stringify(payload);
        }
        const response = await fetch(address, options);
        const result = await response.json().catch(() => ({}));
        if (result.csrfToken) token = result.csrfToken;
        if (!response.ok || result.success !== true) {
            throw Object.assign(new Error(result.message || labels.save_error), { fields: result.errors });
        }
        return result;
    }
    const fail = error => showToast(error instanceof TypeError ? labels.save_error : error.message, 'danger');
    async function save(button, address, payload) {
        if (!button || button.disabled) return false;
        button.disabled = true;
        button.querySelector('.spinner-border').hidden = false;
        fieldErrors.clearAll(form);
        try {
            showToast((await request(address, payload)).message, 'success');
            return true;
        } catch (error) {
            if (!fieldErrors.show(form, error.fields)) fail(error);
            return false;
        } finally {
            button.disabled = false;
            button.querySelector('.spinner-border').hidden = true;
        }
    }

    /* Tabs */
    const mark = (tabs, current) => {
        for (const tab of tabs) tab.toggleAttribute('aria-current', tab === current);
    };
    const tabs = [...root.querySelectorAll('[data-signature-tab]')];
    for (const tab of tabs)
        tab.addEventListener('shown.bs.tab', () => {
            mark(tabs, tab);
            locale = tab.dataset.signatureTab;
            preview();
        });
    const pages = [...document.querySelectorAll('[data-email-tab]')];
    for (const tab of pages)
        tab.addEventListener('shown.bs.tab', () => {
            mark(pages, tab);
            history.replaceState(null, '', location.pathname + location.search + tab.hash);
        });
    const linked = pages.find(tab => tab.hash === location.hash);
    if (linked) window.bootstrap.Tab.getOrCreateInstance(linked).show();

    /* Template list */
    const list = document.getElementById('email-templates-list');
    const find = name => list.querySelector(`[data-template-${name}]`);
    const rows = [...list.querySelectorAll('tr[data-code]')];
    const filters = ['search', 'name', 'code', 'locales', 'status-filter'];
    const sort = { field: 'name', direction: 1 };
    const lower = value => value.toLocaleLowerCase().trim();
    const empty = find('empty');
    let page = 0;
    function renderList() {
        const value = Object.fromEntries(filters.map(name => [name, lower(find(name).value)]));
        const matches = rows
            .filter(
                ({ dataset }) =>
                    lower(dataset.name + ' ' + dataset.code).includes(value.search) &&
                    lower(dataset.name).includes(value.name) &&
                    lower(dataset.code).includes(value.code) &&
                    (!value.locales || dataset.locales.split(' ').includes(value.locales)) &&
                    (!value['status-filter'] || dataset.status === value['status-filter']),
            )
            .sort((a, b) => {
                const [left, right] = [a, b].map(row =>
                    sort.field === 'locales' ? String(row.dataset.locales.split(' ').length) : row.dataset[sort.field],
                );
                return left.localeCompare(right, undefined, { numeric: true }) * sort.direction;
            });
        const size = Number(find('size').value),
            total = Math.max(1, Math.ceil(matches.length / size));
        page = Math.max(0, Math.min(page, total - 1));
        const visible = matches.slice(page * size, (page + 1) * size);
        find('rows').replaceChildren(...(visible.length ? visible : [empty]));
        empty.hidden = visible.length > 0;
        find('count').textContent =
            `${find('count').dataset.label}: ${matches.length} · ${visible.length ? page * size + 1 : 0}–${page * size + visible.length}`;
        find('page').textContent = `${page + 1} / ${total}`;
        find('prev').disabled = page === 0;
        find('next').disabled = page >= total - 1;
        for (const heading of list.querySelectorAll('[data-sort-column]')) {
            const selected = heading.dataset.sortColumn === sort.field;
            heading.setAttribute('aria-sort', selected ? (sort.direction === 1 ? 'ascending' : 'descending') : 'none');
            heading.querySelector('i').className =
                'bi opacity-50 ' +
                (selected ? (sort.direction === 1 ? 'bi-sort-down' : 'bi-sort-up') : 'bi-arrow-down-up');
        }
    }
    for (const name of [...filters, 'size'])
        find(name).addEventListener('input', () => {
            page = 0;
            renderList();
        });
    for (const button of list.querySelectorAll('[data-template-sort]'))
        button.addEventListener('click', () => {
            const field = button.dataset.templateSort;
            sort.direction = sort.field === field ? -sort.direction : 1;
            sort.field = field;
            page = 0;
            renderList();
        });
    find('clear').addEventListener('click', () => {
        for (const name of filters) find(name).value = '';
        page = 0;
        renderList();
    });
    find('prev').addEventListener('click', () => {
        page--;
        renderList();
    });
    find('next').addEventListener('click', () => {
        page++;
        renderList();
    });
    renderList();

    /* Template editing */
    const panel = document.getElementById('email-template-editor');
    const part = name => panel.querySelector(`[data-template-${name}]`);
    const subject = part('subject'),
        active = part('active'),
        code = part('code-area'),
        source = part('source');
    const surface = panel.querySelector('[data-editor-body]');
    const locales = [...panel.querySelectorAll('[data-template-locale]')];
    let editor,
        row,
        variants = {},
        language,
        dirty = false,
        target;

    function templatePreview() {
        part('preview-subject').textContent = variants[language].subject;
        part('preview-sender').textContent = form.elements.sender_name.value;
        part('preview').srcdoc = emailDocument(
            variants[language].body_html + '<div>' + (signatures[language] || '') + '</div>',
        );
    }
    function changed(field, value) {
        variants[language][field] = value;
        dirty = true;
        templatePreview();
    }
    function loadBody() {
        editor.commands.setContent(variants[language].body_html, { emitUpdate: false });
        // A fresh state, so undo never brings back another template or language.
        const { state, view } = editor;
        view.updateState(state.constructor.create({ doc: state.doc, plugins: state.plugins }));
        view.dispatch(view.state.tr);
    }
    function showSource(visible) {
        code.hidden = !visible;
        surface.hidden = visible;
        if (source) {
            source.setAttribute('aria-pressed', String(visible));
            for (const tool of panel.querySelectorAll('.ah-editor-tool-group')) tool.hidden = visible;
        }
        if (visible) code.value = variants[language].body_html;
        else loadBody();
        target = visible ? code : null;
    }
    function showLanguage(value) {
        language = value;
        mark(
            locales,
            locales.find(tab => tab.dataset.templateLocale === value),
        );
        const variant = variants[value];
        subject.value = variant.subject;
        active.checked = variant.is_active;
        part('variables').replaceChildren(
            ...variant.variables.map(variable => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-sm btn-outline-secondary font-monospace';
                button.textContent = `{{${variable}}}`;
                button.addEventListener('mousedown', event => event.preventDefault());
                button.addEventListener('click', () => insert(button.textContent.trim()));
                return button;
            }),
        );
        part('variables-box').hidden = !variant.variables.length;
        showSource(false);
        templatePreview();
    }
    function insert(text) {
        if (!target) {
            editor.chain().focus().insertContent({ type: 'text', text }).run();
            return;
        }
        target.focus();
        target.setRangeText(text, target.selectionStart, target.selectionEnd, 'end');
        target.dispatchEvent(new Event('input'));
    }
    const discard = document.getElementById('email-template-discard');
    const discardModal = window.bootstrap.Modal.getOrCreateInstance(discard);
    let leaving = false;
    discard.querySelector('[data-template-discard]').addEventListener('click', () => {
        leaving = true;
        discardModal.hide();
    });
    discard.addEventListener('hidden.bs.modal', () => {
        if (leaving) {
            leaving = false;
            close();
        }
    });
    function close() {
        dirty = false;
        panel.hidden = true;
        list.hidden = false;
        row?.querySelector('[data-template-open]').focus();
    }

    for (const item of rows)
        item.querySelector('[data-template-open]').addEventListener('click', async event => {
            const button = event.currentTarget;
            button.disabled = true;
            try {
                variants = (
                    await request(
                        `${config.templatesUrl}/${item.dataset.source}/${encodeURIComponent(item.dataset.code)}`,
                    )
                ).variants;
                row = item;
                dirty = false;
                part('title').textContent = item.dataset.name;
                part('code-label').textContent = item.dataset.code;
                const available = Object.keys(variants),
                    { variables } = variants.pt ?? variants[available[0]];
                for (const tab of locales) {
                    const key = tab.dataset.templateLocale;
                    tab.querySelector('i').hidden = available.includes(key);
                    variants[key] ??= { subject: '', body_html: '', is_active: true, variables, missing: true };
                }
                list.hidden = true;
                panel.hidden = false;
                showLanguage(available.includes(config.locale) ? config.locale : available[0]);
                part('title').focus();
            } catch (error) {
                fail(error);
            } finally {
                button.disabled = false;
            }
        });
    for (const tab of locales)
        tab.addEventListener('click', event => {
            event.preventDefault();
            showLanguage(tab.dataset.templateLocale);
        });
    part('back').addEventListener('click', () => {
        if (dirty) discardModal.show();
        else close();
    });
    window.addEventListener('beforeunload', event => {
        if (dirty) event.preventDefault();
    });
    function subjectError() {
        subject.classList.add('is-invalid');
        subject.focus();
        showToast(labels.save_error, 'danger');
    }
    subject.addEventListener('focus', () => {
        target = subject;
    });
    subject.addEventListener('input', () => changed('subject', subject.value));
    active.addEventListener('change', () => changed('is_active', active.checked));
    code.addEventListener('focus', () => {
        target = code;
    });
    code.addEventListener('input', () => changed('body_html', code.value));
    source?.addEventListener('click', () => showSource(code.hidden));
    part('save')?.addEventListener('click', async () => {
        // Languages without a translation stay out until something is written in them.
        const written = Object.entries(variants).filter(
            ([, item]) => !item.missing || item.subject.trim() || item.body_html.trim(),
        );
        const invalid = written.find(([, item]) => !item.subject.trim() || !item.body_html.trim())?.[0];
        if (invalid) {
            showLanguage(invalid);
            if (variants[invalid].subject.trim()) {
                (code.hidden ? editor.view.dom : code).focus();
                showToast(labels.save_error, 'danger');
            } else {
                subjectError();
            }
            return;
        }
        const translations = Object.fromEntries(
            written.map(([key, item]) => [
                key,
                { subject: item.subject, body_html: item.body_html, is_active: item.is_active },
            ]),
        );
        panel.inert = true;
        const saved = await save(
            part('save'),
            `${config.templatesUrl}/${row.dataset.source}/${encodeURIComponent(row.dataset.code)}`,
            { translations },
        );
        panel.inert = false;
        if (!saved) return;
        const translated = locales.filter(tab => translations[tab.dataset.templateLocale]);
        row.dataset.locales = translated.map(tab => tab.dataset.templateLocale).join(' ');
        row.querySelector('[data-template-flags]').replaceChildren(
            ...translated.map(tab => {
                const flag = tab.querySelector('.fi').cloneNode();
                flag.removeAttribute('aria-hidden');
                flag.setAttribute('role', 'img');
                flag.title = tab.textContent.trim();
                flag.setAttribute('aria-label', flag.title);
                return flag;
            }),
        );
        const enabled = written.some(([, item]) => item.is_active),
            tag = row.querySelector('[data-template-status]');
        row.dataset.status = enabled ? '1' : '0';
        tag.textContent = enabled ? labels.active : labels.inactive;
        tag.classList.toggle('ah-tag-success', enabled);
        tag.classList.toggle('ah-tag-warning', !enabled);
        renderList();
        close();
    });

    /* Theme editor */
    function connectEditors() {
        for (const slot of slots) {
            const signature = slot.querySelector('.tiptap').editor;
            signature.setEditable(config.canEdit, false);
            // Untouched signatures keep their original HTML; only edits are taken from the editor.
            signature.on('update', () => {
                signatures[slot.dataset.signature] = signature.isEmpty ? '' : signature.getHTML();
                preview();
            });
        }
        editor = panel.querySelector('.tiptap').editor;
        editor.setEditable(config.canEdit, false);
        editor.on('update', () => changed('body_html', editor.isEmpty ? '' : editor.getHTML()));
        editor.on('focus', () => {
            target = null;
        });
        if (submit) submit.disabled = false;
        for (const item of rows) item.querySelector('[data-template-open]').disabled = false;
    }
    // Parsed without running scripts or loading event handlers; the editor keeps only the content it supports.
    for (const slot of slots) {
        const content = new DOMParser().parseFromString(signatures[slot.dataset.signature], 'text/html');
        content.querySelectorAll('script,style,iframe,object,embed').forEach(node => node.remove());
        content.querySelectorAll('*').forEach(node =>
            [...node.attributes].forEach(attribute => {
                if (/^on/i.test(attribute.name)) node.removeAttribute(attribute.name);
            }),
        );
        slot.querySelector('[data-editor-body]').append(...content.body.childNodes);
    }
    const script = document.createElement('script');
    script.src = config.editorUrl;
    script.onload = () => {
        try {
            connectEditors();
        } catch (_) {
            showToast(labels.editor_error, 'danger');
        }
    };
    script.onerror = () => showToast(labels.editor_error, 'danger');
    document.body.append(script);
    preview();

    form.addEventListener('submit', event => {
        event.preventDefault();
        save(submit, config.updateUrl, { ...Object.fromEntries(new FormData(form)), signatures });
    });
})();
