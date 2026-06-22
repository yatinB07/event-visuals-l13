<?php

declare(strict_types=1);

return [

    'pagination_size' => (int) env('EVENTS_PER_PAGE', 50),

    'placeholder_count' => (int) env('EVENT_PLACEHOLDER_COUNT', 6),

    'placeholder_extension' => env('EVENT_PLACEHOLDER_EXT', 'svg'),

    'image_disk' => env('EVENT_IMAGE_DISK', 'public'),

    'reminder_tolerance_hours' => (int) env('EVENT_REMINDER_TOLERANCE_HOURS', 1),

    'reminders' => [
        // How many hours before the event the "3-day" reminder window is centred on.
        // Changing EVENT_REMINDER_3D_HOURS shifts the entire window with no code change.
        'three_day_hours' => (int) env('EVENT_REMINDER_3D_HOURS', 72),

        // How many hours before the event the "24-hour" reminder window is centred on.
        'day_hours' => (int) env('EVENT_REMINDER_24H_HOURS', 24),
    ],

    // When booked/capacity >= this threshold (and not sold out), show "filling fast".
    'filling_fast_threshold' => (float) env('EVENT_FILLING_FAST_THRESHOLD', 0.8),

    // Only published and sold_out are publicly visible; draft and cancelled are never shown.
    'public_statuses' => ['published', 'sold_out'],

    'types' => ['concert', 'conference', 'workshop', 'festival', 'networking', 'sports', 'meetup', 'exhibition'],

    'map_max_markers' => (int) env('EVENT_MAP_MAX_MARKERS', 500),

    'upload' => [
        'max_size_kb' => (int) env('EVENT_IMAGE_MAX_KB', 4096),
        'allowed_mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        'max_per_event' => (int) env('EVENT_IMAGE_MAX_PER_EVENT', 8),
    ],

    'ics' => [
        'prodid' => env('EVENT_ICS_PRODID', '-//Event Visuals//EN'),
        'organizer_name' => env('EVENT_ICS_ORGANIZER_NAME', 'Event Visuals'),
        'organizer_email' => env('EVENT_ICS_ORGANIZER_EMAIL', 'hello@example.com'),
    ],

    'map' => [
        'tile_url' => env('EVENT_MAP_TILE_URL', 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'attribution' => env('EVENT_MAP_ATTRIBUTION', '© OpenStreetMap contributors'),
    ],

    'analytics_cache_ttl' => (int) env('EVENTS_ANALYTICS_TTL', 300),

    'seed_rows' => (int) env('SEED_ROWS', 1_250_000),

    'admin' => [
        'email' => env('ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('ADMIN_PASSWORD', 'password'),
    ],

];
