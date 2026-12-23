<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Quem entrou com senha provisória só segue depois de escolher a definitiva. */
class EnsurePasswordIsDefinitive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password) {
            return redirect()->route('password.new');
        }

        return $next($request);
    }
}
