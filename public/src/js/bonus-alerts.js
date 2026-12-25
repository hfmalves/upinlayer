import Swal from 'sweetalert2/dist/sweetalert2.esm.js';
import 'sweetalert2/dist/sweetalert2.min.css';
import { $, handle } from './dom.js';

const dialogs = Swal.mixin({
    buttonsStyling: false,
    customClass: {
        popup: 'ah-swal',
        confirmButton: 'btn btn-primary',
        cancelButton: 'btn btn-outline-secondary',
        denyButton: 'btn btn-outline-danger'
    }
});

const confirm = { title:'Publish this sample report?', text:'The demo marks this request as confirmed.', icon:'question', showCancelButton:true, confirmButtonText:'Publish report' };
const variants = {
    basic: { title:'Report ready' },
    text: { title:'Warehouse update', text:'The latest dispatch totals are available in the sample report.', icon:'info' },
    dismiss: { title:'Dismissal results', text:'Try Cancel, Escape or clicking outside the dialog.', showCancelButton:true, showCloseButton:true },
    html: { title:'Report notes', html:'<p><strong>Three exceptions</strong> need a second review.</p><a href="dashboard-reports.html">Open report explorer</a>' },
    confirm,
    animated: { title:'Motion preview', text:'This dialog uses a scale and fade entrance.', icon:'success', showClass:{ popup:'ah-bonus-swal-entrance' } },
    triggers: { ...confirm, showDenyButton:true, denyButtonText:'Reject report' },
    image: { title:'Distribution hub', imageUrl:'assets/images/distribution-hub.webp', imageAlt:'Distribution hub', imageWidth:360 },
    timer: { title:'Export queued', text:'This message closes after two seconds.', timer:2000, timerProgressBar:true },
    request: {
        title:'Load a sample record', confirmButtonText:'Load record', showLoaderOnConfirm:true, showCancelButton:true,
        allowOutsideClick: () => !Swal.isLoading(),
        preConfirm: async () => {
            try {
                const response = await fetch('data:application/json,%7B%22name%22%3A%22Weekly%20sales%22%7D');
                return (await response.json()).name;
            } catch {
                Swal.showValidationMessage('The sample record could not be loaded.');
                return false;
            }
        }
    },
    approval: { title:'Approve the handoff?', text:'Choose Approve to record a local demo result.', icon:'warning', showCancelButton:true, confirmButtonText:'Approve handoff' },
    rtl: { title:'مراجعة التقرير', text:'هذه رسالة تجريبية لعرض اتجاه الكتابة من اليمين إلى اليسار.', confirmButtonText:'متابعة', didOpen: popup => { popup.dir = 'rtl'; popup.lang = 'ar'; } },
    date: { title:'Choose a reporting date', input:'date', inputValidator:value => value ? undefined : 'Choose a date.' },
    position: { title:'Workspace notification', position:'top', icon:'info', showCloseButton:true },
    registration: {
        title:'Sample registration',
        html:'<div class="ah-stack text-start"><label class="ah-field"><span>Name</span><input class="form-control" name="sample-name" maxlength="80" required></label><label class="ah-field"><span>Email</span><input class="form-control" type="email" name="sample-email" maxlength="120" required></label></div>',
        showCancelButton:true,
        confirmButtonText:'Submit sample',
        preConfirm: () => {
            const popup = Swal.getPopup();
            const name = $('[name="sample-name"]', popup);
            const email = $('[name="sample-email"]', popup);
            if (!name.value.trim() || !email.checkValidity()) {
                Swal.showValidationMessage('Enter a name and a valid email.');
                return false;
            }
            return name.value.trim();
        }
    }
};

export function initBonusAlerts(root) {
    handle(root, 'click', '[data-bonus-swal]', async button => {
        const mode = button.dataset.bonusSwal;
        const status = $('[data-bonus-swal-status]', button.parentElement);
        const positioned = /^(top|bottom)-(start|end)$/.test(mode);
        const options = positioned
            ? { title:'Sample notification', icon:'success', toast:true, position:mode, timer:2800, timerProgressBar:true, showConfirmButton:false, showCloseButton:true }
            : mode === 'password'
                ? { title:'Sample password', input:'text', inputValue:Array.from(crypto.getRandomValues(new Uint8Array(12)), n => n.toString(16).padStart(2,'0')).join(''), inputAttributes:{ readonly:true } }
                : variants[mode];
        const result = await dialogs.fire(options);
        if (result.isConfirmed) status.textContent = mode === 'request' ? `Loaded ${result.value}.`
            : mode === 'date' ? `Selected ${result.value}.`
            : mode === 'registration' ? `Sample registration accepted for ${result.value}.` : 'Confirmed.';
        else if (result.isDenied) status.textContent = 'Request declined.';
        else status.textContent = result.dismiss === Swal.DismissReason.timer ? 'Closed after the timer elapsed.' : 'Dismissed.';
    });
}
