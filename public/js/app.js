'use strict';
const menu = document.querySelector('[aria-controls="side"]');
function toggleNav(open) {
    document.body.classList.toggle('nav-open', open);
    menu?.setAttribute('aria-expanded', String(open));
    if (open) document.querySelector('#side nav a')?.focus();
    else menu?.focus();
}
document
    .querySelectorAll('[data-nav]')
    .forEach((button) =>
        button.addEventListener('click', () =>
            toggleNav(!document.body.classList.contains('nav-open')),
        ),
    );
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && document.body.classList.contains('nav-open'))
        toggleNav(false);
});
const confirmDialog = document.getElementById('confirm-dialog');
const confirmProceed = document.getElementById('confirm-proceed');
const confirmedForms = new WeakSet();
let pendingAction = null;

function cancelConfirmation() {
    pendingAction = null;
    if (confirmDialog?.open) confirmDialog.close();
}

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (confirmedForms.has(form)) return;
        if (!confirmDialog || typeof confirmDialog.showModal !== 'function') {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
            return;
        }
        event.preventDefault();
        pendingAction = {form, submitter: event.submitter};
        document.getElementById('confirm-title').textContent = form.dataset.confirmTitle || 'Konfirmasi tindakan';
        document.getElementById('confirm-message').textContent = form.dataset.confirm;
        confirmProceed.textContent = form.dataset.confirmLabel || 'Ya, lanjutkan';
        const safe = form.dataset.confirmTone === 'primary';
        confirmDialog.classList.toggle('is-primary', safe);
        confirmProceed.classList.toggle('primary', safe);
        confirmProceed.classList.toggle('danger-solid', !safe);
        confirmDialog.showModal();
    });
});

confirmDialog?.querySelectorAll('[data-confirm-cancel]').forEach((button) => {
    button.addEventListener('click', cancelConfirmation);
});
confirmDialog?.addEventListener('cancel', () => { pendingAction = null; });
confirmDialog?.addEventListener('click', (event) => {
    if (event.target === confirmDialog) cancelConfirmation();
});
confirmProceed?.addEventListener('click', () => {
    if (!pendingAction) return;
    const {form, submitter} = pendingAction;
    pendingAction = null;
    confirmDialog.close();
    confirmedForms.add(form);
    try {
        if (submitter) form.requestSubmit(submitter);
        else form.requestSubmit();
    } finally {
        confirmedForms.delete(form);
    }
});
document.querySelectorAll('[data-dismiss-flash]').forEach((button) => {
    button.addEventListener('click', () => button.closest('.flash')?.remove());
});
document.getElementById('reveal')?.addEventListener('click', function () {
    const input = document.getElementById('pass');
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    this.setAttribute(
        'aria-label',
        show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi',
    );
    this.firstElementChild.className = show ? 'icon-eye-off' : 'icon-eye';
});
