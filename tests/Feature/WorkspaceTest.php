<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $name, Position $position): array
    {
        $user = User::factory()->create(['role' => User::ROLE_EMPLOYEE, 'email' => strtolower($name).'@example.test']);
        $user->syncRoles(['employee']);
        $company = Company::firstOrCreate(['code' => 'WS'], ['nama' => 'PT WS']);
        $employee = Employee::create([
            'employee_code' => $name, 'name' => $name, 'company_id' => $company->id, 'status' => 'Active',
            'user_id' => $user->id, 'position_id' => $position->id,
        ]);

        return [$user, $employee];
    }

    public function test_position_chain_decides_subordinates_task_and_worklog(): void
    {
        $director = Position::create(['name' => 'Direktur']);
        $head = Position::create(['name' => 'Head IT', 'parent_id' => $director->id]);
        $staff = Position::create(['name' => 'Staf IT', 'parent_id' => $head->id]);
        [$dirUser] = $this->person('Dira', $director);
        [$headUser, $headEmp] = $this->person('Hana', $head);
        [$staffUser, $staffEmp] = $this->person('Sari', $staff);

        // Direktur boleh memberi tugas ke Head IT dan Staf IT (tidak langsung)
        $this->actingAs($dirUser)->post('/workspace/tasks', ['title' => 'Migrasi server', 'assigned_to' => $staffEmp->id])->assertSessionHasNoErrors();
        $task = Task::first();
        $this->assertSame($staffEmp->id, $task->assigned_to);

        // Staf tidak punya bawahan, tidak boleh memberi tugas ke atasan
        $this->actingAs($staffUser)->post('/workspace/tasks', ['title' => 'x', 'assigned_to' => $headEmp->id])->assertSessionHasErrors('assigned_to');

        // Hanya penerima yang boleh mengubah status
        $this->actingAs($headUser)->patch("/workspace/tasks/{$task->id}", ['status' => 'done'])->assertForbidden();
        $this->actingAs($staffUser)->patch("/workspace/tasks/{$task->id}", ['status' => 'done']);
        $this->assertSame('done', $task->fresh()->status);

        // Jurnal: satu per hari, tanggal sama memperbarui
        $this->actingAs($staffUser)->post('/workspace/worklogs', ['work_date' => today()->toDateString(), 'activity' => 'A'])->assertSessionHasNoErrors();
        $this->actingAs($staffUser)->post('/workspace/worklogs', ['work_date' => today()->toDateString(), 'activity' => 'B', 'issue' => 'Macet', 'notes' => 'Besok lanjut']);
        $this->assertDatabaseCount('worklogs', 1);

        // Head IT melihat jurnal Staf di Tim; Staf tidak melihat Head
        // Organisasi karyawan hanya jabatan sendiri, atasan, dan bawahan; jurnal orang lain tidak tampil
        $this->actingAs($headUser)->get('/workspace/organization')->assertOk()->assertSee('Sari')->assertSee('Dira')->assertDontSee('Macet');
        $this->actingAs($staffUser)->get('/workspace/organization')->assertOk()->assertSee('Hana')->assertDontSee('Dira');
        $this->actingAs($staffUser)->get('/workspace/team')->assertNotFound();
        
    }

    private function reload(User $user): User
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return User::find($user->id);
    }

    public function test_each_action_needs_its_own_permission(): void
    {
        $head = Position::create(['name' => 'Head']);
        [$user, $emp] = $this->person('Rina', $head);
        $this->actingAs($user)->post('/workspace/worklogs', ['work_date' => today()->toDateString(), 'activity' => 'A']);
        $log = $emp->hasMany(\App\Models\Worklog::class)->first();

        $user->syncRoles([]);
        $user->givePermissionTo(['workspace.worklog.view', 'workspace.worklog.create']);
        $user = $this->reload($user);
        $this->actingAs($user)->get('/workspace/worklogs')->assertOk();
        $this->actingAs($user)->get("/workspace/worklogs/{$log->id}")->assertForbidden();   // tanpa detail
        $this->actingAs($user)->delete("/workspace/worklogs/{$log->id}")->assertForbidden(); // tanpa delete
        $this->actingAs($user)->post('/workspace/worklogs', ['work_date' => today()->toDateString(), 'activity' => 'B'])->assertForbidden(); // tanggal ada = edit
        $this->actingAs($user)->get('/workspace/organization')->assertForbidden();

        $user->givePermissionTo(['workspace.worklog.detail', 'workspace.worklog.delete']);
        $user = $this->reload($user);
        $this->actingAs($user)->get("/workspace/worklogs/{$log->id}")->assertOk();
        $this->actingAs($user)->delete("/workspace/worklogs/{$log->id}");
        $this->assertDatabaseCount('worklogs', 0);
    }

    public function test_admin_monitors_all_worklogs_and_tasks(): void
    {
        $pos = Position::create(['name' => 'Staf']);
        [$staff, $emp] = $this->person('Sari', $pos);
        $this->actingAs($staff)->post('/workspace/worklogs', ['work_date' => today()->toDateString(), 'activity' => 'Rapikan gudang', 'issue' => 'Rak rusak']);
        [, $other] = $this->person('Budi', $pos);

        $admin = User::factory()->create();
        $admin->syncRoles(['hr']);
        $this->actingAs($admin)->get('/admin/workspace/worklogs')->assertOk()->assertSee('Rapikan gudang')->assertSee('Rak rusak')->assertSee('1 karyawan belum mengisi');
        $this->actingAs($admin)->get('/admin/workspace/tasks')->assertOk();
        $this->actingAs($admin)->get('/admin/workspace/organization')->assertOk()->assertSee('Staf')->assertSee('Sari');
        $this->actingAs($admin)->get("/admin/workspace/employees/{$emp->id}")->assertOk()->assertSee('Sari');

        // Karyawan biasa tidak boleh
        $this->actingAs($staff)->get('/admin/workspace/worklogs')->assertForbidden();
    }

    public function test_features_are_on_home_and_pages_have_no_tabs(): void
    {
        [$user] = $this->person('Rina', Position::create(['name' => 'Staf']));

        // Fitur langsung di Home, tanpa menu perantara Ruang Kerja
        $this->actingAs($user)->get('/')->assertOk()->assertSee('Jurnal Kerja')->assertSee('Tugas')->assertSee('Organisasi')->assertDontSee('Ruang Kerja');
        $this->actingAs($user)->get('/workspace')->assertNotFound();
        $this->actingAs($user)->get('/workspace/worklogs')->assertOk()->assertSee('only light', false);

        $admin = User::factory()->create();
        $admin->syncRoles(['super_admin']);
        $this->actingAs($admin)->get('/dashboard')->assertRedirect('/admin/dashboard');
    }

    public function test_old_indonesian_urls_redirect_to_english_urls(): void
    {
        [$user] = $this->person('Rina', Position::create(['name' => 'Staf']));

        $this->actingAs($user)->get('/riwayat?period=2026-12')->assertRedirect('/history?period=2026-12');
        $this->actingAs($user)->get('/absen/foto/check_in')->assertRedirect('/attendance/photo/check_in');
        $this->actingAs($user)->get('/pengajuan')->assertRedirect('/requests');
        $this->actingAs($user)->get('/muslim-daily/doa-harian/doa-sehari-hari')->assertRedirect('/muslim-daily/daily-prayers/doa-sehari-hari');
    }

    public function test_position_cannot_be_its_own_ancestor(): void
    {
        $admin = User::factory()->create();
        $admin->syncRoles(['super_admin']);
        $a = Position::create(['name' => 'A']);
        $b = Position::create(['name' => 'B', 'parent_id' => $a->id]);

        $this->actingAs($admin)->put("/admin/positions/{$a->id}", ['name' => 'A', 'parent_id' => $b->id])->assertSessionHasErrors('parent_id');
    }
}
