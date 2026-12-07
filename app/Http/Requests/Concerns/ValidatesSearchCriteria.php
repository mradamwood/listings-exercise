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
     * @return array<string, mixed>
     */
    protected function searchCriteriaRules(): array
    {
        return [
            'property_type' => ['nullable', new Enum(PropertyType::class)],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => [
                'nullable', 'integer', 'min:0',
                ...($this->filled('min_price') ? ['gte:min_price'] : []),
            ],
            'min_bedrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'region' => ['nullable', 'string', 'max:100'],
        ];
    }
}
