<?php

namespace App\Http\Controllers\AdminSekolah;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ClassSchedule;
use App\Models\CourseClass;
use App\Models\LessonSlot;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\SubjectFinalGrade;
use App\Models\Teacher;
use App\Services\ScheduleConflictService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(): View
    {
        $activeYear = AcademicYear::where('is_active', true)->first();

        return view('admin.schedules.index', [
            'activeYear' => $activeYear,
            'slots' => LessonSlot::orderBy('day_group')->orderBy('slot_number')->get(),
            'courseClasses' => CourseClass::with(['schoolClass', 'subject', 'teacher.user', 'coTeacher.user'])
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->get(),
            'schedules' => ClassSchedule::with(['courseClass.schoolClass', 'courseClass.subject', 'courseClass.teacher.user', 'startSlot', 'endSlot'])
                ->when($activeYear, fn ($q) => $q->whereHas('courseClass', fn ($cc) => $cc->where('academic_year_id', $activeYear->id)))
                ->orderBy('day_of_week')
                ->get(),
            'classes' => SchoolClass::orderBy('grade_level')->orderBy('name')->get(),
            'subjects' => Subject::orderBy('name')->get(),
            'teachers' => Teacher::with('user')->get(),
        ]);
    }

    public function storeSlot(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'day_group' => ['required', 'in:senin_kamis,jumat,sabtu'],
            'slot_number' => ['required', 'integer', 'min:1', 'max:16'],
            'label' => ['nullable', 'string', 'max:60'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'is_break' => ['nullable', 'boolean'],
        ]);

        LessonSlot::updateOrCreate(
            [
                'day_group' => $data['day_group'],
                'slot_number' => $data['slot_number'],
            ],
            [
                'label' => $data['label'] ?: "JP {$data['slot_number']}",
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'is_break' => $request->boolean('is_break'),
            ]
        );

        return back()->with('success', 'Slot jam pelajaran berhasil ditambahkan.');
    }

    public function storeCourseClass(Request $request): RedirectResponse
    {
        $activeYear = AcademicYear::where('is_active', true)->firstOrFail();

        $data = $request->validate([
            'class_id' => ['required', $this->tenantExists('classes')],
            'subject_id' => ['required', $this->tenantExists('subjects')],
            'teacher_id' => ['required', $this->tenantExists('teachers')],
            'co_teacher_id' => ['nullable', $this->tenantExists('teachers'), 'different:teacher_id'],
            'weekly_jp' => ['required', 'integer', 'min:1', 'max:24'],
        ]);

        CourseClass::updateOrCreate(
            [
                'academic_year_id' => $activeYear->id,
                'class_id' => $data['class_id'],
                'subject_id' => $data['subject_id'],
            ],
            [
                'teacher_id' => $data['teacher_id'],
                'co_teacher_id' => $data['co_teacher_id'] ?? null,
                'weekly_jp' => $data['weekly_jp'],
            ]
        );

        return back()->with('success', 'Pembagian tugas mengajar berhasil disimpan.');
    }

    public function storeSchedule(Request $request, ScheduleConflictService $conflictService): RedirectResponse
    {
        $data = $request->validate([
            'course_class_id' => ['required', $this->tenantExists('course_classes')],
            'day_of_week' => ['required', 'integer', 'min:1', 'max:6'],
            'start_slot_id' => ['required', $this->tenantExists('lesson_slots')],
            'end_slot_id' => ['required', $this->tenantExists('lesson_slots')],
            'room_name' => ['required', 'string', 'max:80'],
            'session_mode' => ['required', 'in:teori,praktik'],
        ]);

        $courseClass = CourseClass::findOrFail($data['course_class_id']);

        $payload = $conflictService->validateAndBuildPayload(
            courseClass: $courseClass,
            dayOfWeek: (int) $data['day_of_week'],
            startSlotId: (int) $data['start_slot_id'],
            endSlotId: (int) $data['end_slot_id'],
            roomName: $data['room_name'],
            sessionMode: $data['session_mode']
        );

        ClassSchedule::create($payload);

        return back()->with('success', "Jadwal {$courseClass->subject->name} ({$payload['jp_count']} JP) berhasil ditempatkan tanpa bentrok.");
    }

    public function updateSchedule(Request $request, ClassSchedule $schedule, ScheduleConflictService $conflictService): RedirectResponse
    {
        $data = $request->validate([
            'day_of_week' => ['required', 'integer', 'min:1', 'max:6'],
            'start_slot_id' => ['required', $this->tenantExists('lesson_slots')],
            'end_slot_id' => ['required', $this->tenantExists('lesson_slots')],
            'room_name' => ['required', 'string', 'max:80'],
            'session_mode' => ['required', 'in:teori,praktik'],
        ]);

        $payload = $conflictService->validateAndBuildPayload(
            courseClass: $schedule->courseClass,
            dayOfWeek: (int) $data['day_of_week'],
            startSlotId: (int) $data['start_slot_id'],
            endSlotId: (int) $data['end_slot_id'],
            roomName: $data['room_name'],
            sessionMode: $data['session_mode'],
            ignoreScheduleId: $schedule->id
        );

        $schedule->update($payload);

        return back()->with('success', 'Jadwal pelajaran berhasil diperbarui tanpa bentrok.');
    }

    public function destroySchedule(ClassSchedule $schedule): RedirectResponse
    {
        $schedule->delete();

        return back()->with('success', 'Jadwal dihapus.');
    }

    public function destroySlot(LessonSlot $slot): RedirectResponse
    {
        if (ClassSchedule::where('start_slot_id', $slot->id)->orWhere('end_slot_id', $slot->id)->exists()) {
            return back()->with('error', 'Slot JP masih digunakan pada jadwal aktif.');
        }
        $slot->delete();

        return back()->with('success', 'Slot JP dihapus.');
    }

    public function destroyCourseClass(CourseClass $courseClass): RedirectResponse
    {
        if (
            $courseClass->modules()->exists()
            || $courseClass->exams()->exists()
            || $courseClass->sessions()->exists()
            || SubjectFinalGrade::where('course_class_id', $courseClass->id)->exists()
        ) {
            return back()->with('error', 'Pembagian mengajar sudah memiliki modul, ujian, sesi presensi, atau rekap nilai sehingga tidak dapat dihapus.');
        }

        $courseClass->delete();

        return back()->with('success', 'Pembagian tugas mengajar dihapus.');
    }
}
