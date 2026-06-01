<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyFacebookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('POST')) {
            $signature = $request->header('X-Hub-Signature-256');

            if (! $signature) {
                abort(403, 'Missing X-Hub-Signature-256');
            }

            $secret = config('facebook.app_secret');
            if (! $secret) {
                abort(500, 'FACEBOOK_APP_SECRET not set in .env');
            }

            $expected = 'sha256=' . hash_hmac('sha256', $request->getContent(), $secret);

            if (! hash_equals($expected, $signature)) {
                abort(403, 'Invalid Facebook signature');
            }
        }

        return $next($request);
    }
}
