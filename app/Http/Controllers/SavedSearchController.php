<?php

namespace App\Http\Controllers;

use App\Enums\PropertyType;
use App\Http\Requests\StoreSavedSearchRequest;
use App\Http\Resources\SavedSearchResource;
use App\Models\Listing;
use App\Models\SavedSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SavedSearchController extends Controller
{
    /**
     * Each search shows how many listings currently match it. Alerts only
     * cover listings going live after the search was saved, so this is how a
     * user sees what's already on the market.
     */
    public function index(Request $request): Response
    {
        $savedSearches = $request->user()->savedSearches()->latest()->orderByDesc('id')->get();

        // One count query per search. Fine for the handful of searches a user
        // keeps; see NOTES.md for how this would change at scale.
        $savedSearches->each(fn (SavedSearch $search) => $search->setAttribute(
            'current_matches',
            Listing::query()->live()->matching($search->criteria())->count(),
        ));

        return Inertia::render('SavedSearches/Index', [
            'savedSearches' => SavedSearchResource::collection($savedSearches),
            'propertyTypes' => PropertyType::options(),
        ]);
    }

    /**
     * Searches are saved from the listings page, so the criteria are whatever
     * the user is currently looking at. Saving one they already have changes
     * nothing. Back to the listings, where the button now shows it's saved.
     *
     * The duplicate check is in code, not a unique index: the criteria columns
     * are nullable, and a unique index treats every NULL as distinct.
     */
    public function store(StoreSavedSearchRequest $request): RedirectResponse
    {
        $criteria = $request->criteria();
        $user = $request->user();

        if (! $user->savedSearches()->withCriteria($criteria)->exists()) {
            $user->savedSearches()->create($criteria->toArray());
        }

        return back();
    }

    public function destroy(SavedSearch $savedSearch): RedirectResponse
    {
        Gate::authorize('delete', $savedSearch);

        $savedSearch->delete();

        return to_route('saved-searches.index');
    }
}
