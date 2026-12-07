<?php

return [
    'enabled' => env('VERIFIED_PUBLISHING_ENABLED', false),
    'match_discoveries' => env('AUTO_MATCH_OFFICIAL_RECRUITMENTS', false),
    'smc_enabled' => env('SMC_AUTO_PUBLISH_ENABLED', false),
    'gpsc_enabled' => env('GPSC_AUTO_PUBLISH_ENABLED', false),
];
