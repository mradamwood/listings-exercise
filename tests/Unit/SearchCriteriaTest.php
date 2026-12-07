<?php

namespace Tests\Unit;

use App\Enums\PropertyType;
use App\Support\SearchCriteria;
use PHPUnit\Framework\TestCase;

class SearchCriteriaTest extends TestCase
{
    public function test_it_reads_query_string_input(): void
    {
        $criteria = SearchCriteria::fromArray([
            'min_price' => '200000',
            'max_price' => '300000',
            'min_bedrooms' => '2',
            'property_type' => 'flat',
            'region' => 'Leeds',
            'per_page' => '50', // not a criterion; ignored
        ]);

        $this->assertSame(200_000, $criteria->minPrice);
        $this->assertSame(300_000, $criteria->maxPrice);
        $this->assertSame(2, $criteria->minBedrooms);
        $this->assertSame(PropertyType::Flat, $criteria->propertyType);
        $this->assertSame('Leeds', $criteria->region);
    }

    public function test_blank_and_missing_values_are_not_set(): void
    {
        $criteria = SearchCriteria::fromArray(['min_price' => '', 'region' => null]);

        $this->assertTrue($criteria->isEmpty());
        $this->assertSame([], $criteria->toArray());
    }

    /**
     * "At least 0 beds" or "from £0" excludes nothing. Treating them as set
     * would let a match-everything search through the at-least-one rule.
     */
    public function test_a_minimum_of_zero_is_not_set(): void
    {
        $criteria = SearchCriteria::fromArray(['min_price' => '0', 'min_bedrooms' => 0]);

        $this->assertNull($criteria->minPrice);
        $this->assertNull($criteria->minBedrooms);
        $this->assertTrue($criteria->isEmpty());
    }

    /**
     * Unlike a minimum, a maximum of zero does exclude listings, so it stays.
     */
    public function test_a_maximum_of_zero_is_set(): void
    {
        $this->assertSame(0, SearchCriteria::fromArray(['max_price' => '0'])->maxPrice);
    }

    public function test_to_array_gives_only_the_criteria_that_are_set_keyed_as_in_the_query_string(): void
    {
        $criteria = new SearchCriteria(maxPrice: 300_000, propertyType: PropertyType::Terraced);

        $this->assertSame(
            ['max_price' => 300_000, 'property_type' => 'terraced'],
            $criteria->toArray(),
        );
    }
}
