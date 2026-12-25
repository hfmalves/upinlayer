import { Calendar } from 'fullcalendar';
import bootstrap5 from '@fullcalendar/bootstrap5';
import dayGrid from 'fullcalendar/daygrid';
import list from 'fullcalendar/list';
import interaction from 'fullcalendar/interaction';
import ar from 'fullcalendar/locales/ar';
import 'fullcalendar/skeleton.css';
import '@fullcalendar/bootstrap5/theme.css';
import { escape, icon } from '../markup/ui.mjs';
import { $, formValues, handle, hideModal, localDate, notice, read, uid, write } from './dom.js';

const element = $('[data-calendar]');
const form = $('[data-calendar-form]');
const dialog = $('#calendar-event');
const agenda = $('[data-calendar-agenda]');
const categoryFilter = $('[data-calendar-category]');
const modal = window.bootstrap.Modal.getOrCreateInstance(dialog);
const color = { Meeting:'#245fce', Delivery:'#1d764f', Review:'#8941ae', Deadline:'#ad3f34' };
const future = days => {
    const date = new Date();
    date.setDate(date.getDate() + days);
    return localDate(date);
};
let events = read('calendar', [
    { id:'event-1', title:'Sales review', start:future(0) + 'T10:00', category:'Review', location:'Studio meeting room', notes:'Review the sales dashboard and flag any return totals that need to be reconciled.' },
    { id:'event-2', title:'Cairo departure', start:future(2) + 'T08:30', category:'Delivery', location:'Cairo depot', notes:'Confirm the 08:30 loading window with the warehouse team.' },
    { id:'event-3', title:'Support handoff', start:future(4) + 'T14:30', category:'Meeting', location:'Support room', notes:'Review the waiting tickets and afternoon assignments.' },
    { id:'event-4', title:'Returns figures due', start:future(1), category:'Deadline', notes:'Submit reconciled figures for the weekly report.' },
    { id:'event-5', title:'Receivables check-in', start:future(2) + 'T15:00', category:'Review', location:'Accounting desk', notes:'Check the Canal Works remittance and outstanding invoices.' },
    { id:'event-6', title:'North depot allocation', start:future(3), category:'Delivery', location:'North depot', notes:'Reserve two pallets for the rescheduled departure.' },
    { id:'event-7', title:'New starter access', start:future(6), category:'Deadline', notes:'Verify assigned roles and confirm outstanding invitations.' },
    { id:'event-8', title:'Operations planning', start:future(8) + 'T11:00', category:'Meeting', location:'Operations room', notes:'Set next week’s delivery windows and review coverage.' }
]);

const rtl = () => document.documentElement.dir === 'rtl';
const visibleEvents = () => events.filter(record => categoryFilter.value === 'All categories' || record.category === categoryFilter.value);

function renderAgenda() {
    const dateLabel = new Intl.DateTimeFormat(rtl() ? 'ar' : 'en-GB', { weekday:'short', month:'short', day:'numeric' });
    const upcoming = visibleEvents().filter(record => record.start.slice(0,10) >= localDate())
        .sort((first,second) => first.start.localeCompare(second.start)).slice(0,10);
    const groups = new Map();
    for (const record of upcoming) {
        const date = record.start.slice(0,10);
        const group = groups.get(date) || [];
        group.push(record);
        groups.set(date,group);
    }
    agenda.innerHTML = Array.from(groups,([date,records]) => `<section class="ah-agenda-day">
      <h3><time datetime="${escape(date)}">${dateLabel.format(new Date(date + 'T00:00:00'))}</time></h3>
      ${records.map(record => `<button type="button" class="btn ah-agenda-event" data-agenda-event="${escape(record.id)}" data-category="${escape(record.category)}">
        <strong>${escape(record.title)}</strong><small>${escape(record.start.split('T')[1]?.slice(0,5) || 'All day')} · ${escape(record.category)}</small>
        ${record.location ? `<small>${icon('geo-alt')} ${escape(record.location)}</small>` : ''}
      </button>`).join('')}
    </section>`).join('') || '<p class="ah-muted mb-0">No upcoming events in this category.</p>';
}

function fillForm(record = { id:'', title:'', start:localDate(), category:'Meeting' }) {
    const [date,time = ''] = record.start.split('T');
    const values = { id:record.id, title:record.title, date, time:time.slice(0,5), category:record.category,
        location:record.location || '', notes:record.notes || '' };
    for (const [name,value] of Object.entries(values)) {
        form.elements.namedItem(name).value = value;
    }
    $('#calendar-event-title',dialog).textContent = record.id ? 'Event details' : 'New event';
    $('[data-event-delete]',form).hidden = !record.id;
}

function showEvent(id,button) {
    const record = events.find(item => item.id === id);
    if (!record) return;
    fillForm(record);
    modal.show(button);
}

function refresh() {
    write('calendar',events);
    calendar.refetchEvents();
    renderAgenda();
}

const calendar = new Calendar(element, {
    plugins: [bootstrap5,dayGrid,list,interaction], themeSystem:'bootstrap5', initialView:'dayGridMonth',
    locale:rtl() ? ar : 'en', direction:rtl() ? 'rtl' : 'ltr', height:'auto', editable:true,
    headerToolbar:{ start:'prev,next today',center:'title',end:'dayGridMonth,listWeek' },
    events: (_,show) => show(visibleEvents().map(record => ({ ...record, color:color[record.category] || color.Meeting }))),
    dateClick: info => { fillForm({ id:'',title:'',start:info.dateStr,category:'Meeting' }); modal.show(); },
    eventClick: info => showEvent(info.event.id,info.el),
    eventDrop: info => {
        events = events.map(record => record.id === info.event.id ? { ...record,start:info.event.startStr } : record);
        refresh();
        notice('Event moved.');
    }
});
calendar.render();
fillForm();
renderAgenda();
categoryFilter.addEventListener('change',() => {
    calendar.refetchEvents();
    renderAgenda();
});
handle(agenda,'click','[data-agenda-event]',button => showEvent(button.dataset.agendaEvent,button));
dialog.addEventListener('hidden.bs.modal',() => fillForm());
form.addEventListener('submit',event => {
    event.preventDefault();
    const { id, title, date, time, category, location, notes } = formValues(form);
    if (!title.trim()) return;
    const next = { id:id || uid(), title:title.trim(), start:date + (time ? 'T' + time : ''), category,
        location:location.trim(), notes:notes.trim() };
    if (id) events = events.map(record => record.id === id ? next : record);
    else events.push(next);
    refresh();
    calendar.gotoDate(date);
    hideModal(form);
    notice(id ? 'Event updated.' : 'Event added.');
});
$('[data-event-delete]',form).addEventListener('click',() => {
    events = events.filter(record => record.id !== form.elements.namedItem('id').value);
    refresh();
    hideModal(form);
    notice('Event removed.');
});
document.addEventListener('ah:appearance',() => {
    calendar.setOption('locale',rtl() ? ar : 'en');
    calendar.setOption('direction',rtl() ? 'rtl' : 'ltr');
    renderAgenda();
});
