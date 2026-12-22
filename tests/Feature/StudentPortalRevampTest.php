<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentPortalRevampTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_revamped_student_beranda_and_menu_routes_render_cleanly(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();

        $this->actingAs($siswa)
            ->get(route('student.home'))
            ->assertOk()
            ->assertSee('Menu')
            ->assertSee('Jadwal')
            ->assertSee('Materi')
            ->assertSee('Tugas')
            ->assertSee('Ujian CBT')
            ->assertSee('Presensi')
            ->assertSee('Nilai')
            ->assertSee('Remedial')
            ->assertSee('Forum')
            ->assertSee('Portofolio');

        $this->actingAs($siswa)
            ->get(route('student.schedule'))
            ->assertOk()
            ->assertSee('Jadwal Pelajaran')
            ->assertSee('Senin');

        $this->actingAs($siswa)
            ->get(route('student.attendance.index'))
            ->assertOk()
            ->assertSee('Check-in masuk sekolah')
            ->assertSee('Check-out pulang')
            ->assertSee('Presensi mapel');

        $this->actingAs($siswa)
            ->get(route('student.courses.index', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee('Semua tugas teori');

        $this->actingAs($siswa)
            ->get(route('student.courses.index', ['tab' => 'forum']))
            ->assertOk()
            ->assertSee('Forum tanya jawab kelas');

        $this->actingAs($siswa)
            ->get(route('student.portfolio', ['tab' => 'nilai']))
            ->assertOk()
            ->assertSee('Grafik Kenaikan Nilai')
            ->assertSee('Arsip nilai per semester');
    }
}
