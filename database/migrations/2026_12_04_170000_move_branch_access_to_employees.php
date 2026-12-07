<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cabang absen tidak lagi diwarisi dari perusahaan. Setiap karyawan diatur sendiri di employee_branch_access.
 * Akses yang sekarang berasal dari perusahaan disalin dulu ke tiap karyawan supaya tidak ada yang kehilangan lokasi,
 * lalu tabel branch_company dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        $links = DB::table('branch_company')->get()->groupBy('company_id');

        foreach (DB::table('employees')->whereNotNull('company_id')->get(['id', 'company_id', 'branch_id']) as $employee) {
            $branchIds = collect($links->get($employee->company_id, []))->pluck('branch_id');
            if ($employee->branch_id) {
                $branchIds->push($employee->branch_id);
            }

            foreach ($branchIds->unique() as $branchId) {
                $exists = DB::table('employee_branch_access')
                    ->where(['employee_id' => $employee->id, 'branch_id' => $branchId])->exists();
                if (! $exists) {
                    DB::table('employee_branch_access')->insert(['employee_id' => $employee->id, 'branch_id' => $branchId]);
                }
            }
        }

        Schema::dropIfExists('branch_company');
    }

    public function down(): void
    {
        // Data hubungan perusahaan–cabang tidak dikembalikan; tabelnya saja yang dibuat ulang kosong.
        Schema::create('branch_company', function (Blueprint $table) {
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->primary(['branch_id', 'company_id']);
        });
    }
};
