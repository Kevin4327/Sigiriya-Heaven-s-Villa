<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\IcalFeed;
use App\Models\Room;
use App\Models\RoomBlock;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class IcalService
{
    public function generateRoomIcs(Room $room): string
    {
        $room->loadMissing('property');
        $host = parse_url(config('app.url', 'https://app.sigiriheavenvilla.com'), PHP_URL_HOST) ?: 'app.sigiriheavenvilla.com';
        $dtStamp = now('UTC')->format('Ymd\THis\Z');

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Sigiri Heaven Villa//Booking Engine//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:' . $this->escapeIcs("{$room->property->name} - {$room->room_number}"),
        ];

        $bookings = $room->bookings()
            ->whereIn('status', ['pending', 'confirmed', 'checked_in'])
            ->whereDate('check_out', '>=', now()->subDays(7)->toDateString())
            ->get();

        foreach ($bookings as $b) {
            $lines = array_merge($lines, [
                'BEGIN:VEVENT',
                "UID:booking-{$b->id}-{$b->reference}@{$host}",
                "DTSTAMP:{$dtStamp}",
                'DTSTART;VALUE=DATE:' . $b->check_in->format('Ymd'),
                'DTEND;VALUE=DATE:' . $b->check_out->format('Ymd'),
                'SUMMARY:' . $this->escapeIcs("Reserved ({$b->reference})"),
                'STATUS:CONFIRMED',
                'END:VEVENT',
            ]);
        }

        // Include manual maintenance blocks, but exclude external iCal blocks to avoid echo loops
        $manualBlocks = $room->blocks()
            ->where('is_active', true)
            ->whereNull('ical_feed_id')
            ->whereDate('end_date', '>=', now()->subDays(7)->toDateString())
            ->get();

        foreach ($manualBlocks as $bl) {
            $lines = array_merge($lines, [
                'BEGIN:VEVENT',
                "UID:block-{$bl->id}@{$host}",
                "DTSTAMP:{$dtStamp}",
                'DTSTART;VALUE=DATE:' . $bl->start_date->format('Ymd'),
                'DTEND;VALUE=DATE:' . $bl->end_date->format('Ymd'),
                'SUMMARY:' . $this->escapeIcs("Blocked: {$bl->reason}"),
                'STATUS:CONFIRMED',
                'END:VEVENT',
            ]);
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines) . "\r\n";
    }

    /**
     * Parse RFC 5545 VEVENTs into [uid, start_date, end_date, summary].
     */
    public function parseIcs(string $raw): array
    {
        // Unfold RFC 5545 folded lines (CRLF/LF followed by space or tab)
        $unfolded = preg_replace("/\r?\n[ \t]/", '', $raw);
        $lines = preg_split("/\r?\n/", (string) $unfolded);

        $events = [];
        $current = null;

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === 'BEGIN:VEVENT') {
                $current = [];
                continue;
            }
            if ($trimmed === 'END:VEVENT') {
                if (! empty($current['start_date']) && ! empty($current['end_date']) && $current['end_date'] > $current['start_date']) {
                    $current['uid'] ??= md5($current['start_date'] . '|' . $current['end_date'] . '|' . ($current['summary'] ?? ''));
                    $current['summary'] ??= 'External Reservation';
                    $events[] = $current;
                }
                $current = null;
                continue;
            }
            if ($current === null || ! str_contains($trimmed, ':')) {
                continue;
            }

            [$propPart, $value] = explode(':', $trimmed, 2);
            $propName = strtoupper(explode(';', $propPart, 2)[0]);

            if ($propName === 'UID') {
                $current['uid'] = trim($value);
            } elseif ($propName === 'SUMMARY') {
                $current['summary'] = str_replace(['\\,', '\\;', '\\n'], [',', ';', ' '], trim($value));
            } elseif ($propName === 'DTSTART') {
                $current['start_date'] = $this->parseIcsDate(trim($value));
            } elseif ($propName === 'DTEND') {
                $current['end_date'] = $this->parseIcsDate(trim($value));
            }
        }

        return $events;
    }

    public function syncFeed(IcalFeed $feed, ?string $rawIcs = null): array
    {
        try {
            if ($rawIcs === null) {
                $response = Http::timeout(15)->get($feed->import_url);
                if (! $response->successful()) {
                    throw new \RuntimeException("HTTP {$response->status()} fetching feed.");
                }
                $rawIcs = $response->body();
            }

            if (! str_contains($rawIcs, 'BEGIN:VCALENDAR')) {
                throw new \RuntimeException('Invalid iCal feed (missing BEGIN:VCALENDAR).');
            }

            $events = $this->parseIcs($rawIcs);
            $channelLabel = match ($feed->channel) {
                'booking_com' => 'Booking.com',
                'airbnb' => 'Airbnb',
                'agoda' => 'Agoda',
                default => 'External iCal',
            };

            $importedUids = [];

            DB::transaction(function () use ($feed, $events, $channelLabel, &$importedUids) {
                foreach ($events as $ev) {
                    $importedUids[] = $ev['uid'];
                    RoomBlock::updateOrCreate(
                        [
                            'ical_feed_id' => $feed->id,
                            'external_uid' => $ev['uid'],
                        ],
                        [
                            'property_id' => $feed->property_id,
                            'room_id' => $feed->room_id,
                            'start_date' => $ev['start_date'],
                            'end_date' => $ev['end_date'],
                            'reason' => "{$channelLabel}: {$ev['summary']}",
                            'is_active' => true,
                        ]
                    );
                }

                // Deactivate blocks that were removed/cancelled on the OTA calendar
                RoomBlock::where('ical_feed_id', $feed->id)
                    ->when(! empty($importedUids), fn ($q) => $q->whereNotIn('external_uid', $importedUids))
                    ->update(['is_active' => false]);

                $feed->update([
                    'last_synced_at' => now(),
                    'last_status' => 'success',
                    'last_message' => count($events) . ' event(s) synced.',
                    'events_imported' => count($events),
                ]);
            });

            return ['ok' => true, 'count' => count($events)];
        } catch (\Throwable $e) {
            $feed->update([
                'last_synced_at' => now(),
                'last_status' => 'error',
                'last_message' => $e->getMessage(),
            ]);

            AppNotification::notifyProperty(
                $feed->property_id,
                'ical_error',
                "iCal Sync Failed ({$feed->channel})",
                $e->getMessage(),
                route('channels.index'),
                'danger'
            );

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    private function parseIcsDate(string $value): ?string
    {
        if (preg_match('/^(\d{4})(\d{2})(\d{2})/', $value, $m)) {
            return Carbon::createFromDate((int) $m[1], (int) $m[2], (int) $m[3])->toDateString();
        }
        return null;
    }

    private function escapeIcs(string $text): string
    {
        return str_replace(['\\', ',', ';', "\n", "\r"], ['\\\\', '\\,', '\\;', '\\n', ''], $text);
    }
}
