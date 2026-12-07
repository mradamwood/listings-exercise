<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Listing;
use App\Models\SavedSearch;

/**
 * Creates alerts from saved searches.
 *
 * Every alert goes through insertOrIgnore against the alerts table's unique
 * (user_id, listing_id) index, so a user hears about a property at most once,
 * however many of their searches match, however often it comes back on the
 * market, and whether it arrives live or through a backfill.
 */
class SavedSearchAlerts
{
    /**
     * A listing has just gone live: alert every user with a matching search.
     *
     * @return int Alerts created.
     */
    public function forNewListing(Listing $listing): int
    {
        $rows = SavedSearch::query()
            ->matchingListing($listing)
            ->orderBy('id')
            ->get(['id', 'user_id'])
            // One alert per user, credited to their oldest matching search.
            ->unique('user_id')
            ->map(fn (SavedSearch $search) => $this->row($search->user_id, $listing->id, $search->id))
            ->values()
            ->all();

        return $this->insert($rows);
    }

    /**
     * A search has just been saved with "also include the last N days": alert
     * its owner about live listings in that window that match.
     *
     * @return int Alerts created.
     */
    public function backfill(SavedSearch $search): int
    {
        if ($search->backfill_days === null) {
            return 0;
        }

        $rows = Listing::query()
            ->live()
            ->matching($search->criteria())
            ->where('listed_at', '>=', now()->subDays($search->backfill_days))
            ->pluck('id')
            ->map(fn (int $listingId) => $this->row($search->user_id, $listingId, $search->id))
            ->all();

        return $this->insert($rows);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(int $userId, int $listingId, int $savedSearchId): array
    {
        $now = now();

        return [
            'user_id' => $userId,
            'listing_id' => $listingId,
            'saved_search_id' => $savedSearchId,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function insert(array $rows): int
    {
        return $rows === [] ? 0 : Alert::query()->insertOrIgnore($rows);
    }
}
