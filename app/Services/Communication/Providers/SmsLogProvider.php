<?php

namespace App\Services\Communication\Providers;

use App\Models\MessageDispatch;
use App\Services\Communication\Contracts\ChannelProvider;
use App\Services\SettingsService;

class SmsLogProvider implements ChannelProvider
{
    public function __construct(private SettingsService $settings) {}

    public function channel(): string
    {
        return MessageDispatch::CHANNEL_SMS;
    }

    public function send(MessageDispatch $dispatch): array
    {
        if (! $this->settings->get('sms', 'enabled', false)) {
            return ['ok' => false, 'error' => 'SMS provider not enabled'];
        }

        if (blank($dispatch->recipient_address)) {
            return ['ok' => false, 'error' => 'Recipient address missing'];
        }

        $provider = (string) $this->settings->get('sms', 'provider', 'log');

        return [
            'ok' => true,
            'provider' => $provider,
            'provider_message_id' => 'sms-log-'.uniqid(),
        ];
    }
}
