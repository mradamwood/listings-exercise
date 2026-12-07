<?php

namespace Database\Factories;

use App\Models\SavedSearch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SavedSearch>
 */
class SavedSearchFactory extends Factory
{
    protected $model = SavedSearch::class;

    /**
     * No criteria by default, so a test states exactly the criteria it cares
     * about rather than inheriting random ones that might not match.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'min_price' => null,
            'max_price' => null,
            'min_bedrooms' => null,
            'property_type' => null,
            'region' => null,
            'backfill_days' => null,
        ];
    }
}
