<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AssessmentTest extends TestCase
{
    use RefreshDatabase;

    private function manager(): User
    {
        $user = User::create(['name' => 'HR', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        Permission::findOrCreate('assessments.manage', 'web');
        $user->givePermissionTo(['admin.access', 'assessments.manage']);

        return $user;
    }

    private function employeeWithUser(string $code = 'K001'): Employee
    {
        $user = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        return Employee::create([
            'employee_code' => $code, 'name' => $user->name, 'email' => $user->email,
            'status' => 'Active', 'user_id' => $user->id,
        ]);
    }

    public function test_admin_can_add_multiple_assessments_with_links_for_one_employee(): void
    {
        $employee = $this->employeeWithUser();

        $this->actingAs($this->manager())
            ->post(route('admin.assessments.store'), [
                'employee_id' => $employee->id, 'title' => 'Penilaian Q1', 'score' => 85.5,
                'link' => 'https://example.com/q1', 'assessed_at' => '2026-03-31',
            ])->assertRedirect(route('admin.assessments.index'));

        $this->actingAs($this->manager())
            ->post(route('admin.assessments.store'), [
                'employee_id' => $employee->id, 'title' => 'Penilaian Q2', 'score' => 90,
                'link' => 'https://example.com/q2', 'assessed_at' => '2026-06-30',
            ])->assertRedirect(route('admin.assessments.index'));

        $this->assertSame(2, $employee->assessments()->count());
        $this->assertSame('https://example.com/q1', $employee->assessments()->orderBy('id')->first()->link);
    }

    public function test_admin_can_add_assessment_without_score(): void
    {
        $employee = $this->employeeWithUser();

        // Nilai tidak wajib: field kosong/hilang tersimpan null (bukan 0)
        $this->actingAs($this->manager())->post(route('admin.assessments.store'), [
            'employee_id' => $employee->id, 'title' => 'Tanpa Nilai', 'score' => '',
            'link' => 'https://example.com/tanpa-nilai',
        ])->assertRedirect(route('admin.assessments.index'));

        $this->assertNull(Assessment::firstOrFail()->score);

        // Di detail karyawan, bagian Nilai yang kosong tidak ditampilkan sama sekali
        $this->actingAs($employee->user)->get(route('assessments.show', Assessment::firstOrFail()))
            ->assertOk()
            ->assertDontSee('Belum ada nilai')
            ->assertDontSee('>Nilai<', false);
    }

    public function test_admin_assessment_link_must_be_valid_url(): void
    {
        $employee = $this->employeeWithUser();

        $this->actingAs($this->manager())->post(route('admin.assessments.store'), [
            'employee_id' => $employee->id, 'title' => 'Q1', 'link' => 'bukan-url',
        ])->assertSessionHasErrors('link');

        $this->assertSame(0, Assessment::count());
    }

    public function test_employee_sees_only_own_assessments(): void
    {
        $employee = $this->employeeWithUser();
        $other = $this->employeeWithUser('K002');

        Assessment::create(['employee_id' => $employee->id, 'title' => 'Milik Saya', 'score' => 88, 'link' => 'https://example.com/mine']);
        Assessment::create(['employee_id' => $employee->id, 'title' => 'Profil Individu']); // tanpa nilai/tanggal/catatan
        Assessment::create(['employee_id' => $other->id, 'title' => 'Milik Orang Lain', 'score' => 70]);

        $mine = Assessment::where('title', 'Milik Saya')->firstOrFail();

        // Daftar tampil sebagai kartu yang bisa diklik ke detail (bukan tabel, link URL ada di detail)
        $this->actingAs($employee->user)->get(route('assessments.index'))
            ->assertOk()
            ->assertSee('Milik Saya')
            ->assertSee('Profil Individu')
            ->assertDontSee('Belum ada nilai')
            ->assertSee('nilai assessment tercatat')
            ->assertSee('Rata-rata 88')
            ->assertSee(route('assessments.show', $mine), false)
            ->assertDontSee('https://example.com/mine', false)
            ->assertDontSee('Milik Orang Lain');

        $this->actingAs($employee->user)->get(route('assessments.show', $mine))
            ->assertOk()
            ->assertSee('Milik Saya')
            ->assertSee('https://example.com/mine', false);

        $otherAssessment = Assessment::where('title', 'Milik Orang Lain')->firstOrFail();
        $this->actingAs($employee->user)->get(route('assessments.show', $otherAssessment))->assertNotFound();

        $this->actingAs($employee->user)->get(route('admin.assessments.index'))->assertForbidden();
    }

    public function test_admin_can_update_and_delete_assessment(): void
    {
        $employee = $this->employeeWithUser();
        $assessment = Assessment::create(['employee_id' => $employee->id, 'title' => 'Q1', 'score' => 80]);

        $this->actingAs($this->manager())->put(route('admin.assessments.update', $assessment), [
            'employee_id' => $employee->id, 'title' => 'Q1 Revisi', 'score' => 95,
            'link' => 'https://example.com/revisi',
        ])->assertRedirect(route('admin.assessments.index'));

        $this->assertSame('Q1 Revisi', $assessment->fresh()->title);
        $this->assertSame('95.00', $assessment->fresh()->score);

        $this->actingAs($this->manager())->delete(route('admin.assessments.destroy', $assessment))
            ->assertRedirect(route('admin.assessments.index'));
        $this->assertSame(0, Assessment::count());
    }
}
