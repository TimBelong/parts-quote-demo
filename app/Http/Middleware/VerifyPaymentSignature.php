<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyPaymentSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('payments.webhook_secret');

        // Подпись считается от сырого тела, сравнение - за постоянное время.
        $valid = $secret !== '' && hash_equals(
            hash_hmac('sha256', $request->getContent(), $secret),
            (string) $request->header('X-Signature'),
        );

        abort_unless($valid, 401, 'Invalid signature.');

        return $next($request);
    }
}
