<?php

namespace App\Http\Controllers;

use App\Enums\PropertyType;
use App\Http\Resources\AlertResource;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AlertController extends Controller
{
    /**
     * Newest first. Viewing the page counts as reading every alert.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $alerts = $user->alerts()
            ->with(['listing.branch', 'savedSearch'])
            ->latest()
            ->orderByDesc('id')
            ->paginate(20);

        // The page's alerts are already loaded with their unread state, so the
        // page can still highlight what's new while the stored state is updated.
        $user->alerts()->whereNull('read_at')->update(['read_at' => now()]);

        return Inertia::render('Alerts/Index', [
            'alerts' => AlertResource::collection($alerts),
            'propertyTypes' => PropertyType::options(),
        ]);
    }
}
