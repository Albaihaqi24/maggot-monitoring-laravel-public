<?php

namespace App\Http\Middleware;

use App\Exceptions\SessionChangedException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOperator
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isOwner()) {
            throw new SessionChangedException;
        }
        abort_unless($request->user()?->isOperator(), 403);

        return $next($request);
    }
}
