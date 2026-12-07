<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Listing;
use App\Models\SavedSearch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AlertPageTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();

        // The auth stub resolves every request as the lowest-id user.
        $this->me = User::factory()->create();
    }

    public function test_index_lists_only_my_alerts_newest_first(): void
    {
        $older = Alert::factory()->for($this->me)->create(['created_at' => now()->subDay()]);
        $newer = Alert::factory()->for($this->me)->create();
        Alert::factory()->for(User::factory())->create();

        $this->get('/alerts')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Alerts/Index')
                ->has('alerts.data', 2)
                ->where('alerts.data.0.id', $newer->id)
                ->where('alerts.data.1.id', $older->id)
            );
    }

    public function test_viewing_alerts_shows_which_are_new_without_marking_them_read(): void
    {
        $unread = Alert::factory()->for($this->me)->create();
        Alert::factory()->for($this->me)->read()->create(['created_at' => now()->subDay()]);

        $this->get('/alerts')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('alerts.data.0.is_new', true)
                ->where('alerts.data.1.is_new', false)
            );

        $this->assertNull($unread->fresh()->read_at);
    }

    public function test_mark_all_read_marks_every_one_of_my_alerts_read(): void
    {
        // More than a page, so it covers alerts not on screen too.
        Alert::factory(25)->for($this->me)->create();
        $theirs = Alert::factory()->for(User::factory())->create();

        $this->from('/alerts')
            ->post('/alerts/read')
            ->assertRedirect('/alerts');

        $this->assertSame(0, $this->me->alerts()->whereNull('read_at')->count());
        $this->assertNull($theirs->fresh()->read_at);
    }

    public function test_the_unread_count_is_shared_with_every_page(): void
    {
        Alert::factory(2)->for($this->me)->create();
        Alert::factory()->for($this->me)->read()->create();
        Alert::factory()->for(User::factory())->create();

        $this->get('/')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('unreadAlerts', 2));
    }

    public function test_an_alert_shows_the_listings_current_status(): void
    {
        Alert::factory()->for($this->me)->for(Listing::factory()->sold())->create();

        $this->get('/alerts')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('alerts.data.0.listing.status', 'sold')
            );
    }

    public function test_an_alert_from_a_deleted_search_has_no_saved_search(): void
    {
        $search = SavedSearch::factory()->for($this->me)->create(['min_bedrooms' => 1]);
        Listing::factory()->live()->create(); // alerted through $search
        $search->delete();

        $this->get('/alerts')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('alerts.data.0.saved_search', null)
            );
    }
}
