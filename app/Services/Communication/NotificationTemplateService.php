<?php

namespace App\Services\Communication;

use App\Models\NotificationTemplate;
use Illuminate\Support\Str;

class NotificationTemplateService
{
    /**
     * @var array<string, array<string, array<string, string>>>
     */
    private const DEFAULTS = [
        'student.absent' => [
            'in_app' => [
                'en' => ['subject' => 'Absent notification', 'body' => '{{student_name}} was marked absent on {{date}}.'],
                'hi' => ['subject' => 'अनुपस्थिति सूचना', 'body' => '{{student_name}} को {{date}} को अनुपस्थित चिह्नित किया गया।'],
            ],
            'sms' => [
                'en' => ['subject' => null, 'body' => 'MAPMVS: {{student_name}} absent on {{date}}.'],
                'hi' => ['subject' => null, 'body' => 'MAPMVS: {{student_name}} {{date}} को अनुपस्थित।'],
            ],
        ],
        'notice.published' => [
            'in_app' => [
                'en' => ['subject' => 'New notice', 'body' => '{{title}} — {{excerpt}}'],
                'hi' => ['subject' => 'नया सूचना', 'body' => '{{title}} — {{excerpt}}'],
            ],
        ],
        'complaint.opened' => [
            'in_app' => [
                'en' => ['subject' => 'Complaint received', 'body' => 'Ticket {{ticket_no}}: {{subject}}'],
                'hi' => ['subject' => 'शिकायत प्राप्त', 'body' => 'टिकट {{ticket_no}}: {{subject}}'],
            ],
        ],
        'homework.published' => [
            'in_app' => [
                'en' => ['subject' => 'Homework published', 'body' => '{{title}} due {{due_on}}'],
                'hi' => ['subject' => 'गृहकार्य प्रकाशित', 'body' => '{{title}} — अंतिम तिथि {{due_on}}'],
            ],
        ],
    ];

    public function ensureDefaults(): void
    {
        foreach (self::DEFAULTS as $eventKey => $channels) {
            foreach ($channels as $channel => $locales) {
                foreach ($locales as $locale => $content) {
                    $key = Str::slug("{$eventKey}.{$channel}.{$locale}", '.');

                    NotificationTemplate::query()->updateOrCreate(
                        ['key' => $key],
                        [
                            'event_key' => $eventKey,
                            'channel' => $channel,
                            'locale' => $locale,
                            'subject' => $content['subject'],
                            'body' => $content['body'],
                            'is_active' => true,
                        ],
                    );
                }
            }
        }
    }

    /**
     * @param  array<string, string>  $vars
     * @return array{subject: ?string, body: string}
     */
    public function render(string $event, string $channel, string $locale, array $vars): array
    {
        $template = NotificationTemplate::query()
            ->where('event_key', $event)
            ->where('channel', $channel)
            ->where('locale', $locale)
            ->where('is_active', true)
            ->first();

        if (! $template && $locale !== 'en') {
            $template = NotificationTemplate::query()
                ->where('event_key', $event)
                ->where('channel', $channel)
                ->where('locale', 'en')
                ->where('is_active', true)
                ->first();
        }

        $subject = $template?->subject;
        $body = $template?->body ?? '';

        foreach ($vars as $key => $value) {
            $subject = is_string($subject) ? str_replace('{{'.$key.'}}', $value, $subject) : $subject;
            $body = str_replace('{{'.$key.'}}', $value, $body);
        }

        return ['subject' => $subject, 'body' => $body];
    }
}
