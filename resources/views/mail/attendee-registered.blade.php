<x-mail::message>
# You're Registered!

Hi {{ $attendee->name }},

You are confirmed for the event below. We look forward to seeing you there!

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

If you have any questions, simply reply to this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
