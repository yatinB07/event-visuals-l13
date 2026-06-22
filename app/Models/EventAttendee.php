<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\EventAttendeeObserver;
use Database\Factories\EventAttendeeFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @use HasFactory<EventAttendeeFactory>
 *
 * @property int $id
 * @property int $event_id
 * @property string $name
 * @property string $email
 * @property Carbon|null $confirmation_sent_at
 * @property Carbon|null $reminder_3d_sent_at
 * @property Carbon|null $reminder_24h_sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Event|null $event
 */
#[ObservedBy(EventAttendeeObserver::class)]
class EventAttendee extends Model
{
    /** @use HasFactory<EventAttendeeFactory> */
    use HasFactory;

    use Notifiable;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'confirmation_sent_at' => 'datetime',
            'reminder_3d_sent_at' => 'datetime',
            'reminder_24h_sent_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
