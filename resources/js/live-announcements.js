import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

// Pengumuman baru langsung tampil di Home yang sedang terbuka, tanpa reload.
// Hanya berjalan di halaman yang punya daftar pengumuman.
const list = document.getElementById('pengumuman-list');
if (list && import.meta.env.VITE_REVERB_APP_KEY) {
    window.Pusher = Pusher;
    const secure = (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https';
    const echo = new Echo({
        broadcaster: 'reverb',
        key: import.meta.env.VITE_REVERB_APP_KEY,
        wsHost: import.meta.env.VITE_REVERB_HOST,
        wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 80),
        wssPort: Number(import.meta.env.VITE_REVERB_PORT ?? 443),
        forceTLS: secure,
        enabledTransports: ['ws', 'wss'],
    });

    const MAX_ITEMS = 5;

    function render(item) {
        const article = document.createElement('article');
        article.className = 'card p-4';

        const title = document.createElement('p');
        title.className = 'font-semibold text-slate-900';
        title.textContent = item.title;

        const excerpt = document.createElement('p');
        excerpt.className = 'mt-1 whitespace-pre-line text-sm text-slate-600';
        excerpt.textContent = item.excerpt;

        const date = document.createElement('p');
        date.className = 'mt-2 text-xs text-slate-400';
        date.textContent = item.published_at ?? '';

        const more = document.createElement('a');
        more.href = item.url;
        more.className = 'link mt-2 inline-block text-sm';
        more.textContent = 'Baca selengkapnya';

        article.append(title, excerpt, date, more);

        return article;
    }

    echo.channel('announcements').listen('.announcement.published', (item) => {
        document.getElementById('pengumuman-kosong')?.remove();
        list.prepend(render(item));
        while (list.children.length > MAX_ITEMS) {
            list.lastElementChild.remove();
        }
    });
}
