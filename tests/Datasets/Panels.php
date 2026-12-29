<?php

declare(strict_types=1);

// A kernel environment, a host, the firewall that covers the path there, and the path of a desk of `AccountDesk/Verified/`.
dataset('verified desk mounts', [
    'a prefix' => ['prefixed_panel_routes', 'localhost', 'main', '/en/verified-desk'],
    'a localized prefix' => ['localized_panel_routes', 'localhost', 'main', '/fr/verified-desk'],
    'a domain' => ['test', 'verified-desk.example.test', 'account_desk', '/verified-desk-hosted'],
]);

// A schema of `ProbesNamedSchemas` as a client names it, in any letter case, and an action of it.
dataset('unshown schema actions', [
    'a form button' => ['form.buttons', 'publish'],
    'a form button that asks for confirmation' => ['form.buttons', 'purge'],
    'a mis-cased form' => ['FORM.buttons', 'publish'],
    'an infolist button' => ['infolist.inspectors', 'inspect'],
    'a mis-cased infolist' => ['Infolist.inspectors', 'inspect'],
]);

dataset('unshown schema fields', ['form.probe', 'FORM.probe', 'infolist.probe']);
