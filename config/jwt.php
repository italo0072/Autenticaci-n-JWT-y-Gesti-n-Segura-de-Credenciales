<?php
return [
    'secret' => env('JWT_SECRET'),
    'algo' => 'HS256',
    'ttl' => (int) env('JWT_TTL', 60),
    'blacklist_enabled' => true,
    'blacklist_grace_period' => 0,
];
