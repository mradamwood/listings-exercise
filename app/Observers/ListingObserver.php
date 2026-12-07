<?php

namespace App\Observers;

use App\Enums\ListingStatus;
use App\Events\ListingWentLive;
use App\Models\Listing;

/**
 * Turns "a listing's status became live" into a ListingWentLive event.
 *
 * The app has no explicit publish action: listings only change status by being
 * saved. Observing the model is the one place that catches every route to live.
 * The cost is that the behaviour is implicit; with a real publish workflow, the
 * event would be dispatched from that action instead.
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
     * Only a change *to* live counts. Editing a listing that is already live
     * (a price change, say) is not a new listing and must not alert.
     */
    public function updated(Listing $listing): void
    {
        if ($listing->wasChanged('status') && $listing->status === ListingStatus::Live) {
            ListingWentLive::dispatch($listing);
        }
    }
}
