<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Export;

use App\Models\EventAttendee;
use Illuminate\Support\LazyCollection;

final readonly class AttendeeCsvExporter
{
    private const HEADERS = [
        'name',
        'email',
        'registered_at',
        'confirmation_sent_at',
        'reminder_3d_sent_at',
        'reminder_24h_sent_at',
    ];

    /**
     * Characters that begin a spreadsheet formula — prefix with a single quote
     * to neutralise CSV formula injection (CWE-1236).
     */
    private const FORMULA_CHARS = ['=', '+', '-', '@', "\t", "\r"];

    /**
     * Stream CSV rows to the current output buffer.
     * Call this inside a response()->streamDownload() callback.
     *
     * @param  LazyCollection<int, EventAttendee>  $attendees
     */
    public function stream(LazyCollection $attendees): void
    {
        $handle = fopen('php://output', 'w');

        if ($handle === false) {
            return;
        }

        fputcsv($handle, self::HEADERS);

        foreach ($attendees as $attendee) {
            fputcsv($handle, [
                $this->sanitize($attendee->name),
                $this->sanitize($attendee->email),
                $attendee->created_at?->toIso8601String(),
                $attendee->confirmation_sent_at?->toIso8601String(),
                $attendee->reminder_3d_sent_at?->toIso8601String(),
                $attendee->reminder_24h_sent_at?->toIso8601String(),
            ]);
        }

        fclose($handle);
    }

    /**
     * Prefix any value that starts with a formula-trigger character with a
     * single quote so spreadsheet applications treat it as plain text.
     */
    private function sanitize(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        if (in_array($value[0], self::FORMULA_CHARS, true)) {
            return "'{$value}";
        }

        return $value;
    }
}
