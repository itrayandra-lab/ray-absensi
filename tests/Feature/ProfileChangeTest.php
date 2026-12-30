<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\ProfileChangeRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileChangeTest extends TestCase
{
    use RefreshDatabase;

    private function employeeUser(): array
    {
        $user = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $user->syncRoles(['employee']);
        $company = Company::create(['code' => 'LBS', 'nama' => 'LABCOS']);
        $branch = Branch::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $employee = Employee::create([
            'employee_code' => 'P200', 'name' => $user->name, 'company_id' => $company->id, 'status' => 'Active',
            'user_id' => $user->id, 'branch_id' => $branch->id, 'phone' => '081111111111', 'nik' => '3214025103010006',
        ]);

        return [$user, $employee];
    }

    private function hrUser(array $permissions = []): User
    {
        $hr = User::factory()->create();
        $hr->syncRoles([]);
        $hr->syncPermissions([]);
        $hr->givePermissionTo(['admin.access', ...($permissions ?: ['profil.approve', 'employees.sensitive'])]);

        return $hr;
    }

    public function test_user_request_does_not_change_data_until_hr_approves(): void
    {
        [$user, $employee] = $this->employeeUser();

        $this->actingAs($user)->post('/profile/personal/edit', ['phone' => '081222333444'])->assertRedirect(route('profile.personal'));

        $this->assertDatabaseHas('profile_change_requests', ['employee_id' => $employee->id, 'status' => 'pending']);
        $this->assertSame('081111111111', $employee->fresh()->phone);

        $request = ProfileChangeRequest::first();
        $this->assertSame(['phone' => '081222333444'], $request->changes); // NIK tidak berubah, tidak ikut diajukan

        $this->actingAs($this->hrUser())
            ->post(route('admin.profile-changes.approve', $request))
            ->assertSessionHasNoErrors();

        $this->assertSame('081222333444', $employee->fresh()->phone);
        $this->assertSame('approved', $request->fresh()->status);
    }

    public function test_second_pending_request_is_blocked(): void
    {
        [$user] = $this->employeeUser();

        $this->actingAs($user)->post('/profile/personal/edit', ['phone' => '081200000001']);
        $this->actingAs($user)->post('/profile/personal/edit', ['phone' => '081200000002'])
            ->assertSessionHas('error');

        $this->assertSame(1, ProfileChangeRequest::count());
    }

    public function test_unchanged_form_is_not_submitted(): void
    {
        [$user] = $this->employeeUser();

        $this->actingAs($user)->post('/profile/personal/edit', ['phone' => '081111111111'])
            ->assertSessionHas('error', 'Tidak ada data yang berubah.');

        $this->assertSame(0, ProfileChangeRequest::count());
    }

    public function test_employee_cannot_approve_their_own_request(): void
    {
        [$user] = $this->employeeUser();
        $this->actingAs($user)->post('/profile/personal/edit', ['phone' => '081200000003']);

        $this->actingAs($user)
            ->post(route('admin.profile-changes.approve', ProfileChangeRequest::first()))
            ->assertForbidden();
    }

    public function test_approver_without_sensitive_permission_cannot_approve_sensitive_change(): void
    {
        [$user, $employee] = $this->employeeUser();
        $this->actingAs($user)->post('/profile/identity/edit', ['nik' => '9999888877776666']);
        $request = ProfileChangeRequest::first();

        $approver = $this->hrUser(['profil.approve']);

        $response = $this->actingAs($approver)->post(route('admin.profile-changes.approve', $request));

        $response->assertForbidden();
        $this->assertSame('3214025103010006', $employee->fresh()->nik);
    }

    public function test_hr_list_hides_sensitive_values_without_permission(): void
    {
        [$user] = $this->employeeUser();
        $this->actingAs($user)->post('/profile/identity/edit', ['nik' => '9999888877776666']);

        $this->actingAs($this->hrUser(['profil.approve']))
            ->get('/admin/profile-changes')
            ->assertOk()
            ->assertDontSee('9999888877776666')
            ->assertSee('perlu izin');
    }

    public function test_profile_page_shows_pending_banner(): void
    {
        [$user] = $this->employeeUser();
        $this->actingAs($user)->post('/profile/employee/edit', ['join_date' => '2024-01-15']);

        $this->actingAs($user)->get('/profile/employee')
            ->assertOk()
            ->assertSee('menunggu persetujuan HR');
    }

    public function test_address_change_is_requested_and_shown_after_approval(): void
    {
        [$user, $employee] = $this->employeeUser();

        $this->actingAs($user)->post('/profile/personal/edit', [
            'citizen_address' => 'Jl. Merdeka No. 1, Bandung',
            'residential_address' => 'Jl. Sudirman No. 2, Jakarta',
            'postal_code' => '40111',
        ])->assertRedirect(route('profile.personal'));

        $request = ProfileChangeRequest::first();
        $this->assertSame('Jl. Merdeka No. 1, Bandung', $request->changes['citizen_address']);
        $this->assertNull($employee->fresh()->citizen_address);

        $this->actingAs($this->hrUser())->post(route('admin.profile-changes.approve', $request));
        $this->assertSame('approved', $request->fresh()->status);
        $this->assertSame('Jl. Sudirman No. 2, Jakarta', $employee->fresh()->residential_address);

        // Relasi employee di objek user sudah ter-cache dari request sebelumnya, jadi muat ulang
        $user = $user->fresh();
        $this->actingAs($user)->get('/profile/personal')
            ->assertOk()
            ->assertSee('Jl. Sudirman No. 2, Jakarta')
            ->assertSee('40111');
    }

    public function test_hr_list_is_a_table_with_search_and_status_filter(): void
    {
        [$user, $employee] = $this->employeeUser();
        $this->actingAs($user)->post('/profile/personal/edit', ['phone' => '081200000007']);
        $this->actingAs($user)->post('/profile/identity/edit', ['npwp' => '1234567890123456']);

        $hr = $this->hrUser();

        // Default: hanya yang menunggu persetujuan, bentuk tabel
        $this->actingAs($hr)->get('/admin/profile-changes')
            ->assertOk()
            ->assertSee('table-modern', false)
            ->assertSee('081200000007')
            ->assertSee('Menunggu persetujuan');

        // Pencarian nama karyawan
        $this->actingAs($hr)->get('/admin/profile-changes?q=TidakAdaOrangIni')
            ->assertOk()
            ->assertDontSee('081200000007')
            ->assertSee('Data tidak ditemukan');

        // Filter bagian identitas menyembunyikan pengajuan pribadi
        $this->actingAs($hr)->get('/admin/profile-changes?section=identitas')
            ->assertOk()
            ->assertDontSee('081200000007');

        // Setelah disetujui: tidak lagi di antrean pending, tampil di filter Disetujui
        $request = ProfileChangeRequest::where('section', 'pribadi')->first();
        $this->actingAs($hr)->post(route('admin.profile-changes.approve', $request));

        $this->actingAs($hr)->get('/admin/profile-changes?status=approved')
            ->assertOk()
            ->assertSee('Disetujui')
            ->assertSee('081200000007');
        $this->actingAs($hr)->get('/admin/profile-changes')
            ->assertDontSee('081200000007');
    }
}
