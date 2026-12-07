<?php

namespace App\Events;

use App\Models\Listing;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A listing has just come on the market: created as live, or moved to live
 * from another status (including back from under offer).
 */
class ListingWentLive
{
    use Dispatchable, SerializesModels;

    public function __construct(public Listing $listing) {}
}
