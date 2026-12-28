<?php

declare(strict_types=1);

// A kernel environment, a host, the firewall that covers the path there, and the path of a desk of `AccountDesk/Verified/`.
dataset('verified desk mounts', [
    'a prefix' => ['prefixed_panel_routes', 'localhost', 'main', '/en/verified-desk'],
    'a localized prefix' => ['localized_panel_routes', 'localhost', 'main', '/fr/verified-desk'],
    'a domain' => ['test', 'verified-desk.example.test', 'account_desk', '/verified-desk-hosted'],
]);
