<?php

namespace Database\Seeders;

use App\Models\Code;
use App\Models\PointOfInterest;
use App\Models\PoiTranslation;
use App\Models\Property;
use App\Models\PropertyTranslation;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $demoHost = User::factory()->create([
            'name' => 'Demo Host',
            'email' => 'host@hostshield.test',
        ]);

        $property = Property::factory()->for($demoHost)->create([
            'name' => 'Seaside Cottage',
            'total_scans' => 142,
            'last_scanned_at' => now()->subDays(2),
        ]);

        Code::factory()->for($property)->create([
            'activated_at' => now()->subMonth(),
        ]);

        PropertyTranslation::factory()->for($property)->create([
            'locale' => 'en',
            'house_rules' => 'No smoking indoors. Quiet hours after 22:00.',
            'checkin_instructions' => 'Key is in the lockbox by the front door. Code: 1234.',
            'local_tips' => 'The bakery on Main Street opens at 7am — best croissants in town.',
            'description' => 'A cozy cottage steps from the beach.',
        ]);

        $restaurant = PointOfInterest::factory()->for($property)->create([
            'category' => 'restaurant',
            'name' => 'Harbour Bistro',
            'sort_order' => 0,
        ]);

        PoiTranslation::factory()->for($restaurant)->create([
            'locale' => 'en',
            'note' => 'Great seafood, reservations recommended on weekends.',
        ]);

        $transport = PointOfInterest::factory()->for($property)->create([
            'category' => 'transport',
            'name' => 'Bus Stop #12',
            'sort_order' => 1,
        ]);

        PoiTranslation::factory()->for($transport)->create([
            'locale' => 'en',
            'note' => 'Line 4 runs every 15 minutes to the city centre.',
        ]);

        Code::factory()->count(10)->unclaimed()->create();
    }
}
