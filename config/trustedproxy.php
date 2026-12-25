<?php

return [
    // Comma-separated addresses or ranges of the proxy in front of the app
    // (the host Nginx). Read by Laravel's TrustProxies middleware, so
    // X-Forwarded-Proto: https is believed only from these addresses.
    'proxies' => env('TRUSTED_PROXIES'),
];
