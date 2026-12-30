<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\WhatsappVerification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WhatsappVerificationAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_see_whatsapp_verification_list(): void
    {
        Role::findOrCreate(User::ROLE_SUPER_ADMIN, 'web');
        $admin = User::factory()->create();
        $admin->syncRoles([User::ROLE_SUPER_ADMIN]);
        $perm = Permission::findOrCreate('users.manage', 'web');
        Permission::findOrCreate('admin.access', 'web');
        $admin->givePermissionTo(['users.manage', 'admin.access']);

        $user = User::factory()->create(['name' => 'Budi']);
        $company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $branch = Branch::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $employee = Employee::create([
            'employee_code' => '12221436', 'name' => 'Budi', 'company_id' => $company->id,
            'branch_id' => $branch->id, 'status' => 'Active', 'user_id' => $user->id, 'phone' => '081329995238',
        ]);
        WhatsappVerification::create([
            'user_id' => $user->id, 'employee_id' => $employee->id,
            'phone' => '081329995238', 'verified_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.whatsapp-verifications.index'))
            ->assertOk()
            ->assertSee('Verifikasi WhatsApp')
            ->assertSee('081329995238')
            ->assertSee('12221436');
    }
}
