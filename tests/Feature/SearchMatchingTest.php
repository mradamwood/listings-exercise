<?php

namespace Tests\Feature;

use App\Enums\PropertyType;
use App\Models\Branch;
use App\Models\Listing;
use App\Models\SavedSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * What counts as a match. Matching runs in two directions — listings for a
 * search (the listings page, a saved search's current matches) and searches for a listing (going
 * live) — so every case is checked both ways to keep them in agreement.
 */
class SearchMatchingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $criteria
     */
    #[DataProvider('cases')]
    public function test_matching_agrees_in_both_directions(array $criteria, bool $expected): void
    {
        // The listing every case is judged against.
        $listing = Listing::factory()->live()
            ->for(Branch::factory()->create(['region' => 'Manchester']))
            ->create([
                'price' => 300_000,
                'bedrooms' => 3,
                'property_type' => PropertyType::Terraced,
            ]);

        $search = SavedSearch::factory()->create($criteria);

        $this->assertSame(
            $expected,
            Listing::query()->matching($search->criteria())->whereKey($listing->id)->exists(),
            'Listing::matching() disagrees with the expected result.',
        );
        $this->assertSame(
            $expected,
            SavedSearch::query()->matchingListing($listing)->whereKey($search->id)->exists(),
            'SavedSearch::matchingListing() disagrees with the expected result.',
        );
    }

    /**
     * @return array<string, array{array<string, mixed>, bool}>
     */
    public static function cases(): array
    {
        return [
            'no criteria matches anything' => [[], true],

            'max price above' => [['max_price' => 350_000], true],
            'max price equal is inclusive' => [['max_price' => 300_000], true],
            'max price below' => [['max_price' => 299_999], false],

            'min price below' => [['min_price' => 250_000], true],
            'min price equal is inclusive' => [['min_price' => 300_000], true],
            'min price above' => [['min_price' => 300_001], false],

            'price range around' => [['min_price' => 250_000, 'max_price' => 350_000], true],
            'price range below' => [['min_price' => 100_000, 'max_price' => 200_000], false],

            'min bedrooms below' => [['min_bedrooms' => 2], true],
            'min bedrooms equal is inclusive' => [['min_bedrooms' => 3], true],
            'min bedrooms above' => [['min_bedrooms' => 4], false],

            'same property type' => [['property_type' => PropertyType::Terraced], true],
            'other property type' => [['property_type' => PropertyType::Flat], false],

            'same region' => [['region' => 'Manchester'], true],
            'other region' => [['region' => 'Leeds'], false],

            'all criteria met' => [[
                'min_price' => 200_000,
                'max_price' => 300_000,
                'min_bedrooms' => 3,
                'property_type' => PropertyType::Terraced,
                'region' => 'Manchester',
            ], true],
            'all but one criterion met' => [[
                'min_price' => 200_000,
                'max_price' => 300_000,
                'min_bedrooms' => 3,
                'property_type' => PropertyType::Terraced,
                'region' => 'Leeds',
            ], false],
        ];
    }
}
