<?php

namespace App\Services\Communication;

use App\Models\MessageDispatch;
use App\Models\Student;
use App\Notifications\StudentAbsentNotification;
use App\Services\SettingsService;
use Illuminate\Support\Carbon;

class CommunicationService
{
    public function __construct(
        private MessageDispatchService $dispatches,
        private NotificationTemplateService $templates,
        private SettingsService $settings,
    ) {}

    public function notifyStudentAbsent(Student $student, Carbon $date): void
    {
        $student->loadMissing('guardians.user');

        $vars = [
            'student_name' => $student->fullName(),
            'date' => $date->format('d-m-Y'),
            'admission_no' => $student->admission_no,
        ];

        foreach ($student->guardians as $guardian) {
            if ($guardian->user) {
                $guardian->user->notify(new StudentAbsentNotification($student, $date));
            }

            if ($this->settings->get('sms', 'enabled', false)) {
                $mobile = $guardian->mobile ?: $guardian->user?->phone;

                $this->dispatches->dispatch(
                    'student.absent',
                    MessageDispatch::CHANNEL_SMS,
                    $guardian->user,
                    $mobile,
                    $vars,
                    [
                        'student_id' => $student->id,
                        'guardian_id' => $guardian->id,
                    ],
                    $guardian->user?->locale ?? 'en',
                );
            }
        }
    }

    public function whatsappBridgeStatus(): string
    {
        return (string) $this->settings->get('whatsapp', 'status', 'NOT LINKED');
    }

    public function isWhatsappLive(): bool
    {
        return $this->whatsappBridgeStatus() === 'LIVE'
            && (bool) $this->settings->get('whatsapp', 'enabled', false);
    }
}
