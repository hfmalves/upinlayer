import { $, $$, handle, read, write } from './dom.js';

const demoCode = '123456';
const loginDestination = () => read('sample-two-step',false) ? ['auth-two-step.html','Verify sign-in'] : ['index.html','Open workspace'];
const responses = {
    login: ['Signed in to the demo.', 'index.html', 'Open workspace'],
    register: ['Your sample account is ready.', 'auth-verify.html', 'Verify email'],
    forgot: ['The sample reset link is ready.', 'auth-reset.html', 'Open reset page'],
    reset: ['Sample password reset complete.', 'auth-login.html', 'Back to sign in'],
    verify: ['Sample email verified.', 'auth-login.html', 'Sign in'],
    'two-step': ['Verification complete.', 'index.html', 'Open workspace'],
    lock: ['Workspace unlocked.', 'index.html', 'Open workspace'],
    'lock-otp': ['Workspace unlocked.', 'index.html', 'Open workspace']
};

function showResult(form, message, link, error = false) {
    const status = $('[data-auth-status]', form);
    status.classList.toggle('is-invalid', error);
    status.replaceChildren(message);
    if (!link) return;
    const [href, label] = link;
    const anchor = document.createElement('a');
    anchor.href = form.dataset.authVariant === 'cover' && href.startsWith('auth-') ? href.replace('.html', '-cover.html') : href;
    anchor.textContent = label;
    status.append(' ', anchor);
    anchor.focus();
}

function setPasswordVisibility(button, show) {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    input.type = show ? 'text' : 'password';
    const label = show ? 'Hide' : 'Show';
    button.setAttribute('aria-label', `${label} ${button.dataset.passwordToggle}`);
    $('span', button).textContent = label;
    $('i', button).classList.replace(show ? 'bi-eye' : 'bi-eye-slash', show ? 'bi-eye-slash' : 'bi-eye');
}

function numericCode(value) {
    return value.replace(/[٠-٩]/g, digit => String(digit.charCodeAt(0) - '٠'.charCodeAt(0)))
        .replace(/[۰-۹]/g, digit => String(digit.charCodeAt(0) - '۰'.charCodeAt(0)))
        .replace(/[^0-9]/g, '').slice(0, 6);
}

function initCodeInput(code, form) {
    function update(value) {
        code.value = numericCode(value);
        if (code.hasAttribute('aria-invalid')) {
            code.removeAttribute('aria-invalid');
            showResult(form, '');
        }
    }
    code.addEventListener('input', () => update(code.value));
    code.addEventListener('paste', event => {
        const text = event.clipboardData?.getData('text');
        if (!text) return;
        event.preventDefault();
        update(text);
    });
}

function initProviders() {
    const dialog = $('[data-auth-provider-dialog]');
    if (!dialog) return;
    const description = $('[data-auth-provider-description]', dialog);
    const target = $('[data-auth-form]');
    let provider;
    handle(document, 'click', '[data-auth-provider]', button => {
        provider = button.dataset.authProvider;
        description.textContent = `Try the ${provider} sign-in example using the sample account below. This picker runs locally.`;
        dialog.returnValue = '';
        dialog.showModal();
        $('button[value="continue"]', dialog).focus();
    });
    dialog.addEventListener('close', () => {
        if (dialog.returnValue !== 'continue') return;
        clearPasswords(target);
        showResult(target, `Sample account selected for ${provider}.`, loginDestination());
    });
}

function clearPasswords(form) {
    for (const button of $$('[data-password-toggle]', form)) {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        input.value = '';
        input.setCustomValidity('');
        input.dispatchEvent(new Event('input'));
        setPasswordVisibility(button, false);
    }
}

function registrationPlan() {
    const summary = $('[data-registration-plan]');
    if (!summary) return;
    const params = new URLSearchParams(location.search);
    const plan = params.get('plan');
    const billing = params.get('billing');
    const names = new Map([['starter', 'Starter'], ['team', 'Team'], ['operations', 'Operations']]);
    const intervals = new Map([['month', 'Monthly'], ['year', 'Yearly']]);
    if (!names.has(plan) || !intervals.has(billing)) return;

    $('[data-plan-name]', summary).textContent = `${names.get(plan)} plan`;
    $('[data-plan-billing]', summary).textContent = `${intervals.get(billing)} billing`;
    summary.hidden = false;

    const variantLink = $('[data-auth-variant-link]');
    const variantURL = new URL(variantLink.href);
    variantURL.searchParams.set('plan', plan);
    variantURL.searchParams.set('billing', billing);
    variantLink.href = variantURL.href;

    const changeLink = $('[data-change-plan]', summary);
    const changeURL = new URL(changeLink.href);
    changeURL.searchParams.set('billing', billing);
    changeLink.href = changeURL.href;
}

export function initAuth() {
    registrationPlan();
    for (const form of $$('[data-auth-form]')) {
        if (form.dataset.authForm === 'login' && new URLSearchParams(location.search).get('signed-out') === '1') {
            showResult(form, 'Signed out of the demo.');
        }
        const password = form.elements.namedItem('password');
        const confirm = form.elements.namedItem('confirm');
        const code = form.elements.namedItem('code');
        const remember = form.elements.namedItem('rememberEmail');
        const lengthHint = $('[data-password-length]',form);
        if (lengthHint) {
            password.addEventListener('input',() => {
                const remaining = Math.max(0,password.minLength - password.value.length);
                lengthHint.textContent = !password.value ? 'Use at least 8 characters.' : remaining ? remaining + ' more ' + (remaining === 1 ? 'character' : 'characters') + ' needed.' : 'Minimum length met.';
                lengthHint.classList.toggle('text-success',!!password.value && !remaining);
            });
        }
        if (remember) {
            const saved = read('remembered-email','');
            if (saved) { form.elements.email.value = saved; remember.checked = true; }
            remember.addEventListener('change',() => { if (!remember.checked) write('remembered-email',''); });
        }
        const country = form.elements.namedItem('country');
        if (country) {
            const cities = { EG:['Cairo','Alexandria','Giza'], SA:['Riyadh','Jeddah','Dammam'], AE:['Abu Dhabi','Dubai','Sharjah'], GB:['London','Manchester','Edinburgh'], US:['New York','Chicago','San Francisco'] };
            const updateCities = () => $('#auth-cities',form).replaceChildren(...(cities[country.value] || []).map(name => new Option(name,name)));
            country.addEventListener('change',updateCities);
            updateCities();
        }
        if (confirm) {
            const validatePasswords = () => confirm.setCustomValidity(confirm.value === password.value ? '' : 'Passwords must match.');
            password.addEventListener('input', validatePasswords);
            confirm.addEventListener('input', validatePasswords);
        }
        if (code) initCodeInput(code, form);

        handle(form, 'click', '[data-password-toggle]', button => {
            const input = document.getElementById(button.getAttribute('aria-controls'));
            setPasswordVisibility(button, input.type === 'password');
        });
        handle(form, 'click', '[data-resend]', () => {
            code.value = '';
            code.removeAttribute('aria-invalid');
            showResult(form, `A new sample code is ready. Use ${demoCode}.`);
            code.focus();
        });
        form.addEventListener('submit', event => {
            event.preventDefault();
            if (code && code.value !== demoCode) {
                code.setAttribute('aria-invalid', 'true');
                showResult(form, 'Code does not match. Try the sample code above.', undefined, true);
                code.focus();
                return;
            }
            clearPasswords(form);
            if (remember) write('remembered-email',remember.checked ? form.elements.email.value : '');
            if (code) code.value = '';
            const [message, href, label] = responses[form.dataset.authForm];
            if (form.dataset.authForm === 'login' && read('sample-two-step',false)) {
                showResult(form,'Continue with your verification code.',loginDestination());
            } else showResult(form, message, [href, label]);
        });
        $('[data-auth-controls]', form).disabled = false;
    }
    initProviders();
}
