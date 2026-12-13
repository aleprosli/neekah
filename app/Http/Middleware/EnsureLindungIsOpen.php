<?php

namespace App\Http\Middleware;

use App\Support\Lindung\LindungSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Neekah Lindung's public pages answer 404 until the panel switches them on,
 * so nothing about takaful is published before the agency arrangement and the
 * legal review are confirmed. Lindung staff see them anyway, to check them.
 */
class EnsureLindungIsOpen
{
    public function __construct(private readonly LindungSettings $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->settings->isEnabled() || $request->user()?->lindungRole() !== null, 404);

        return $next($request);
    }
}
