import { $ } from './dom.js';
import { initShell } from './shell.js';
import { initCatalog } from './catalog.js';
import { initContent } from './content.js';
import { initUiKit } from './ui-kits.js';
import { initCharts } from './visuals.js';
import { initKnobCharts } from './knob-charts.js';
import { initCommerceWidgets } from './dashboard-commerce-widgets.js';
import { initPosCheckout } from './pos-checkout.js';
import { initBos } from './apps/bos.js';
import { initFileManager } from './apps/file-manager.js';
import { initChat, initEmail } from './apps/communication.js';
import { initTasks, initTodo } from './apps/tasks.js';
import { initInvoiceEditor, initInvoices, initInvoiceView, initUserDetail, initUsers } from './apps/records.js';
import { initDashboardPreviews, initExampleIndex, initOperationDetail, initOperationList, initReceivables, initReport } from './operations.js';

initShell();
initCatalog();
initContent();
initCharts();
initCommerceWidgets();
initPosCheckout();
initDashboardPreviews();
window.addEventListener('pageshow',event => { if (event.persisted) initDashboardPreviews(); });

for (const [selector,initialize] of [
    ['[data-knob-gallery]',initKnobCharts],
    ['[data-ui-kit]',initUiKit], ['[data-bos]',initBos], ['[data-file-manager]',initFileManager], ['[data-email]',initEmail], ['[data-chat]',initChat], ['[data-tasks]',initTasks],
    ['[data-todo]',initTodo], ['[data-users]',initUsers], ['[data-user-detail]',initUserDetail],
    ['[data-invoices]',initInvoices], ['[data-invoice-view]',initInvoiceView], ['[data-invoice-editor]',initInvoiceEditor],
    ['[data-operation-list]',initOperationList], ['[data-operation-detail]',initOperationDetail], ['[data-receivables]',initReceivables],
    ['[data-analytical-report]',initReport], ['[data-release-catalog]',initExampleIndex]
]) {
    const element = $(selector);
    if (element) initialize(element);
}
