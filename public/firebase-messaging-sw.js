// Service worker FCM: menampilkan notifikasi saat browser tidak sedang dibuka.
// Konfigurasi Firebase dikirim lewat query string saat registrasi (lihat resources/js/push.js).
importScripts('https://www.gstatic.com/firebasejs/10.12.2/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/10.12.2/firebase-messaging-compat.js');

const params = new URL(self.location).searchParams;

// push.js mengirim config sebagai camelCase (apiKey, dst.) — terima juga snake_case lama
firebase.initializeApp({
    apiKey: params.get('apiKey') ?? params.get('api_key'),
    authDomain: params.get('authDomain') ?? params.get('auth_domain'),
    projectId: params.get('projectId') ?? params.get('project_id'),
    messagingSenderId: params.get('messagingSenderId') ?? params.get('messaging_sender_id'),
    appId: params.get('appId') ?? params.get('app_id'),
});

const messaging = firebase.messaging();

messaging.onBackgroundMessage((payload) => {
    const title = payload.notification?.title ?? 'Pengumuman baru';
    const body = payload.notification?.body ?? '';
    const url = payload.data?.url ?? '/';

    self.registration.showNotification(title, { body, data: { url } });
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    event.waitUntil(clients.openWindow(event.notification.data?.url ?? '/'));
});
