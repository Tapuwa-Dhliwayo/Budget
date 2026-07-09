<?php

namespace App\Http\Middleware;

use App\Support\AppLock;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAppIsUnlocked
{
    public function __construct(private readonly AppLock $appLock) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->appLock->requiresUnlock($request)) {
            $request->session()->put('url.intended', $request->fullUrl());

            return redirect()->route('app-lock.unlock');
        }

        $this->appLock->touch();

        return $next($request);
    }
}
