<?php

namespace Tests\Feature;

use App\Enums\ListingStatus;
use App\Models\Alert;
use App\Models\Branch;
use App\Models\Listing;
use App\Models\SavedSearch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * When an alert is (and isn't) created as listings go live.
 */
class SavedSearchAlertsTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    private Branch $manchester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buyer = User::factory()->create();
        $this->manchester = Branch::factory()->create(['region' => 'Manchester']);
    }

    public function test_a_listing_created_live_alerts_a_matching_search(): void
    {
        $search = $this->searchFor($this->buyer, ['region' => 'Manchester']);

        $listing = Listing::factory()->live()->for($this->manchester)->create();

        $alert = Alert::query()->sole();
        $this->assertSame($this->buyer->id, $alert->user_id);
        $this->assertSame($listing->id, $alert->listing_id);
        $this->assertSame($search->id, $alert->saved_search_id);
        $this->assertNull($alert->read_at);
    }

    public function test_a_draft_going_live_alerts_a_matching_search(): void
    {
        $this->searchFor($this->buyer, ['region' => 'Manchester']);
        $listing = Listing::factory()->draft()->for($this->manchester)->create();

        $this->assertSame(0, Alert::query()->count(), 'A draft is not on the market yet.');

        $this->goLive($listing);

        $this->assertSame(1, Alert::query()->where('listing_id', $listing->id)->count());
    }

    public function test_a_listing_that_does_not_match_creates_no_alert(): void
    {
        $this->searchFor($this->buyer, ['region' => 'Leeds']);

        Listing::factory()->live()->for($this->manchester)->create();

        $this->assertSame(0, Alert::query()->count());
    }

    public function test_listings_that_are_not_live_create_no_alerts(): void
    {
        $this->searchFor($this->buyer, ['region' => 'Manchester']);

        Listing::factory()->draft()->for($this->manchester)->create();
        Listing::factory()->underOffer()->for($this->manchester)->create();
        Listing::factory()->sold()->for($this->manchester)->create();

        $this->assertSame(0, Alert::query()->count());
    }

    /**
     * To a buyer whose budget it has just dropped into, it's as good as new.
     */
    public function test_a_price_drop_that_brings_a_live_listing_into_a_search_creates_an_alert(): void
    {
        $listing = Listing::factory()->live()->for($this->manchester)->create(['price' => 400_000]);
        $search = $this->searchFor($this->buyer, ['max_price' => 300_000]);

        $listing->update(['price' => 290_000]);

        $alert = Alert::query()->sole();
        $this->assertSame($listing->id, $alert->listing_id);
        $this->assertSame($search->id, $alert->saved_search_id);
    }

    public function test_a_price_change_does_not_alert_someone_already_told_about_the_listing(): void
    {
        $this->searchFor($this->buyer, ['region' => 'Manchester']);
        $listing = Listing::factory()->live()->for($this->manchester)->create(['price' => 400_000]);

        $listing->update(['price' => 380_000]);
        $listing->update(['price' => 390_000]);

        $this->assertSame(1, Alert::query()->count());
    }

    public function test_a_price_change_that_still_does_not_match_creates_no_alert(): void
    {
        $listing = Listing::factory()->live()->for($this->manchester)->create(['price' => 500_000]);
        $this->searchFor($this->buyer, ['max_price' => 300_000]);

        $listing->update(['price' => 450_000]);

        $this->assertSame(0, Alert::query()->count());
    }

    /**
     * The buyer saved the search after the listing went live, so they weren't
     * alerted; an edit that can't change what it matches mustn't alert either.
     */
    public function test_editing_a_detail_searches_do_not_match_on_creates_no_alert(): void
    {
        $listing = Listing::factory()->live()->for($this->manchester)->create();
        $this->searchFor($this->buyer, ['region' => 'Manchester']);

        $listing->update(['address_line_1' => '1 New Street']);

        $this->assertSame(0, Alert::query()->count());
    }

    /**
     * Matching reads the branch's region, which must be the new branch's, not
     * one cached on the model before the move.
     */
    public function test_a_live_listing_moving_into_a_searched_region_creates_an_alert(): void
    {
        $listing = Listing::factory()->live()->for(Branch::factory()->create(['region' => 'Leeds']))->create();
        $listing->load('branch');
        $this->searchFor($this->buyer, ['region' => 'Manchester']);

        $listing->update(['branch_id' => $this->manchester->id]);

        $this->assertSame(1, Alert::query()->count());
    }

    public function test_a_price_drop_on_a_listing_that_is_not_live_creates_no_alert(): void
    {
        $listing = Listing::factory()->underOffer()->for($this->manchester)->create(['price' => 400_000]);
        $this->searchFor($this->buyer, ['max_price' => 300_000]);

        $listing->update(['price' => 290_000]);

        $this->assertSame(0, Alert::query()->count());
    }

    public function test_a_listing_matching_two_of_a_users_searches_creates_one_alert(): void
    {
        $first = $this->searchFor($this->buyer, ['region' => 'Manchester']);
        $this->searchFor($this->buyer, ['max_price' => 1_000_000]);

        Listing::factory()->live()->for($this->manchester)->create(['price' => 300_000]);

        $alert = Alert::query()->sole();
        $this->assertSame($first->id, $alert->saved_search_id, 'Credited to the oldest matching search.');
    }

    public function test_each_user_with_a_matching_search_gets_their_own_alert(): void
    {
        $otherBuyer = User::factory()->create();
        $this->searchFor($this->buyer, ['region' => 'Manchester']);
        $this->searchFor($otherBuyer, ['region' => 'Manchester']);

        Listing::factory()->live()->for($this->manchester)->create();

        $this->assertEqualsCanonicalizing(
            [$this->buyer->id, $otherBuyer->id],
            Alert::query()->pluck('user_id')->all(),
        );
    }

    public function test_a_listing_coming_back_on_the_market_does_not_alert_the_same_user_again(): void
    {
        $this->searchFor($this->buyer, ['region' => 'Manchester']);
        $listing = Listing::factory()->live()->for($this->manchester)->create();

        $listing->update(['status' => ListingStatus::UnderOffer]);
        $listing->update(['status' => ListingStatus::Live]);

        $this->assertSame(1, Alert::query()->count());
    }

    /**
     * To someone who saved their search while the listing was under offer, its
     * return to the market is new.
     */
    public function test_a_listing_coming_back_on_the_market_alerts_users_who_never_heard_about_it(): void
    {
        $listing = Listing::factory()->underOffer()->for($this->manchester)->create();
        $this->searchFor($this->buyer, ['region' => 'Manchester']);

        $listing->update(['status' => ListingStatus::Live]);

        $this->assertSame(1, Alert::query()->where('user_id', $this->buyer->id)->count());
    }

    public function test_no_alert_is_created_if_going_live_is_rolled_back(): void
    {
        $this->searchFor($this->buyer, ['region' => 'Manchester']);
        $listing = Listing::factory()->draft()->for($this->manchester)->create();

        try {
            DB::transaction(function () use ($listing) {
                $this->goLive($listing);
                throw new \RuntimeException('Publishing failed');
            });
        } catch (\RuntimeException) {
            // Expected.
        }

        $this->assertSame(0, Alert::query()->count());
    }

    /**
     * @param  array<string, mixed>  $criteria
     */
    private function searchFor(User $user, array $criteria): SavedSearch
    {
        return SavedSearch::factory()->for($user)->create($criteria);
    }

    private function goLive(Listing $listing): void
    {
        $listing->update(['status' => ListingStatus::Live, 'listed_at' => now()]);
    }
}
