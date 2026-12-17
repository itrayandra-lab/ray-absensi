<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('place_of_birth', 100)->nullable()->after('birth_date');
            $table->string('religion', 30)->nullable()->after('place_of_birth');
            $table->string('additional_phone', 30)->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['place_of_birth', 'religion', 'additional_phone']);
        });
    }
};
