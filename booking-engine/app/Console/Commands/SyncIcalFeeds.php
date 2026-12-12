<?php

namespace App\Console\Commands;

use App\Models\IcalFeed;
use App\Services\IcalService;
use Illuminate\Console\Command;

class SyncIcalFeeds extends Command
{
    protected $signature = 'ical:sync';

    protected $description = 'Sync all active Booking.com / Airbnb / OTA iCal feeds';

    public function handle(IcalService $icalService): int
    {
        $feeds = IcalFeed::where('is_active', true)->get();

        foreach ($feeds as $feed) {
            $res = $icalService->syncFeed($feed);
            if ($res['ok']) {
                $this->info("Synced feed #{$feed->id} ({$feed->channel}): {$res['count']} events.");
            } else {
                $this->error("Failed feed #{$feed->id} ({$feed->channel}): {$res['error']}");
            }
        }

        return self::SUCCESS;
    }
}
