import { OverlayScrollbars } from 'overlayscrollbars';
import { avatar, empty, escape, icon } from '../../markup/ui.mjs';
import { contacts, messages, people } from '../../data/demo.mjs';
import { $, $$, formValues, handle, hideModal, lowered, notice, read, uid, write } from '../dom.js';
import { mediaUrl, saveMedia, voiceCapture } from './chat-media.js';

const timeNow = () => new Intl.DateTimeFormat('en-GB', { hour:'2-digit', minute:'2-digit' }).format(new Date());
const action = (glyph, label, hook, tone = 'secondary') =>
    `<button type="button" class="btn btn-sm btn-outline-${tone}" ${hook}>${icon(glyph)} ${label}</button>`;
const emptyFeed = label => `<p class="ah-app-feed-empty">${label}</p>`;
const narrow = () => matchMedia('(max-width: 767.98px)').matches;

function focusContent(target, block = 'start') {
    target?.focus({ preventScroll:true });
    target?.scrollIntoView({ block });
}

function appViewport(content, label) {
    const scroll = OverlayScrollbars(content.closest('[data-app-scroll]'), {
        overflow:{ x:'hidden', y:'scroll' },
        scrollbars:{ theme:'os-theme-ah-app', visibility:'auto', autoHide:'leave', autoHideDelay:450 }
    });
    const viewport = scroll.elements().scrollOffsetElement;
    viewport.classList.add('ah-app-scroll-viewport');
    if (label) {
        viewport.tabIndex = 0;
        viewport.setAttribute('role','region');
        viewport.setAttribute('aria-label',label);
    }
    return viewport;
}

function replaceFeed(list, viewport, html, resetScroll) {
    const offset = resetScroll ? 0 : viewport.scrollTop;
    list.innerHTML = html;
    viewport.scrollTop = offset;
}

export function initEmail(root) {
    const list = $('[data-mail-list]',root);
    const viewport = appViewport(list);
    const detail = $('[data-mail-detail]',root);
    const compose = $('[data-compose-email]',root);
    const dialog = compose.closest('.modal');
    const search = $('[data-mail-search]',root);
    const buttons = $$('[data-mail-folder]',root);
    let items = read('mail',messages);
    let folder = 'Inbox';
    let current;
    let replyOrigin;

    const inFolder = (item,name) => name === 'Starred' ? item.starred : item.folder === name;
    const save = () => write('mail',items);
    const update = (id, values) => {
        items = items.map(item => item.id === id ? { ...item, ...values } : item);
        save();
    };

    function render(resetScroll = false) {
        const term = lowered(search.value);
        const entries = items.filter(item => inFolder(item,folder) &&
            lowered([item.subject,item.name,item.address,item.body].join(' ')).includes(term));
        const selected = entries.find(item => item.id === current) || entries[0];
        current = selected?.id;

        for (const button of buttons) {
            const active = button.dataset.mailFolder === folder;
            const count = items.filter(item => button.dataset.mailFolder === 'Inbox' ?
                item.folder === 'Inbox' && !item.read : inFolder(item,button.dataset.mailFolder)).length;
            const countLabel = $('[data-folder-count]',button);
            countLabel.hidden = count === 0;
            countLabel.textContent = count;
            button.classList.toggle('active',active);
            button.setAttribute('aria-pressed',String(active));
        }
        $('[data-mail-folder-name]',root).textContent = folder;
        $('[data-mail-count]',root).textContent = `${entries.length} ${entries.length === 1 ? 'message' : 'messages'}`;
        const rows = entries.map(item => `<button type="button" class="ah-message-row ah-feed-row" data-mail-id="${escape(item.id)}" aria-current="${item.id === current}">
          ${avatar(item.name,item.tone)}
          <span class="ah-feed-copy"><span class="ah-feed-line"><strong>${escape(item.name)}</strong><small>${escape(item.time || '')}</small></span>
          <span class="ah-feed-line"><span class="${item.read ? '' : 'fw-bold'}">${escape(item.subject)}</span>
          ${item.starred ? `<span class="ah-mail-star" aria-label="Starred">${icon('star-fill')}</span>` : ''}
          ${item.read ? '' : '<span class="ah-unread-dot"><span class="visually-hidden">Unread</span></span>'}</span>
          <small>${escape(item.body.split('\n').find(Boolean) || '')}</small></span></button>`).join('') ||
            emptyFeed(term ? 'No email matches your search.' : 'This folder is empty.');
        replaceFeed(list,viewport,rows,resetScroll);
        detail.innerHTML = selected ? `<article class="ah-reading">
          <header class="ah-app-section-heading">
            <div><h2 tabindex="-1" dir="auto">${escape(selected.subject)}</h2>${selected.tag ? `<p>${escape(selected.tag)}</p>` : ''}</div>
            <button type="button" class="btn btn-sm btn-outline-secondary ah-icon-action" data-star-mail aria-pressed="${Boolean(selected.starred)}" aria-label="${selected.starred ? 'Unstar' : 'Star'} message" title="${selected.starred ? 'Unstar' : 'Star'} message">
              ${icon(selected.starred ? 'star-fill' : 'star')}
            </button>
          </header>
          <div class="ah-reading-body">
            <div class="ah-reading-sender">${avatar(selected.name,selected.tone)}
              <div><strong>${escape(selected.name)}</strong><small class="d-block ah-muted"><bdi dir="ltr">${escape(selected.address)}</bdi></small></div>
              <small class="ah-muted ms-auto">${escape(selected.time || '')}</small>
            </div>
            <p class="ah-reading-text" dir="auto">${escape(selected.body)}</p>
            <div class="ah-actions">
              <button type="button" class="btn btn-sm btn-outline-secondary d-md-none" data-mail-back>Back to messages</button>
              ${selected.folder !== 'Sent' ? action('reply','Reply','data-reply-mail','primary') : ''}
              ${selected.folder === 'Inbox' ? action('archive','Archive','data-archive-mail') : ''}
              ${selected.folder === 'Archive' ? action('inbox','Move to inbox','data-restore-mail') : ''}
            </div>
          </div></article>` : empty('No message selected','Choose a message from the folder.');
    }

    handle(root,'click','[data-mail-folder]',button => {
        folder = button.dataset.mailFolder;
        current = undefined;
        search.value = '';
        render(true);
    });
    search.addEventListener('input',() => render(true));
    handle(root,'click','[data-mail-id]',button => {
        current = button.dataset.mailId;
        update(current,{ read:true });
        render();
        if (narrow()) focusContent($('h2',detail));
        else $('[data-mail-id="' + CSS.escape(current) + '"]',root)?.focus({ preventScroll:true });
    });
    handle(root,'click','[data-mail-back]',() => focusContent($('[data-mail-id][aria-current="true"]',root),'nearest'));
    handle(root,'click','[data-star-mail]',() => {
        const selected = items.find(item => item.id === current);
        update(current,{ starred:!selected.starred });
        render();
        $('[data-star-mail]',root)?.focus({ preventScroll:true });
    });
    for (const [selector,destination,message] of [
        ['[data-archive-mail]','Archive','Message archived.'],
        ['[data-restore-mail]','Inbox','Message moved to inbox.']
    ]) {
        handle(root,'click',selector,() => {
            update(current,{ folder:destination, read:true });
            render();
            $('[data-mail-id][aria-current="true"]',root)?.focus({ preventScroll:true });
            notice(message);
        });
    }
    handle(root,'click','[data-reply-mail]',button => {
        const selected = items.find(item => item.id === current);
        compose.elements.namedItem('address').value = selected.address;
        compose.elements.namedItem('subject').value = selected.subject.startsWith('Re: ') ? selected.subject : 'Re: ' + selected.subject;
        replyOrigin = button;
        window.bootstrap.Modal.getOrCreateInstance(dialog).show(button);
    });
    dialog.addEventListener('hidden.bs.modal',() => {
        compose.reset();
        replyOrigin?.focus({ preventScroll:true });
        replyOrigin = undefined;
    });
    compose.addEventListener('submit',event => {
        event.preventDefault();
        const data = formValues(compose);
        if (!data.subject.trim() || !data.body.trim()) return;
        const next = { ...data, name:data.address, folder:'Sent', read:true, id:uid(), time:timeNow() };
        items.unshift(next);
        save();
        folder = 'Sent';
        current = next.id;
        search.value = '';
        hideModal(compose);
        render(true);
        notice('Message added to Sent.');
    });
    render();
}

export function initChat(root) {
    const list = $('[data-chat-list]',root);
    const listViewport = appViewport(list);
    const thread = $('[data-chat-thread]',root);
    const threadViewport = appViewport(thread,'Conversation history');
    const heading = $('[data-chat-heading]',root);
    const compose = $('[data-chat-form]',root);
    const input = compose.elements.namedItem('message');
    const sendButton = $('button[type="submit"]',compose);
    const fileInput = $('[data-chat-file]',compose);
    const recordingButton = $('[data-chat-record]',compose);
    const emojiToggle = $('[data-chat-emoji-toggle]',compose);
    const emojis = $('[data-chat-emoji]',compose);
    const draftsView = $('[data-chat-drafts]',compose);
    const feedback = $('[data-chat-composer-status]',compose);
    const presence = $('[data-chat-presence]',root);
    const profile = $('[data-chat-profile]',root);
    const search = $('[data-chat-search]',root);
    const items = read('chat',contacts);
    const threadOffsets = new Map();
    const drafts = new Map();
    let recordingState = 'idle';
    let sending = false;
    const requested = new URLSearchParams(location.search).get('contact');
    let current = items.find(item => item.id === requested)?.id || items[0]?.id;

    presence.value = read('chat-presence','Available');
    presence.addEventListener('change',() => write('chat-presence',presence.value));

    function draft(contact) {
        if (!drafts.has(contact)) drafts.set(contact,{ text:'', files:[] });
        return drafts.get(contact);
    }

    function report(text) {
        feedback.textContent = text;
    }

    const imageType = type => /^image\/(png|jpeg|gif|webp|avif|bmp)$/i.test(type);
    const audioType = type => type?.startsWith('audio/');
    const displaySize = size => size >= 1048576 ? (size / 1048576).toFixed(1) + ' MB' : Math.max(1,Math.ceil(size / 1024)) + ' KB';

    function renderDraft() {
        const entries = draft(current).files;
        draftsView.hidden = !entries.length;
        draftsView.innerHTML = entries.map(({ id,file,preview }) => `<div class="ah-chat-file">
          ${imageType(file.type) ? `<img src="${preview}" alt="" width="40" height="40">` : icon(audioType(file.type) ? 'soundwave' : 'file-earmark')}
          <span><strong>${escape(file.name)}</strong><small>${displaySize(file.size)}</small></span>
          <button type="button" class="btn btn-sm ah-icon-action" data-chat-remove-file="${id}" aria-label="Remove ${escape(file.name)}">${icon('x-lg')}</button>
        </div>`).join('');
    }

    function stage(contact, files) {
        const destination = draft(contact).files;
        let skipped = false;
        for (const file of files) {
            if (file.size > 10 * 1048576 || destination.length >= 6) { skipped = true; continue; }
            destination.push({ id:uid(), file, preview:imageType(file.type) ? URL.createObjectURL(file) : '' });
        }
        if (current === contact) renderDraft();
        if (skipped) report('Attach up to six files, each 10 MB or smaller.');
    }

    function toggleEmoji(open, restoreFocus = false) {
        emojis.hidden = !open;
        emojiToggle.setAttribute('aria-expanded',String(open));
        if (open) $('button',emojis).focus();
        else if (restoreFocus) emojiToggle.focus();
    }

    const recorder = voiceCapture({
        onState(state) {
            recordingState = state;
            recordingButton.disabled = state === 'requesting';
            recordingButton.classList.toggle('btn-outline-danger',state === 'recording');
            recordingButton.classList.toggle('btn-outline-secondary',state !== 'recording');
            recordingButton.innerHTML = icon(state === 'recording' ? 'stop-circle' : 'mic');
            const label = state === 'recording' ? 'Stop recording' : 'Record voice message';
            recordingButton.title = label;
            recordingButton.setAttribute('aria-label',label);
            recordingButton.setAttribute('aria-pressed',String(state === 'recording'));
            report({ idle:'', requesting:'Waiting for microphone permission…', recording:'Recording. Select Stop to attach the voice message.' }[state]);
        },
        onRecording(contact,file) { stage(contact,[file]); },
        onError:report
    });

    function attachment(entry) {
        return `<div class="ah-chat-media" data-chat-media="${escape(entry.id)}">
          ${imageType(entry.type) ? '<img class="ah-chat-image" alt="" data-chat-media-preview hidden>' : ''}
          ${audioType(entry.type) ? `<audio controls preload="metadata" data-chat-media-preview aria-label="${escape(entry.name)}" hidden></audio>` : ''}
          <div class="ah-chat-file">
            ${icon(audioType(entry.type) ? 'soundwave' : 'file-earmark')}
            <span><strong>${escape(entry.name)}</strong><small>${displaySize(entry.size)}</small></span>
            <a class="btn btn-sm btn-outline-secondary ah-icon-action" download="${escape(entry.name)}" aria-label="Download ${escape(entry.name)}" data-chat-download hidden>${icon('download')}</a>
            <small data-chat-media-note>Loading…</small>
          </div>
        </div>`;
    }

    function loadAttachments(followLatest) {
        for (const container of $$('[data-chat-media]',thread)) void mediaUrl(container.dataset.chatMedia).then(url => {
            if (!container.isConnected) return;
            const note = $('[data-chat-media-note]',container);
            if (!url) { note.textContent = 'File unavailable'; return; }
            const download = $('[data-chat-download]',container);
            download.href = url;
            download.hidden = false;
            note.hidden = true;
            const preview = $('[data-chat-media-preview]',container);
            if (preview) {
                const position = threadViewport.scrollTop;
                const atLatest = followLatest && threadViewport.scrollHeight - threadViewport.clientHeight - position < 32;
                preview.src = url;
                preview.hidden = false;
                if (atLatest) {
                    threadViewport.scrollTop = threadViewport.scrollHeight;
                    const expected = threadViewport.scrollTop;
                    if (preview.tagName === 'IMG') preview.addEventListener('load',() => {
                        if (container.isConnected && threadViewport.scrollTop === expected) threadViewport.scrollTop = threadViewport.scrollHeight;
                    },{ once:true });
                }
            }
        });
    }

    function renderProfile(other) {
        const member = read('users',people).find(person => person.id === other.id);
        profile.innerHTML = `<div class="ah-stack">
          <div class="ah-member-summary">${avatar(other.name,'purple')}<div><h3>${escape(other.name)}</h3>
            <p class="ah-muted mb-0">${escape(other.status)}</p></div></div>
          <dl class="ah-stack mb-0">
            ${other.department || member?.department ? `<div><dt>Team</dt><dd class="mb-0">${escape(member?.department || other.department)}</dd></div>` : ''}
            ${member ? `<div><dt>Email</dt><dd class="mb-0"><bdi dir="ltr">${escape(member.email)}</bdi></dd></div>
              <div><dt>Role</dt><dd class="mb-0">${escape(member.role)}</dd></div>` : ''}
            <div><dt>Messages</dt><dd class="mb-0">${other.messages.length}</dd></div>
          </dl>
          ${member ? `<a class="btn btn-outline-primary align-self-start" href="app-user.html?id=${encodeURIComponent(member.id)}">${icon('person')} Directory profile</a>` : ''}
        </div>`;
    }

    function renderList(resetScroll = false) {
        const term = lowered(search.value);
        const visible = items.filter(item => lowered([item.name,item.department,item.messages.at(-1)?.text].join(' ')).includes(term));
        $('[data-chat-count]',root).textContent = `${visible.length} ${visible.length === 1 ? 'conversation' : 'conversations'}`;
        const rows = visible.map(contact => {
            const last = contact.messages.at(-1);
            const tone = contact.status === 'Team conversation' ? 'purple' : contact.status === 'Available' ? 'green' : 'blue';
            return `<button type="button" class="ah-message-row ah-feed-row" aria-current="${contact.id === current}" data-chat-id="${escape(contact.id)}">
              ${avatar(contact.name,tone)}
              <span class="ah-feed-copy"><span class="ah-feed-line"><strong>${escape(contact.name)}</strong><small>${escape(last?.time || '')}</small></span>
              <span class="ah-feed-line"><small>${last?.from === 'me' ? 'You: ' : ''}${escape(last?.text || last?.attachments?.[0]?.name || 'No messages yet')}</small>
              ${contact.unread ? `<span class="ah-app-tab-count" aria-label="${Number(contact.unread)} unread">${Number(contact.unread)}</span>` : ''}</span></span>
            </button>`;
        }).join('') || emptyFeed('No conversations match your search.');
        replaceFeed(list,listViewport,rows,resetScroll);
    }

    function renderThread(offset) {
        const other = items.find(contact => contact.id === current);
        if (!other) {
            thread.innerHTML = empty('No conversation selected','Choose a person or team to open their messages.','', 'chat');
            for (const control of $$('button,input',compose)) control.disabled = true;
            return;
        }
        renderProfile(other);
        const isGroup = other.status === 'Team conversation';
        heading.innerHTML = `<div class="ah-chat-person">
          ${avatar(other.name,isGroup ? 'purple' : 'green')}
          <div><h2 tabindex="-1" dir="auto">${escape(other.name)}</h2><p>
          ${isGroup ? icon('people') : `<span class="ah-status-dot${other.status === 'Offline' ? ' offline' : ''}"></span>`}
          ${escape(other.status)}${other.department ? ' · ' + escape(other.department) : ''}</p></div>
          </div><div class="ah-chat-heading-actions">
            <button type="button" class="btn btn-sm btn-outline-secondary d-md-none" data-chat-back>Back to chats</button>
            <button type="button" class="btn btn-outline-secondary ah-icon-action" data-bs-toggle="offcanvas" data-bs-target="#chat-profile"
              aria-label="Conversation details" title="Conversation details">${icon('info-circle')}</button>
          </div>`;
        thread.innerHTML = other.messages.map(message => {
            const mine = message.from === 'me';
            return `<article class="ah-chat-bubble${mine ? ' own' : ''}">
              <div class="ah-chat-meta"><strong>${mine ? 'You' : escape(message.author || other.name)}</strong>
                ${message.time ? `<small>${escape(message.time)}</small>` : ''}</div>
              ${message.text ? `<p class="ah-message${mine ? ' own' : ''} mb-0" dir="auto">${escape(message.text)}</p>` : ''}
              ${(message.attachments || []).map(attachment).join('')}
            </article>`;
        }).join('') || empty('No messages yet','Write the first message below.','', 'chat');
        threadViewport.scrollTop = offset ?? threadViewport.scrollHeight;
        loadAttachments(offset === undefined);
    }

    function render() {
        renderList();
        renderThread(threadOffsets.get(current));
    }

    search.addEventListener('input',() => renderList(true));
    handle(root,'click','[data-chat-id]',button => {
        recorder.stop();
        draft(current).text = input.value;
        threadOffsets.set(current,threadViewport.scrollTop);
        current = button.dataset.chatId;
        items.find(contact => contact.id === current).unread = 0;
        write('chat',items);
        input.value = draft(current).text;
        renderDraft();
        toggleEmoji(false);
        render();
        if (narrow()) focusContent($('h2',heading));
        else $('[data-chat-id="' + CSS.escape(current) + '"]',root)?.focus({ preventScroll:true });
    });
    handle(root,'click','[data-chat-back]',() => focusContent($('[data-chat-id][aria-current="true"]',root),'nearest'));
    emojiToggle.addEventListener('click',() => toggleEmoji(emojis.hidden,true));
    compose.addEventListener('keydown',event => {
        if (event.key === 'Escape' && !emojis.hidden) { event.preventDefault(); toggleEmoji(false,true); }
    });
    handle(emojis,'click','[data-emoji]',button => {
        if (input.value.length - (input.selectionEnd - input.selectionStart) + button.dataset.emoji.length > input.maxLength) return;
        input.setRangeText(button.dataset.emoji,input.selectionStart,input.selectionEnd,'end');
        toggleEmoji(false);
        input.focus();
    });
    $('[data-chat-attach]',compose).addEventListener('click',() => fileInput.click());
    fileInput.addEventListener('change',() => {
        report('');
        stage(current,fileInput.files);
        fileInput.value = '';
    });
    handle(compose,'click','[data-chat-remove-file]',button => {
        const entries = draft(current).files;
        const index = entries.findIndex(entry => entry.id === button.dataset.chatRemoveFile);
        if (index < 0) return;
        const [removed] = entries.splice(index,1);
        if (removed.preview) URL.revokeObjectURL(removed.preview);
        renderDraft();
        $('[data-chat-attach]',compose).focus({ preventScroll:true });
    });
    recordingButton.addEventListener('click',() => {
        if (recordingState === 'recording') recorder.stop();
        else void recorder.start(current);
    });
    compose.addEventListener('submit',async event => {
        event.preventDefault();
        if (sending) return;
        if (recordingState !== 'idle') { report('Stop recording before you send.'); return; }
        const contact = current;
        if (!contact) return;
        const entries = draft(contact).files.slice();
        const text = input.value.trim();
        if (!text && !entries.length) { input.focus(); return; }
        sending = true;
        sendButton.disabled = true;
        try {
            if (entries.length) {
                report('Saving attachments…');
                await saveMedia(entries);
            }
        } catch {
            report('Could not save the attachments. Check browser storage and try again.');
            return;
        } finally {
            sending = false;
            sendButton.disabled = false;
        }
        const attachments = entries.map(({ id,file }) => ({ id, name:file.name, size:file.size, type:file.type }));
        items.find(item => item.id === contact).messages.push({ from:'me', text, time:timeNow(), attachments });
        write('chat',items);
        const saved = draft(contact);
        if (saved.text.trim() === text) saved.text = '';
        saved.files = saved.files.filter(entry => !entries.includes(entry));
        for (const entry of entries) if (entry.preview) URL.revokeObjectURL(entry.preview);
        renderList();
        if (current === contact) {
            if (input.value.trim() === text) input.value = '';
            saved.text = input.value;
            renderDraft();
            const offset = threadViewport.scrollTop;
            const atLatest = threadViewport.scrollHeight - threadViewport.clientHeight - offset < 32;
            renderThread(atLatest ? undefined : offset);
            report('');
            input.focus({ preventScroll:true });
        }
    });
    window.addEventListener('pagehide',event => {
        if (!event.persisted) for (const value of drafts.values()) {
            for (const entry of value.files) if (entry.preview) URL.revokeObjectURL(entry.preview);
        }
    });
    render();
}
