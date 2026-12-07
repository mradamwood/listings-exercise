<?php

namespace App\Observers;

use App\Enums\ListingStatus;
use App\Events\ListingWentLive;
use App\Events\LiveListingMatchingDetailsChanged;
use App\Models\Listing;

/**
 * Turns listing changes that could match saved searches into events.
 *
 * The app has no explicit publish action: listings only change by being saved.
 * Observing the model is the one place that catches every route. The cost is
 * that the behaviour is implicit; with a real publish workflow, the events
 * would be dispatched from those actions instead.
 */
class ListingObserver
{
    public function created(Listing $listing): void
    {
        if ($listing->status === ListingStatus::Live) {
            ListingWentLive::dispatch($listing);
        }
    }

    /**
     * Two kinds of change count, both only while the listing is live:
     * - it went live (from draft, or back from under offer);
     * - something saved searches match on changed, e.g. a price drop that
     *   brings it into someone's budget.
     *
     * Other edits (the address, say) can't change what it matches, so they're
     * ignored. Repeat alerts are prevented downstream, so a listing whose price
     * goes up and down never tells anyone twice.
     */
    public function updated(Listing $listing): void
    {
        if ($listing->status !== ListingStatus::Live) {
            return;
        }

        if ($listing->wasChanged('status')) {
            ListingWentLive::dispatch($listing);
        } elseif ($listing->wasChanged(Listing::MATCHING_ATTRIBUTES)) {
            LiveListingMatchingDetailsChanged::dispatch($listing);
        }
    }
}
