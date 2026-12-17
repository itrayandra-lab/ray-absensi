<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->text('citizen_address')->nullable()->after('birth_date'); // alamat sesuai KTP
            $table->text('residential_address')->nullable()->after('citizen_address'); // alamat domisili
            $table->string('postal_code', 10)->nullable()->after('residential_address');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['citizen_address', 'residential_address', 'postal_code']);
        });
    }
};
