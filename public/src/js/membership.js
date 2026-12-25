import { $, $$, handle, hideModal, lowered, notice, read, status, write } from './dom.js';
import { icon } from '../markup/ui.mjs';
import { plans, profileDefaults, receipts, sampleWallet } from '../data/membership.mjs';
import { syncHeaderProfile } from './header-tools.js';

const currentProfile = () => ({ ...profileDefaults, ...read('profile', {}) });
const modalAt = (id) => window.bootstrap.Modal.getOrCreateInstance(document.getElementById(id));
const currency = (value) => '$' + Number(value).toFixed(2);
const announce = (root, message) => status(root, message, 'success', '[data-member-status]');

function initIdentity() {
    const profile = currentProfile();
    const initials = (name) =>
        name
            .trim()
            .split(/\s+/)
            .slice(0, 2)
            .map((word) => word[0])
            .join('');
    for (const key of ['name', 'email', 'role', 'city', 'company', 'bio', 'zone']) {
        const node = $('[data-profile-' + key + ']');
        if (node) node.textContent = profile[key === 'zone' ? 'timezone' : key] || '—';
    }
    const mark = $('[data-profile-avatar] .ah-avatar');
    if (mark) mark.textContent = initials(profile.name);
    const form = $('[data-account-form]');
    if (!form) return;
    const fields = ['name', 'email', 'timezone', 'city', 'company', 'role', 'bio'];
    for (const key of fields) form.elements[key].value = profile[key];
    form.elements.digest.checked = profile.digest;
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const changes = Object.fromEntries(fields.map((k) => [k, form.elements[k].value.trim()]));
        if (!changes.name) {
            form.elements.name.focus();
            status(form, 'Enter a display name.', 'danger', '[data-account-status]');
            return;
        }
        write('profile', { ...currentProfile(), ...changes, digest: form.elements.digest.checked });
        syncHeaderProfile(changes);
        status(form, 'Settings saved.', 'success', '[data-account-status]');
    });
}

function initProfileSections() {
    const search = $('[data-connection-query]');
    if (search) {
        const refresh = () => {
            const followed = read('followed-connections', []);
            for (const b of $$('[data-follow]')) {
                const pressed = followed.includes(b.dataset.follow);
                b.textContent = pressed ? 'Following' : 'Follow';
                b.setAttribute('aria-pressed', String(pressed));
            }
            const cards = $$('[data-connection]');
            for (const c of cards) c.hidden = !lowered(c.textContent).includes(lowered(search.value));
            $('[data-connections-empty]').hidden = cards.some((c) => !c.hidden);
        };
        search.addEventListener('input', refresh);
        handle(document, 'click', '[data-follow]', (b) => {
            const old = read('followed-connections', []);
            write(
                'followed-connections',
                old.includes(b.dataset.follow)
                    ? old.filter((id) => id !== b.dataset.follow)
                    : [...old, b.dataset.follow]
            );
            refresh();
        });
        refresh();
    }
    const filter = $('[data-project-filter]');
    filter?.addEventListener('change', () =>
        $$('[data-project-stage]').forEach(
            (p) => (p.hidden = filter.value !== 'All projects' && filter.value !== p.dataset.projectStage)
        )
    );
}

function initBilling(root) {
    const defaults = {
        plan: 'Team',
        interval: 'Monthly',
        ending: false,
        wallet: ['travel', 'office'],
        contact: {
            organization: 'Northline Studio',
            email: 'billing@example.test',
            address: '12 Market Street, Cairo'
        }
    };
    const load = () => ({ ...defaults, ...read('membership', {}) });
    const save = (change) => write('membership', { ...load(), ...change });
    const planForm = $('[data-plan-form]', root);
    const addForm = $('[data-add-method]', root);
    const contactForm = $('[data-billing-contact]', root);
    let selectedReceipt;
    function render() {
        const state = load();
        const plan = plans.find((p) => p.name === state.plan) || plans[1];
        const yearly = state.interval === 'Yearly';
        $('[data-member-plan]', root).textContent = plan.name;
        $('[data-member-rate]', root).textContent =
            currency(yearly ? plan.year : plan.month) +
            (yearly ? ' per year' : ' per month') +
            ' · ' +
            plan.seats +
            (plan.seats === 1 ? ' seat' : ' seats');
        $('[data-renewal]', root).textContent = state.ending
            ? 'Renewal off · Access through the current billing period'
            : 'Automatic renewal on';
        $('[data-renew-button]', root).textContent = state.ending ? 'Resume renewal' : 'Cancel renewal';
        planForm.elements.plan.value = plan.name;
        planForm.elements.interval.value = state.interval;
        const methods = state.wallet.map((id) => sampleWallet.find((m) => m.id === id)).filter(Boolean);
        $('[data-wallet]', root).innerHTML =
            methods
                .map(
                    (
                        m,
                        i
                    ) => `<div class="ah-wallet-method"><span class="ah-card-network">${m.network}</span><div><strong>•••• ${m.last4}</strong><small>Expires ${m.expiry} · ${m.label}</small></div>
          <div class="ah-wallet-actions">${i ? `<button class="btn btn-link btn-sm" type="button" data-default-method="${m.id}">Set default</button>` : '<span class="ah-tag ah-tag-success">Default</span>'}
          <button type="button" class="btn btn-outline-secondary btn-sm" data-remove-method="${m.id}" aria-label="Remove ${m.network} ending ${m.last4}">${icon('x-lg')}</button></div></div>`
                )
                .join('') || '<p class="ah-muted mb-0">Your wallet is empty.</p>';
        for (const option of addForm.elements.card.options) option.disabled = state.wallet.includes(option.value);
        addForm.elements.card.value = [...addForm.elements.card.options].find((o) => !o.disabled)?.value || '';
        $('[data-bs-target="#add-method"]', root).disabled = methods.length === sampleWallet.length;
        quote();
    }
    function quote() {
        const p = plans.find((item) => item.name === planForm.elements.plan.value);
        if (p)
            $('[data-plan-quote]', root).textContent =
                currency(planForm.elements.interval.value === 'Yearly' ? p.year : p.month) +
                ' per ' +
                (planForm.elements.interval.value === 'Yearly' ? 'year' : 'month') +
                ' · ' +
                p.seats +
                ' seats · ' +
                p.storage +
                ' GB';
    }
    planForm.addEventListener('change', quote);
    planForm.addEventListener('submit', (e) => {
        e.preventDefault();
        save({ plan: planForm.elements.plan.value, interval: planForm.elements.interval.value, ending: false });
        hideModal(planForm);
        render();
        announce(root, 'Subscription updated.');
    });
    $('[data-renew-button]', root).addEventListener('click', () => {
        const resume = load().ending;
        $('[data-renew-question]', root).textContent = resume
            ? 'Resume automatic renewal for your current plan?'
            : 'Turn off renewal at the end of this billing period? Your current access continues until then.';
        $('[data-confirm-renew]', root).textContent = resume ? 'Resume renewal' : 'Turn off renewal';
        modalAt('renew-membership').show();
    });
    $('[data-confirm-renew]', root).addEventListener('click', () => {
        save({ ending: !load().ending });
        modalAt('renew-membership').hide();
        render();
        announce(root, 'Renewal preference updated.');
    });
    addForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const id = addForm.elements.card.value;
        if (!sampleWallet.some((m) => m.id === id)) return;
        save({ wallet: [...new Set([...load().wallet, id])] });
        hideModal(addForm);
        render();
        announce(root, 'Payment method added.');
    });
    handle(root, 'click', '[data-default-method]', (b) => {
        const id = b.dataset.defaultMethod;
        save({ wallet: [id, ...load().wallet.filter((x) => x !== id)] });
        render();
        announce(root, 'Default payment method updated.');
    });
    handle(root, 'click', '[data-remove-method]', (b) => {
        save({ wallet: load().wallet.filter((x) => x !== b.dataset.removeMethod) });
        render();
        announce(root, 'Payment method removed. You can add it again from the demo wallet.');
    });
    for (const [key, value] of Object.entries(load().contact)) contactForm.elements[key].value = value;
    contactForm.addEventListener('submit', (e) => {
        e.preventDefault();
        save({ contact: Object.fromEntries(new FormData(contactForm)) });
        announce(root, 'Billing contact saved.');
    });
    handle(root, 'click', '[data-receipt]', (b) => {
        selectedReceipt = receipts.find((r) => r.id === b.dataset.receipt);
        if (!selectedReceipt) return;
        const r = selectedReceipt;
        $('[data-receipt-body]', root).innerHTML =
            `<div class="ah-receipt"><small>${r.date}</small><h3>${r.id}</h3><p>${r.plan} monthly subscription</p><strong>${currency(r.amount)} paid</strong></div>`;
        modalAt('receipt-view').show();
    });
    $('[data-download-receipt]', root).addEventListener('click', () => {
        if (!selectedReceipt) return;
        const r = selectedReceipt;
        const link = document.createElement('a');
        link.href = URL.createObjectURL(
            new Blob(
                [
                    'Receipt,Date,Plan,Amount (USD),Status\r\n' +
                        [r.id, r.date, r.plan, r.amount, 'Paid'].join(',') +
                        '\r\n'
                ],
                { type: 'text/csv;charset=utf-8' }
            )
        );
        link.download = r.id + '.csv';
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href), 1000);
    });
    render();
}

function initSecurity(root) {
    const devices = [
        ['current', 'This browser', 'Current session'],
        ['laptop', 'Laptop · Chrome', 'Yesterday'],
        ['tablet', 'Tablet · Safari', '18 Nov']
    ];
    function render() {
        const enabled = read('sample-two-step', false);
        $('[data-security-state]', root).textContent = enabled
            ? 'Enabled for this sample account.'
            : 'Off for this sample account.';
        $('[data-security-toggle]', root).textContent = enabled ? 'Turn off' : 'Turn on';
        const ended = read('ended-sessions', []);
        $('[data-sessions]', root).innerHTML = devices
            .filter(([id]) => !ended.includes(id))
            .map(
                ([id, label, last]) =>
                    `<div class="ah-wallet-method">${icon(id === 'tablet' ? 'tablet' : 'laptop')}<div><strong>${label}</strong><small>${last}</small></div>${id === 'current' ? '' : `<button class="btn btn-outline-secondary btn-sm" data-end-session="${id}">Sign out</button>`}</div>`
            )
            .join('');
    }
    const form = $('[data-security-code]', root);
    $('[data-security-toggle]', root).addEventListener('click', () => {
        form.reset();
        $('[data-member-status]', form).textContent = '';
        modalAt('secure-account').show();
    });
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        if (form.elements.code.value !== '123456') {
            status(form, 'Enter the sample code 123456.', 'danger', '[data-member-status]');
            return;
        }
        write('sample-two-step', !read('sample-two-step', false));
        hideModal(form);
        render();
        notice('Verification preference updated.');
    });
    handle(root, 'click', '[data-end-session]', (b) => {
        write('ended-sessions', [...read('ended-sessions', []), b.dataset.endSession]);
        render();
        notice('Sample device signed out.');
    });
    render();
}

export function initMembership() {
    initIdentity();
    initProfileSections();
    const billing = $('[data-billing-account]');
    if (billing) initBilling(billing);
    const security = $('[data-security]');
    if (security) initSecurity(security);
    const notifications = $('[data-notification-form]');
    if (notifications) {
        const inputs = $$('input', notifications);
        const saved = read('notification-channels', {});
        const digest = currentProfile().digest;
        inputs.forEach((input, i) => {
            input.checked = input.name === 'n3-0' ? digest : (saved[input.name] ?? i % 3 !== 0);
        });
        notifications.addEventListener('submit', (e) => {
            e.preventDefault();
            write('notification-channels', Object.fromEntries(inputs.map((i) => [i.name, i.checked])));
            write('profile', { ...currentProfile(), digest: notifications.elements['n3-0'].checked });
            announce(notifications, 'Notification preferences saved.');
        });
    }
}
