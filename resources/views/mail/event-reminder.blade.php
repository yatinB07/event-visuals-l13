<x-mail::message>
# Event Reminder

Hi {{ $attendee->name }},

This is a reminder that **{{ $attendee->event?->payload['name'] ?? 'your event' }}** starts in **{{ $reminderType->labelForMail() }}**.

@if($attendee->event)
**Location:** {{ $attendee->event->location_label ?? 'TBA' }}

**Starts:** {{ \Carbon\Carbon::createFromTimestamp($attendee->event->created_time)->format('D, j M Y \a\t g:ia') }}
@endif

Don't miss it!

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
