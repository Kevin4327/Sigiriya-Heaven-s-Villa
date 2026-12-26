<?php

namespace Database\Seeders;

use App\Models\EmailTemplate;
use App\Models\Property;
use App\Models\Room;
use App\Models\SuiteType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Sigiri Heaven Villa Owner',
            'email' => 'admin@sigiriheavenvilla.com',
            'password' => Hash::make('SigiriyaAdmin2026!'),
            'role' => 'admin',
        ]);

        $property = Property::create([
            'name' => 'Sigiri Heaven Villa',
            'slug' => 'sigiriyas-heaven-villa',
            'type' => 'villa',
            'email' => 'reservations@sigiriheavenvilla.com',
            'phone' => '+94 76 916 7308',
            'whatsapp' => '+94 76 916 7308',
            'address' => '106/A Kalapuraya, Sigiriya, Sri Lanka',
            'currency' => 'USD',
            'check_in_time' => '11:00',
            'check_out_time' => '10:00',
            'tax_percent' => 0.00,
            'api_key' => 'shv_nexa_live_2026',
            'is_active' => true,
        ]);

        $villas = [
            [
                'name' => 'Villa 01',
                'slug' => 'villa-01',
                'category' => 'Private Villa',
                'description' => 'Air-conditioned and soundproofed private villa with an extra-long double bed, hot-shower bathroom, free WiFi, and a garden-view veranda.',
                'image_path' => 'https://sigiriheavenvilla.com/images/property/villa-01-bedroom.jpg',
                'base_rate' => 42,
                'max_adults' => 2,
                'max_children' => 1,
                'bed_config' => 'Extra-long double bed',
                'size_sqm' => 38,
                'amenities' => ['Air conditioning', 'Soundproofing', 'Free WiFi', 'Private bathroom with hot shower', 'Garden-view veranda', 'Refrigerator & electric kettle', 'Free private parking'],
                'accent_color' => '#2d5a43',
                'sort_order' => 1,
                'room' => ['VILLA-01', 'Villa 01 · Garden View', 'Ground Floor', 'clean'],
            ],
            [
                'name' => 'Villa 02',
                'slug' => 'villa-02',
                'category' => 'Private Villa',
                'description' => 'Standalone private villa offered separately from Villa 01, featuring air conditioning, soundproofing, extra-long double bed, private bathroom, and garden-view veranda.',
                'image_path' => 'https://sigiriheavenvilla.com/images/property/villa-02-bedroom.jpg',
                'base_rate' => 42,
                'max_adults' => 2,
                'max_children' => 1,
                'bed_config' => 'Extra-long double bed',
                'size_sqm' => 38,
                'amenities' => ['Air conditioning', 'Soundproofing', 'Free WiFi', 'Private bathroom with hot shower', 'Garden-view veranda', 'Refrigerator & electric kettle', 'Free private parking'],
                'accent_color' => '#1e3a2f',
                'sort_order' => 2,
                'room' => ['VILLA-02', 'Villa 02 · Garden View', 'Ground Floor', 'clean'],
            ],
        ];

        foreach ($villas as $v) {
            $roomData = $v['room'];
            unset($v['room']);

            $suite = SuiteType::create([
                'property_id' => $property->id,
                ...$v,
                'is_active' => true,
            ]);

            Room::create([
                'property_id' => $property->id,
                'suite_type_id' => $suite->id,
                'room_number' => $roomData[0],
                'name' => $roomData[1],
                'housekeeping_status' => $roomData[3],
                'is_active' => true,
            ]);
        }
    }
}
