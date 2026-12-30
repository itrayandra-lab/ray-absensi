<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * CREATE USER ke SSO Raycorp menyatu di form "Simpan akses" Pengguna & Akses:
 * nama, employee_id/username (= ID karyawan), dan email otomatis (kosong =>
 * {id_karyawan}@rayandra.com); admin cukup isi password dan centang buat SSO.
 */
class SsoUserCreateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.ssoraycorp.api_base_url' => 'https://ssoraycorp.test',
            'services.ssoraycorp.api_client_id' => 'test-client',
            'services.ssoraycorp.api_client_secret' => 'test-secret',
        ]);
        Role::findOrCreate(User::ROLE_EMPLOYEE, 'web');
    }

    private function admin(): User
    {
        $admin = User::create(['name' => 'HR', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        foreach (['admin.access', 'users.manage'] as $name) {
            Permission::findOrCreate($name, 'web');
            $admin->givePermissionTo($name);
        }

        return $admin;
    }

    /** Akun lokal hasil pembuatan karyawan: username = ID karyawan, email kosong, tanpa sso_sub. */
    private function employeeUser(string $code = '14020', ?string $employeeEmail = null): User
    {
        $user = User::create(['name' => 'Budi Santoso', 'password' => 'password-lokal', 'role' => User::ROLE_EMPLOYEE, 'username' => $code]);
        $company = Company::firstOrCreate(['code' => 'AAA'], ['nama' => 'PT A']);
        $branch = Branch::firstOrCreate(['name' => 'Kantor A'], ['company_id' => $company->id, 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        Employee::create(['employee_code' => $code, 'name' => 'Budi Santoso', 'company_id' => $company->id, 'branch_id' => $branch->id, 'status' => 'Active', 'user_id' => $user->id, 'email' => $employeeEmail]);

        return $user;
    }

    private function payload(array $extra = []): array
    {
        return array_merge([
            'roles' => [User::ROLE_EMPLOYEE],
            'branch_id' => '',
            'create_sso' => '1',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ], $extra);
    }

    private function createdResponse(): array
    {
        return [
            'message' => 'User created successfully.',
            'data' => [
                'id' => 123,
                'uuid' => 'uuid-budi-123',
                'name' => 'Budi Santoso',
                'username' => '14020',
                'employee_id' => '14020',
                'email' => '14020@rayandra.com',
                'status' => 'active',
                'roles' => ['general-employee'],
                'created_via_oauth_client_id' => 'test-client',
                'source_app' => 'Humora',
            ],
        ];
    }

    public function test_password_in_main_form_creates_sso_user_with_auto_fields(): void
    {
        Http::fake(['ssoraycorp.test/api/users' => Http::response($this->createdResponse(), 201)]);
        $user = $this->employeeUser();

        $this->actingAs($this->admin())
            ->put(route('admin.users.update', $user), $this->payload())
            ->assertRedirect(route('admin.users.edit', $user))
            ->assertSessionHas('status');

        Http::assertSent(function ($request) {
            return $request->url() === 'https://ssoraycorp.test/api/users'
                && $request->method() === 'POST'
                && ($request->header('X-Client-Id')[0] ?? null) === 'test-client'
                && ($request->header('X-Client-Secret')[0] ?? null) === 'test-secret'
                && $request['name'] === 'Budi Santoso'
                && $request['employee_id'] === '14020'
                && $request['email'] === '14020@rayandra.com' // tidak ada email: dibuat otomatis
                && $request['password'] === 'secret-password'
                && ! array_key_exists('username', $request->data()) // otomatis = employee_id di server
                && ! array_key_exists('is_admin', $request->data())
                && ! array_key_exists('status', $request->data())
                && ! array_key_exists('roles', $request->data());
        });

        $fresh = $user->fresh();
        $this->assertSame('uuid-budi-123', $fresh->sso_sub);
        $this->assertSame('14020@rayandra.com', $fresh->email);
        // Password yang diisi memperbarui password lokal sekaligus membuat akun SSO.
        $this->assertTrue(Hash::check('secret-password', $fresh->password));
    }

    public function test_existing_employee_email_is_used_instead_of_the_generated_one(): void
    {
        Http::fake(['ssoraycorp.test/api/users' => Http::response($this->createdResponse(), 201)]);
        $user = $this->employeeUser(employeeEmail: 'budi@kantor.id');

        $this->actingAs($this->admin())
            ->put(route('admin.users.update', $user), $this->payload())
            ->assertSessionHas('status');

        Http::assertSent(fn ($request) => $request['email'] === 'budi@kantor.id');
        $this->assertSame('budi@kantor.id', $user->fresh()->email);
    }

    public function test_without_create_sso_checkbox_password_only_resets_local_password(): void
    {
        Http::fake();
        $user = $this->employeeUser();

        $this->actingAs($this->admin())
            ->put(route('admin.users.update', $user), $this->payload(['create_sso' => '0', 'password' => 'baru-lokal-123', 'password_confirmation' => 'baru-lokal-123']))
            ->assertRedirect(route('admin.users.index'));

        Http::assertNothingSent();
        $this->assertTrue(Hash::check('baru-lokal-123', $user->fresh()->password));
        $this->assertNull($user->fresh()->sso_sub);
    }

    public function test_duplicate_in_sso_is_treated_as_already_registered_and_access_still_saved(): void
    {
        Http::fake(['ssoraycorp.test/api/users' => Http::response([
            'message' => 'The given data was invalid.',
            'errors' => ['email' => ['The email has already been taken.']],
        ], 422)]);
        $user = $this->employeeUser();

        $this->actingAs($this->admin())
            ->put(route('admin.users.update', $user), $this->payload())
            ->assertRedirect(route('admin.users.edit', $user))
            ->assertSessionHas('warning');

        $this->assertNull($user->fresh()->sso_sub);
        // Password lokal tetap diperbarui; yang tidak ditimpa adalah password SSO lama di server SSO.
        $this->assertTrue(Hash::check('secret-password', $user->fresh()->password));
        Http::assertSentCount(1);
    }

    public function test_422_from_sso_shows_field_errors_and_saves_nothing(): void
    {
        Http::fake(['ssoraycorp.test/api/users' => Http::response([
            'errors' => ['name' => ['The name field is required.']],
        ], 422)]);
        $user = $this->employeeUser();

        $this->actingAs($this->admin())
            ->put(route('admin.users.update', $user), $this->payload(['roles' => []]))
            ->assertSessionHasErrors('name');

        Http::assertSentCount(1);
        $this->assertTrue($user->fresh()->hasRole(User::ROLE_EMPLOYEE)); // role lama tidak tersentuh
    }

    public function test_401_is_not_retried_and_nothing_is_saved(): void
    {
        Http::fake(['ssoraycorp.test/api/users' => Http::response(['message' => 'Unauthenticated.'], 401)]);
        $user = $this->employeeUser();

        $this->actingAs($this->admin())
            ->put(route('admin.users.update', $user), $this->payload(['roles' => []]))
            ->assertSessionHas('error');

        Http::assertSentCount(1);
        $this->assertTrue($user->fresh()->hasRole(User::ROLE_EMPLOYEE));
        $this->assertTrue(Hash::check('password-lokal', $user->fresh()->password));
    }

    public function test_5xx_is_retried_with_backoff_then_succeeds(): void
    {
        Http::fake(['ssoraycorp.test/api/users' => Http::sequence()
            ->push(['message' => 'Server Error'], 500)
            ->push(['message' => 'Server Error'], 503)
            ->push($this->createdResponse(), 201)]);
        $user = $this->employeeUser();

        $this->actingAs($this->admin())
            ->put(route('admin.users.update', $user), $this->payload())
            ->assertSessionHas('status');

        Http::assertSentCount(3);
        $this->assertSame('uuid-budi-123', $user->fresh()->sso_sub);
    }

    public function test_create_sso_checked_without_password_or_short_password_never_reaches_sso(): void
    {
        Http::fake();
        $user = $this->employeeUser();

        $this->actingAs($this->admin())
            ->put(route('admin.users.update', $user), $this->payload(['password' => '', 'password_confirmation' => '']))
            ->assertSessionHasErrors('password');

        $this->actingAs($this->admin())
            ->put(route('admin.users.update', $user), $this->payload(['password' => 'pendek', 'password_confirmation' => 'pendek']))
            ->assertSessionHasErrors('password');

        Http::assertNothingSent();
    }

    public function test_edit_page_shows_merged_sso_option_inside_reset_password_section(): void
    {
        $user = $this->employeeUser();

        $this->actingAs($this->admin())
            ->get(route('admin.users.edit', $user))
            ->assertOk()
            ->assertSee('Buat akun SSO Raycorp dengan password ini')
            ->assertSee('14020@rayandra.com')
            ->assertSee('Membuat akun SSO...', false)
            ->assertSee('animate-spin', false)
            ->assertDontSee('admin/users/'.$user->id.'/sso', false);

        $user->forceFill(['sso_sub' => 'uuid-budi-123'])->save();

        $this->actingAs($this->admin())
            ->get(route('admin.users.edit', $user))
            ->assertOk()
            ->assertSee('Sudah terhubung ke SSO Raycorp')
            ->assertDontSee('Buat akun SSO Raycorp dengan password ini');
    }
}
