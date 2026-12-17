<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use App\Services\AttendanceReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Pengaturan tanggal cut-off dari menu Cut-off Payroll. */
class CutoffSettingTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $permissions): User
    {
        $company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $branch = Branch::create(['company_id' => $company->id, 'name' => 'Kantor A', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $user = User::create(['name' => 'Admin', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE, 'branch_id' => $branch->id]);
        foreach (array_merge(['admin.access'], $permissions) as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $user->givePermissionTo(array_merge(['admin.access'], $permissions));

        return $user;
    }

    public function test_user_without_permission_cannot_open_or_change_cutoff(): void
    {
        $admin = $this->admin([]);

        $this->actingAs($admin)->get(route('admin.settings.cutoff.index'))->assertForbidden();
        $this->actingAs($admin)->put(route('admin.settings.cutoff.update'), ['cutoff_day' => 20])->assertForbidden();

        $this->assertSame(25, AppSetting::cutoffDay());
    }

    public function test_user_with_permission_changes_cutoff_and_reminder_follows(): void
    {
        $admin = $this->admin(['settings.cutoff']);

        $this->actingAs($admin)->get(route('admin.settings.cutoff.index'))->assertOk();
        $this->actingAs($admin)->put(route('admin.settings.cutoff.update'), ['cutoff_day' => 20])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(20, AppSetting::cutoffDay());
        $this->assertSame('2026-12-20', AttendanceReminderService::nextCutoff(Carbon::parse('2026-12-04'))->toDateString());
        $this->assertSame('2026-11-20', AttendanceReminderService::lastCutoff(Carbon::parse('2026-12-04'))->toDateString());
    }

    public function test_cutoff_must_be_between_1_and_28(): void
    {
        $admin = $this->admin(['settings.cutoff']);

        $this->actingAs($admin)->put(route('admin.settings.cutoff.update'), ['cutoff_day' => 29])->assertSessionHasErrors('cutoff_day');
        $this->actingAs($admin)->put(route('admin.settings.cutoff.update'), ['cutoff_day' => 0])->assertSessionHasErrors('cutoff_day');

        $this->assertSame(25, AppSetting::cutoffDay());
    }
}
