<?php

namespace App\Services\Communication;

use App\Models\MessageDispatch;
use App\Models\Notice;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Collection;

class NoticeService
{
    public function __construct(
        private MessageDispatchService $dispatches,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Notice
    {
        $notice = Notice::query()->create($data + [
            'status' => Notice::STATUS_DRAFT,
            'created_by' => $actor->id,
        ]);

        $this->auditLogger->log('communication', 'notice.create', $notice);

        return $notice;
    }

    /**
     * @return Collection<int, Notice>
     */
    public function listForAudience(bool $publishedOnly = false, ?User $viewer = null): Collection
    {
        $query = Notice::query()->with('creator')->orderByDesc('created_at');

        if ($publishedOnly) {
            $query->live()->forAudience($viewer);
        }

        return $query->get();
    }

    public function publish(Notice $notice): Notice
    {
        $notice->update([
            'status' => Notice::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $excerpt = str($notice->body)->limit(120)->toString();

        User::query()
            ->where('is_active', true)
            ->when($notice->audience === 'staff', fn ($q) => $q->whereDoesntHave('role', fn ($r) => $r->whereIn('code', ['parent', 'student'])))
            ->when($notice->audience === 'parents', fn ($q) => $q->whereHas('role', fn ($r) => $r->where('code', 'parent')))
            ->when($notice->audience === 'students', fn ($q) => $q->whereHas('role', fn ($r) => $r->where('code', 'student')))
            ->chunkById(100, function ($users) use ($notice, $excerpt): void {
                foreach ($users as $user) {
                    $this->dispatches->dispatch(
                        'notice.published',
                        MessageDispatch::CHANNEL_IN_APP,
                        $user,
                        null,
                        [
                            'title' => $notice->title,
                            'excerpt' => $excerpt,
                            'notice_id' => (string) $notice->id,
                        ],
                        ['notice_id' => $notice->id],
                        $user->locale ?? 'en',
                    );
                }
            });

        $this->auditLogger->log('communication', 'notice.publish', $notice);

        return $notice->fresh();
    }

    public function archive(Notice $notice): Notice
    {
        $notice->update(['status' => Notice::STATUS_ARCHIVED]);

        $this->auditLogger->log('communication', 'notice.archive', $notice);

        return $notice->fresh();
    }
}
