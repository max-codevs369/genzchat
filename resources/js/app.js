import './echo';
import { registerAlpine, registerWorker, syncPush, watchLogout } from './push';
import { toast } from './toast';
import { initChat, registerChat, sendNow } from './chat';
import { initStatus, registerStatus } from './status';
import { registerCall } from './call';
import { registerGroupCall } from './group-call';

window.gzSend = sendNow;

document.addEventListener('alpine:init', () => {
    registerAlpine(window.Alpine);
    registerChat(window.Alpine);
    registerStatus(window.Alpine);
    registerCall(window.Alpine);
    registerGroupCall(window.Alpine);
    window.Alpine.store('gzPush').refresh();
});

window.addEventListener('gz-toast', (e) => toast(e.detail));

registerWorker()
    .then(() => syncPush())
    .then(() => window.Alpine?.store('gzPush')?.refresh());

watchLogout();
initChat();

const gzChannel = document.querySelector('meta[name="gz-user-channel"]')?.content;
document.addEventListener('alpine:initialized', () => initStatus(gzChannel));
document.addEventListener('livewire:navigated', () => initStatus(gzChannel));
