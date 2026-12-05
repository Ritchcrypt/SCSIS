<?php

return [
    // Browser-visible key: restrict to Maps Embed API and approved website referrers.
    'google_embed_key' => env('DISTRESS_GOOGLE_MAPS_EMBED_KEY', ''),
    // Optional organization-controlled Nominatim-compatible reverse endpoint.
    'private_reverse_url' => env('DISTRESS_PRIVATE_REVERSE_URL', ''),
];
