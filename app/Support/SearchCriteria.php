<?php

namespace App\Support;

use App\Enums\PropertyType;

/**
 * What a buyer searches listings by.
 *
 * Shared by the listings page and by saved searches, so that what a saved
 * search alerts on is exactly what the search page would have shown for the
 * same criteria. Every criterion is optional; one that is not set matches
 * anything.
 */
final readonly class SearchCriteria
{
    public function __construct(
        public ?int $minPrice = null,
        public ?int $maxPrice = null,
        public ?int $minBedrooms = null,
        public ?PropertyType $propertyType = null,
        public ?string $region = null,
    ) {}

    /**
     * Build from validated input, keyed as in the query string. Blank values
     * count as "not set".
     *
     * @param  array<string, mixed>  $input
     */
    public static function fromArray(array $input): self
    {
        $value = fn (string $key): mixed => ($input[$key] ?? '') === '' ? null : $input[$key];

        $propertyType = $value('property_type');

        return new self(
            minPrice: self::toInt($value('min_price')),
            maxPrice: self::toInt($value('max_price')),
            minBedrooms: self::toInt($value('min_bedrooms')),
            propertyType: $propertyType instanceof PropertyType || $propertyType === null
                ? $propertyType
                : PropertyType::from((string) $propertyType),
            region: $value('region') === null ? null : (string) $value('region'),
        );
    }

    public function isEmpty(): bool
    {
        return $this->toArray() === [];
    }

    /**
     * The criteria that are set, keyed as in the query string.
     *
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return array_filter([
            'min_price' => $this->minPrice,
            'max_price' => $this->maxPrice,
            'min_bedrooms' => $this->minBedrooms,
            'property_type' => $this->propertyType?->value,
            'region' => $this->region,
        ], fn ($value) => $value !== null);
    }

    private static function toInt(mixed $value): ?int
    {
        return $value === null ? null : (int) $value;
    }
}
