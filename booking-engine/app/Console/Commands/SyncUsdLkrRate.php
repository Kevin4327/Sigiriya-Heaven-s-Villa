<?php

namespace App\Console\Commands;

use App\Models\Property;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class SyncUsdLkrRate extends Command
{
    protected $signature = 'fx:sync-lkr';
    protected $description = 'Fetch today\'s live USD to LKR exchange rate and update property settings';

    public function handle(): int
    {
        $rate = self::fetchLiveRate();
        if ($rate === null) {
            $this->error('Unable to fetch live USD-LKR exchange rate.');
            return self::FAILURE;
        }

        Property::query()->update(['usd_to_lkr_rate' => $rate]);
        Cache::forever('fx_lkr_last_synced', now('Asia/Colombo')->format('Y-m-d H:i'));

        $this->info("Updated USD -> LKR rate to {$rate}");
        return self::SUCCESS;
    }

    public static function fetchLiveRate(): ?float
    {
        $urls = [
            'https://open.er-api.com/v6/latest/USD',
            'https://api.exchangerate-api.com/v4/latest/USD',
        ];

        foreach ($urls as $url) {
            try {
                $res = Http::timeout(6)->acceptJson()->get($url);
                if (! $res->ok()) {
                    continue;
                }
                $lkr = $res->json('rates.LKR');
                if (is_numeric($lkr) && (float) $lkr >= 150 && (float) $lkr <= 1000) {
                    return round((float) $lkr, 2);
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return null;
    }
}
