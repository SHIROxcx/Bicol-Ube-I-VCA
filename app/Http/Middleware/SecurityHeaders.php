<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Vite and Livewire stamp this nonce on the tags they print.
        $nonce = Vite::useCspNonce();
        $response = $next($request);

        // Laravel's debug error page needs inline scripts; it only appears with APP_DEBUG on.
        if (config('app.debug') && $response->getStatusCode() >= 500) {
            return $response;
        }

        // While "npm run dev" runs, the Vite server is a second origin.
        $dev = Vite::isRunningHot() ? ' '.trim((string) file_get_contents(public_path('hot'))) : '';
        $socket = $dev ? str_replace('http', 'ws', $dev) : '';

        $response->headers->add([
            'Content-Security-Policy' => implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'nonce-{$nonce}'{$dev}",
                "style-src 'self' 'nonce-{$nonce}'{$dev}",
                "style-src-attr 'unsafe-inline'", // progress bar widths
                "img-src 'self' data: https://tile.openstreetmap.org",
                "font-src 'self'{$dev}",
                "connect-src 'self'{$dev}{$socket}",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'none'",
            ]),
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            // OpenStreetMap tiles require a referrer.
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        ]);

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
