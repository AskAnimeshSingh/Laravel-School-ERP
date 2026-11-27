<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'event_key',
    'channel',
    'recipient_type',
    'recipient_id',
    'recipient_address',
    'locale',
    'subject',
    'body',
    'status',
    'provider',
    'provider_message_id',
    'error_message',
    'attempts',
    'meta',
    'queued_at',
    'sent_at',
    'failed_at',
])]
class MessageDispatch extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_QUEUED = 'queued';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    public const CHANNEL_IN_APP = 'in_app';

    public const CHANNEL_SMS = 'sms';

    public const CHANNEL_EMAIL = 'email';

    public const CHANNEL_WHATSAPP = 'whatsapp';

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'attempts' => 'integer',
            'queued_at' => 'datetime',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    public function recipient(): MorphTo
    {
        return $this->morphTo();
    }
}
