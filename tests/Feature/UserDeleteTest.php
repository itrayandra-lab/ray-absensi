<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $role, array $permissions = []): User
    {
        $user = User::factory()->create();
        $user->syncRoles([$role]);
        $user->givePermissionTo($permissions);

        return $user;
    }

    public function test_super_admin_can_delete_user_and_employee_stays_unlinked(): void
    {
        $super = $this->admin('super_admin');
        $target = User::factory()->create();
        $company = Company::create(['code' => 'LBS', 'nama' => 'LABCOS']);
        $employee = Employee::create([
            'employee_code' => 'U1', 'name' => 'Target', 'company_id' => $company->id, 'status' => 'Active', 'user_id' => $target->id,
        ]);

        $this->actingAs($super)->delete(route('admin.users.destroy', $target))->assertRedirect(route('admin.users.index'));

        $this->assertNull(User::find($target->id));
        $this->assertNotNull(Employee::find($employee->id));
        $this->assertNull($employee->fresh()->user_id);
    }

    public function test_user_without_delete_permission_is_forbidden(): void
    {
        $hr = $this->admin('hr');
        $target = User::factory()->create();

        $this->actingAs($hr)->delete(route('admin.users.destroy', $target))->assertForbidden();
        $this->assertNotNull(User::find($target->id));
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $super = $this->admin('super_admin');

        $this->actingAs($super)->delete(route('admin.users.destroy', $super))->assertForbidden();
        $this->assertNotNull(User::find($super->id));
    }

    public function test_non_super_admin_cannot_delete_super_admin(): void
    {
        $manager = $this->admin('hr', ['users.delete']);
        $superTarget = $this->admin('super_admin');

        $this->actingAs($manager)->delete(route('admin.users.destroy', $superTarget))->assertForbidden();
        $this->assertNotNull(User::find($superTarget->id));
    }

    public function test_delete_permission_is_granted_to_super_admin_only_by_default(): void
    {
        $this->assertTrue($this->admin('super_admin')->can('users.delete'));
        $this->assertFalse($this->admin('hr')->can('users.delete'));
    }
}
