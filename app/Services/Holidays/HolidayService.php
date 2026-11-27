<?php

namespace App\Services\Holidays;

use App\Models\AcademicSession;
use App\Models\Holiday;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class HolidayService
{
    public function __construct(private AuditLogger $auditLogger) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Holiday
    {
        $session = $this->currentSession();

        $holiday = Holiday::query()->create($data + [
            'academic_session_id' => $data['academic_session_id'] ?? $session?->id,
            'created_by' => $actor->id,
            'is_active' => true,
        ]);

        $this->bumpUpcomingCache();
        $this->auditLogger->log('holidays', 'holiday.create', $holiday);

        return $holiday;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Holiday $holiday, array $data): Holiday
    {
        $old = $holiday->only(array_keys($data));
        $holiday->update($data);
        $this->bumpUpcomingCache();
        $this->auditLogger->log('holidays', 'holiday.update', $holiday, $old, $holiday->only(array_keys($old)));

        return $holiday->fresh();
    }

    public function deactivate(Holiday $holiday): Holiday
    {
        $holiday->update(['is_active' => false]);
        $this->bumpUpcomingCache();
        $this->auditLogger->log('holidays', 'holiday.deactivate', $holiday);

        return $holiday->fresh();
    }

    /**
     * @return Collection<int, Holiday>
     */
    public function listForSession(?int $sessionId = null, ?int $month = null, ?int $year = null): Collection
    {
        $sessionId ??= $this->currentSession()?->id;

        $query = Holiday::query()
            ->with('creator:id,name')
            ->active()
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->orderBy('holiday_date');

        if ($month && $year) {
            $start = Carbon::createFromDate($year, $month, 1)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $query->whereBetween('holiday_date', [$start->toDateString(), $end->toDateString()]);
        }

        return $query->get();
    }

    /**
     * @return Collection<int, Holiday>
     */
    public function upcoming(?int $sessionId = null, int $limit = 12): Collection
    {
        $sessionId ??= $this->currentSession()?->id;
        $cacheKey = 'holidays:upcoming:'.($sessionId ?? 'all');

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($sessionId, $limit): Collection {
            return Holiday::query()
                ->active()
                ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->where('holiday_date', '>=', now()->toDateString())
                ->orderBy('holiday_date')
                ->limit($limit)
                ->get();
        });
    }

    private function bumpUpcomingCache(): void
    {
        $sessionId = $this->currentSession()?->id;
        Cache::forget('holidays:upcoming:'.($sessionId ?? 'all'));
        Cache::forget('holidays:upcoming:all');
    }

    private function currentSession(): ?AcademicSession
    {
        $bound = app()->bound('currentAcademicSession') ? app('currentAcademicSession') : null;

        return $bound instanceof AcademicSession
            ? $bound
            : AcademicSession::query()->current()->first();
    }
}
