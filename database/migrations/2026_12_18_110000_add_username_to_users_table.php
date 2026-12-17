<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Username user = ID karyawan (employee_code) dari data karyawan yang terhubung ke akun itu. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->unique()->after('email');
        });

        // Isi dari karyawan yang sudah terhubung ke akun
        DB::table('users')
            ->whereNull('username')
            ->whereExists(fn ($q) => $q->from('employees')->whereColumn('employees.user_id', 'users.id'))
            ->update(['username' => DB::table('employees')->select('employee_code')
                ->whereColumn('employees.user_id', 'users.id')->limit(1)]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
