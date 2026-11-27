<?php

namespace App\Services\Communication\Contracts;

use App\Models\MessageDispatch;

interface ChannelProvider
{
    public function channel(): string;

    /**
     * @return array{ok: bool, provider?: string|null, provider_message_id?: string|null, error?: string|null}
     */
    public function send(MessageDispatch $dispatch): array;
}
