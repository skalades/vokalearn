<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\RaportLegerImportService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentNisNisnLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);
        app(RaportLegerImportService::class)->importToDatabase(base_path('RAPORT FINAL.xlsx'), $school);
    }

    public function test_student_can_login_with_nisn_nis_or_email(): void
    {
        $afra = Student::where('nisn', '0077127165')->firstOrFail();

        // Login with NISN
        $this->post(route('login.post'), [
            'email' => '0077127165',
            'password' => 'password',
        ])->assertRedirect(route('student.home'));
        $this->assertAuthenticatedAs($afra->user);
        $this->post(route('logout'));

        // Login with NIS (with stray whitespace)
        $this->post(route('login.post'), [
            'email' => '  232410476  ',
            'password' => 'password',
        ])->assertRedirect(route('student.home'));
        $this->assertAuthenticatedAs($afra->user);
        $this->post(route('logout'));

        // Fallback: login with email still works
        $this->post(route('login.post'), [
            'email' => $afra->user->email,
            'password' => 'password',
        ])->assertRedirect(route('student.home'));
        $this->assertAuthenticatedAs($afra->user);
    }

    public function test_student_login_rejects_wrong_password_and_invalid_identifier(): void
    {
        $this->from(route('login'))
            ->post(route('login.post'), [
                'email' => '0077127165',
                'password' => 'salah123',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->from(route('login'))
            ->post(route('login.post'), [
                'email' => 'bukan email!',
                'password' => 'password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_duplicate_nis_across_different_schools_matches_correct_password_account(): void
    {
        $schoolA = School::where('npsn', '20209203')->firstOrFail();
        $schoolB = School::create([
            'name' => 'SMK Negeri Contoh Lain',
            'npsn' => '20299999',
            'slug' => 'smkn-contoh-lain',
            'is_active' => true,
        ]);

        $majorB = $schoolB->majors()->create([
            'code' => 'TKJ',
            'name' => 'Teknik Komputer',
            'program_duration_years' => 3,
        ]);

        $userB = User::create([
            'school_id' => $schoolB->id,
            'name' => 'Siswa Sekolah B',
            'email' => 'siswa.b@contoh.id',
            'password' => Hash::make('rahasia-b'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        Student::withoutGlobalScopes()->create([
            'school_id' => $schoolB->id,
            'user_id' => $userB->id,
            'major_id' => $majorB->id,
            'nis' => '232410476', // Same NIS as Afra in school A
            'nisn' => '9999999991',
            'entry_year' => 2023,
            'status' => 'aktif',
        ]);

        $this->post(route('login.post'), [
            'email' => '232410476',
            'password' => 'rahasia-b',
        ])->assertRedirect(route('student.home'));

        $this->assertAuthenticatedAs($userB);
        $this->assertNotSame($schoolA->id, $userB->school_id);
    }

    public function test_teacher_still_logs_in_with_email(): void
    {
        $teacher = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();

        $this->post(route('login.post'), [
            'email' => 'herdi@smkn2garut.vokalearn.id',
            'password' => 'password',
        ])->assertRedirect(route($teacher->dashboardRouteName()));

        $this->assertAuthenticatedAs($teacher);
    }
}
