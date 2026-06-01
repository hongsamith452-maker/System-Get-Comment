<?php

return [
    'page_access_token'    => env('FACEBOOK_PAGE_ACCESS_TOKEN'),
    'page_id'              => env('FACEBOOK_PAGE_ID'),
    'webhook_verify_token' => env('FACEBOOK_VERIFY_TOKEN', 'my_verify_token'),
    'graph_version'        => env('FACEBOOK_GRAPH_VERSION', 'v19.0'),
];
