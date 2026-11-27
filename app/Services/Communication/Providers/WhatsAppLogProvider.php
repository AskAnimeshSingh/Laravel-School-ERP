<?php

namespace App\Services\Communication\Providers;

use App\Models\MessageDispatch;
use App\Services\Communication\Contracts\ChannelProvider;
use App\Services\SettingsService;

class WhatsAppLogProvider implements ChannelProvider
{
    public function __construct(private SettingsService $settings) {}

    public function channel(): string
    {
        return MessageDispatch::CHANNEL_WHATSAPP;
    }

    public function send(MessageDispatch $dispatch): array
    {
        if (! $this->settings->get('whatsapp', 'enabled', false)) {
            return ['ok' => false, 'error' => 'Channel disabled'];
        }

        if ((string) $this->settings->get('whatsapp', 'status', 'NOT LINKED') !== 'LIVE') {
            return ['ok' => false, 'error' => 'WhatsApp bridge not linked'];
        }

        if (blank($dispatch->recipient_address)) {
            return ['ok' => false, 'error' => 'Recipient address missing'];
        }

        return [
            'ok' => true,
            'provider' => 'log',
            'provider_message_id' => 'wa-log-'.uniqid(),
        ];
    }
}
