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

    public function test_index_shows_how_many_live_listings_currently_match_each_search(): void
    {
        $leeds = Branch::factory()->create(['region' => 'Leeds']);
        Listing::factory(2)->live()->for($this->manchester)->create();
        Listing::factory()->sold()->for($this->manchester)->create();
        Listing::factory()->live()->for($leeds)->create();

        SavedSearch::factory()->for($this->me)->create(['region' => 'Manchester']);

        $this->get('/saved-searches')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('savedSearches.0.current_matches', 2)
            );
    }

    public function test_store_saves_the_criteria_for_me_and_returns_to_the_listings(): void
    {
        $this->from('/?region=Manchester')->post('/saved-searches', [
            'min_price' => '200000',
            'max_price' => '300000',
            'min_bedrooms' => '2',
            'property_type' => 'flat',
            'region' => 'Manchester',
        ])->assertRedirect('/?region=Manchester');

        $search = SavedSearch::query()->sole();
        $this->assertSame($this->me->id, $search->user_id);
        $this->assertSame(200_000, $search->min_price);
        $this->assertSame(300_000, $search->max_price);
        $this->assertSame(2, $search->min_bedrooms);
        $this->assertSame(PropertyType::Flat, $search->property_type);
        $this->assertSame('Manchester', $search->region);
    }

    public function test_store_treats_blank_criteria_as_not_set(): void
    {
        $this->post('/saved-searches', [
            'max_price' => '300000',
            'min_price' => '',
            'min_bedrooms' => '',
            'property_type' => '',
            'region' => '',
        ]);

        $this->assertSame(['max_price' => 300_000], SavedSearch::query()->sole()->criteria()->toArray());
    }

    public function test_saving_a_search_i_already_have_does_not_duplicate_it(): void
    {
        $this->post('/saved-searches', ['region' => 'Manchester', 'max_price' => '300000']);
        $this->post('/saved-searches', ['max_price' => '300000', 'region' => 'Manchester', 'min_bedrooms' => '']);

        $this->assertSame(1, SavedSearch::query()->count());
    }

    /**
     * Same region, but one also sets a price: two different searches.
     */
    public function test_a_search_with_more_criteria_is_a_different_search(): void
    {
        $this->post('/saved-searches', ['region' => 'Manchester']);
        $this->post('/saved-searches', ['region' => 'Manchester', 'max_price' => '300000']);

        $this->assertSame(2, SavedSearch::query()->count());
    }

    public function test_someone_elses_identical_search_does_not_stop_me_saving_mine(): void
    {
        SavedSearch::factory()->for(User::factory())->create(['region' => 'Manchester']);

        $this->post('/saved-searches', ['region' => 'Manchester']);

        $this->assertSame(1, $this->me->savedSearches()->count());
    }

    public function test_store_requires_at_least_one_criterion(): void
    {
        $this->post('/saved-searches', ['region' => ''])
            ->assertSessionHasErrors('criteria');

        $this->assertSame(0, SavedSearch::query()->count());
    }

    /**
     * "0+ beds" on its own would match, and alert on, every new listing.
     */
    public function test_store_does_not_count_a_minimum_of_zero_as_a_criterion(): void
    {
        $this->post('/saved-searches', ['min_bedrooms' => 0, 'min_price' => 0])
            ->assertSessionHasErrors('criteria');

        $this->assertSame(0, SavedSearch::query()->count());
    }

    public function test_store_rejects_a_min_price_above_the_max_price(): void
    {
        $this->post('/saved-searches', ['min_price' => 400_000, 'max_price' => 300_000])
            ->assertSessionHasErrors('max_price');
    }

    /**
     * Saved prices go into unsigned int columns, which MySQL would refuse a
     * larger value for with a server error rather than a validation message.
     */
    public function test_store_rejects_a_price_above_the_limit(): void
    {
        $this->post('/saved-searches', ['max_price' => 100_000_001])
            ->assertSessionHasErrors('max_price');
        $this->post('/saved-searches', ['min_price' => 100_000_001])
            ->assertSessionHasErrors('min_price');

        $this->post('/saved-searches', ['max_price' => 100_000_000])->assertSessionHasNoErrors();
    }

    public function test_store_rejects_a_region_we_have_no_branch_in(): void
    {
        $this->post('/saved-searches', ['region' => 'Atlantis'])
            ->assertSessionHasErrors('region');
    }

    /**
     * Alerts are for listings going live from now on. What's already on the
     * market is shown as the search's current matches instead.
     */
    public function test_saving_a_search_does_not_alert_on_listings_already_live(): void
    {
        Listing::factory()->live()->for($this->manchester)->create(['listed_at' => now()->subDay()]);

        $this->post('/saved-searches', ['region' => 'Manchester']);

        $this->assertSame(0, Alert::query()->count());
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
