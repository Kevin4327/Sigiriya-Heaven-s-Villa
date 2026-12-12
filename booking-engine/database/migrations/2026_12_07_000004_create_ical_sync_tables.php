<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->string('ical_token', 64)->nullable()->unique()->after('is_active');
        });

        // Backfill existing rooms with unique iCal export tokens
        DB::table('rooms')->whereNull('ical_token')->get()->each(function ($room) {
            DB::table('rooms')->where('id', $room->id)->update([
                'ical_token' => Str::random(32),
            ]);
        });

        Schema::create('ical_feeds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->string('channel'); // booking_com, airbnb, agoda, other
            $table->string('label')->nullable();
            $table->text('import_url');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_synced_at')->nullable();
            $table->string('last_status')->nullable(); // success, error
            $table->text('last_message')->nullable();
            $table->unsignedInteger('events_imported')->default(0);
            $table->timestamps();
        });

        Schema::table('room_blocks', function (Blueprint $table) {
            $table->foreignId('ical_feed_id')->nullable()->after('property_id')->constrained('ical_feeds')->cascadeOnDelete();
            $table->string('external_uid')->nullable()->after('ical_feed_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('room_blocks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ical_feed_id');
            $table->dropColumn('external_uid');
        });

        Schema::dropIfExists('ical_feeds');

        Schema::table('rooms', function (Blueprint $table) {
            $table->dropColumn('ical_token');
        });
    }
};
