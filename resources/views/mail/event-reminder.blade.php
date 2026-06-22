<x-mail::message>
# Reminder: {{ $eventTitle }}

Hi {{ $attendee->name }},

This is a friendly reminder that **{{ $eventTitle }}** starts in **{{ $reminderType->labelForMail() }}**.

<x-mail::panel>
**{{ $eventTitle }}**

@if($formattedDate)
**Date & Time:** {{ $formattedDate }}
@endif

@if($attendee->event)
**Venue:** {{ $attendee->event->location_label ?? 'TBA' }}
@endif
</x-mail::panel>

@if($eventUrl)
<x-mail::button :url="$eventUrl">
View Event Details
</x-mail::button>
@endif

Don't miss it — we'll see you there!

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
