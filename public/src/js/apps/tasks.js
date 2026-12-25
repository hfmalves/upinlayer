import { avatar, badge, empty, escape, icon, metric, table } from '../../markup/ui.mjs';
import { people, taskSeed, taskStates, todoSeed } from '../../data/demo.mjs';
import { $, $$, formValues, handle, hideModal, localDate, lowered, read, status, uid, write } from '../dom.js';
import { pagination } from './pagination.js';

const priorityTone = { High:'danger', Normal:'secondary', Low:'info' };
const stateTone = { 'To do':'secondary', 'In progress':'primary', Review:'warning', Done:'success' };
const dueDate = new Intl.DateTimeFormat('en-US',{ month:'short', day:'numeric' });
const dueLabel = date => {
    const parsed = new Date(date + 'T00:00:00');
    return `<time datetime="${escape(date)}">${Number.isNaN(parsed.getTime()) ? escape(date) : dueDate.format(parsed)}</time>`;
};

export function initTasks(root) {
    const board = root.dataset.taskView === 'board';
    const list = $('[data-task-rows]',root);
    const form = $('[data-task-form]',root);
    const editor = window.bootstrap.Modal.getOrCreateInstance(form.closest('.modal'));
    const filter = $('[data-task-filter]',root);
    const search = $('[data-task-search]',root);
    const summary = $('[data-task-summary]',root);
    const priority = $('[data-task-priority]',root);
    const ownerFilter = $('[data-task-owner]',root);
    let items = read('tasks',taskSeed);
    const columns = read('task-columns',[]);
    const stages = () => [...new Set([...taskStates,...columns,...items.map(item => item.status)].filter(stage => stage && stage !== 'Done')),'Done'];
    const pages = board ? null : pagination(root,render);
    let dragging = null;
    const edit = item => `<button type="button" class="btn btn-sm btn-outline-secondary ah-icon-action" data-edit-task="${escape(item.id)}"
      aria-label="Edit ${escape(item.title)}" title="Edit ${escape(item.title)}">${icon('pencil')}</button>`;
    const owner = item => `<div class="ah-app-identity">${avatar(item.owner)}<span>${escape(item.owner)}</span></div>`;

    function options(select, values) {
        const prior = select.value;
        select.replaceChildren(...values.map(value => new Option(value)));
        if (values.includes(prior)) select.value = prior;
    }

    function syncOptions() {
        const owners = [...new Set([...read('users',people).map(person => person.name),...items.map(item => item.owner)])].sort();
        options(form.elements.namedItem('owner'),owners);
        options(form.elements.namedItem('status'),stages());
        if (filter) options(filter,['All statuses',...stages()]);
        if (ownerFilter) options(ownerFilter,['All owners',...owners]);
    }

    function renderBoard() {
        list.innerHTML = stages().map(stage => {
            const cards = items.filter(item => item.status === stage);
            return `<section class="ah-board-column" data-task-column="${escape(stage)}" data-board-tone="${Object.hasOwn(stateTone,stage) ? stateTone[stage] : 'secondary'}">
              <header class="ah-board-heading"><h3><span class="ah-board-dot"></span>${escape(stage)}</h3><span class="ah-app-tab-count">${cards.length}</span></header>
              <div class="ah-board-cards">${cards.map(item => `<article class="ah-task" draggable="true" data-card-task="${escape(item.id)}">
                <div class="ah-task-title"><h4>${escape(item.title)}</h4>${edit(item)}</div>
                ${item.notes ? `<p>${escape(item.notes)}</p>` : ''}
                <div class="ah-task-meta">${badge(item.priority,priorityTone[item.priority])}
                  <span>${icon('calendar3')} ${dueLabel(item.due)}</span>
                </div>
                <div class="ah-task-footer">${owner(item)}
                  <label class="ah-field"><span class="visually-hidden">Move ${escape(item.title)}</span>
                    <select class="form-select form-select-sm" data-move-task="${escape(item.id)}">${stages().map(next => `<option${next === stage ? ' selected' : ''}>${escape(next)}</option>`).join('')}</select>
                  </label>
                </div>
              </article>`).join('') || '<p class="ah-app-feed-empty">No tasks in this stage.</p>'}</div>
              <button type="button" class="btn btn-sm btn-outline-secondary ah-board-add" data-bs-toggle="modal" data-bs-target="#task-editor"
                data-task-default-stage="${escape(stage)}">${icon('plus-lg')} Add task</button>
            </section>`;
        }).join('');
    }

    function render() {
        if (board) {
            renderBoard();
            return;
        }
        const open = items.filter(item => item.status !== 'Done');
        summary.innerHTML = [
            metric('Open tasks',open.length,'list-task',''),
            metric('In progress',items.filter(item => item.status === 'In progress').length,'arrow-repeat',''),
            metric('Overdue',open.filter(item => item.due && item.due < localDate()).length,'calendar-x','','danger'),
            metric('Done',items.length - open.length,'check2-circle','','success')
        ].join('');
        const needle = lowered(search.value);
        const rows = pages.slice(items.filter(item => (filter.value === 'All statuses' || item.status === filter.value) &&
            (priority.value === 'All priorities' || item.priority === priority.value) &&
            (ownerFilter.value === 'All owners' || item.owner === ownerFilter.value) &&
            lowered([item.title,item.owner,item.notes].join(' ')).includes(needle)).sort((a,b) => a.due.localeCompare(b.due)));
        list.innerHTML = rows.length ? table(['Task','Owner','Due date','Priority','Status','Action'],rows.map(item => [
            `<strong>${escape(item.title)}</strong>${item.notes ? `<small class="d-block ah-muted">${escape(item.notes)}</small>` : ''}`,
            owner(item),dueLabel(item.due),badge(item.priority,priorityTone[item.priority]),
            badge(item.status,Object.hasOwn(stateTone,item.status) ? stateTone[item.status] : 'secondary'),edit(item)
        ])) : empty('No matching tasks','Try another title, owner or status.','','list-task');
    }

    function save(message) {
        write('tasks', items);
        render();
        status(root,message,'success');
    }

    function move(id, next, restoreFocus = false) {
        const item = items.find(task => task.id === id);
        if (!item || item.status === next || !stages().includes(next)) return;
        item.status = next;
        save('Moved ' + item.title + ' to ' + next + '.');
        if (restoreFocus) $(`[data-move-task="${CSS.escape(id)}"]`,root)?.focus();
    }

    handle(root,'click','[data-edit-task]', button => {
        const item = items.find(task => task.id === button.dataset.editTask);
        if (!item) return;
        for (const [name,value] of Object.entries(item)) {
            const input = form.elements.namedItem(name);
            if (input) input.value = value;
        }
        $('[data-task-delete]',form).hidden = false;
        editor.show(button);
    });
    form.closest('.modal').addEventListener('show.bs.modal',event => {
        if (form.elements.namedItem('id').value) return;
        form.elements.namedItem('status').value = event.relatedTarget?.dataset.taskDefaultStage || taskStates[0];
        form.elements.namedItem('due').value = localDate();
    });
    form.closest('.modal').addEventListener('hidden.bs.modal', () => {
        form.reset();
        $('[data-task-delete]',form).hidden = true;
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        const record = formValues(form);
        record.title = record.title.trim();
        if (!record.title) return;
        if (record.id) items = items.map(item => item.id === record.id ? record : item);
        else items.push({ ...record, id:uid() });
        save(record.id ? 'Task updated.' : 'Task created.');
        hideModal(form);
    });
    handle(root,'click','[data-task-delete]', () => {
        const id = form.elements.namedItem('id').value;
        items = items.filter(item => item.id !== id);
        save('Task removed.');
        hideModal(form);
    });
    if (board) {
        const columnForm = $('[data-task-column-form]',root);
        const columnError = $('[data-task-column-error]',columnForm);
        columnForm.addEventListener('submit',event => {
            event.preventDefault();
            const name = formValues(columnForm).name.trim();
            if (!name || stages().some(stage => lowered(stage) === lowered(name))) {
                columnError.textContent = 'Enter a unique column name.';
                return;
            }
            columns.push(name);
            write('task-columns',columns);
            syncOptions();
            render();
            status(root,'Added column ' + name + '.','success');
            hideModal(columnForm);
        });
        columnForm.closest('.modal').addEventListener('hidden.bs.modal',() => {
            columnForm.reset();
            columnError.textContent = '';
        });
        handle(root,'change','[data-move-task]', select => move(select.dataset.moveTask,select.value,true));
        handle(root,'dragstart','[data-card-task]', (card,event) => {
            dragging = card.dataset.cardTask;
            event.dataTransfer.setData('text/plain',dragging);
            event.dataTransfer.effectAllowed = 'move';
        });
        handle(root,'dragover','[data-task-column]', (column,event) => {
            if (!dragging) return;
            event.preventDefault();
            event.dataTransfer.dropEffect = 'move';
            $$('[data-over]',root).forEach(item => item.removeAttribute('data-over'));
            column.setAttribute('data-over','');
        });
        handle(root,'drop','[data-task-column]', (column,event) => {
            if (!dragging) return;
            event.preventDefault();
            move(dragging,column.dataset.taskColumn);
            dragging = null;
            $$('[data-over]',root).forEach(item => item.removeAttribute('data-over'));
        });
        root.addEventListener('dragend', () => { dragging = null; $$('[data-over]',root).forEach(item => item.removeAttribute('data-over')); });
    } else {
        for (const control of [filter,priority,ownerFilter]) control.addEventListener('change',pages.reset);
        search.addEventListener('input',pages.reset);
    }
    syncOptions();
    render();
}

export function initTodo(root) {
    const form = $('[data-todo-form]',root);
    const list = $('[data-todo-rows]',root);
    let items = read('todo',todoSeed);
    let filter = 'All';

    function render() {
        const visible = items.filter(item => filter === 'All' || (filter === 'Completed' ? item.done : !item.done));
        list.innerHTML = visible.length ? visible.map(item => `<div class="list-group-item ah-todo-row d-flex justify-content-between gap-2 align-items-center">
          <label class="form-check mb-0"><input type="checkbox" class="form-check-input" data-todo-check="${escape(item.id)}"${item.done ? ' checked' : ''}>
          <span class="${item.done ? 'text-decoration-line-through ah-muted' : ''}">${escape(item.title)}</span></label>
          <button type="button" class="btn btn-sm btn-outline-secondary ah-icon-action" data-todo-remove="${escape(item.id)}" aria-label="Remove ${escape(item.title)}">${icon('trash3')}</button></div>`).join('')
          : empty('Nothing on this list','Add an item or choose another filter.','','list-check');
        const completed = items.filter(item => item.done).length;
        const percent = items.length ? Math.round(completed / items.length * 100) : 0;
        $('[data-todo-progress]',root).innerHTML = `<div class="ah-todo-progress-title"><strong>${percent}%</strong><span class="ah-muted">completed</span></div>
          <div class="progress" role="progressbar" aria-label="To-do items completed" aria-valuenow="${percent}" aria-valuemin="0" aria-valuemax="100">
            <div class="progress-bar" style="width:${percent}%"></div>
          </div><dl><div><dt>Remaining</dt><dd>${items.length - completed}</dd></div><div><dt>Completed</dt><dd>${completed}</dd></div></dl>`;
        $('[data-todo-clear]',root).disabled = completed === 0;
    }

    function save(message) { write('todo',items); render(); status(root,message,'success'); }
    form.addEventListener('submit', event => {
        event.preventDefault();
        const title = formValues(form).title.trim();
        if (!title) return;
        items.push({ id:uid(),title,done:false });
        form.reset();
        if (filter === 'Completed') $('[data-todo-filter="All"]',root).click();
        save('Item added.');
    });
    handle(root,'click','[data-todo-filter]', button => {
        filter = button.dataset.todoFilter;
        $$('[data-todo-filter]',root).forEach(option => {
            option.setAttribute('aria-pressed', String(option === button));
            option.classList.toggle('active',option === button);
        });
        render();
    });
    handle(root,'change','[data-todo-check]', checkbox => {
        const id = checkbox.dataset.todoCheck;
        items.find(item => item.id === id).done = checkbox.checked;
        save(checkbox.checked ? 'Item completed.' : 'Item reopened.');
        $(`[data-todo-check="${CSS.escape(id)}"]`,root)?.focus();
    });
    handle(root,'click','[data-todo-remove]', button => {
        items = items.filter(item => item.id !== button.dataset.todoRemove);
        save('Item removed.');
    });
    handle(root,'click','[data-todo-clear]', () => {
        items = items.filter(item => !item.done);
        save('Completed items cleared.');
    });
    render();
}
