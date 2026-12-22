<?php

namespace App\Console\Commands;

use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\CourseClass;
use App\Models\School;
use App\Models\Student;
use App\Services\TenantContext;
use App\Services\WhatsappGatewayService;
use Illuminate\Console\Command;

class NotifyOverdueAssignmentsCommand extends Command
{
    protected $signature = 'assignments:notify-overdue';

    protected $description = 'Kirim notifikasi WhatsApp otomatis ke orang tua untuk tugas siswa yang melewati tenggat waktu.';

    public function handle(WhatsappGatewayService $whatsapp, TenantContext $tenant): int
    {
        $totalQueued = 0;

        School::where('is_active', true)->each(function (School $school) use ($whatsapp, $tenant, &$totalQueued) {
            $tenant->setSchool($school);

            try {
                $activeYear = AcademicYear::where('is_active', true)->first();
                $courseClasses = CourseClass::when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                    ->get()
                    ->groupBy('class_id');

                $overdueAssignments = Assignment::with('module.courseClass.subject')
                    ->where('is_remedial', false)
                    ->whereNotNull('due_at')
                    ->where('due_at', '<', now())
                    ->whereHas('module', fn ($q) => $q->whereIn('course_class_id', $courseClasses->flatten()->pluck('id'))->where('is_published', true))
                    ->get()
                    ->groupBy(fn (Assignment $a) => $a->module->courseClass->class_id);

                if ($overdueAssignments->isEmpty()) {
                    return;
                }

                Student::with('user')
                    ->where('status', 'aktif')
                    ->whereNotNull('current_class_id')
                    ->whereNotNull('parent_phone_wa')
                    ->chunkById(100, function ($students) use ($overdueAssignments, $whatsapp, $school, &$totalQueued) {
                        $studentIds = $students->pluck('id');
                        $allAssignmentIds = $overdueAssignments->flatten()->pluck('id')->unique();

                        $submittedPairs = AssignmentSubmission::whereIn('student_id', $studentIds)
                            ->whereIn('assignment_id', $allAssignmentIds)
                            ->get(['student_id', 'assignment_id'])
                            ->groupBy('student_id')
                            ->map(fn ($rows) => $rows->pluck('assignment_id')->flip());

                        foreach ($students as $student) {
                            $classAssignments = $overdueAssignments->get($student->current_class_id, collect());
                            if ($classAssignments->isEmpty()) {
                                continue;
                            }

                            $submittedSet = $submittedPairs->get($student->id, collect());

                            foreach ($classAssignments as $assignment) {
                                if ($submittedSet->has($assignment->id)) {
                                    continue;
                                }

                                $subjectName = $assignment->module->courseClass->subject->name ?? 'Mapel';
                                $marker = "[#TGS-{$assignment->id}]";
                                $dueStr = $assignment->due_at->format('d/m/Y H:i');
                                $studentName = $student->user?->name ?? 'Siswa';

                                $queued = $whatsapp->queueMessage(
                                    schoolId: $school->id,
                                    phone: $student->parent_phone_wa,
                                    recipientName: "Orang Tua {$studentName}",
                                    category: 'overdue_assignment_alert',
                                    message: "[VokaLearn] Yth. Orang Tua/Wali dari {$studentName}, tugas \"{$assignment->title}\" ({$subjectName}) telah melewati tenggat ({$dueStr}) dan belum dikumpulkan. {$marker}",
                                    dedupKey: "overdue_tgs:{$student->id}:{$assignment->id}"
                                );

                                if ($queued) {
                                    $totalQueued++;
                                }
                            }
                        }
                    });
            } finally {
                $tenant->clear();
            }
        });

        $this->info("Notifikasi WA tugas lewat tenggat selesai: {$totalQueued} pesan diantrekan.");

        return self::SUCCESS;
    }
}
