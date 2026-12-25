<?php

return [
    // Comma-separated addresses or ranges of the proxy in front of the app
    // (the host Nginx). Read by Laravel's TrustProxies middleware, so
    // X-Forwarded-Proto: https is believed only from these addresses.
    // Empty or unset means no proxy is trusted.
    'proxies' => env('TRUSTED_PROXIES') ?: null,
];
