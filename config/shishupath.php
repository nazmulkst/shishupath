<?php

return [
    // false on the test site: every response asks search engines not to
    // index it, so the test site never competes with the real one.
    'search_indexing' => (bool) env('SEARCH_INDEXING', true),

    // Times are stored in UTC and shown to parents in Bangladesh time.
    'display_timezone' => 'Asia/Dhaka',
];
