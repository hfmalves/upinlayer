import DataTable from 'datatables.net-bs5';
import 'datatables.net-bs5/css/dataTables.bootstrap5.css';
import { money } from '../markup/ui.mjs';
import { $, $$, handle } from './dom.js';

const tone = { Complete:'success', Delivered:'success', Queued:'secondary', 'At hub':'secondary', 'Under review':'warning', 'In transit':'warning' };

function cellText(cell) {
    return ($('[data-export-value]',cell) || cell).textContent.trim();
}

function escapeCsv(value) {
    const safe = /^[=+\-@]/.test(value) ? "'" + value : value;
    return '"' + safe.replaceAll('"', '""') + '"';
}

function downloadCsv(filename, columns, rows) {
    const csv = [columns, ...rows].map(values => values.map(escapeCsv).join(',')).join('\r\n');
    const url = URL.createObjectURL(new Blob(['\ufeff', csv], { type:'text/csv;charset=utf-8' }));
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.append(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}

function createDetails(columns, cells) {
    return columns.map((label, index) => {
        const row = document.createElement('div');
        const term = document.createElement('dt');
        const value = document.createElement('dd');
        term.textContent = label;
        value.textContent = cellText(cells[index]);
        row.append(term, value);
        return row;
    });
}

for (const region of $$('[data-table-region]')) {
    const table = $('[data-interactive-table]', region);
    const controls = $$('[data-column-filter]', table);
    const columns = $$('thead tr:first-child th',table).slice(0, -1).map(heading => heading.textContent.trim());
    const feedback = $('[data-table-feedback]', region);
    const dialog = $('.modal', region);
    const completeLabel = region.dataset.tableNextLabel;
    const instance = new DataTable(table, {
        pageLength:5,
        lengthMenu:[5,10,25],
        language:{ search:'Search',searchPlaceholder:table.id === 'report-data' ? 'Search reports' : 'Search shipments',emptyTable:'No records available.',zeroRecords:'No records match. Try clearing the filters.' },
        titleRow:0,
        order:[[0,'asc']],
        columnDefs:[{targets:0,type:'string'},{targets:-1,orderable:false,searchable:false}],
        layout:{ topStart:'search', topEnd:$('[data-table-export]',region).parentElement, bottomStart:['info','pageLength'], bottomEnd:'paging' }
    });
    const scroller = table.closest('.dt-layout-table');
    scroller.classList.add('ah-data-table-scroller');
    scroller.tabIndex = 0;
    scroller.setAttribute('role','region');
    scroller.setAttribute('aria-label',table.caption.textContent.trim());
    const rowDropdowns = new WeakMap();

    function prepareRows() {
        for (const button of $$('.ah-data-menu', table)) {
            if (!rowDropdowns.has(button)) {
                rowDropdowns.set(button, new window.bootstrap.Dropdown(button, {
                    popperConfig: config => ({...config,strategy:'fixed'})
                }));
            }
            const row = button.closest('tr');
            const action = $('.ah-data-action',row);
            action.disabled = cellText(row.cells[4]) === completeLabel;
        }
    }

    function filterColumn(control) {
        const column = instance.column(Number(control.dataset.columnFilter));
        column.search(control.value, { exact:control.value !== '' && control.tagName === 'SELECT' });
    }

    function clearFilters() {
        for (const control of controls) {
            control.value = '';
            filterColumn(control);
        }
        instance.search('').draw();
        feedback.textContent = 'All filters cleared.';
    }

    for (const control of controls) {
        const update = () => {
            filterColumn(control);
            instance.draw();
            feedback.textContent = '';
        };
        control.addEventListener(control.tagName === 'SELECT' ? 'change' : 'input', update);
    }
    $('[data-table-clear]',region).addEventListener('click', clearFilters);
    $('[data-table-export]',region).addEventListener('click', () => {
        const rows = instance.rows({search:'applied',order:'applied'}).nodes().toArray();
        if (!rows.length) {
            feedback.textContent = 'No rows match the current filters.';
            return;
        }
        downloadCsv(table.id + '.csv',columns,rows.map(row => Array.from(row.cells).slice(0,-1).map(cellText)));
        feedback.textContent = 'Exported '+ rows.length + (rows.length === 1 ? ' matching row.' : ' matching rows.');
    });

    handle(table,'click','[data-table-action]',button => {
        const row = button.closest('tr');
        const ref = cellText(row.cells[0]);
        const trigger = $('.ah-data-menu',row);
        rowDropdowns.get(trigger).hide();
        const command = button.dataset.tableAction;
        if (command === 'view') {
            $('.modal-title',dialog).textContent = 'Details for ' + ref;
            $('[data-table-detail]',dialog).replaceChildren(...createDetails(columns,row.cells));
            dialog.addEventListener('hidden.bs.modal', () => trigger.focus(), { once:true });
            window.bootstrap.Modal.getOrCreateInstance(dialog).show();
            return;
        }
        const status = command === 'reset' ? row.dataset.status : completeLabel;
        const badge = '<span class="badge rounded-pill ah-tag ah-tag-' + tone[status] + '">' + status + '</span>';
        instance.cell(row,4).data(badge).draw(false);
        if (row.isConnected) trigger.focus();
        else $('[data-table-clear]',region).focus();
        feedback.textContent = ref + ' status changed to ' + status + '.';
    });
    instance.on('draw', prepareRows);
    prepareRows();
}

for (const table of $$('[data-ledger]')) {
    const footer = table.tFoot;
    const debitTotal = $('[data-ledger-debits]',footer);
    const creditTotal = $('[data-ledger-credits]',footer);
    const netTotal = $('[data-ledger-net]',footer);
    const count = $('[data-ledger-count]',footer);
    const instance = new DataTable(table, {
        paging:false,
        info:false,
        language:{ search:'Search ledger', searchPlaceholder:'Entry or reference' },
        order:[[0,'desc']],
        columnDefs:[{ targets:[0,2,3],type:'num' }],
        layout:{ topStart:'search', topEnd:null, bottomStart:null, bottomEnd:null }
    });

    function updateTotals() {
        const rows = instance.rows({search:'applied'}).nodes().toArray();
        const debits = rows.reduce((sum,row) => sum + Number(row.cells[2].dataset.order), 0);
        const credits = rows.reduce((sum,row) => sum + Number(row.cells[3].dataset.order), 0);
        debitTotal.textContent = money(debits / 100);
        creditTotal.textContent = money(credits / 100);
        netTotal.textContent = money((credits - debits) / 100);
        count.textContent = rows.length === 1 ? '1 entry' : rows.length + ' entries';
    }

    instance.on('draw', updateTotals);
    updateTotals();
}

