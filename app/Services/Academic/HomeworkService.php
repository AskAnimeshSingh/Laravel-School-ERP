<?php

namespace App\Services\Academic;

use App\Models\Homework;
use App\Models\Student;
use App\Models\User;
use App\Services\Notifier;
use App\Services\PublicUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use RuntimeException;

class HomeworkService
{
    public function __construct(
        private readonly PublicUploadService $uploads,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $files
     */
    public function create(array $data, User $actor, array $files = []): Homework
    {
        $homework = Homework::query()->create([
            'academic_session_id' => (int) $data['academic_session_id'],
            'school_class_id' => (int) $data['school_class_id'],
            'section_id' => $data['section_id'] ?? null,
            'subject_id' => $data['subject_id'] ?? null,
            'title' => (string) $data['title'],
            'description' => $data['description'] ?? null,
            'due_on' => Carbon::parse($data['due_on'])->toDateString(),
            'status' => Homework::STATUS_DRAFT,
            'created_by' => $actor->id,
        ]);

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $path = $this->uploads->store($file, 'homeworks/'.$homework->id);
            $homework->attachments()->create([
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
            ]);
        }

        return $homework->load('attachments');
    }

    public function publish(Homework $homework): Homework
    {
        if ($homework->isPublished()) {
            throw new RuntimeException('Homework is already published.');
        }

        $homework->update([
            'status' => Homework::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $students = Student::query()->active()
            ->where('academic_session_id', $homework->academic_session_id)
            ->where('school_class_id', $homework->school_class_id)
            ->when($homework->section_id, fn ($q, $id) => $q->where('section_id', $id))
            ->pluck('id');
        app(Notifier::class)->guardiansOf($students, 'New homework', $homework->title.' — due '.$homework->due_on?->format('d-m-Y'), 'homework.published');

        return $homework->fresh();
    }

    /**
     * @return Collection<int, Homework>
     */
    public function listForClassSection(int $sessionId, ?int $classId = null, ?int $sectionId = null, bool $publishedOnly = false): Collection
    {
        return Homework::query()
            ->with(['schoolClass', 'section', 'subject', 'attachments'])
            ->where('academic_session_id', $sessionId)
            ->when($classId, fn ($q) => $q->where('school_class_id', $classId))
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->when($publishedOnly, fn ($q) => $q->where('status', Homework::STATUS_PUBLISHED))
            ->orderByDesc('due_on')
            ->get();
    }
}
