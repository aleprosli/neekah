<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The Lindung panel is for Neekah admins and accounts with a Lindung staff
 * role. What each of them may do inside it is decided by the policies.
 */
class EnsureLindungStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->lindungRole() !== null, 403);

        return $next($request);
    }
}
