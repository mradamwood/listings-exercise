<?php

namespace App\Listeners;

use App\Events\ListingWentLive;
use App\Services\SavedSearchAlerts;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

/**
 * Alerts everyone whose saved search the newly live listing matches.
 *
 * Runs after the surrounding transaction commits, so a rolled-back status
 * change never produces alerts. It runs synchronously, so alerts appear
 * without a queue worker. In production this should implement ShouldQueue,
 * so that publishing a listing doesn't wait on matching every saved search.
 */
class CreateSavedSearchAlerts implements ShouldHandleEventsAfterCommit
{
    public function __construct(private readonly SavedSearchAlerts $alerts) {}

    public function handle(ListingWentLive $event): void
    {
        $this->alerts->forNewListing($event->listing);
    }
}
