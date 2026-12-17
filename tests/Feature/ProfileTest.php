<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk()
            ->assertDontSee('Edit profil')
            ->assertSee('Data Diri')
            ->assertSee('Identitas & Rekening', false)
            ->assertSee('Kepegawaian');
    }

    public function test_personal_data_shows_full_values_only_to_owner(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $company = Company::create(['code' => 'LBS', 'nama' => 'LABCOS']);
        $branch = Branch::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        Employee::create([
            'employee_code' => 'P100', 'name' => $user->name, 'company_id' => $company->id, 'status' => 'Active',
            'user_id' => $user->id, 'branch_id' => $branch->id, 'nik' => '3214025103010006',
            'contract_end_date' => '2027-10-25',
        ]);

        // NIK ada di halaman Identitas & Rekening, bukan Data Diri
        $this->actingAs($user)->get('/profile/pribadi')
            ->assertOk()
            ->assertDontSee('3214025103010006');

        $this->actingAs($user)->get('/profile/identitas')
            ->assertOk()
            ->assertSee('3214025103010006');

        // Akhir kontrak dan lokasi absen tidak lagi ditampilkan di halaman profil karyawan, meski punya izin
        $user->givePermissionTo(Permission::findOrCreate('employees.contract', 'web'));

        $this->actingAs($user)->get('/profile/karyawan')
            ->assertOk()
            ->assertDontSee('Akhir kontrak')
            ->assertDontSee('Lokasi absen');
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
