<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AkunKontakTest extends TestCase
{
    use RefreshDatabase;

    private function employee(string $name, array $extra = []): array
    {
        $user = User::factory()->create(['role' => User::ROLE_EMPLOYEE, 'email' => strtolower(str_replace(' ', '', $name)).'@example.test']);
        $user->syncRoles(['employee']);
        $company = Company::firstOrCreate(['code' => 'LBS'], ['nama' => 'LABCOS']);
        $branch = Branch::firstOrCreate(['name' => 'Kantor'], ['latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $employee = Employee::create(array_merge([
            'employee_code' => 'K'.random_int(1000, 9999), 'name' => $name, 'company_id' => $company->id, 'status' => 'Active',
            'user_id' => $user->id, 'branch_id' => $branch->id, 'phone' => '081234567890', 'email' => $user->email,
            'nik' => '3214025103010006',
        ], $extra));

        return [$user, $employee];
    }

    public function test_contact_directory_shows_only_name_phone_and_email(): void
    {
        [$viewer] = $this->employee('Budi Viewer');
        $this->employee('Siti Target');

        $this->actingAs($viewer)->get('/contacts')
            ->assertOk()
            ->assertSee('Siti Target')
            ->assertSee('081234567890')
            ->assertSee('sititarget@example.test')
            ->assertDontSee('3214025103010006');
    }

    public function test_contact_directory_requires_permission(): void
    {
        [$user] = $this->employee('Andi Tanpa Izin');
        $user->syncRoles([]);
        $user->syncPermissions([]);

        $this->actingAs($user)->get('/contacts')->assertForbidden();
    }

    public function test_user_can_request_password_reset_for_own_email(): void
    {
        Notification::fake();
        [$user] = $this->employee('Rina Reset');

        $this->actingAs($user)->post(route('profile.password-reset'))
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_password_reset_without_email_is_rejected(): void
    {
        Notification::fake();
        [$user] = $this->employee('Tono Tanpa Email', ['email' => null]);
        $user->update(['email' => null]);

        $this->actingAs($user)->post(route('profile.password-reset'))
            ->assertSessionHas('error');

        Notification::assertNothingSent();
    }
}
