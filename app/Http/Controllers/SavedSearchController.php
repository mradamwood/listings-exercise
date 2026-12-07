<?php

namespace App\Http\Controllers;

use App\Enums\PropertyType;
use App\Http\Requests\StoreSavedSearchRequest;
use App\Http\Resources\SavedSearchResource;
use App\Models\SavedSearch;
use App\Services\SavedSearchAlerts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SavedSearchController extends Controller
{
    public function index(Request $request): Response
    {
        $savedSearches = $request->user()->savedSearches()->latest()->orderByDesc('id')->get();

        return Inertia::render('SavedSearches/Index', [
            'savedSearches' => SavedSearchResource::collection($savedSearches),
            'propertyTypes' => PropertyType::options(),
        ]);
    }

    /**
     * Searches are saved from the listings page, so the criteria are whatever
     * the user is currently looking at.
     */
    public function store(StoreSavedSearchRequest $request, SavedSearchAlerts $alerts): RedirectResponse
    {
        $savedSearch = $request->user()->savedSearches()->create([
            ...$request->criteria()->toArray(),
            'backfill_days' => $request->validated('backfill_days'),
        ]);

        // Synchronous for the same reason as the go-live listener: no worker
        // needed. Bounded by the short backfill window; queue it in production.
        $alerts->backfill($savedSearch);

        return to_route('saved-searches.index');
    }

    public function destroy(SavedSearch $savedSearch): RedirectResponse
    {
        Gate::authorize('delete', $savedSearch);

        $savedSearch->delete();

        return to_route('saved-searches.index');
    }
}
