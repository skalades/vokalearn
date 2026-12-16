<?php

namespace Tests\Feature;

use App\Models\CourseClass;
use App\Models\School;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentCourseMobileUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_course_show_renders_single_focus_stepper_without_duplicate_mobile_topbar(): void
    {
        $school = School::where('npsn', '20209203')->firstOrFail();
        app(TenantContext::class)->setSchool($school);

        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        $courseClass = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))
            ->with('modules.materials')
            ->firstOrFail();

        $response = $this->actingAs($siswa)->get(route('student.courses.show', $courseClass));

        $response->assertOk()
            ->assertSee('Bab 1')
            ->assertSee('Daftar Bab &amp; Materi', false)
            ->assertSee('Sebelumnya')
            ->assertSee('Berikutnya')
            ->assertSee('Forum Diskusi Kelas')
            ->assertDontSee('VokaLearn Siswa');

        $firstMaterial = $courseClass->modules->first()->materials->first();
        $this->actingAs($siswa)
            ->post(route('student.materials.complete', $firstMaterial))
            ->assertRedirect()
            ->assertSessionHas('success');
    }
}
