<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AttendanceLogExportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $permissions): User
    {
        $user = User::create(['name' => 'Admin', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $user->givePermissionTo(array_merge(['admin.access', 'data.all_branches'], $permissions));

        return $user;
    }

    public function test_export_requires_its_own_permission(): void
    {
        $this->actingAs($this->admin(['attendance.logs.view']))->get(route('admin.logs.export'))->assertForbidden();
    }

    public function test_export_downloads_xlsx_for_permitted_user(): void
    {
        $response = $this->actingAs($this->admin(['attendance.logs.view', 'attendance.logs.export']))
            ->get(route('admin.logs.export', ['from' => '2026-12-01', 'to' => '2026-12-05']));

        $response->assertOk();
        $response->assertHeader('content-disposition', 'attachment; filename=log-absensi-2026-12-01-2026-12-05.xlsx');
    }

    public function test_log_page_shows_export_button_only_with_permission(): void
    {
        $this->actingAs($this->admin(['attendance.logs.view']))->get(route('admin.logs.index'))
            ->assertDontSee(route('admin.logs.export'), false);

        $this->actingAs($this->admin(['attendance.logs.view', 'attendance.logs.export']))->get(route('admin.logs.index'))
            ->assertSee(route('admin.logs.export'), false);
    }
}
