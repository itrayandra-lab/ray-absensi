import { initializeApp } from 'firebase/app';
import { getMessaging, getToken, onMessage, isSupported } from 'firebase/messaging';

// Hanya aktif untuk user yang sudah login dan konfigurasi Firebase sudah diisi di .env
const meta = document.querySelector('meta[name="firebase-web-config"]');
if (meta && 'serviceWorker' in navigator && 'Notification' in window) {
    const cfg = JSON.parse(meta.content);
    const firebaseConfig = {
        apiKey: cfg.api_key,
        authDomain: cfg.auth_domain,
        projectId: cfg.project_id,
        messagingSenderId: cfg.messaging_sender_id,
        appId: cfg.app_id,
    };
    const app = initializeApp(firebaseConfig);

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

    async function registerDevice() {
        const registration = await navigator.serviceWorker.register(
            '/firebase-messaging-sw.js?' + new URLSearchParams(firebaseConfig).toString(),
        );
        if (!(await isSupported())) return;

        const messaging = getMessaging(app);
        const token = await getToken(messaging, { vapidKey: cfg.vapid_key, serviceWorkerRegistration: registration });
        if (token) {
            await fetch('/push-tokens', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ token }),
            });
        }

        // Notifikasi saat halaman sedang terbuka (saat di background ditangani service worker)
        onMessage(messaging, (payload) => {
            new Notification(payload.notification?.title ?? 'Pengumuman baru', { body: payload.notification?.body ?? '' });
        });
    }

    const enableBox = document.getElementById('push-enable');
    const enableBtn = document.getElementById('push-enable-btn');

    if (Notification.permission === 'granted') {
        registerDevice().catch(() => {});
    } else if (Notification.permission === 'default' && enableBox && enableBtn) {
        enableBox.classList.remove('hidden');
        // Izin notifikasi harus diminta dari klik user
        enableBtn.addEventListener('click', async () => {
            if ((await Notification.requestPermission()) === 'granted') {
                enableBox.classList.add('hidden');
                registerDevice().catch(() => {});
            }
        });
    }
}
