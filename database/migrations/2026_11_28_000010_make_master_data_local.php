<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data perusahaan, divisi, dan karyawan dikelola penuh di sistem ini (tidak lagi sinkron dari ERP).
 *
 * - erp_companies  -> companies  (data awal tetap dipakai, bisa diedit)
 * - erp_divisions  -> divisions  (data awal tetap dipakai, bisa diedit)
 * - employees      : menyimpan identitas sendiri (NIK, nama, perusahaan, divisi, kontak).
 *                    Karyawan yang sudah terdaftar di absensi dipertahankan datanya.
 *                    Karyawan ERP yang belum terdaftar TIDAK diimpor.
 * - erp_employees  dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('erp_companies', 'companies');
        Schema::rename('erp_divisions', 'divisions');

        Schema::table('companies', fn (Blueprint $t) => $t->dropColumn('synced_at'));
        Schema::table('divisions', fn (Blueprint $t) => $t->dropColumn('synced_at'));

        Schema::table('employees', function (Blueprint $table) {
            $table->string('employee_code')->nullable()->after('id');
            $table->string('name')->nullable()->after('employee_code');
            $table->unsignedBigInteger('company_id')->nullable()->after('name');
            $table->unsignedBigInteger('division_id')->nullable()->after('company_id');
            $table->string('email')->nullable()->after('division_id');
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('status', 20)->default('Active')->after('phone');
            $table->date('join_date')->nullable()->after('status');
        });

        // Salin identitas dari ERP untuk karyawan yang sudah terdaftar
        $erpCopies = DB::table('erp_employees')->get()->keyBy('id');
        foreach (DB::table('employees')->whereNotNull('erp_employee_id')->get() as $row) {
            $erp = $erpCopies->get($row->erp_employee_id);
            if (! $erp) {
                continue;
            }
            DB::table('employees')->where('id', $row->id)->update([
                'employee_code' => $erp->employee_code,
                'name' => $erp->name,
                'company_id' => $erp->company_id,
                'division_id' => $erp->division_id,
                'email' => $erp->email,
                'phone' => $erp->phone,
                'status' => $erp->status,
                'join_date' => $erp->join_date,
            ]);
        }

        Schema::table('employees', function (Blueprint $table) {
            $table->dropForeign(['erp_employee_id']);
            $table->dropUnique(['erp_employee_id']);
            $table->dropColumn('erp_employee_id');

            $table->foreign('company_id')->references('id')->on('companies')->nullOnDelete();
            $table->foreign('division_id')->references('id')->on('divisions')->nullOnDelete();
            $table->unique('employee_code');
        });

        // Karyawan belum selalu punya cabang dan jam kerja (diatur setelah didaftarkan)
        Schema::table('employees', function (Blueprint $table) {
            $table->unsignedBigInteger('branch_id')->nullable()->change();
            $table->unsignedBigInteger('work_schedule_id')->nullable()->change();
        });

        Schema::dropIfExists('erp_employees');
    }

    public function down(): void
    {
        throw new RuntimeException('Migrasi ini tidak bisa dibalik: data ERP sudah tidak disinkronkan.');
    }
};
