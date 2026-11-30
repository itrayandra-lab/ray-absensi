{{-- Footer tabel: ringkasan jumlah data dan pagination. Variabel: $rows (LengthAwarePaginator) --}}
{{-- Filter langsung jalan: form dengan data-live-filter dikirim otomatis saat dropdown, tanggal, atau pencarian berubah --}}
<script>
    (function () {
        if (window.__liveFilterReady) return;
        window.__liveFilterReady = true;

        const KEY = 'liveFilterFocus';
        const restore = () => {
            try {
                const id = sessionStorage.getItem(KEY);
                if (!id) return;
                sessionStorage.removeItem(KEY);
                const el = document.getElementById(id);
                if (el) { el.focus(); const len = el.value.length; el.setSelectionRange(len, len); }
            } catch (e) {}
        };

        document.querySelectorAll('form[data-live-filter]').forEach((form) => {
            let timer;
            const submitWith = (el) => {
                try { if (el.id) sessionStorage.setItem(KEY, el.id); } catch (e) {}
                form.submit();
            };

            form.querySelectorAll('select, input[type=date], input[type=month], input[type=datetime-local]').forEach((el) => {
                el.addEventListener('change', () => submitWith(el));
            });
            form.querySelectorAll('input[type=search], input[type=text]').forEach((el) => {
                el.addEventListener('input', () => {
                    clearTimeout(timer);
                    timer = setTimeout(() => submitWith(el), 400);
                });
            });
        });

        restore();
    })();
</script>
@if ($rows instanceof \Illuminate\Pagination\LengthAwarePaginator)
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3 text-sm text-slate-600">
        <p>
            @if ($rows->total() > 0)
                Menampilkan {{ $rows->firstItem() }}–{{ $rows->lastItem() }} dari {{ $rows->total() }} data
            @else
                Tidak ada data
            @endif
        </p>
        @if ($rows->hasPages())
            <div>{{ $rows->links() }}</div>
        @endif
    </div>
@endif
