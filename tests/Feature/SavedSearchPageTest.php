<?php

namespace Tests\Feature;

use App\Enums\PropertyType;
use App\Models\Alert;
use App\Models\Branch;
use App\Models\Listing;
use App\Models\SavedSearch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class SavedSearchPageTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    private Branch $manchester;

    protected function setUp(): void
    {
        parent::setUp();

        // The auth stub resolves every request as the lowest-id user, so the
        // first user created is the one making the requests.
        $this->me = User::factory()->create();
        $this->manchester = Branch::factory()->create(['region' => 'Manchester']);
    }

    public function test_index_lists_only_my_saved_searches(): void
    {
        $mine = SavedSearch::factory()->for($this->me)->create(['max_price' => 300_000]);
        SavedSearch::factory()->for(User::factory())->create(['max_price' => 500_000]);

        $this->get('/saved-searches')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('SavedSearches/Index')
                ->has('savedSearches', 1)
                ->where('savedSearches.0.id', $mine->id)
                ->where('savedSearches.0.filters', ['max_price' => 300_000])
            );
    }

    public function test_store_saves_the_criteria_for_me(): void
    {
        $this->post('/saved-searches', [
            'min_price' => '200000',
            'max_price' => '300000',
            'min_bedrooms' => '2',
            'property_type' => 'flat',
            'region' => 'Manchester',
        ])->assertRedirect('/saved-searches');

        $search = SavedSearch::query()->sole();
        $this->assertSame($this->me->id, $search->user_id);
        $this->assertSame(200_000, $search->min_price);
        $this->assertSame(300_000, $search->max_price);
        $this->assertSame(2, $search->min_bedrooms);
        $this->assertSame(PropertyType::Flat, $search->property_type);
        $this->assertSame('Manchester', $search->region);
        $this->assertNull($search->backfill_days);
    }

    public function test_store_treats_blank_criteria_as_not_set(): void
    {
        $this->post('/saved-searches', [
            'max_price' => '300000',
            'min_price' => '',
            'min_bedrooms' => '',
            'property_type' => '',
            'region' => '',
        ])->assertRedirect('/saved-searches');

        $this->assertSame(['max_price' => 300_000], SavedSearch::query()->sole()->criteria()->toArray());
    }

    public function test_store_requires_at_least_one_criterion(): void
    {
        $this->post('/saved-searches', ['region' => ''])
            ->assertSessionHasErrors('criteria');

        $this->assertSame(0, SavedSearch::query()->count());
    }

    public function test_store_rejects_a_min_price_above_the_max_price(): void
    {
        $this->post('/saved-searches', ['min_price' => 400_000, 'max_price' => 300_000])
            ->assertSessionHasErrors('max_price');
    }

    public function test_store_rejects_a_region_we_have_no_branch_in(): void
    {
        $this->post('/saved-searches', ['region' => 'Atlantis'])
            ->assertSessionHasErrors('region');
    }

    public function test_store_rejects_a_backfill_window_we_do_not_offer(): void
    {
        $this->post('/saved-searches', ['region' => 'Manchester', 'backfill_days' => 365])
            ->assertSessionHasErrors('backfill_days');
    }

    public function test_store_without_backfill_alerts_only_on_future_listings(): void
    {
        Listing::factory()->live()->for($this->manchester)->create(['listed_at' => now()->subDay()]);

        $this->post('/saved-searches', ['region' => 'Manchester']);

        $this->assertSame(0, Alert::query()->count());
    }

    public function test_store_with_backfill_alerts_on_matching_listings_within_the_window(): void
    {
        $recent = Listing::factory()->live()->for($this->manchester)->create(['listed_at' => now()->subDays(6)]);
        Listing::factory()->live()->for($this->manchester)->create(['listed_at' => now()->subDays(8)]);
        Listing::factory()->live()->for(Branch::factory()->create(['region' => 'Leeds']))
            ->create(['listed_at' => now()->subDay()]);
        Listing::factory()->sold()->for($this->manchester)->create(['listed_at' => now()->subDay()]);

        $this->post('/saved-searches', ['region' => 'Manchester', 'backfill_days' => 7]);

        $alert = Alert::query()->sole();
        $this->assertSame($recent->id, $alert->listing_id);
        $this->assertSame($this->me->id, $alert->user_id);
    }

    public function test_backfill_does_not_repeat_an_alert_i_already_have(): void
    {
        $listing = Listing::factory()->live()->for($this->manchester)->create(['listed_at' => now()->subDay()]);
        Alert::factory()->for($this->me)->for($listing)->create();

        $this->post('/saved-searches', ['region' => 'Manchester', 'backfill_days' => 7]);

        $this->assertSame(1, Alert::query()->count());
    }

    public function test_destroy_deletes_my_saved_search_but_keeps_its_alerts(): void
    {
        $search = SavedSearch::factory()->for($this->me)->create(['region' => 'Manchester']);
        Listing::factory()->live()->for($this->manchester)->create();

        $this->delete("/saved-searches/{$search->id}")->assertRedirect('/saved-searches');

        $this->assertModelMissing($search);
        $this->assertNull(Alert::query()->sole()->saved_search_id);
    }

    public function test_destroy_cannot_delete_someone_elses_saved_search(): void
    {
        $theirs = SavedSearch::factory()->for(User::factory())->create(['region' => 'Manchester']);

        $this->delete("/saved-searches/{$theirs->id}")->assertNotFound();

        $this->assertModelExists($theirs);
    }
}
