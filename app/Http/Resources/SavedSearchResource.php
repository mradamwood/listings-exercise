<?php

namespace App\Http\Resources;

use App\Models\SavedSearch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SavedSearch
 */
class SavedSearchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'min_price' => $this->min_price,
            'max_price' => $this->max_price,
            'min_bedrooms' => $this->min_bedrooms,
            'property_type' => $this->property_type?->value,
            'property_type_label' => $this->property_type?->label(),
            'region' => $this->region,
            // Only set on the saved searches page; see SavedSearchController::index().
            'current_matches' => $this->whenHas('current_matches'),
            // The criteria as listings-page query parameters, for "see current matches".
            'filters' => $this->criteria()->toArray(),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
