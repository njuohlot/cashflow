<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;

class ValidateSignatureExcept
{
    public function handle(Request $request, Closure $next)
    {
        // Validate relative signatures so host / scheme changes do not break shared links.
        // We ignore all extra query parameters except "expires", which keeps signed links
        // flexible for GHL-added params and simple UI filters like year/contact lookup.
        if (! $request->hasValidSignatureWhileIgnoring(
            fn (string $parameter) => $parameter !== 'expires',
            false
        )) {
            throw new InvalidSignatureException;
        }

        return $next($request);
    }
}
