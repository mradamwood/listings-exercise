<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Listing;
use App\Models\User;
use App\Services\SavedSearchAlerts;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(SavedSearchAlerts $alerts): void
    {
        // The demo user that the auth stub resolves every API request as.
        $demoUser = User::factory()->create([
            'name' => 'Demo User',
            'email' => 'demo@street.example',
        ]);

        $branches = Branch::factory(8)->create();

        foreach ($branches as $branch) {
            Listing::factory(rand(18, 30))->live()->for($branch)->create();
            Listing::factory(rand(3, 6))->underOffer()->for($branch)->create();
            Listing::factory(rand(4, 8))->sold()->for($branch)->create();
            Listing::factory(rand(2, 5))->for($branch)->create(); // drafts
        }

        // A saved search with a backfill, so the demo user has some alerts to look
        // at straight away. Saved after the listings exist, as a real one would be.
        // Region only, over 30 days: the seeded live dates are spread over three
        // months, so a narrower search can easily backfill nothing.
        $savedSearch = $demoUser->savedSearches()->create([
            'region' => $branches->first()->region,
            'backfill_days' => 30,
        ]);
        $alerts->backfill($savedSearch);
    }
}
