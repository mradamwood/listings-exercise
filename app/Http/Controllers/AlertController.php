<?php

namespace App\Http\Controllers;

use App\Enums\PropertyType;
use App\Http\Resources\AlertResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AlertController extends Controller
{
    /**
     * Newest first. Viewing doesn't change anything: alerts stay new until the
     * user marks them read.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $alerts = $user->alerts()
            ->with(['listing.branch', 'savedSearch'])
            ->latest()
            ->orderByDesc('id')
            ->paginate(20);

        return Inertia::render('Alerts/Index', [
            'alerts' => AlertResource::collection($alerts),
            'propertyTypes' => PropertyType::options(),
        ]);
    }

    /**
     * Every unread alert, on every page, not only the ones on screen.
     */
    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->alerts()->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }
}
