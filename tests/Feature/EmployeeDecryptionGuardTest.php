<?php

namespace Tests\Feature;

use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EmployeeDecryptionGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_undecryptable_encrypted_fields_read_as_null_instead_of_throwing(): void
    {
        $employee = Employee::create([
            'employee_code' => '90001',
            'name' => 'Uji',
            'email' => 'uji@example.com',
            'status' => 'Active',
        ]);

        // Ciphertext dari lingkungan lain (APP_KEY berbeda) -> MAC invalid saat dibaca.
        DB::table('employees')->where('id', $employee->id)->update([
            'nik' => 'bukan-ciphertext-yang-valid',
            'npwp' => 'juga-bukan-ciphertext',
        ]);

        $fresh = Employee::find($employee->id);

        $this->assertNull($fresh->nik);
        $this->assertNull($fresh->npwp);
        $this->assertFalse(isset($fresh->nik));
    }
}
