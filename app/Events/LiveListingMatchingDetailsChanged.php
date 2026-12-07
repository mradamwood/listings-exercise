<?php

namespace App\Events;

use App\Models\Listing;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A listing that was already live has had a detail that saved searches match
 * on changed (price, bedrooms, type or branch), so it may now match searches
 * it didn't before: a price drop into someone's budget, say.
 */
class LiveListingMatchingDetailsChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(public Listing $listing) {}
}
