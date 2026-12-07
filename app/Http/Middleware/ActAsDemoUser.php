<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Take-home auth stub.
 *
 * A real deployment would authenticate the request (Sanctum, session, etc.).
 * To keep this exercise focused on the feature rather than on auth plumbing,
 * every API request is resolved as the seeded demo user. Build user-scoped
 * work against $request->user() / auth()->user() exactly as you normally would.
 */
class ActAsDemoUser
{
    public function handle(Request $request, Closure $next): Response
    {
        // The user is set on the auth guard rather than only as the request's
        // user resolver. $request->user(), auth()->user() and the Gate (policies,
        // authorize(), @can) all read from the guard, so all three now agree.
        // Previously only $request->user() saw the demo user: auth()->user()
        // returned null and every policy check was denied.
        //
        // Resolved once per request, up front. Every Inertia page reads the user
        // for its shared props anyway, so deferring the query saved nothing.
        //
        // No user is set until the database is seeded (`php artisan migrate --seed`),
        // which is the same shape as a genuinely unauthenticated request.
        $demoUser = User::query()->orderBy('id')->first();

        if ($demoUser !== null) {
            Auth::setUser($demoUser);
        }

        return $next($request);
    }
}
