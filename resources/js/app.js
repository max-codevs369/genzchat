import './echo';
import { registerAlpine, registerWorker, syncPush, watchLogout } from './push';
import { toast } from './toast';
import { initChat, registerChat } from './chat';

document.addEventListener('alpine:init', () => {
    registerAlpine(window.Alpine);
    registerChat(window.Alpine);
    window.Alpine.store('gzPush').refresh();
});

window.addEventListener('gz-toast', (e) => toast(e.detail));

registerWorker()
    .then(() => syncPush())
    .then(() => window.Alpine?.store('gzPush')?.refresh());

watchLogout();
initChat();
