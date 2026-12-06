import { registerWorker } from './push';

registerWorker();

let deferred = null;
const button = document.getElementById('gz-install');

window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferred = e;
    if (button) button.hidden = false;
});

window.addEventListener('appinstalled', () => {
    if (button) button.hidden = true;
});

button?.addEventListener('click', async () => {
    if (!deferred) return;
    deferred.prompt();
    await deferred.userChoice.catch(() => null);
    deferred = null;
    button.hidden = true;
});

document.querySelectorAll('[data-reveal]').forEach((toggle) => {
    const input = document.getElementById(toggle.dataset.reveal);
    toggle.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(show));
        toggle.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    });
});

document.querySelectorAll('form[data-busy]').forEach((form) => {
    form.addEventListener('submit', () => {
        const submit = form.querySelector('button[type=submit]');
        if (!submit) return;
        submit.disabled = true;
        submit.dataset.label = submit.textContent;
        submit.textContent = form.dataset.busy;
    });
});
