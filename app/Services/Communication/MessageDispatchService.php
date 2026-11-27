<?php

namespace App\Services\Communication;

use App\Models\MessageDispatch;
use App\Models\User;
use App\Notifications\DispatchInAppNotification;
use App\Services\AuditLogger;
use App\Services\Communication\Contracts\ChannelProvider;
use App\Services\Communication\Providers\EmailLogProvider;
use App\Services\Communication\Providers\SmsLogProvider;
use App\Services\Communication\Providers\WhatsAppLogProvider;
use Illuminate\Database\Eloquent\Builder;

class MessageDispatchService
{
    public static bool $forceFail = false;

    /**
     * @var array<string, ChannelProvider>
     */
    private array $providers;

    public function __construct(
        SmsLogProvider $sms,
        EmailLogProvider $email,
        WhatsAppLogProvider $whatsapp,
        private NotificationTemplateService $templates,
        private AuditLogger $auditLogger,
    ) {
        $this->providers = [
            $sms->channel() => $sms,
            $email->channel() => $email,
            $whatsapp->channel() => $whatsapp,
        ];
    }

    /**
     * @param  array<string, string>  $vars
     * @param  array<string, mixed>  $meta
     */
    public function dispatch(
        string $eventKey,
        string $channel,
        ?User $recipientUser,
        ?string $address,
        array $vars = [],
        array $meta = [],
        string $locale = 'en',
    ): MessageDispatch {
        $rendered = $this->templates->render($eventKey, $channel, $locale, $vars);

        $dispatch = MessageDispatch::query()->create([
            'event_key' => $eventKey,
            'channel' => $channel,
            'recipient_type' => $recipientUser ? User::class : null,
            'recipient_id' => $recipientUser?->id,
            'recipient_address' => $address,
            'locale' => $locale,
            'subject' => $rendered['subject'],
            'body' => $rendered['body'],
            'status' => MessageDispatch::STATUS_PENDING,
            'attempts' => 1,
            'meta' => $meta,
            'queued_at' => now(),
        ]);

        if ($channel === MessageDispatch::CHANNEL_IN_APP) {
            $this->deliverInApp($dispatch, $recipientUser);

            return $dispatch->fresh();
        }

        $this->deliverExternal($dispatch);

        return $dispatch->fresh();
    }

    public function deliverInApp(MessageDispatch $dispatch, ?User $recipientUser): void
    {
        if (! $recipientUser) {
            $this->markFailed($dispatch, 'In-app recipient missing');

            return;
        }

        $recipientUser->notify(new DispatchInAppNotification(
            (string) ($dispatch->subject ?? 'Notification'),
            $dispatch->body,
            $dispatch->event_key,
            $dispatch->meta ?? [],
        ));

        $dispatch->update([
            'status' => MessageDispatch::STATUS_SENT,
            'sent_at' => now(),
        ]);
    }

    public function deliverExternal(MessageDispatch $dispatch): void
    {
        if (self::$forceFail) {
            $this->markFailed($dispatch, 'Forced failure for testing');

            return;
        }

        $provider = $this->providers[$dispatch->channel] ?? null;

        if (! $provider) {
            $this->markFailed($dispatch, 'Unknown channel');

            return;
        }

        $result = $provider->send($dispatch);

        if ($result['ok']) {
            $dispatch->update([
                'status' => MessageDispatch::STATUS_SENT,
                'provider' => $result['provider'] ?? 'log',
                'provider_message_id' => $result['provider_message_id'] ?? null,
                'sent_at' => now(),
                'error_message' => null,
            ]);
        } else {
            $this->markFailed($dispatch, $result['error'] ?? 'Delivery failed');
        }
    }

    public function markFailed(MessageDispatch $dispatch, string $reason): void
    {
        $dispatch->update([
            'status' => MessageDispatch::STATUS_FAILED,
            'error_message' => $reason,
            'failed_at' => now(),
        ]);
    }

    public function retryFailed(MessageDispatch $dispatch, User $actor): MessageDispatch
    {
        $dispatch->update([
            'status' => MessageDispatch::STATUS_PENDING,
            'attempts' => $dispatch->attempts + 1,
            'error_message' => null,
            'failed_at' => null,
            'queued_at' => now(),
        ]);

        if ($dispatch->channel === MessageDispatch::CHANNEL_IN_APP) {
            $user = $dispatch->recipient_id
                ? User::query()->find($dispatch->recipient_id)
                : null;
            $this->deliverInApp($dispatch, $user);
        } else {
            $this->deliverExternal($dispatch->fresh());
        }

        $this->auditLogger->log('communication', 'dispatch.retry', $dispatch->fresh(), null, null, null, (string) $actor->id);

        return $dispatch->fresh();
    }

    /**
     * @return Builder<MessageDispatch>
     */
    public function failedQuery(): Builder
    {
        return MessageDispatch::query()
            ->where('status', MessageDispatch::STATUS_FAILED)
            ->orderByDesc('failed_at');
    }
}
