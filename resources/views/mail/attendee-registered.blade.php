<x-mail::message>
# You're Registered!

Hi {{ $attendee->name }},

You're confirmed for **{{ $attendee->event?->payload['name'] ?? 'the event' }}**.

@if($attendee->event)
**Location:** {{ $attendee->event->location_label ?? 'TBA' }}

**Starts:** {{ \Carbon\Carbon::createFromTimestamp($attendee->event->created_time)->format('D, j M Y \a\t g:ia') }}
@endif

We look forward to seeing you there!

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
