<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('page_key', 60);
            $table->string('slot_key', 60);
            $table->string('label', 120);
            $table->string('image_url', 500);
            $table->string('alt_text', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['property_id', 'page_key', 'slot_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_images');
    }
};
