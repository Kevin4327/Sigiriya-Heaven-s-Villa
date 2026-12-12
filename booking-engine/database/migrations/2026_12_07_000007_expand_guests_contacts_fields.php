<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->string('id_type')->nullable()->after('country'); // passport, national_id, driving_license
            $table->string('city')->nullable()->after('id_number');
            $table->string('address')->nullable()->after('city');
            $table->date('date_of_birth')->nullable()->after('address');
            $table->string('company_name')->nullable()->after('date_of_birth');
            $table->string('emergency_contact_name')->nullable()->after('company_name');
            $table->string('emergency_contact_phone')->nullable()->after('emergency_contact_name');
            $table->string('preferences')->nullable()->after('emergency_contact_phone');
        });
    }

    public function down(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->dropColumn([
                'id_type',
                'city',
                'address',
                'date_of_birth',
                'company_name',
                'emergency_contact_name',
                'emergency_contact_phone',
                'preferences',
            ]);
        });
    }
};
