<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Listing;
use App\Models\SavedSearch;

/**
 * Creates alerts from saved searches.
 *
 * Alerts are only ever for listings going live after a search was saved.
 * Listings already on the market aren't alerted on; a saved search shows them
 * as its current matches instead.
 */
class SavedSearchAlerts
{
    /**
     * A listing has just gone live: alert every user with a matching search.
     *
     * Inserted with insertOrIgnore against the alerts table's unique
     * (user_id, listing_id) index, so a user hears about a property at most
     * once, however many of their searches match and however often it comes
     * back on the market.
     *
     * @return int Alerts created.
     */
    public function forNewListing(Listing $listing): int
    {
        $now = now();

        $rows = SavedSearch::query()
            ->matchingListing($listing)
            ->orderBy('id')
            ->get(['id', 'user_id'])
            // One alert per user, credited to their oldest matching search.
            ->unique('user_id')
            ->map(fn (SavedSearch $search) => [
                'user_id' => $search->user_id,
                'listing_id' => $listing->id,
                'saved_search_id' => $search->id,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->values()
            ->all();

        return $rows === [] ? 0 : Alert::query()->insertOrIgnore($rows);
    }
}
