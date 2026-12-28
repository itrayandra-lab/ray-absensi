<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Token FCM sekarang disimpan di kolom users.fcm_token (devkandil/notifire); tabel lama tidak dipakai lagi. */
    public function up(): void
    {
        Schema::dropIfExists('push_tokens');
    }

    public function down(): void
    {
        Schema::create('push_tokens', function ($table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('token')->unique();
            $table->timestamps();
        });
    }
};
