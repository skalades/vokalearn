<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\ClassSchedule;
use App\Models\CourseClass;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicPromotionService
{
    public function __construct(protected AuditService $audit) {}

    /**
     * Promote or graduate students from $sourceClass to $targetClass (or mark Alumni)
     * honoring 3-year (10-12) vs 4-year (10-13) major duration.
     *
     * @param  array<int, string>  $decisions  Map of [student_id => 'naik_kelas'|'tinggal_kelas'|'lulus'|'mutasi']
     */
    public function processClassPromotion(
        AcademicYear $targetYear,
        SchoolClass $sourceClass,
        ?SchoolClass $targetClass,
        array $decisions
    ): array {
        $major = $sourceClass->major;
        $maxGrade = $major->maxGradeLevel();
        $isTerminalGrade = (int) $sourceClass->grade_level >= $maxGrade;

        $summary = ['promoted' => 0, 'retained' => 0, 'graduated' => 0, 'mutated' => 0];

        DB::transaction(function () use ($targetYear, $sourceClass, $targetClass, $decisions, $isTerminalGrade, &$summary) {
            $students = Student::where('current_class_id', $sourceClass->id)
                ->where('status', 'aktif')
                ->get();

            foreach ($students as $student) {
                $decision = $decisions[$student->id] ?? ($isTerminalGrade ? 'lulus' : 'naik_kelas');

                if ($decision === 'naik_kelas' && $isTerminalGrade) {
                    $decision = 'lulus';
                }

                if ($decision === 'naik_kelas') {
                    if (! $targetClass) {
                        throw ValidationException::withMessages([
                            'target_class_id' => "Kelas tujuan wajib dipilih untuk kenaikan kelas {$sourceClass->name}.",
                        ]);
                    }
                    if ((int) $targetClass->grade_level !== ((int) $sourceClass->grade_level + 1)) {
                        throw ValidationException::withMessages([
                            'target_class_id' => "Tingkat kelas tujuan ({$targetClass->grade_level}) harus satu tingkat di atas kelas asal ({$sourceClass->grade_level}).",
                        ]);
                    }

                    $student->update([
                        'current_class_id' => $targetClass->id,
                        'major_id' => $targetClass->major_id,
                    ]);
                    StudentEnrollment::updateOrCreate(
                        ['academic_year_id' => $targetYear->id, 'student_id' => $student->id],
                        [
                            'school_id' => $student->school_id,
                            'class_id' => $targetClass->id,
                            'status' => 'aktif',
                            'promoted_at' => now(),
                        ]
                    );
                    $summary['promoted']++;
                } elseif ($decision === 'tinggal_kelas') {
                    StudentEnrollment::updateOrCreate(
                        ['academic_year_id' => $targetYear->id, 'student_id' => $student->id],
                        [
                            'school_id' => $student->school_id,
                            'class_id' => $sourceClass->id,
                            'status' => 'tinggal_kelas',
                            'promoted_at' => now(),
                        ]
                    );
                    $summary['retained']++;
                } elseif ($decision === 'lulus') {
                    $existingEnr = StudentEnrollment::where('student_id', $student->id)
                        ->where('class_id', $sourceClass->id)
                        ->latest('id')
                        ->first();
                    if ($existingEnr) {
                        $existingEnr->update(['status' => 'lulus', 'promoted_at' => now()]);
                    } else {
                        $fallbackYearId = AcademicYear::where('school_id', $student->school_id)->where('is_active', true)->value('id') ?? $targetYear->id;
                        StudentEnrollment::updateOrCreate(
                            ['academic_year_id' => $fallbackYearId, 'student_id' => $student->id],
                            ['school_id' => $student->school_id, 'class_id' => $sourceClass->id, 'status' => 'lulus', 'promoted_at' => now()]
                        );
                    }
                    $student->update([
                        'status' => 'lulus',
                        'current_class_id' => null,
                    ]);
                    $summary['graduated']++;
                } elseif ($decision === 'mutasi') {
                    $existingEnr = StudentEnrollment::where('student_id', $student->id)
                        ->where('class_id', $sourceClass->id)
                        ->latest('id')
                        ->first();
                    if ($existingEnr) {
                        $existingEnr->update(['status' => 'mutasi', 'promoted_at' => now()]);
                    } else {
                        $fallbackYearId = AcademicYear::where('school_id', $student->school_id)->where('is_active', true)->value('id') ?? $targetYear->id;
                        StudentEnrollment::updateOrCreate(
                            ['academic_year_id' => $fallbackYearId, 'student_id' => $student->id],
                            ['school_id' => $student->school_id, 'class_id' => $sourceClass->id, 'status' => 'mutasi', 'promoted_at' => now()]
                        );
                    }
                    $student->update([
                        'status' => 'pindah',
                        'current_class_id' => null,
                    ]);
                    $summary['mutated']++;
                }
            }

            $this->audit->record(
                action: 'academic.promotion_processed',
                model: $sourceClass,
                newValues: ['target_year_id' => $targetYear->id, 'summary' => $summary],
                schoolId: $sourceClass->school_id
            );
        });

        return $summary;
    }

    /**
     * Clone CourseClasses and ClassSchedules from $sourceYear into $targetYear.
     *
     * @return array{courses: int, schedules: int}
     */
    public function cloneScheduleStructure(AcademicYear $sourceYear, AcademicYear $targetYear): array
    {
        if ($sourceYear->id === $targetYear->id) {
            throw ValidationException::withMessages([
                'target_academic_year_id' => 'Tahun ajaran asal dan tujuan tidak boleh sama.',
            ]);
        }

        $stats = ['courses' => 0, 'schedules' => 0];

        DB::transaction(function () use ($sourceYear, $targetYear, &$stats) {
            $sourceCourses = CourseClass::with('schedules')
                ->where('academic_year_id', $sourceYear->id)
                ->get();

            foreach ($sourceCourses as $src) {
                $targetCourse = CourseClass::firstOrCreate(
                    [
                        'academic_year_id' => $targetYear->id,
                        'class_id' => $src->class_id,
                        'subject_id' => $src->subject_id,
                    ],
                    [
                        'school_id' => $src->school_id,
                        'teacher_id' => $src->teacher_id,
                        'co_teacher_id' => $src->co_teacher_id,
                        'weekly_jp' => $src->weekly_jp,
                        'grading_weights' => $src->grading_weights,
                        'is_active' => $src->is_active,
                    ]
                );

                if ($targetCourse->wasRecentlyCreated) {
                    $stats['courses']++;
                }

                if ($targetCourse->schedules()->exists()) {
                    continue;
                }

                foreach ($src->schedules as $sch) {
                    ClassSchedule::create([
                        'school_id' => $sch->school_id,
                        'course_class_id' => $targetCourse->id,
                        'day_of_week' => $sch->day_of_week,
                        'start_slot_id' => $sch->start_slot_id,
                        'end_slot_id' => $sch->end_slot_id,
                        'jp_count' => $sch->jp_count,
                        'room_name' => $sch->room_name,
                        'session_mode' => $sch->session_mode,
                    ]);
                    $stats['schedules']++;
                }
            }

            $this->audit->record(
                action: 'academic.schedule_cloned',
                model: $targetYear,
                newValues: ['source_year_id' => $sourceYear->id, 'stats' => $stats],
                schoolId: $targetYear->school_id
            );
        });

        return $stats;
    }
}
