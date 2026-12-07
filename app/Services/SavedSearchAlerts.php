<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Listing;
use App\Models\SavedSearch;

/**
 * Creates alerts from saved searches.
 *
 * The rule: a user is alerted once per property, the first time a live listing
 * matches one of their saved searches after it was saved. Listings already on
 * the market when a search is saved aren't alerted on; the search shows them
 * as its current matches instead.
 */
class SavedSearchAlerts
{
    /**
     * A listing has just gone live, or changed while live: alert every user
     * with a matching search who hasn't already been alerted about it.
     *
     * Inserted with insertOrIgnore against the alerts table's unique
     * (user_id, listing_id) index, so a user hears about a property at most
     * once, however many of their searches match, however often it comes back
     * on the market, and however often its price moves.
     *
     * @return int Alerts created.
     */
    public function forLiveListing(Listing $listing): int
    {
        // Matching reads the branch's region. Reload it rather than trust a
        // relation cached before the listing moved branch.
        $listing->load('branch');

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

        // On MySQL, INSERT IGNORE also downgrades errors other than duplicates
        // (a missing foreign key, say) to warnings. These rows are built from
        // IDs just read from the database, so that can't realistically happen.
        return $rows === [] ? 0 : Alert::query()->insertOrIgnore($rows);
    }
}
