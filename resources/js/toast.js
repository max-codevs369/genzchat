let box;

export function toast(message) {
    if (!message) return;
    if (!box) {
        box = document.createElement('div');
        box.className = 'gz-toasts';
        box.setAttribute('role', 'status');
        box.setAttribute('aria-live', 'polite');
        document.body.appendChild(box);
    }
    const item = document.createElement('div');
    item.className = 'gz-toast';
    item.textContent = message;
    box.appendChild(item);
    setTimeout(() => {
        item.classList.add('gz-toast-out');
        item.addEventListener('animationend', () => item.remove(), { once: true });
    }, 3600);
}
