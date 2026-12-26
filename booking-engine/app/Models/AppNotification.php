<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AppNotification extends Model
{
    protected $fillable = [
        'property_id',
        'type',
        'severity',
        'title',
        'message',
        'link_url',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public static function notifyProperty(int $propertyId, string $type, string $title, ?string $message = null, ?string $linkUrl = null, string $severity = 'info'): self
    {
        $notification = static::create([
            'property_id' => $propertyId,
            'type' => $type,
            'severity' => $severity,
            'title' => $title,
            'message' => $message,
            'link_url' => $linkUrl,
        ]);

        $sendEmail = static function () use ($title, $message, $linkUrl, $type) {
            try {
                $recipients = User::whereIn('role', ['admin', 'manager'])
                    ->pluck('email')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                if (empty($recipients)) {
                    $recipients = User::pluck('email')->filter()->unique()->values()->all();
                }

                if (empty($recipients)) {
                    return;
                }

                $url = $linkUrl ?: config('app.url', 'https://app.sigiriheavenvilla.com');
                $body = "Sigiri Heaven Villa Notification\n"
                    . "Type: {$type}\n"
                    . "Title: {$title}\n"
                    . ($message ? "Details: {$message}\n" : '')
                    . "\nView in dashboard: {$url}\n";

                Mail::raw($body, function ($mail) use ($recipients, $title) {
                    $mail->to($recipients)
                        ->subject("[Sigiri Heaven Villa] {$title}");
                });
            } catch (\Throwable $e) {
                Log::warning('Notification email failed: ' . $e->getMessage());
            }
        };

        if (DB::transactionLevel() > 0) {
            DB::afterCommit($sendEmail);
        } else {
            $sendEmail();
        }

        return $notification;
    }
}
