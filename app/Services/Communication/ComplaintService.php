<?php

namespace App\Services\Communication;

use App\Models\Complaint;
use App\Models\ComplaintMessage;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ComplaintService
{
    public function __construct(private AuditLogger $auditLogger) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function open(array $data, User $actor): Complaint
    {
        return DB::transaction(function () use ($data, $actor): Complaint {
            $ticketNo = $this->nextTicketNo();

            $complaint = Complaint::query()->create([
                'ticket_no' => $ticketNo,
                'subject' => $data['subject'],
                'body' => $data['body'],
                'category' => $data['category'] ?? 'general',
                'priority' => $data['priority'] ?? 'normal',
                'status' => Complaint::STATUS_OPEN,
                'raised_by' => $actor->id,
                'student_id' => $data['student_id'] ?? null,
            ]);

            $this->auditLogger->log('communication', 'complaint.open', $complaint);

            return $complaint;
        });
    }

    /**
     * @return Collection<int, Complaint>
     */
    public function listForUser(User $user, bool $canManageAll): Collection
    {
        $query = Complaint::query()->with(['raiser', 'student'])->orderByDesc('created_at');

        if (! $canManageAll && ! $user->isManagement()) {
            $query->where('raised_by', $user->id);
        }

        return $query->get();
    }

    public function addMessage(Complaint $complaint, User $actor, string $body, bool $internal = false): ComplaintMessage
    {
        $message = ComplaintMessage::query()->create([
            'complaint_id' => $complaint->id,
            'user_id' => $actor->id,
            'body' => $body,
            'is_internal' => $internal,
        ]);

        if ($complaint->status === Complaint::STATUS_OPEN) {
            $complaint->update(['status' => Complaint::STATUS_IN_PROGRESS]);
        }

        $this->auditLogger->log('communication', 'complaint.message', $message);

        return $message;
    }

    public function assign(Complaint $complaint, User $assignee): Complaint
    {
        $complaint->update([
            'assigned_to' => $assignee->id,
            'status' => Complaint::STATUS_IN_PROGRESS,
        ]);

        $this->auditLogger->log('communication', 'complaint.assign', $complaint);

        return $complaint->fresh();
    }

    public function resolve(Complaint $complaint, User $actor, ?string $notes = null): Complaint
    {
        $complaint->update([
            'status' => Complaint::STATUS_RESOLVED,
            'resolution_notes' => $notes,
            'resolved_at' => now(),
        ]);

        $this->auditLogger->log('communication', 'complaint.resolve', $complaint);

        return $complaint->fresh();
    }

    private function nextTicketNo(): string
    {
        $year = now('Asia/Kolkata')->format('Y');
        $prefix = "CMP/{$year}/";

        $last = Complaint::query()
            ->where('ticket_no', 'like', $prefix.'%')
            ->orderByDesc('ticket_no')
            ->value('ticket_no');

        $seq = 1;
        if (is_string($last) && preg_match('/\/(\d+)$/', $last, $matches)) {
            $seq = (int) $matches[1] + 1;
        }

        return $prefix.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }
}
