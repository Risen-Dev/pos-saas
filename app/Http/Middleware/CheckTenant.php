<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckTenant
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check()) {
            // 1. Jika email BELUM diverifikasi, JANGAN dialihkan ke tenant setup dulu.
            // Biarkan middleware 'verified' Laravel yang mengarahkannya ke /verify-email.
            if (! auth()->user()->hasVerifiedEmail()) {
                if (! $request->routeIs('verification.*') && ! $request->is('logout')) {
                    return redirect()->route('verification.notice');
                }
            }

            // 2. Jika email SUDAH diverifikasi tapi belum punya tenant
            if (auth()->user()->tenant_id === null || ! auth()->user()->tenant) {
                // Staff cannot create a business, so sending them to setup would loop.
                // Their business was archived (or never assigned): end the session clearly.
                if (auth()->user()->role !== 'admin' && ! $request->is('logout')) {
                    Auth::guard('web')->logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();

                    return redirect()->route('login')->withErrors(['email' => 'Bisnis untuk akun ini sudah tidak aktif. Hubungi pemilik usaha.']);
                }
                if (! $request->routeIs('tenants.*') && ! $request->is('logout')) {
                    return redirect()->route('tenants.create');
                }
            }
        }

        return $next($request);
    }
}
