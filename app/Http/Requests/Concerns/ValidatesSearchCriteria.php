<?php

namespace App\Http\Requests\Concerns;

use App\Enums\PropertyType;
use Illuminate\Validation\Rules\Enum;

/**
 * Validation for the search criteria, shared by every request that accepts
 * them (the listings page filters and saving a search).
 */
trait ValidatesSearchCriteria
{
    /**
     * £100m: above any real listing, and well inside the unsigned int columns
     * a saved search stores prices in.
     */
    public const PRICE_LIMIT = 100_000_000;

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'max_price.gte' => "The max price can't be below the min price.",
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function searchCriteriaRules(): array
    {
        return [
            'property_type' => ['nullable', new Enum(PropertyType::class)],
            'min_price' => ['nullable', 'integer', 'min:0', 'max:'.self::PRICE_LIMIT],
            'max_price' => [
                'nullable', 'integer', 'min:0', 'max:'.self::PRICE_LIMIT,
                ...($this->filled('min_price') ? ['gte:min_price'] : []),
            ],
            'min_bedrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'region' => ['nullable', 'string', 'max:100'],
        ];
    }
}
