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

        foreach (['quran', 'quran/94', 'daily-prayers', 'daily-prayers/doa-sehari-hari', 'recitation', 'bookmark', 'prayer-times'] as $path) {
            $this->get('/muslim-daily/'.$path)->assertOk();
        }
    }
}
