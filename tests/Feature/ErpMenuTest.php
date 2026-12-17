<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ErpMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_erp_menu_is_shown_only_with_permission(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $company = Company::create(['code' => 'HMR', 'nama' => 'PT Humora']);
        $branch = Branch::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
        Employee::create([
            'employee_code' => 'K006', 'name' => $user->name, 'company_id' => $company->id, 'status' => 'Active',
            'user_id' => $user->id, 'branch_id' => $branch->id, 'work_schedule_id' => $schedule->id,
        ]);

        $this->actingAs($user)->get(route('home'))->assertDontSee('https://erp.lunaray.id/portal/auth/sso/redirect', false);

        $user->givePermissionTo(Permission::findOrCreate('erp.view', 'web'));

        $this->actingAs($user)->get(route('home'))
            ->assertSee('https://erp.lunaray.id/portal/auth/sso/redirect', false)
            ->assertSee('brand/favicon-lunaray.png', false);
    }
}
