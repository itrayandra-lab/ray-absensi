<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendAnnouncementPush;
use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        return view('admin.announcements.index', [
            'announcements' => Announcement::with('creator')->latest()->limit(50)->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.announcements.create');
    }

    public function show(Announcement $announcement): View
    {
        return view('admin.announcements.show', ['announcement' => $announcement->load('creator')]);
    }

    public function edit(Announcement $announcement): View
    {
        return view('admin.announcements.edit', ['announcement' => $announcement]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        if ($data instanceof RedirectResponse) {
            return $data;
        }

        $announcement = Announcement::create($data + [
            'attachment_path' => $request->file('attachment')?->store('announcements', 'public'),
            'created_by' => $request->user()->id,
        ]);
        $this->schedulePush($announcement);

        return redirect()->route('admin.announcements.index')->with('status', $announcement->isScheduled()
            ? 'Pengumuman dijadwalkan terbit pada '.$announcement->publish_at->translatedFormat('d M Y H:i').'.'
            : 'Pengumuman ditampilkan di Home dan dikirim sebagai notifikasi.');
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $data = $this->validated($request);
        if ($data instanceof RedirectResponse) {
            return $data;
        }

        $timeChanged = $announcement->publish_at?->timestamp !== $data['publish_at']->timestamp;

        $newFile = $request->file('attachment');
        if ($newFile || $request->boolean('remove_attachment')) {
            if ($announcement->attachment_path) {
                Storage::disk('public')->delete($announcement->attachment_path);
            }
            $data['attachment_path'] = $newFile?->store('announcements', 'public');
        }

        $announcement->update($data);

        // Jadwal diubah sebelum push terkirim: job lama dilewati, job baru dijadwalkan ulang
        if ($timeChanged && $announcement->pushed_at === null) {
            $this->schedulePush($announcement);
        }

        return redirect()->route('admin.announcements.show', $announcement)->with('status', 'Pengumuman diperbarui.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('status', 'Pengumuman dihapus.');
    }

    /** Data form yang sudah divalidasi, atau redirect dengan error jika tanggal berakhir tidak valid. */
    private function validated(Request $request): array|RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:2000'],
            'publish_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'attachment' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'],
            'remove_attachment' => ['nullable', 'boolean'],
        ], [
            'expires_at.after' => 'Tanggal berakhir harus di masa depan.',
        ]);

        // startOfSecond: database menyimpan detik utuh, jadi timestamp job harus cocok dengan yang tersimpan
        $publishAt = ($data['publish_at'] ?? null) ? Carbon::parse($data['publish_at'])->startOfSecond() : now()->startOfSecond();
        $expiresAt = ($data['expires_at'] ?? null) ? Carbon::parse($data['expires_at'])->startOfSecond() : null;
        if ($expiresAt && $expiresAt->lte($publishAt)) {
            return back()->withInput()->withErrors(['expires_at' => 'Tanggal berakhir harus setelah waktu terbit.']);
        }

        return [
            'title' => $data['title'],
            'body' => $data['body'],
            'publish_at' => $publishAt,
            'expires_at' => $expiresAt,
        ];
    }

    /** Push dikirim saat waktu terbit; jika sudah lewat, langsung. */
    private function schedulePush(Announcement $announcement): void
    {
        $job = SendAnnouncementPush::dispatch($announcement->id, $announcement->publish_at->timestamp);
        if ($announcement->isScheduled()) {
            $job->delay($announcement->publish_at);
        }
    }
}
