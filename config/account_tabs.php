<?php

return [
    // Experimental same-domain account slots: local/test only.
    'path_slots' => env('TABANGNOW_ACCOUNT_PATH_SLOTS', false),
    // Explicit production opt-in after verified deployment.
    'production_path_slots' => env('TABANGNOW_ACCOUNT_PATH_SLOTS_PRODUCTION', false),
    // Local *.localhost tabs work independently of this deployment opt-in.
    'enabled' => env('TABANGNOW_ACCOUNT_TABS_ENABLED', false),
    // DNS suffix only, e.g. example.com; no scheme, wildcard or path.
    'domain' => env('TABANGNOW_ACCOUNT_TABS_DOMAIN', ''),
    // Existing exact public aliases (e.g. the Railway API hostname), if needed.
    'additional_hosts' => env('TABANGNOW_ACCOUNT_TABS_ADDITIONAL_HOSTS', ''),
];
