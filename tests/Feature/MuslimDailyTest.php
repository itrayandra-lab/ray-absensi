<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MuslimDailyTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_terbuka_untuk_semua_user_login(): void
    {
        $this->actingAs(User::factory()->create())->get(route('muslim.index'))->assertOk()->assertSee('Daily Verse');
    }

    public function test_setiap_fitur_punya_url_sendiri(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['al-quran', 'al-quran/94', 'doa-harian', 'doa-harian/doa-sehari-hari', 'murottal', 'bookmark', 'jadwal-shalat'] as $path) {
            $this->get('/muslim-daily/'.$path)->assertOk();
        }
    }
}
