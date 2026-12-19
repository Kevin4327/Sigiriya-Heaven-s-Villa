<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->decimal('usd_to_lkr_rate', 10, 2)->default(300.00)->after('currency');
        });

        Schema::table('suite_types', function (Blueprint $table) {
            $table->decimal('original_rate', 10, 2)->nullable()->after('base_rate');
            $table->decimal('base_rate_lkr', 10, 2)->nullable()->after('original_rate');
            $table->decimal('original_rate_lkr', 10, 2)->nullable()->after('base_rate_lkr');
            $table->string('discount_label', 40)->nullable()->after('original_rate_lkr');
        });
    }

    public function down(): void
    {
        Schema::table('suite_types', function (Blueprint $table) {
            $table->dropColumn(['original_rate', 'base_rate_lkr', 'original_rate_lkr', 'discount_label']);
        });

        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn('usd_to_lkr_rate');
        });
    }
};
