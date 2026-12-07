<?php

namespace App\Http\Resources;

use App\Models\Alert;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Alert
 */
class AlertResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'is_new' => $this->read_at === null,
            'created_at' => $this->created_at->toIso8601String(),
            // The listing's current state, which may no longer be live.
            'listing' => new ListingResource($this->listing),
            // Null when the search that matched has since been deleted.
            'saved_search' => $this->savedSearch ? new SavedSearchResource($this->savedSearch) : null,
        ];
    }
}
