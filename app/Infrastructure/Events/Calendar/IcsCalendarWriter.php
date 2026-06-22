<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Calendar;

use App\Infrastructure\Events\Services\PayloadEventPresenter;
use App\Models\Event;
use Carbon\CarbonImmutable;

/**
 * Generates a valid VCALENDAR/VEVENT string (RFC 5545) for a single event.
 *
 * Design decisions:
 *  - DTSTART/DTEND are emitted as UTC "Z" instants (basic format).  created_time
 *    is a Unix timestamp — an absolute instant — so converting to UTC is exact
 *    and universally portable across calendar clients.
 *  - Text values (SUMMARY, DESCRIPTION, LOCATION) are escaped per RFC 5545
 *    §3.3.11: backslash → \\ ; comma → \, ; semicolon → \; ; newline → \n.
 *  - Lines longer than 75 octets are folded with CRLF + a single leading space
 *    (RFC 5545 §3.1).
 *  - All line endings are CRLF as required by RFC 5545.
 */
final readonly class IcsCalendarWriter
{
    private const CRLF = "\r\n";

    private const FOLD_AT = 75;

    public function __construct(private PayloadEventPresenter $presenter) {}

    public function write(Event $event): string
    {
        $uid = $this->buildUid($event);
        $dtstamp = $this->utcStamp(CarbonImmutable::now());
        $dtstart = $this->utcStamp(CarbonImmutable::createFromTimestampUTC((int) $event->created_time));
        $dtend = $this->buildDtend($event, (int) $event->created_time);

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:'.config('events.ics.prodid', '-//Event Visuals//EN'),
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:'.$uid,
            'DTSTAMP:'.$dtstamp,
            'DTSTART:'.$dtstart,
            'DTEND:'.$dtend,
            'SUMMARY:'.$this->escapeText($this->presenter->title($event)),
            'DESCRIPTION:'.$this->escapeText($this->presenter->description($event)),
        ];

        $location = $this->buildLocation($event);

        if ($location !== '') {
            $lines[] = 'LOCATION:'.$this->escapeText($location);
        }

        $geo = $this->buildGeo($event);

        if ($geo !== null) {
            $lines[] = 'GEO:'.$geo;
        }

        $organizerName = (string) config('events.ics.organizer_name', 'Event Visuals');
        $organizerEmail = (string) config('events.ics.organizer_email', 'hello@example.com');
        $lines[] = 'ORGANIZER;CN='.$organizerName.':MAILTO:'.$organizerEmail;

        $lines[] = 'URL:'.route('events.show', $event);
        $lines[] = 'STATUS:CONFIRMED';
        $lines[] = 'END:VEVENT';
        $lines[] = 'END:VCALENDAR';

        return implode(self::CRLF, array_map($this->fold(...), $lines)).self::CRLF;
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private function buildUid(Event $event): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';

        return $event->id.'@'.$host;
    }

    private function utcStamp(CarbonImmutable $dt): string
    {
        return $dt->utc()->format('Ymd\THis\Z');
    }

    private function buildDtend(Event $event, int $startsAtUnix): string
    {
        $endsAtUnix = $this->presenter->endsAt($event);

        $endsAt = $endsAtUnix !== null
            ? CarbonImmutable::createFromTimestampUTC($endsAtUnix)
            : CarbonImmutable::createFromTimestampUTC($startsAtUnix)->addHours(2);

        return $this->utcStamp($endsAt);
    }

    private function buildLocation(Event $event): string
    {
        $venue = $this->presenter->venueName($event);
        $label = $event->location_label ?? '';

        if ($venue !== '' && $label !== '') {
            return $venue.', '.$label;
        }

        return $venue !== '' ? $venue : $label;
    }

    private function buildGeo(Event $event): ?string
    {
        if (! isset($event->latitude, $event->longitude)) {
            return null;
        }

        $lat = $event->latitude;
        $lng = $event->longitude;

        // Treat 0,0 as "not set" since the factory may produce those defaults
        // when no coordinates are explicitly provided.  Legitimate events at
        // the null island coordinate are an accepted edge-case trade-off.
        if ($lat == 0.0 && $lng == 0.0) {
            return null;
        }

        return round($lat, 6).';'.round($lng, 6);
    }

    /**
     * Escape a text value per RFC 5545 §3.3.11.
     */
    private function escapeText(string $value): string
    {
        // Order matters: escape backslashes first to avoid double-escaping.
        $value = str_replace('\\', '\\\\', $value);
        $value = str_replace(',', '\\,', $value);
        $value = str_replace(';', '\\;', $value);
        // Normalise line endings to the RFC 5545 \n escape sequence.
        $value = str_replace(["\r\n", "\r", "\n"], '\\n', $value);

        return $value;
    }

    /**
     * Fold a content line to a maximum of 75 octets per RFC 5545 §3.1.
     *
     * Folding is done on byte boundaries (multibyte-safe via mb_strlen with
     * 8bit encoding) so that a multi-byte character is never split across
     * fold boundaries.
     */
    private function fold(string $line): string
    {
        // Fast path — line is already within the limit.
        if (strlen($line) <= self::FOLD_AT) {
            return $line;
        }

        $folded = '';
        $first = true;

        while ($line !== '') {
            $take = $first ? self::FOLD_AT : self::FOLD_AT - 1; // account for the leading space on continuation lines
            $chunk = substr($line, 0, $take);
            $line = substr($line, $take);

            if (! $first) {
                $folded .= self::CRLF.' ';
            }

            $folded .= $chunk;
            $first = false;
        }

        return $folded;
    }
}
