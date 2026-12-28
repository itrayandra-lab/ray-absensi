import { initializeApp } from 'firebase/app';
import { getMessaging, getToken, onMessage, isSupported } from 'firebase/messaging';

// Hanya aktif untuk user yang sudah login dan konfigurasi Firebase sudah diisi di .env.
// Kotak izin dimunculkan selama project terkonfigurasi; pengambilan token sendiri menunggu VAPID key.
const meta = document.querySelector('meta[name="firebase-web-config"]');
const cfg = meta ? JSON.parse(meta.content) : null;
if (cfg?.project_id && 'serviceWorker' in navigator && 'Notification' in window) {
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
        if (!cfg.vapid_key) {
            console.warn('FCM: FIREBASE_WEB_VAPID_KEY belum diisi, token perangkat dilewati.');
            return;
        }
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
                body: JSON.stringify({ fcm_token: token }),
            });
        }

        // Notifikasi saat halaman sedang terbuka (saat di background ditangani service worker)
        onMessage(messaging, (payload) => {
            new Notification(payload.notification?.title ?? 'Pengumuman baru', { body: payload.notification?.body ?? '' });
        });
    }

    // Greeting sekali per sesi saat notifikasi aktif (izin baru diberikan atau sudah granted)
    function greetPush() {
        try {
            if (sessionStorage.getItem('humora-push-greeted')) return;
            sessionStorage.setItem('humora-push-greeted', '1');
            const firstName = (document.querySelector('meta[name="user-name"]')?.content || '').split(' ')[0];
            new Notification('Notifikasi Humora aktif', {
                body: `Halo${firstName ? ' ' + firstName : ''}! Pengumuman dan pengingat absen akan muncul di perangkat ini.`,
            });
        } catch (e) { /* abaikan: greeting bersifat kosmetik */ }
    }

    const enableBox = document.getElementById('push-enable');
    const enableBtn = document.getElementById('push-enable-btn');

    if (Notification.permission === 'granted') {
        registerDevice().catch((e) => console.warn('FCM register gagal', e)).finally(greetPush);
    } else if (enableBox && enableBtn) {
        // Kotak izin selalu dimunculkan (default: minta izin; denied: arahkan ke pengaturan browser).
        enableBox.classList.remove('hidden');
        if (Notification.permission === 'denied') {
            const text = enableBox.querySelector('p');
            if (text) text.textContent = 'Notifikasi diblokir browser. Aktifkan dari ikon gembok di address bar, lalu muat ulang halaman.';
            enableBtn.textContent = 'Muat ulang';
            enableBtn.addEventListener('click', () => window.location.reload());
        } else {
            // Izin notifikasi harus diminta dari klik user
            enableBtn.addEventListener('click', async () => {
                if ((await Notification.requestPermission()) === 'granted') {
                    enableBox.classList.add('hidden');
                    registerDevice().catch((e) => console.warn('FCM register gagal', e)).finally(greetPush);
                }
            });
        }
    }
}
