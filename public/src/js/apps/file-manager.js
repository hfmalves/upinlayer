import { extension, fileKinds, fileRoot, fileSize } from '../../data/file-manager.mjs';
import { escape, icon } from '../../markup/ui.mjs';
import { $, $$, handle, hideModal, lowered, read, write } from '../dom.js';
import { createFileFolder, getFileBlob, listFiles, removeFile, renameFile, uploadFiles } from './file-store.js';

const dateFormat = new Intl.DateTimeFormat('en', { dateStyle: 'medium' });
const compareNames = new Intl.Collator('en', { numeric: true, sensitivity: 'base' }).compare;
const itemsCount = count => `${count} ${count === 1 ? 'item' : 'items'}`;
const home = { folder: fileRoot, type: 'all' };
const previewLimit = 60 * 1024;
const rasterType = /^image\/(png|jpeg|webp|gif|avif|bmp|apng)$/;
const textExtension = /^(txt|md|csv|tsv|json|xml|html?|css|js|mjs|log|ya?ml|svg)$/;

function problemMessage(error) {
    if (error.name === 'ConstraintError') return 'An item with that name already exists in this folder.';
    if (error.name === 'QuotaExceededError') return 'Browser storage is full. Free some space and try again.';
    if (error.name === 'SecurityError') return 'Allow browser storage for this site and try again.';
    return error.name === 'Error' ? error.message : 'The change could not be saved. Try again.';
}

function fileTile(entry, detail, parent, selected) {
    const { id, kind, name, modified } = entry;
    return `<li><button type="button" class="btn ah-file-entry" data-file-entry="${escape(id)}" aria-pressed="${selected}">
      <span class="ah-file-entry-icon" data-file-kind="${kind}">${icon(fileKinds[kind].icon)}</span>
      <span class="ah-file-entry-copy"><strong title="${escape(name)}">${escape(name)}</strong>
        <small>${escape(parent ? `${detail} · ${parent}` : detail)}</small></span>
      <time class="ah-file-entry-date" datetime="${new Date(modified).toISOString()}">${dateFormat.format(modified)}</time>
    </button></li>`;
}

export function initFileManager(root) {
    const el = name => $(`[data-file-${name}]`, root);
    const action = name => $(`[data-file-action="${name}"]`, root);
    const search = el('search');
    const results = el('results');
    const heading = $('#file-heading', root);
    const picker = el('picker');
    const editor = el('editor');
    const deleteForm = el('delete');
    const preview = $('#file-preview', root);
    const past = [];
    const future = [];
    const channel = typeof BroadcastChannel === 'function' ? new BroadcastChannel('ah-admin:file-manager') : null;
    let location = home;
    let entries = new Map();
    let counts = new Map();
    let selectedId = '';
    let ready = false;
    let busy = false;
    let loadVersion = 0;
    let editorTarget;
    let deleteTarget;
    let previewTarget;
    let previewUrl;
    let view = read('file-manager-view', 'grid') === 'list' ? 'list' : 'grid';

    function announce(message) {
        el('status').textContent = message;
    }

    function syncControls() {
        const selected = entries.get(selectedId);
        const browse = location.type === 'all';
        for (const name of ['upload', 'folder']) action(name).disabled = !ready || busy || !browse;
        for (const name of ['open', 'rename', 'delete']) action(name).disabled = !selected || busy;
        action('download').disabled = !selected || busy || selected.kind === 'folder';
        for (const button of $$('[data-file-navigation]', root)) {
            const direction = button.dataset.fileNavigation;
            button.disabled = direction === 'back' ? !past.length : direction === 'forward' ? !future.length :
                browse && location.folder === fileRoot;
        }
        for (const dialogForm of [editor, deleteForm]) $('button[type="submit"]', dialogForm).disabled = busy;
        $('input[name="name"]', editor).readOnly = busy;
    }

    function selectEntry(id) {
        selectedId = id;
        for (const button of $$('[data-file-entry]', results)) button.setAttribute('aria-pressed', String(button.dataset.fileEntry === id));
        syncControls();
    }

    function renderResults() {
        const browsing = location.type === 'all';
        const query = lowered(search.value);
        const matching = [...entries.values()].filter(entry => (browsing ? entry.parent === location.folder : entry.kind === location.type) &&
            lowered(entry.name).includes(query)).sort((left, right) => compareNames(left.name, right.name));
        if (!matching.some(entry => entry.id === selectedId)) selectedId = '';
        const groups = [
            ['Folders', matching.filter(entry => entry.kind === 'folder')],
            ['Files', matching.filter(entry => entry.kind !== 'folder')]
        ];
        el('count').textContent = itemsCount(matching.length);
        results.classList.toggle('is-list', view === 'list');
        results.innerHTML = groups.filter(([, group]) => group.length).map(([label, group]) => `<section class="ah-file-group">
          <h3>${label} <small>${group.length}</small></h3>
          <ul class="ah-file-grid">${group.map(entry => {
              const ext = extension(entry.name);
              const detail = entry.kind === 'folder' ? itemsCount(counts.get(entry.id) || 0) :
                  [ext && ext.length <= 10 ? ext.toUpperCase() : 'File', fileSize(entry.size)].join(' · ');
              const parentName = browsing ? '' : entries.get(entry.parent)?.name || 'Workspace';
              return fileTile(entry, detail, parentName, entry.id === selectedId);
          }).join('')}</ul>
        </section>`).join('') || `<div class="ah-file-empty">${icon(query ? 'search' : 'folder2-open')}
          <h3>${query ? 'No matching items' : browsing ? 'This folder is empty' : 'No files of this type'}</h3>
          <p>${query ? 'Try a different search.' : browsing ? 'Add files or create a folder here.' : 'Choose another file type to browse.'}</p></div>`;
        syncControls();
    }

    function renderPath() {
        const crumbs = [{ id: fileRoot, name: 'Workspace' }];
        if (location.type === 'all') {
            const path = [];
            for (let folder = entries.get(location.folder); folder; folder = entries.get(folder.parent)) path.unshift(folder);
            crumbs.push(...path);
        } else {
            crumbs.push({ name: fileKinds[location.type].label });
        }
        el('path').innerHTML = `<ol>${crumbs.map(({ id, name }, index) => {
            const content = `${index === 0 ? icon('house-door') : ''}<span>${escape(name)}</span>`;
            return index === crumbs.length - 1 ? `<li aria-current="page">${content}</li>` :
                `<li><button class="btn btn-link" type="button" data-file-folder="${escape(id)}">${content}</button></li>`;
        }).join('')}</ol>`;
    }

    function render() {
        const types = new Map();
        let total = 0;
        for (const entry of entries.values()) {
            types.set(entry.kind, (types.get(entry.kind) || 0) + 1);
            total += entry.size;
        }
        for (const button of $$('[data-file-type]', root)) {
            const type = button.dataset.fileType;
            button.disabled = !ready;
            button.setAttribute('aria-pressed', String(location.type === type));
            $('[data-file-type-count]', button).textContent = type === 'all' ? entries.size : types.get(type) || 0;
        }
        for (const button of $$('[data-file-view]', root)) button.setAttribute('aria-pressed', String(button.dataset.fileView === view));
        heading.textContent = location.type !== 'all' ? fileKinds[location.type].label : entries.get(location.folder)?.name || 'Workspace files';
        search.disabled = !ready;
        search.placeholder = location.type === 'all' ? 'Search this folder' : 'Search filtered items';
        el('storage').textContent = fileSize(total);
        renderPath();
        renderResults();
    }

    async function refresh() {
        const version = ++loadVersion;
        try {
            const updated = await listFiles();
            if (version !== loadVersion) return;
            const previous = entries;
            entries = new Map(updated.map(entry => [entry.id, entry]));
            counts = new Map();
            for (const entry of updated) counts.set(entry.parent, (counts.get(entry.parent) || 0) + 1);
            if (location.folder !== fileRoot && !entries.has(location.folder)) {
                let folder = location.folder;
                while (folder !== fileRoot && !entries.has(folder)) folder = previous.get(folder)?.parent || fileRoot;
                location = { ...location, folder };
                search.value = '';
            }
            ready = true;
            results.setAttribute('aria-busy', 'false');
            const focusedId = document.activeElement?.dataset.fileEntry;
            render();
            if (focusedId) findTile(focusedId)?.focus();
        } catch {
            if (version !== loadVersion) return;
            if (ready) {
                announce('Could not refresh files. Reopen the page to try again.');
                return;
            }
            results.setAttribute('aria-busy', 'false');
            el('count').textContent = 'Storage unavailable';
            results.innerHTML = `<div class="ah-file-empty">${icon('exclamation-circle')}<h3>Could not open your files</h3>
              <p>Allow browser storage for this site, then try again.</p><button class="btn btn-outline-primary" type="button" data-file-action="retry">Try again</button></div>`;
        }
    }

    const findTile = id => $$('[data-file-entry]', results).find(button => button.dataset.fileEntry === id);

    function setLocation(next) {
        const folder = next.folder === fileRoot || entries.has(next.folder) ? next.folder : fileRoot;
        location = { folder, type: next.type };
        selectedId = '';
        search.value = '';
        announce('');
        render();
    }

    function navigate(next) {
        if (!ready || (next.folder === location.folder && next.type === location.type)) return;
        past.push(location);
        future.length = 0;
        setLocation(next);
    }

    function openDialog(dialog, origin) {
        const originId = origin?.dataset.fileEntry || selectedId;
        dialog.addEventListener('hidden.bs.modal', () => {
            if (dialog.classList.contains('show')) return;
            const tile = findTile(selectedId || originId);
            if (origin?.isConnected && !origin.disabled) origin.focus();
            else (tile || heading).focus();
        }, { once: true });
        window.bootstrap.Modal.getOrCreateInstance(dialog).show(origin);
    }

    function setError(element, message) {
        element.hidden = !message;
        element.textContent = message;
    }

    async function save(change, success, onError) {
        if (busy) return;
        busy = true;
        syncControls();
        try {
            const result = await change();
            channel?.postMessage('changed');
            await refresh();
            success(result);
        } catch (error) {
            onError(problemMessage(error));
        } finally {
            busy = false;
            syncControls();
        }
    }

    function openEditor(origin, entry) {
        const changing = Boolean(entry);
        editorTarget = { entry, context: location };
        const dialog = editor.closest('.modal');
        $('.modal-title', dialog).textContent = changing ? `Rename ${entry.kind === 'folder' ? 'folder' : 'file'}` : 'New folder';
        el('editor-submit').textContent = changing ? 'Save name' : 'Create folder';
        const input = $('input[name="name"]', editor);
        input.value = entry?.name || '';
        setError(el('editor-error'), '');
        dialog.addEventListener('shown.bs.modal', () => { input.focus(); input.select(); }, { once: true });
        openDialog(dialog, origin);
    }

    async function fileContent(entry) {
        const blob = 'content' in entry ? new Blob([entry.content], { type: entry.type }) : await getFileBlob(entry.id);
        if (!blob) throw new Error('This file is no longer available.');
        return blob;
    }

    async function download(entry, origin) {
        if (!entry || entry.kind === 'folder' || origin.disabled) return;
        origin.disabled = true;
        try {
            const url = entry.asset || URL.createObjectURL(await fileContent(entry));
            const link = document.createElement('a');
            link.href = url;
            link.download = entry.name;
            document.body.append(link);
            link.click();
            link.remove();
            if (!entry.asset) setTimeout(() => URL.revokeObjectURL(url), 60000);
            announce(`Download started for ${entry.name}.`);
        } catch (error) {
            const message = problemMessage(error);
            if (origin.dataset.fileAction === 'preview-download') el('preview-info').textContent = message;
            else announce(message);
        } finally {
            origin.disabled = false;
            syncControls();
        }
    }

    async function openEntry(entry, origin) {
        if (!entry) return;
        if (entry.kind === 'folder') {
            navigate({ folder: entry.id, type: 'all' });
            heading.focus();
            return;
        }
        const target = { id: entry.id };
        previewTarget = target;
        $('.modal-title', preview).textContent = entry.name;
        el('preview-info').textContent = `${fileSize(entry.size)} · ${dateFormat.format(entry.modified)}`;
        const body = el('preview-body');
        body.textContent = 'Loading preview…';
        openDialog(preview, origin);
        try {
            if (entry.asset || rasterType.test(entry.type)) {
                const blob = entry.asset ? null : await fileContent(entry);
                if (target !== previewTarget) return;
                previewUrl = blob ? URL.createObjectURL(blob) : undefined;
                const image = new Image();
                image.alt = entry.name;
                image.addEventListener('error', () => {
                    if (target === previewTarget) body.textContent = 'Could not display this image. Download it to open it.';
                }, { once: true });
                image.src = entry.asset || previewUrl;
                body.replaceChildren(image);
            } else if (entry.type.startsWith('text/') || textExtension.test(extension(entry.name))) {
                const blob = await fileContent(entry);
                const content = await blob.slice(0, previewLimit).text();
                if (target !== previewTarget) return;
                const code = document.createElement('pre');
                code.textContent = content || 'This file is empty.';
                body.replaceChildren(code);
                if (blob.size > previewLimit) body.append('Download the file to read the rest.');
            } else {
                body.textContent = 'Download this file to open it.';
            }
        } catch (error) {
            if (target === previewTarget) body.textContent = problemMessage(error);
        }
    }

    preview.addEventListener('hide.bs.modal', () => {
        previewTarget = undefined;
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = undefined;
    });
    preview.addEventListener('hidden.bs.modal', () => {
        if (previewTarget) return;
        el('preview-body').replaceChildren();
    });

    const commands = {
        upload: () => picker.click(),
        folder: button => openEditor(button),
        open: button => openEntry(entries.get(selectedId), button),
        rename: button => openEditor(button, entries.get(selectedId)),
        download: button => download(entries.get(selectedId), button),
        'preview-download': button => download(entries.get(previewTarget?.id), button),
        delete: button => {
            deleteTarget = entries.get(selectedId);
            const message = deleteTarget.kind === 'folder' ? ' Its files and subfolders will also be deleted.' : '';
            el('delete-copy').textContent = `Delete “${deleteTarget.name}”?${message}`;
            setError(el('delete-error'), '');
            openDialog(deleteForm.closest('.modal'), button);
        },
        retry: refresh
    };
    handle(root, 'click', '[data-file-action]', button => commands[button.dataset.fileAction](button));
    handle(root, 'click', '[data-file-type]', button => navigate({ folder: location.folder, type: button.dataset.fileType }));
    handle(root, 'click', '[data-file-folder]', button => {
        navigate({ folder: button.dataset.fileFolder, type: 'all' });
        heading.focus();
    });
    handle(root, 'click', '[data-file-navigation]', button => {
        const step = button.dataset.fileNavigation;
        if (step === 'up') {
            navigate({ folder: location.type === 'all' ? entries.get(location.folder)?.parent || fileRoot : location.folder, type: 'all' });
        } else {
            const [from, to] = step === 'back' ? [past, future] : [future, past];
            if (!from.length) return;
            to.push(location);
            setLocation(from.pop());
        }
        if (button.disabled) heading.focus();
    });
    handle(root, 'click', '[data-file-view]', button => {
        view = button.dataset.fileView;
        write('file-manager-view', view);
        for (const option of $$('[data-file-view]', root)) option.setAttribute('aria-pressed', String(option === button));
        results.classList.toggle('is-list', view === 'list');
    });
    handle(results, 'click', '[data-file-entry]', button => selectEntry(button.dataset.fileEntry));
    handle(results, 'dblclick', '[data-file-entry]', button => openEntry(entries.get(button.dataset.fileEntry), button));
    handle(results, 'keydown', '[data-file-entry]', (button, event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            selectEntry(button.dataset.fileEntry);
            openEntry(entries.get(selectedId), button);
        }
        if (event.key === 'Escape') selectEntry('');
    });
    search.addEventListener('input', renderResults);
    picker.addEventListener('change', () => {
        const files = [...picker.files];
        picker.value = '';
        if (!files.length) return;
        const context = location;
        void save(() => uploadFiles(context.folder, files), ids => {
            if (context === location) {
                search.value = '';
                selectedId = ids.length === 1 ? ids[0] : '';
                renderResults();
            }
            announce(`Added ${files.length} ${files.length === 1 ? 'file' : 'files'}.`);
        }, announce);
    });
    editor.addEventListener('submit', event => {
        event.preventDefault();
        const name = $('input[name="name"]', editor).value;
        const { entry, context } = editorTarget;
        setError(el('editor-error'), '');
        void save(() => entry ? renameFile(entry.id, name) : createFileFolder(context.folder, name), id => {
            if (context === location) {
                search.value = '';
                selectedId = entry?.id || id;
                renderResults();
            }
            hideModal(editor);
            announce(entry ? 'Name updated.' : 'Folder created.');
        }, message => setError(el('editor-error'), message));
    });
    deleteForm.addEventListener('submit', event => {
        event.preventDefault();
        const { id, kind } = deleteTarget;
        setError(el('delete-error'), '');
        void save(() => removeFile(id), () => {
            hideModal(deleteForm);
            announce(kind === 'folder' ? 'Folder deleted.' : 'File deleted.');
        }, message => setError(el('delete-error'), message));
    });

    if (channel) channel.onmessage = refresh;
    window.addEventListener('pageshow', event => { if (event.persisted) void refresh(); });
    void refresh();
}
