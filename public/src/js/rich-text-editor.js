import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import { TaskItem, TaskList } from '@tiptap/extension-list';
import { TableKit } from '@tiptap/extension-table';
import { TextStyleKit } from '@tiptap/extension-text-style';
import TextAlign from '@tiptap/extension-text-align';
import Image from '@tiptap/extension-image';
import Subscript from '@tiptap/extension-subscript';
import Superscript from '@tiptap/extension-superscript';
import Youtube, { isValidYoutubeUrl } from '@tiptap/extension-youtube';
import '../styles/rich-text-editor.css';
import { $, $$ } from './dom.js';

const marksAndBlocks = {
    bold: 'toggleBold', italic: 'toggleItalic', underline: 'toggleUnderline', strike: 'toggleStrike',
    subscript: 'toggleSubscript', superscript: 'toggleSuperscript', code: 'toggleCode',
    bulletList: 'toggleBulletList', orderedList: 'toggleOrderedList', taskList: 'toggleTaskList',
    blockquote: 'toggleBlockquote', codeBlock: 'toggleCodeBlock'
};
const checklist = {
    type: 'taskList',
    content: ['Review open requests', 'Confirm the next delivery', 'Share any blockers'].map(text => ({
        type: 'taskItem',
        attrs: {checked: false},
        content: [{type: 'paragraph', content: [{type: 'text', text}]}]
    }))
};
const actions = {
    undo: chain => chain.undo(),
    redo: chain => chain.redo(),
    divider: chain => chain.setHorizontalRule(),
    unlink: chain => chain.extendMarkRange('link').unsetLink(),
    table: chain => chain.insertTable({rows: 3, cols: 2, withHeaderRow: true}),
    clear: chain => chain.unsetAllMarks().clearNodes(),
    checklist: chain => chain.insertContent(checklist)
};
const textStyles = {
    fontFamily: ['setFontFamily', 'unsetFontFamily'],
    fontSize: ['setFontSize', 'unsetFontSize'],
    lineHeight: ['setLineHeight', 'unsetLineHeight'],
    color: ['setColor', 'unsetColor'],
    backgroundColor: ['setBackgroundColor', 'unsetBackgroundColor']
};
const selectActions = {
    heading: (chain, value) => value ? chain.setHeading({level: Number(value)}) : chain.setParagraph(),
    alignment: (chain, value) => value ? chain.setTextAlign(value) : chain.unsetTextAlign(),
    direction: (chain, value) => value ? chain.setTextDirection(value) : chain.unsetTextDirection(),
    tableAction: (chain, value) => chain[value]()
};
const dialogLabels = {link: 'Insert or edit link', image: 'Insert image', video: 'Embed YouTube video'};
const dialog = $('#rich-editor-insert');
const urlField = $('#rich-editor-url', dialog);
const altField = $('#rich-editor-alt', dialog);
const dialogForm = $('#rich-editor-insert-form', dialog);
const dialogInstance = window.bootstrap.Modal.getOrCreateInstance(dialog);
let insertion;

function openInsert(editor, type, trigger) {
    insertion = {editor, type, trigger};
    $('#rich-editor-insert-title', dialog).textContent = dialogLabels[type];
    dialogForm.reset();
    urlField.setCustomValidity('');
    urlField.value = type === 'link' ? editor.getAttributes('link').href ?? '' : '';
    $('[data-editor-image-details]', dialog).hidden = type !== 'image';
    dialogInstance.show(trigger);
}

function httpUrl(value) {
    try {
        const url = new URL(value);
        if (['http:', 'https:'].includes(url.protocol)) return url.href;
    } catch {
        return '';
    }
    return '';
}

function insertLink(editor, url) {
    const chain = editor.chain().focus();
    if (editor.state.selection.empty && !editor.isActive('link')) {
        return chain.insertContent({type: 'text', text: url, marks: [{type: 'link', attrs: {href: url}}]});
    }
    return chain.extendMarkRange('link').setLink({href: url});
}

dialog.addEventListener('shown.bs.modal', () => urlField.focus());
urlField.addEventListener('input', () => urlField.setCustomValidity(''));
dialogForm.addEventListener('submit', event => {
    event.preventDefault();
    const url = httpUrl(urlField.value.trim());
    const {type} = insertion;
    if (!url || (type === 'video' && !isValidYoutubeUrl(url))) {
        urlField.setCustomValidity(type === 'video' ? 'Enter a valid YouTube URL.' : 'Enter a URL starting with http:// or https://.');
        urlField.reportValidity();
        return;
    }
    insertion.url = url;
    insertion.alt = altField.value.trim();
    dialogInstance.hide();
});

dialog.addEventListener('hidden.bs.modal', () => {
    const {editor, type, trigger, url, alt} = insertion;
    insertion = undefined;
    if (!url) {
        trigger.focus();
        return;
    }
    if (type === 'link') insertLink(editor, url).run();
    if (type === 'image') editor.chain().focus().setImage({src: url, alt}).run();
    if (type === 'video') editor.chain().focus().setYoutubeVideo({src: url}).run();
});

function syncToolbar(editor, buttons, selects) {
    for (const button of buttons) {
        const {editorCommand: name} = button.dataset;
        if (button.hasAttribute('aria-pressed')) button.setAttribute('aria-pressed', String(editor.isActive(name)));
        if (name === 'undo' || name === 'redo') button.disabled = !editor.can()[name]();
        if (name === 'unlink') button.disabled = !editor.isActive('link');
    }

    for (const select of selects) {
        const {editorSelect: name} = select.dataset;
        if (name === 'tableAction') {
            select.disabled = !editor.isActive('table');
            for (const option of [...select.options].slice(1)) option.disabled = !editor.can()[option.value]();
        } else if (name === 'heading') {
            select.value = editor.getAttributes('heading').level ?? '';
        } else if (name === 'alignment' || name === 'direction') {
            const attr = name === 'alignment' ? 'textAlign' : 'dir';
            select.value = [...select.options].find(option => option.value && editor.isActive({[attr]: option.value}))?.value ?? '';
        } else {
            select.value = editor.getAttributes('textStyle')[name] ?? '';
        }
    }
}

function applyButton(editor, button) {
    const name = button.dataset.editorCommand;
    if (Object.hasOwn(dialogLabels, name)) {
        openInsert(editor, name, button);
        return;
    }
    const chain = editor.chain().focus();
    if (Object.hasOwn(marksAndBlocks, name)) chain[marksAndBlocks[name]]().run();
    else actions[name](chain).run();
}

function applySelect(editor, select) {
    const {editorSelect: name} = select.dataset;
    const {value} = select;
    if (name === 'tableAction') {
        select.value = '';
        if (!value) return;
    }
    const chain = editor.chain().focus();
    if (Object.hasOwn(selectActions, name)) selectActions[name](chain, value).run();
    else {
        const [set, unset] = textStyles[name];
        (value ? chain[set](value) : chain[unset]()).run();
    }
}

function bindFormPreview(form, editor) {
    const payload = $('[data-editor-payload]', form);
    const status = $('[data-editor-status]', form);
    form.addEventListener('submit', event => {
        event.preventDefault();
        form.elements.handoff.value = editor.getHTML();
        $('code', payload).textContent = new FormData(form).get('handoff');
        payload.hidden = false;
        status.textContent = 'Submitted HTML is shown below the form.';
    });
    editor.on('update', () => {
        payload.hidden = true;
        status.textContent = '';
    });
}

for (const example of $$('[data-rich-editor]')) {
    const mode = example.dataset.richEditor;
    const body = $('[data-editor-body]', example);
    const content = body.innerHTML;
    const buttons = $$('[data-editor-command]', example);
    const selects = $$('[data-editor-select]', example);
    const extensions = [StarterKit.configure({link: {openOnClick: false, defaultProtocol: 'https'}})];
    if (mode !== 'basic') extensions.push(TaskList, TaskItem);
    if (mode === 'full') extensions.push(TableKit, TextStyleKit, Subscript, Superscript,
        TextAlign.configure({types: ['heading', 'paragraph']}),
        Image,
        Youtube.configure({nocookie: true, addPasteHandler: false, HTMLAttributes: {title: 'YouTube video', loading: 'lazy'}}));

    body.replaceChildren();
    const editor = new Editor({
        element: body,
        extensions,
        content,
        textDirection: 'auto',
        editorProps: {attributes: {
            role: 'textbox',
            'aria-multiline': 'true',
            'aria-labelledby': body.getAttribute('aria-labelledby')
        }}
    });
    syncToolbar(editor, buttons, selects);
    editor.on('transaction', () => syncToolbar(editor, buttons, selects));
    for (const button of buttons) {
        button.addEventListener('mousedown', event => event.preventDefault());
        button.addEventListener('click', () => applyButton(editor, button));
    }
    for (const select of selects) select.addEventListener('change', () => applySelect(editor, select));
    if (mode === 'custom') {
        editor.commands.setTextSelection(editor.state.doc.content.size - 1);
        bindFormPreview(example, editor);
    }
}
