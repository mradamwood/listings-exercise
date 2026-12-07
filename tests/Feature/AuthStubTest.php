<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * The README promises the stub works with $request->user() *and* auth()->user().
 * Originally only the former did, which also meant every policy check failed.
 */
class AuthStubTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_way_of_reading_the_user_sees_the_demo_user(): void
    {
        $demo = User::factory()->create();
        User::factory()->create();

        Gate::define('probe', fn (User $user) => true);
        Route::middleware('web')->get('/_auth-probe', fn (Request $request) => [
            'request_user' => $request->user()?->id,
            'auth_user' => auth()->user()?->id,
            'gate_allows' => Gate::allows('probe'),
        ]);

        $this->get('/_auth-probe')->assertExactJson([
            'request_user' => $demo->id,
            'auth_user' => $demo->id,
            'gate_allows' => true,
        ]);
    }

    public function test_there_is_no_user_before_the_database_is_seeded(): void
    {
        Route::middleware('web')->get('/_auth-probe', fn (Request $request) => [
            'request_user' => $request->user()?->id,
            'auth_user' => auth()->user()?->id,
        ]);

        $this->get('/_auth-probe')->assertExactJson([
            'request_user' => null,
            'auth_user' => null,
        ]);
    }
}
