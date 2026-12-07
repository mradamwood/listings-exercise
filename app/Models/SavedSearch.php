<?php

namespace App\Models;

use App\Enums\PropertyType;
use App\Support\SearchCriteria;
use Database\Factories\SavedSearchFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $min_price
 * @property int|null $max_price
 * @property int|null $min_bedrooms
 * @property PropertyType|null $property_type
 * @property string|null $region
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User $user
 */
class SavedSearch extends Model
{
    /** @use HasFactory<SavedSearchFactory> */
    use HasFactory;

    protected $fillable = [
        'min_price',
        'max_price',
        'min_bedrooms',
        'property_type',
        'region',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_price' => 'integer',
            'max_price' => 'integer',
            'min_bedrooms' => 'integer',
            'property_type' => PropertyType::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function criteria(): SearchCriteria
    {
        return new SearchCriteria(
            minPrice: $this->min_price,
            maxPrice: $this->max_price,
            minBedrooms: $this->min_bedrooms,
            propertyType: $this->property_type,
            region: $this->region,
        );
    }

    /**
     * Saved searches with exactly these criteria: every criterion equal, and
     * the ones not set also not set. Used to stop the same search being saved
     * twice.
     *
     * @param  Builder<SavedSearch>  $query
     */
    public function scopeWithCriteria(Builder $query, SearchCriteria $criteria): void
    {
        $columns = [
            'min_price' => $criteria->minPrice,
            'max_price' => $criteria->maxPrice,
            'min_bedrooms' => $criteria->minBedrooms,
            'property_type' => $criteria->propertyType?->value,
            'region' => $criteria->region,
        ];

        foreach ($columns as $column => $value) {
            $value === null ? $query->whereNull($column) : $query->where($column, $value);
        }
    }

    /**
     * Saved searches the given listing meets: the same rules as
     * Listing::scopeMatching(), applied from the listing's side, so matching a
     * new listing is one query however many searches there are.
     *
     * @param  Builder<SavedSearch>  $query
     */
    public function scopeMatchingListing(Builder $query, Listing $listing): void
    {
        $query
            ->where(fn (Builder $q) => $q->whereNull('min_price')->orWhere('min_price', '<=', $listing->price))
            ->where(fn (Builder $q) => $q->whereNull('max_price')->orWhere('max_price', '>=', $listing->price))
            ->where(fn (Builder $q) => $q->whereNull('min_bedrooms')->orWhere('min_bedrooms', '<=', $listing->bedrooms))
            ->where(fn (Builder $q) => $q->whereNull('property_type')->orWhere('property_type', $listing->property_type))
            ->where(fn (Builder $q) => $q->whereNull('region')->orWhere('region', $listing->branch->region));
    }
}
