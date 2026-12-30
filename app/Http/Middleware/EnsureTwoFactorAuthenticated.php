<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! (bool) $request->session()->get('two_factor_passed', false)) {
            return redirect()->route('two-factor.challenge');
        }

        return $next($request);
    }
}
