<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->google2fa_secret) {
            return redirect()->route('two-factor.setup');
        }

        return $next($request);
    }
}
