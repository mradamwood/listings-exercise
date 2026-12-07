<?php

namespace App\Listeners;

use App\Events\ListingWentLive;
use App\Events\LiveListingMatchingDetailsChanged;
use App\Services\SavedSearchAlerts;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

/**
 * Alerts everyone whose saved search a live listing now matches: because it
 * has just gone live, or because a change (a price drop, say) has brought it
 * into their search.
 *
 * Runs after the surrounding transaction commits, so a rolled-back change
 * never produces alerts. It runs synchronously, so alerts appear without a
 * queue worker. In production this should implement ShouldQueue, so that
 * saving a listing doesn't wait on matching every saved search.
 *
 * The two events are handled the same way. They stay separate because they mean
 * different things, and anything that cares (e.g. an email wording "price
 * reduced") can listen to just one.
 */
class CreateSavedSearchAlerts implements ShouldHandleEventsAfterCommit
{
    public function __construct(private readonly SavedSearchAlerts $alerts) {}

    public function handleWentLive(ListingWentLive $event): void
    {
        $this->alerts->forLiveListing($event->listing);
    }

    public function handleMatchingDetailsChanged(LiveListingMatchingDetailsChanged $event): void
    {
        $this->alerts->forLiveListing($event->listing);
    }
}
