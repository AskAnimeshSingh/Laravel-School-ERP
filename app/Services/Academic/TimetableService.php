<?php

namespace App\Services\Academic;

use App\Models\Section;
use App\Models\TimetableSlot;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TimetableService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function upsertSlot(array $data, ?int $slotId = null): TimetableSlot
    {
        $day = (int) $data['day_of_week'];
        $period = (int) $data['period_number'];
        $teacherId = $data['teacher_id'] ?? null;
        $sectionId = (int) $data['section_id'];

        $existing = TimetableSlot::query()
            ->where('section_id', $sectionId)
            ->where('day_of_week', $day)
            ->where('period_number', $period)
            ->first();

        if ($existing && ! $slotId && empty($data['replace'])) {
            throw new RuntimeException('That period is already filled. Tick "replace" to overwrite it.');
        }

        $ignoreId = $slotId ?? $existing?->id;

        $this->detectConflict($teacherId, $sectionId, $day, $period, $ignoreId, (int) $data['academic_session_id']);

        $payload = [
            'academic_session_id' => (int) $data['academic_session_id'],
            'school_class_id' => (int) $data['school_class_id'],
            'section_id' => $sectionId,
            'subject_id' => $data['subject_id'] ?? null,
            'teacher_id' => $teacherId,
            'day_of_week' => $day,
            'period_number' => $period,
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'status' => $data['status'] ?? TimetableSlot::STATUS_DRAFT,
        ];

        if ($slotId) {
            $slot = TimetableSlot::query()->findOrFail($slotId);
            $slot->update($payload);

            return $slot->fresh();
        }

        return TimetableSlot::query()->updateOrCreate(
            [
                'section_id' => $sectionId,
                'day_of_week' => $day,
                'period_number' => $period,
            ],
            $payload,
        );
    }

    public function detectConflict(?int $teacherId, int $sectionId, int $day, int $period, ?int $ignoreSlotId = null, ?int $sessionId = null): void
    {
        $sectionConflict = TimetableSlot::query()
            ->when($ignoreSlotId, fn ($q) => $q->where('id', '!=', $ignoreSlotId))
            ->where('section_id', $sectionId)
            ->where('day_of_week', $day)
            ->where('period_number', $period)
            ->exists();

        if ($sectionConflict) {
            throw new RuntimeException('This section already has a class scheduled for that day and period.');
        }

        if (! $teacherId) {
            return;
        }

        $teacherConflict = TimetableSlot::query()
            ->when($ignoreSlotId, fn ($q) => $q->where('id', '!=', $ignoreSlotId))
            ->where('teacher_id', $teacherId)
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->where('day_of_week', $day)
            ->where('period_number', $period)
            ->exists();

        if ($teacherConflict) {
            throw new RuntimeException('This teacher is already assigned for that day and period.');
        }
    }

    public function publishSectionTimetable(Section $section): int
    {
        return DB::transaction(function () use ($section): int {
            return TimetableSlot::query()
                ->where('section_id', $section->id)
                ->where('status', TimetableSlot::STATUS_DRAFT)
                ->update(['status' => TimetableSlot::STATUS_PUBLISHED]);
        });
    }
}
