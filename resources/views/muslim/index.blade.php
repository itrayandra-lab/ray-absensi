<x-app-layout>
    @push('header-actions')
        <button type="button" x-data="{ on: false }" x-show="on" x-cloak @md-view.window="on = $event.detail === 'surah'" onclick="window.dispatchEvent(new CustomEvent('md-opts'))" class="grid h-10 w-10 place-items-center text-indigo-600" aria-label="Pengaturan Al-Qur'an">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 17h16"/><circle cx="9" cy="7" r="2.5" fill="#fff"/><circle cx="15" cy="17" r="2.5" fill="#fff"/></svg>
        </button>
    @endpush
    <link href="https://fonts.googleapis.com/css2?family=Amiri+Quran&display=swap" rel="stylesheet">
    <style>.md-pull { margin-top: -1.5rem; } .md-pull-sm { margin-top: -.75rem; }
        @media (min-width: 1024px) { .md-pull { margin-top: -2rem; } .md-pull-sm { margin-top: 0; } }
        .md-waqf { font-size: .55em; margin-inline: .35em; }
        .md-ayah { margin-inline-start: .4em; }
        .md-arab { font-family: 'Amiri Quran', 'Amiri', 'Scheherazade New', 'Traditional Arabic', serif; direction: rtl; line-height: 2.2; }</style>

    <div x-data="muslim(@js($view), @js($surah), @js(route('muslim.index', [], false)))" x-init="init()" @md-opts.window="opts = !opts" :class="view === 'surah' ? 'md-pull' : 'md-pull-sm'" class="mx-auto max-w-2xl space-y-4 pb-6">
        <audio x-ref="audio" @ended="ended()" class="hidden"></audio>

        {{-- Beranda --}}
        <template x-if="view === 'home'">
            <div class="space-y-4">
                <template x-if="next">
                    <section class="rounded-2xl bg-indigo-600 px-5 py-4 text-sm text-indigo-100">
                        Shalat berikutnya: <b class="text-white" x-text="next.nama + ' ' + next.jam"></b>
                    </section>
                </template>

                <section class="rounded-2xl border border-indigo-100 bg-indigo-50 p-5 text-center shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">Daily Verse</p>
                    <template x-if="daily">
                        <div>
                            <p class="md-arab mt-3 text-3xl text-slate-900" x-text="daily.ar"></p>
                            <p class="mt-1 text-sm text-slate-700" x-text="daily.id"></p>
                            <p class="mt-1 text-xs text-slate-500" x-text="'QS. ' + daily.ref"></p>
                        </div>
                    </template>
                </section>

                <div class="grid grid-cols-2 gap-3">
                    <button type="button" @click="go('quran')" class="card p-4 text-left transition hover:shadow-md active:scale-95">
                        <span class="mb-3 grid h-11 w-11 place-items-center rounded-xl bg-indigo-50 text-indigo-600"><x-icon name="clipboard" class="h-6 w-6" /></span>
                        <span class="block font-semibold text-slate-900">Al-Qur'an</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Baca dan pahami ayat Al-Qur'an.</span>
                    </button>
                    <button type="button" @click="go('doa')" class="card p-4 text-left transition hover:shadow-md active:scale-95">
                        <span class="mb-3 grid h-11 w-11 place-items-center rounded-xl bg-indigo-50 text-indigo-600"><x-icon name="sun" class="h-6 w-6" /></span>
                        <span class="block font-semibold text-slate-900">Doa Harian</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Kumpulan doa sehari-hari.</span>
                    </button>
                    <button type="button" @click="go('murottal')" class="card p-4 text-left transition hover:shadow-md active:scale-95">
                        <span class="mb-3 grid h-11 w-11 place-items-center rounded-xl bg-indigo-50 text-indigo-600"><x-icon name="megaphone" class="h-6 w-6" /></span>
                        <span class="block font-semibold text-slate-900">Murottal</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Dengarkan lantunan Al-Qur'an.</span>
                    </button>
                    <button type="button" @click="go('bookmark')" class="card p-4 text-left transition hover:shadow-md active:scale-95">
                        <span class="mb-3 grid h-11 w-11 place-items-center rounded-xl bg-indigo-50 text-indigo-600"><x-icon name="inbox" class="h-6 w-6" /></span>
                        <span class="block font-semibold text-slate-900">Bookmark</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Simpan ayat dan doa pilihan.</span>
                    </button>
                    <button type="button" @click="go('shalat')" class="card p-4 text-left transition hover:shadow-md active:scale-95">
                        <span class="mb-3 grid h-11 w-11 place-items-center rounded-xl bg-indigo-50 text-indigo-600"><x-icon name="moon" class="h-6 w-6" /></span>
                        <span class="block font-semibold text-slate-900">Jadwal Shalat</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Waktu shalat sesuai lokasi.</span>
                    </button>
                </div>
            </div>
        </template>

        {{-- Bar judul untuk halaman dalam --}}
        <template x-if="view !== 'home' && view !== 'surah'">
            <div class="flex items-center justify-between gap-2">
                <button type="button" @click="back()" class="btn-secondary btn-sm hidden lg:inline-flex">&larr; Kembali</button>
                <h3 class="font-semibold text-slate-900" :class="view === 'surah' && 'hidden'" x-text="title"></h3>
                <span class="w-16"></span>
            </div>
        </template>

        <p x-show="error" x-text="error" class="rounded-xl bg-rose-50 p-3 text-sm text-rose-700"></p>
        <p x-show="loading" class="py-6 text-center text-sm text-slate-500">Memuat...</p>

        {{-- Daftar surah (Al-Qur'an dan Murottal) --}}
        <template x-if="view === 'quran' || view === 'murottal'">
            <div class="space-y-3">
                <input type="search" x-model="q" placeholder="Cari surah" class="input">
                <template x-if="view === 'murottal'">
                    <select x-model="qari" @change="localStorage.setItem('md.qari', qari)" class="input">
                        <template x-for="(n, k) in qaris" :key="k"><option :value="k" x-text="n"></option></template>
                    </select>
                </template>
                <div class="divide-y divide-slate-100 card">
                    <template x-for="s in filteredSurahs" :key="s.nomor">
                        <div class="flex items-center gap-3 p-3">
                            <span class="bg-indigo-50 text-indigo-700 grid h-9 w-9 shrink-0 place-items-center rounded-full text-xs font-bold" x-text="s.nomor"></span>
                            <button type="button" class="min-w-0 flex-1 text-left" @click="view === 'quran' ? openSurah(s.nomor) : toggle(s.audioFull[qari], 's' + s.nomor)">
                                <span class="block font-semibold text-slate-900" x-text="s.namaLatin"></span>
                                <span class="block text-xs text-slate-500" x-text="s.arti + ' · ' + s.jumlahAyat + ' ayat'"></span>
                            </button>
                            <span class="md-arab text-lg text-slate-700" x-text="s.nama"></span>
                            <template x-if="view === 'murottal'">
                                <button type="button" @click="toggle(s.audioFull[qari], 's' + s.nomor)" class="btn-primary btn-sm" x-text="playing === 's' + s.nomor ? 'Jeda' : 'Putar'"></button>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        </template>

        {{-- Baca surah --}}
        <template x-if="view === 'surah' && surah">
            <div style="margin-top:0" class="-mx-4 sm:mx-0">
                <div style="position:sticky;top:4rem;z-index:10" class="flex items-center bg-indigo-600 text-white sm:rounded-t-2xl">
                    <button type="button" @click="openSurah(surah.nomor - 1)" :disabled="surah.nomor <= 1" class="h-10 w-10 text-lg disabled:opacity-30" aria-label="Surah sebelumnya">&lsaquo;</button>
                    <button type="button" @click="openDd('juz')" class="flex h-10 w-28 shrink-0 items-center justify-center gap-1 text-sm font-semibold"><span x-text="'Juz ' + juz"></span><svg class="h-4 w-4 shrink-0 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg></button>
                    <span class="h-4 w-px bg-white/30"></span>
                    <button type="button" @click="openDd('surah')" class="flex h-10 min-w-0 flex-1 items-center justify-center gap-1 px-1 text-sm font-semibold"><span class="truncate" x-text="surah.nomor + '. ' + surah.namaLatin"></span><svg class="h-4 w-4 shrink-0 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg></button>
<button type="button" @click="openSurah(surah.nomor + 1)" :disabled="surah.nomor >= 114" class="h-10 w-10 text-lg disabled:opacity-30" aria-label="Surah berikutnya">&rsaquo;</button>
                </div>
                <div x-show="dd" x-cloak @keydown.escape.window="dd = ''" class="fixed inset-0 z-50 flex items-end justify-center sm:items-center">
                    <div class="absolute inset-0 bg-slate-900/50" @click="dd = ''"></div>
                    <div class="relative flex max-h-[80vh] w-full max-w-md flex-col rounded-t-2xl bg-white sm:rounded-2xl">
                        <div class="flex items-center justify-between px-4 pt-4">
                            <h3 class="font-semibold text-slate-900" x-text="dd === 'juz' ? 'Pilih Juz' : 'Pilih Surah'"></h3>
                            <button type="button" @click="dd = ''" class="grid h-8 w-8 place-items-center text-slate-500" aria-label="Tutup">&times;</button>
                        </div>
                        <div class="p-4"><input type="search" x-model="ddq" @input="ddLimit = 20" :placeholder="dd === 'juz' ? 'Cari juz, mis. 30 atau Yasin' : 'Cari surah, mis. 36 atau Yasin'" class="input"></div>
                        <div class="overflow-y-auto border-t border-slate-100" @scroll="if ($el.scrollTop + $el.clientHeight >= $el.scrollHeight - 80) ddLimit += 20">
                            <template x-for="it in ddItems.slice(0, ddLimit)" :key="it.key">
                                <button type="button" @click="pickDd(it.key)" :id="it.active ? 'dd-active' : null" class="flex w-full items-center justify-between gap-3 border-b border-slate-100 px-4 py-3 text-left hover:bg-slate-50" :class="it.active && 'bg-indigo-50'">
                                    <span class="font-semibold" :class="it.active ? 'text-indigo-600' : 'text-slate-900'" x-text="it.label"></span>
                                    <span class="text-xs text-slate-500" x-text="it.sub"></span>
                                </button>
                            </template>
                            <p x-show="!ddItems.length" class="px-4 py-8 text-center text-sm text-slate-500">Tidak ditemukan.</p>
                        </div>
                    </div>
                </div>
                <div x-show="opts" x-cloak class="space-y-3 border-b border-slate-200 bg-white px-4 py-3 text-sm">
                    <label class="block">Ukuran huruf Arab <span class="float-right font-semibold text-indigo-600" x-text="size + ' px'"></span>
                        <input type="range" min="24" max="56" step="2" x-model.number="size" @input="localStorage.setItem('md.size2', size)" class="mt-1 w-full accent-indigo-600"></label>
                    <label class="block">Ukuran huruf latin <span class="float-right font-semibold text-indigo-600" x-text="lsize + ' px'"></span>
                        <input type="range" min="11" max="24" step="1" x-model.number="lsize" @input="localStorage.setItem('md.lsize', lsize)" class="mt-1 w-full accent-indigo-600"></label>
                    <label class="flex items-center justify-between">Tampilkan latin <input type="checkbox" x-model="latin" @change="localStorage.setItem('md.latin', latin ? 1 : 0)" class="rounded text-indigo-600"></label>
                    <label class="block">Ukuran terjemahan <span class="float-right font-semibold text-indigo-600" x-text="tsize + ' px'"></span>
                        <input type="range" min="11" max="24" step="1" x-model.number="tsize" @input="localStorage.setItem('md.tsize', tsize)" class="mt-1 w-full accent-indigo-600"></label>
                    <label class="flex items-center justify-between">Tampilkan terjemahan <input type="checkbox" x-model="trans" @change="localStorage.setItem('md.trans', trans ? 1 : 0)" class="rounded text-indigo-600"></label>
                    <select x-model="qari" @change="localStorage.setItem('md.qari', qari)" class="input">
                        <template x-for="(n, k) in qaris" :key="k"><option :value="k" x-text="n"></option></template>
                    </select>
                </div>
                <div class="border-b border-slate-200 bg-white px-4 py-4 text-center">
                    <p class="md-arab text-2xl text-indigo-600" x-text="surah.nama"></p>
                    <p class="text-xs text-slate-500" x-text="surah.arti + ' · ' + surah.tempatTurun + ' · ' + surah.jumlahAyat + ' ayat'"></p>
                    <button type="button" @click="toggle(surah.audioFull[qari], 'full')" class="btn-secondary btn-sm mt-2" x-text="playing === 'full' ? 'Jeda murottal' : 'Putar murottal surah'"></button>
                </div>
                <div x-show="surah.nomor !== 1 && surah.nomor !== 9" class="border-b border-slate-200 bg-white px-4 py-5 text-center">
                    <p class="md-arab text-2xl text-slate-900" style="direction:rtl">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</p>
                </div>
                <div class="divide-y divide-slate-100 bg-white sm:overflow-hidden sm:rounded-b-2xl sm:border sm:border-t-0 sm:border-slate-200">
                    <template x-for="a in surah.ayat" :key="a.nomorAyat">
                        <article :id="'ayat-' + a.nomorAyat" class="px-4 pb-2 pt-4" :class="playing === 'a' + a.nomorAyat && 'bg-indigo-50'">
                            <p class="md-arab text-slate-900" :style="'font-size:' + size + 'px'" x-html="arab(a)"></p>
                            <p x-show="latin" :style="'font-size:' + lsize + 'px'" class="mt-2 leading-relaxed text-indigo-600" x-text="a.teksLatin"></p>
                            <p x-show="trans" :style="'font-size:' + tsize + 'px'" class="mt-1 leading-relaxed text-slate-700" x-text="a.nomorAyat + '. ' + a.teksIndonesia"></p>
                            <div class="mt-2 flex items-center">
                                <span class="flex-1"></span>
                                <button type="button" @click="toggle(a.audio[qari], 'a' + a.nomorAyat)" class="grid h-9 w-9 place-items-center text-indigo-600" :aria-label="'Putar ayat ' + a.nomorAyat">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path x-show="playing !== 'a' + a.nomorAyat" d="M8 5v14l11-7z"/><path x-show="playing === 'a' + a.nomorAyat" d="M7 5h4v14H7zM13 5h4v14h-4z"/></svg>
                                </button>
                                <button type="button" @click="toggleBm('ayat', surah.nomor + ':' + a.nomorAyat, a)" class="grid h-9 w-9 place-items-center" :class="hasBm('ayat', surah.nomor + ':' + a.nomorAyat) ? 'text-indigo-600' : 'text-slate-500'" :aria-label="'Bookmark ayat ' + a.nomorAyat">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" :fill="hasBm('ayat', surah.nomor + ':' + a.nomorAyat) ? 'currentColor' : 'none'"><path d="M6 4h12v16l-6-4-6 4z"/></svg>
                                </button>
                            </div>
                        </article>
                    </template>
                </div>
            </div>
        </template>

        {{-- Doa harian: daftar kategori, lalu doa di dalam kategori --}}
        <template x-if="view === 'doa'">
            <div class="space-y-3">
                <input type="search" x-model="q" :placeholder="grup ? 'Cari doa' : 'Cari kategori'" class="input">
                <template x-if="!grup">
                    <div class="space-y-3">
                        <template x-for="g in filteredGrups" :key="g.slug">
                            <button type="button" @click="show('doa', g.slug)" class="card flex w-full items-center justify-between gap-3 p-4 text-left transition hover:shadow-md active:scale-95">
                                <span>
                                    <span class="block font-semibold text-slate-900" x-text="g.nama"></span>
                                    <span class="block text-xs text-slate-500" x-text="g.count + ' doa'"></span>
                                </span>
                                <span class="text-xl text-slate-400">&rsaquo;</span>
                            </button>
                        </template>
                    </div>
                </template>
                <template x-for="d in (grup ? filteredDoas : [])" :key="d.id">
                    <article class="card p-4" x-data="{ open: false }">
                        <button type="button" @click="open = !open" class="flex w-full items-start justify-between gap-2 text-left">
                            <span class="block font-semibold text-slate-900" x-text="d.nama"></span>
                            <span class="text-slate-400" x-text="open ? '−' : '+'"></span>
                        </button>
                        <div x-show="open" x-cloak class="mt-3 space-y-2">
                            <p class="md-arab text-2xl text-slate-900" x-text="d.ar"></p>
                            <p class="text-xs italic text-slate-500" x-text="d.tr"></p>
                            <p class="text-sm text-slate-700" x-text="d.idn"></p>
                            <p x-show="d.tentang" class="text-xs text-slate-500" x-text="d.tentang"></p>
                            <button type="button" @click="toggleBm('doa', d.id, d)" class="text-xs font-semibold text-indigo-600" x-text="hasBm('doa', d.id) ? 'Tersimpan' : 'Simpan'"></button>
                        </div>
                    </article>
                </template>
            </div>
        </template>

        {{-- Jadwal shalat --}}
        <template x-if="view === 'shalat'">
            <div class="space-y-3">
                <div class="card p-4 text-sm">
                    <p class="font-semibold text-slate-900" x-text="place ? place.kabkota + ', ' + place.provinsi : 'Lokasi belum dipilih'"></p>
                    <button type="button" @click="locate()" class="btn-primary btn-sm mt-2">Gunakan lokasi saya</button>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <select x-model="selProv" @change="loadKab()" class="input">
                            <option value="">Provinsi</option>
                            <template x-for="p in provinsi" :key="p"><option :value="p" x-text="p"></option></template>
                        </select>
                        <select x-model="selKab" @change="setPlace(selProv, selKab)" class="input">
                            <option value="">Kab/Kota</option>
                            <template x-for="k in kabkota" :key="k"><option :value="k" x-text="k"></option></template>
                        </select>
                    </div>
                </div>
                <template x-if="today">
                    <div class="divide-y divide-slate-100 card">
                        <template x-for="t in times" :key="t.nama">
                            <div class="flex justify-between p-3 text-sm" :class="next && next.nama === t.nama ? 'bg-indigo-600 text-white rounded-2xl' : ''">
                                <span class="font-semibold" x-text="t.nama"></span><span x-text="t.jam"></span>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </template>

        {{-- Bookmark --}}
        <template x-if="view === 'bookmark'">
            <div class="space-y-3">
                <p x-show="!bookmarks.length" class="py-6 text-center text-sm text-slate-500">Belum ada ayat atau doa yang disimpan.</p>
                <template x-for="b in bookmarks" :key="b.type + b.key">
                    <article class="space-y-2 card p-4">
                        <div class="flex items-center justify-between">
                            <span class="bg-indigo-50 text-indigo-700 rounded-full px-2.5 py-0.5 text-xs font-bold" x-text="b.type === 'ayat' ? 'QS ' + b.key : b.data.nama"></span>
                            <button type="button" @click="toggleBm(b.type, b.key, b.data)" class="text-xs font-semibold text-rose-600">Hapus</button>
                        </div>
                        <p class="md-arab text-2xl text-slate-900" x-text="b.type === 'ayat' ? b.data.teksArab : b.data.ar"></p>
                        <p class="text-sm text-slate-700" x-text="b.type === 'ayat' ? b.data.teksIndonesia : b.data.idn"></p>
                    </article>
                </template>
            </div>
        </template>
    </div>

    <script>
        function muslim(view0, surah0, base) {
            const API = 'https://equran.id/api';
            const get = async (u) => { const r = await fetch(API + u); if (!r.ok) throw new Error(r.status); return (await r.json()).data; };
            // Ayat harian berganti tiap hari dari daftar pilihan [surah, ayat]
            const slug = (t) => t.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
            const picks = [[94, 6], [2, 286], [13, 28], [65, 3], [2, 152], [39, 53], [94, 5]];
            return {
                view: view0, q: '', grup: '', loading: false, error: '',
                surahs: [], surah: null, doas: [], daily: null,
                qaris: { '01': 'Abdullah Al-Juhany', '02': 'Abdul Muhsin Al-Qasim', '03': 'Abdurrahman As-Sudais', '04': 'Ibrahim Al-Dossari', '05': 'Misyari Rasyid Al-Afasi', '06': 'Yasser Al-Dosari' },
                qari: localStorage.getItem('md.qari') || '05', playing: null,
                opts: false, lsize: +(localStorage.getItem('md.lsize') || 13), tsize: +(localStorage.getItem('md.tsize') || 14), size: +(localStorage.getItem('md.size2') || 27), latin: localStorage.getItem('md.latin') === '1', trans: localStorage.getItem('md.trans') !== '0',
                bookmarks: JSON.parse(localStorage.getItem('md.bm') || '[]'),
                provinsi: [], kabkota: [], selProv: '', selKab: '',
                place: JSON.parse(localStorage.getItem('md.place') || 'null'), today: null,
                get title() { return ({ quran: "Al-Qur'an", surah: this.surah?.namaLatin, doa: this.grup ? (this.grups.find(g => g.slug === this.grup)?.nama || 'Doa Harian') : 'Doa Harian', murottal: 'Murottal', bookmark: 'Bookmark', shalat: 'Jadwal Shalat' })[this.view]; },
                get filteredSurahs() { const q = this.q.toLowerCase(); return this.surahs.filter(s => s.namaLatin.toLowerCase().includes(q) || s.arti.toLowerCase().includes(q) || String(s.nomor) === q); },
                get grups() { const m = {}; this.doas.forEach(d => { const k = slug(d.grup); m[k] = m[k] || { slug: k, nama: d.grup, count: 0 }; m[k].count++; }); return Object.values(m); },
                get filteredGrups() { const q = this.q.toLowerCase(); return this.grups.filter(g => g.nama.toLowerCase().includes(q)); },
                get filteredDoas() { const q = this.q.toLowerCase(); return this.doas.filter(d => slug(d.grup) === this.grup && (d.nama.toLowerCase().includes(q) || d.idn.toLowerCase().includes(q))); },
                get times() { const t = this.today; return t ? [['Imsak', t.imsak], ['Subuh', t.subuh], ['Terbit', t.terbit], ['Dhuha', t.dhuha], ['Dzuhur', t.dzuhur], ['Ashar', t.ashar], ['Maghrib', t.maghrib], ['Isya', t.isya]].map(([nama, jam]) => ({ nama, jam })) : []; },
                get next() { const now = new Date().toTimeString().slice(0, 5); return this.times.filter(t => !['Imsak', 'Terbit', 'Dhuha'].includes(t.nama)).find(t => t.jam > now) || null; },
                async init() {
                    this.run(async () => {
                        const [s, v] = picks[Math.floor(Date.now() / 864e5) % picks.length];
                        const data = await get('/v2/surat/' + s);
                        const a = data.ayat[v - 1];
                        this.daily = { ar: a.teksArab, id: a.teksIndonesia, ref: data.namaLatin + ': ' + v };
                    });
                    if (this.place) this.loadToday();
                    this.show(view0, surah0, false);
                    // Tombol back/forward browser mengikuti URL
                    window.addEventListener('popstate', () => {
                        const [seg, n] = location.pathname.slice(base.length).split('/').filter(Boolean);
                        const v = Object.keys(this.slugs).find(k => this.slugs[k] === seg);
                        this.show(v === 'quran' && n ? 'surah' : (v || 'home'), n || null, false);
                    });
                },
                async run(fn) { this.loading = true; this.error = ''; try { await fn(); } catch (e) { this.error = 'Gagal memuat data. Periksa koneksi internet.'; } this.loading = false; },
                slugs: { quran: 'quran', doa: 'daily-prayers', murottal: 'recitation', bookmark: 'bookmark', shalat: 'prayer-times' },
                go(v) { return this.show(v); },
                openSurah(n) { return this.show('surah', n); },
                back() { return this.show(this.view === 'surah' ? 'quran' : (this.view === 'doa' && this.grup ? 'doa' : 'home')); },
                async show(v, n = null, push = true) {
                    this.stop(); this.view = v; window.dispatchEvent(new CustomEvent('md-view', { detail: v })); this.q = ''; this.grup = v === 'doa' && n ? n : '';
                    if (push) history.pushState(null, '', base + (v === 'home' ? '' : '/' + this.slugs[v === 'surah' ? 'quran' : v] + (n ? '/' + n : '')));
                    if (['quran', 'murottal', 'surah'].includes(v) && !this.surahs.length) await this.run(async () => this.surahs = await get('/v2/surat'));
                    if (v === 'doa' && !this.doas.length) await this.run(async () => this.doas = await get('/doa'));
                    if (v === 'shalat' && !this.provinsi.length) await this.run(async () => this.provinsi = await get('/v2/shalat/provinsi'));
                    if (v === 'surah') { this.surah = null; await this.run(async () => this.surah = await get('/v2/surat/' + n)); }
                },
                toggle(url, id) {
                    const a = this.$refs.audio;
                    if (this.playing === id) { a.pause(); this.playing = null; return; }
                    a.src = url; a.play(); this.playing = id;
                },
                ended() {
                    const m = /^a(\d+)$/.exec(this.playing), nx = m && this.surah.ayat[+m[1]];
                    this.playing = null;
                    if (nx) { this.toggle(nx.audio[this.qari], 'a' + nx.nomorAyat); document.getElementById('ayat-' + nx.nomorAyat)?.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
                },
                juzStart: [[1,1],[2,142],[2,253],[3,93],[4,24],[4,148],[5,82],[6,111],[7,88],[8,41],[9,93],[11,6],[12,53],[15,1],[17,1],[18,75],[21,1],[23,1],[25,21],[27,56],[29,46],[33,31],[36,28],[39,32],[41,47],[46,1],[51,31],[58,1],[67,1],[78,1]],
                get juz() { let z = 1; this.juzStart.forEach(([s, a], i) => { if (this.surah.nomor > s || (this.surah.nomor === s && 1 >= a)) z = i + 1; }); return z; },
                // Tanda waqaf dikecilkan; penanda akhir ayat = ۝ + angka Arab
                arab(a) { return a.teksArab.replace(/[&<>]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' })[c]).replace(/[\u06D6-\u06DC]/g, '<span class="md-waqf">$&</span>') + '<span class="md-ayah">\u06DD' + a.nomorAyat.toLocaleString('ar-EG') + '</span>'; },
                dd: '', ddq: '', ddLimit: 20,
                openDd(t) {
                    this.dd = t; this.ddq = '';
                    this.ddLimit = Math.max(20, Math.ceil((this.ddItems.findIndex(x => x.active) + 5) / 20) * 20);
                    this.$nextTick(() => document.getElementById('dd-active')?.scrollIntoView({ block: 'center' }));
                },
                get ddItems() {
                    const q = this.ddq.toLowerCase();
                    const items = this.dd === 'juz'
                        ? this.juzStart.map(([s, a], i) => ({ key: i, label: 'Juz ' + (i + 1), sub: (this.surahs.find(x => x.nomor === s)?.namaLatin || 'Surah ' + s) + ' : ' + a, active: i + 1 === this.juz }))
                        : this.surahs.map(x => ({ key: x.nomor, label: x.nomor + '. ' + x.namaLatin, sub: x.arti + ' · ' + x.jumlahAyat + ' ayat', active: x.nomor === this.surah.nomor }));
                    return items.filter(x => (x.label + ' ' + x.sub).toLowerCase().includes(q));
                },
                pickDd(k) { const t = this.dd; this.dd = ''; return t === 'juz' ? this.openJuz(k) : this.openSurah(k); },
                async openJuz(i) { const [s, a] = this.juzStart[i]; await this.openSurah(s); this.$nextTick(() => document.getElementById('ayat-' + a)?.scrollIntoView()); },
                stop() { this.$refs.audio.pause(); this.playing = null; },
                hasBm(type, key) { return this.bookmarks.some(b => b.type === type && b.key === key); },
                toggleBm(type, key, data) {
                    this.bookmarks = this.hasBm(type, key) ? this.bookmarks.filter(b => !(b.type === type && b.key === key)) : [...this.bookmarks, { type, key, data }];
                    localStorage.setItem('md.bm', JSON.stringify(this.bookmarks));
                },
                async loadKab() { this.kabkota = []; this.selKab = ''; if (this.selProv) await this.run(async () => this.kabkota = await get('/v2/shalat/kabkota?provinsi=' + encodeURIComponent(this.selProv))); },
                async setPlace(provinsi, kabkota) {
                    if (!provinsi || !kabkota) return;
                    this.place = { provinsi, kabkota };
                    localStorage.setItem('md.place', JSON.stringify(this.place));
                    await this.loadToday();
                },
                async loadToday() {
                    const d = new Date();
                    await this.run(async () => {
                        const q = new URLSearchParams({ provinsi: this.place.provinsi, kabkota: this.place.kabkota, bulan: d.getMonth() + 1, tahun: d.getFullYear() });
                        this.today = (await get('/v2/shalat?' + q)).jadwal[d.getDate() - 1];
                    });
                },
                // Lokasi hanya diambil setelah izin browser diberikan. Koordinat dicocokkan ke provinsi/kota lewat Nominatim.
                locate() {
                    if (!navigator.geolocation) { this.error = 'Browser tidak mendukung lokasi. Pilih provinsi dan kota manual.'; return; }
                    navigator.geolocation.getCurrentPosition(async (p) => {
                        await this.run(async () => {
                            const r = await (await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&zoom=10&accept-language=id&lat=${p.coords.latitude}&lon=${p.coords.longitude}`)).json();
                            const norm = s => (s || '').toLowerCase().replace(/^(kota|kabupaten|kab\.|provinsi|daerah khusus ibukota|daerah istimewa)\s+/g, '').replace(/[^a-z ]/g, '').trim();
                            const state = norm(r.address.state), city = [r.address.city, r.address.county, r.address.city_district, r.address.town].map(norm).filter(Boolean);
                            const prov = this.provinsi.find(x => { const n = norm(x); return n === state || state.includes(n) || n.includes(state); });
                            if (!prov) throw new Error('prov');
                            this.selProv = prov; await this.loadKab();
                            const kab = this.kabkota.find(k => city.some(c => norm(k).includes(c) || c.includes(norm(k)))) || (this.kabkota.length === 1 ? this.kabkota[0] : null);
                            if (!kab) { this.error = 'Kota belum cocok otomatis. Pilih kab/kota secara manual.'; return; }
                            this.selKab = kab; await this.setPlace(prov, kab);
                        });
                    }, () => { this.error = 'Izin lokasi ditolak. Pilih provinsi dan kota manual.'; });
                },
            };
        }
    </script>
</x-app-layout>
