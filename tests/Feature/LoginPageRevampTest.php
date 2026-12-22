<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginPageRevampTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_modular_accessible_structure_without_inline_script(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertSee('Masuk ke Portal')
            ->assertSee('NIS / NISN atau Email Sekolah')
            ->assertSee('Kata Sandi')
            ->assertSee('Ingat sesi saya')
            ->assertSee('Kendala masuk?')
            ->assertSee('Masuk VokaLearn')
            ->assertSee('bg-[#0B2D5C]', false)
            ->assertSee('bg-[#F3F6FB]', false)
            ->assertSee('vokalearn-logo.png', false)
            ->assertSee('id="vl-pillar-spotlight"', false)
            ->assertSee('data-pillar-tab="0"', false)
            ->assertSee('data-pillar-tab="3"', false)
            ->assertSee('Verifikasi QR E-Sertifikat &amp; Rapor', false)
            ->assertSee('30% Teori / 70% Praktik')
            ->assertSee('id="login-error-summary"', false)
            ->assertSee('id="caps-lock-warning"', false)
            ->assertSee('id="login-help-panel"', false)
            ->assertDontSee('Kubus 3D')
            ->assertDontSee('toggle-3d-motion', false)
            ->assertDontSee('Akun Demo Lokal')
            ->assertDontSee('togglePasswordBtn', false);
    }

    public function test_failed_validation_shows_focusable_error_summary_and_preserves_email(): void
    {
        $response = $this->from(route('login'))
            ->followingRedirects()
            ->post(route('login.post'), [
                'email' => 'bukan email!',
                'password' => '',
            ]);

        $response->assertOk()
            ->assertSee('data-focus-on-load="true"', false)
            ->assertSee('Masukkan NIS/NISN siswa (tanpa spasi) atau alamat email sekolah yang valid.')
            ->assertSee('Masukkan kata sandi akun Anda.')
            ->assertSee('value="bukan email!"', false);
    }

    public function test_login_trims_email_whitespace_and_authenticates_valid_user(): void
    {
        $this->seed();
        $student = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();

        $response = $this->post(route('login.post'), [
            'email' => '  siswa@smkn2garut.vokalearn.id  ',
            'password' => 'password',
        ]);

        $response->assertRedirect(route($student->dashboardRouteName()));
        $this->assertAuthenticatedAs($student);
    }
}
