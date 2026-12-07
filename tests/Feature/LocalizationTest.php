<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_locale_is_indonesian_with_translated_framework_messages(): void
    {
        $this->assertSame('id', app()->getLocale());
        $this->assertStringContainsString('tidak sesuai', trans('auth.failed'));
        $this->assertNotSame('Forbidden', __('Forbidden'));
    }

    public function test_validation_messages_and_attributes_are_indonesian(): void
    {
        $validator = validator(['email' => ''], ['email' => 'required']);
        $this->assertSame('Email wajib diisi.', $validator->errors()->first('email'));
    }

    public function test_status_labels_follow_standard_mapping(): void
    {
        $this->assertSame('Aktif', __('humora.status.employee.Active'));
        $this->assertSame('Resign', __('humora.status.employee.Resigned'));
        $this->assertSame('Diberhentikan', __('humora.status.employee.Terminated'));
        $this->assertSame('Menunggu persetujuan', __('humora.status.approval.pending'));
        $this->assertSame('Alpa', __('humora.status.attendance.absent'));
    }

    public function test_login_page_uses_humora_copy(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Selamat datang!')
            ->assertSee('Login untuk mengakses akun Humora Anda.')
            ->assertSee('Butuh bantuan? Hubungi HR atau Admin.');
    }

    public function test_wrong_login_shows_indonesian_error(): void
    {
        User::create(['name' => 'X', 'email' => 'x@t.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);

        $this->post(route('login'), ['login' => 'x@t.id', 'password' => 'salah'])
            ->assertSessionHasErrors(['login' => 'ID karyawan, email, atau password tidak sesuai.']);
    }
}
