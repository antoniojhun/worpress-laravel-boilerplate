<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * SECURITY NOTE: API routes should NOT be excluded here.
     * Use Laravel Sanctum or Passport for stateless API authentication.
     *
     * Only add specific third-party webhooks that cannot send CSRF tokens:
     * - Payment provider callbacks (Stripe, PayPal)
     * - External service webhooks (GitHub, Slack)
     * - OAuth callbacks from providers
     *
     * @var array<int, string>
     */
    protected $except = [
        // 'webhooks/stripe',
        // 'webhooks/github',
        // 'callbacks/oauth/*',
    ];
}
