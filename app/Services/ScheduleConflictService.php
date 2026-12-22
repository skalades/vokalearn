<?php

namespace App\Services;

use App\Models\ClassSchedule;
use App\Models\CourseClass;
use App\Models\LessonSlot;
use Illuminate\Validation\ValidationException;

class ScheduleConflictService
{
    /**
     * Validate teacher, room, class, and weekly_jp quota before saving a ClassSchedule.
     *
     * @throws ValidationException
     */
    public function validateAndBuildPayload(
        CourseClass $courseClass,
        int $dayOfWeek,
        int $startSlotId,
        int $endSlotId,
        string $roomName,
        string $sessionMode = 'teori',
        ?int $ignoreScheduleId = null
    ): array {
        $startSlot = LessonSlot::findOrFail($startSlotId);
        $endSlot = LessonSlot::findOrFail($endSlotId);

        if ($startSlot->day_group !== $endSlot->day_group) {
            throw ValidationException::withMessages([
                'end_slot_id' => 'Slot mulai dan selesai harus berada pada kelompok hari yang sama.',
            ]);
        }

        $expectedDayGroup = match ($dayOfWeek) {
            5 => 'jumat',
            6 => 'sabtu',
            default => 'senin_kamis',
        };
        if (
            $startSlot->day_group !== $expectedDayGroup
            && LessonSlot::where('school_id', $courseClass->school_id)->where('day_group', $expectedDayGroup)->exists()
        ) {
            throw ValidationException::withMessages([
                'start_slot_id' => "Slot JP yang dipilih ({$startSlot->day_group}) tidak sesuai dengan kelompok hari jadwal ({$expectedDayGroup}).",
            ]);
        }

        if ($endSlot->slot_number < $startSlot->slot_number) {
            throw ValidationException::withMessages([
                'end_slot_id' => 'Slot selesai tidak boleh lebih awal dari slot mulai.',
            ]);
        }

        $jpCount = LessonSlot::where('school_id', $courseClass->school_id)
            ->where('day_group', $startSlot->day_group)
            ->whereBetween('slot_number', [$startSlot->slot_number, $endSlot->slot_number])
            ->where('is_break', false)
            ->count();

        if ($jpCount <= 0) {
            throw ValidationException::withMessages([
                'start_slot_id' => 'Rentang slot tidak mencakup jam pelajaran aktif (hanya slot istirahat).',
            ]);
        }

        // Check weekly_jp quota
        $allocatedJp = ClassSchedule::where('course_class_id', $courseClass->id)
            ->when($ignoreScheduleId, fn ($q) => $q->where('id', '!=', $ignoreScheduleId))
            ->sum('jp_count');

        if (($allocatedJp + $jpCount) > $courseClass->weekly_jp) {
            throw ValidationException::withMessages([
                'jp_count' => "Total jadwal melebihi kuota {$courseClass->weekly_jp} JP/minggu (terpakai {$allocatedJp} JP, tambahan {$jpCount} JP).",
            ]);
        }

        $existingOnDay = ClassSchedule::with(['courseClass.teacher.user', 'courseClass.schoolClass', 'startSlot', 'endSlot'])
            ->where('school_id', $courseClass->school_id)
            ->where('day_of_week', $dayOfWeek)
            ->whereHas('courseClass', fn ($q) => $q->where('academic_year_id', $courseClass->academic_year_id))
            ->when($ignoreScheduleId, fn ($q) => $q->where('id', '!=', $ignoreScheduleId))
            ->get();

        $teacherIds = array_filter([$courseClass->teacher_id, $courseClass->co_teacher_id]);

        foreach ($existingOnDay as $other) {
            $overlaps = $this->slotsOverlap(
                $startSlot->slot_number,
                $endSlot->slot_number,
                $other->startSlot->slot_number,
                $other->endSlot->slot_number
            );

            if (! $overlaps) {
                continue;
            }

            // 1. Class conflict
            if ($other->courseClass->class_id === $courseClass->class_id) {
                throw ValidationException::withMessages([
                    'start_slot_id' => "Bentrok jadwal kelas: {$other->courseClass->schoolClass->name} sudah memiliki mapel lain pada jam tersebut.",
                ]);
            }

            // 2. Teacher / Co-Teacher conflict
            $otherTeacherIds = array_filter([$other->courseClass->teacher_id, $other->courseClass->co_teacher_id]);
            if (count(array_intersect($teacherIds, $otherTeacherIds)) > 0) {
                $teacherName = $other->courseClass->teacher?->user?->name ?? 'Guru';
                throw ValidationException::withMessages([
                    'start_slot_id' => "Bentrok guru mengajar: {$teacherName} sudah terjadwal di kelas {$other->courseClass->schoolClass->name}.",
                ]);
            }

            // 3. Room / Lab conflict
            if (mb_strtolower(trim($other->room_name)) === mb_strtolower(trim($roomName))) {
                throw ValidationException::withMessages([
                    'room_name' => "Bentrok ruangan: {$roomName} sudah digunakan kelas {$other->courseClass->schoolClass->name}.",
                ]);
            }
        }

        return [
            'school_id' => $courseClass->school_id,
            'course_class_id' => $courseClass->id,
            'day_of_week' => $dayOfWeek,
            'start_slot_id' => $startSlot->id,
            'end_slot_id' => $endSlot->id,
            'jp_count' => $jpCount,
            'room_name' => trim($roomName),
            'session_mode' => $sessionMode,
        ];
    }

    protected function slotsOverlap(int $aStart, int $aEnd, int $bStart, int $bEnd): bool
    {
        return $aStart <= $bEnd && $bStart <= $aEnd;
    }
}
