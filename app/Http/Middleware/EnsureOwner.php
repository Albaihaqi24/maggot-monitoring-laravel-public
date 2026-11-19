<?php

namespace App\Http\Middleware;

use App\Exceptions\SessionChangedException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isOperator()) {
            throw new SessionChangedException;
        }
        abort_unless($request->user()?->isOwner(), 403);

        return $next($request);
    }
}
