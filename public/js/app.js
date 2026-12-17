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
document.querySelectorAll('form[data-confirm]').forEach((form) =>
    form.addEventListener('submit', (e) => {
        if (!confirm(form.dataset.confirm)) e.preventDefault();
    }),
);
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
