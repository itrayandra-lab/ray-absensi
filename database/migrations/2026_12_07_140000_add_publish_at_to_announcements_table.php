<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Waktu terbit pengumuman (bisa dijadwalkan). Pengumuman lama dianggap terbit sejak dibuat. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dateTime('publish_at')->nullable()->after('attachment_path');
        });

        DB::table('announcements')->whereNull('publish_at')->update(['publish_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn('publish_at');
        });
    }
};
