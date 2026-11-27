<?php

namespace App\Services\Communication\Providers;

use App\Models\MessageDispatch;
use App\Services\Communication\Contracts\ChannelProvider;
use App\Services\SettingsService;

class EmailLogProvider implements ChannelProvider
{
    public function __construct(private SettingsService $settings) {}

    public function channel(): string
    {
        return MessageDispatch::CHANNEL_EMAIL;
    }

    public function send(MessageDispatch $dispatch): array
    {
        if (! $this->settings->get('email', 'enabled', false)) {
            return ['ok' => false, 'error' => 'Channel disabled'];
        }

        if (blank($dispatch->recipient_address)) {
            return ['ok' => false, 'error' => 'Recipient address missing'];
        }

        return [
            'ok' => true,
            'provider' => 'log',
            'provider_message_id' => 'email-log-'.uniqid(),
        ];
    }
}
