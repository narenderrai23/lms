<?php

return [
    'name' => 'Course',

    /*
    |--------------------------------------------------------------------------
    | PDF flipbook rasterization
    |--------------------------------------------------------------------------
    |
    | Quality of the page images generated for the protected PDF flipbook.
    | Higher resolution = crisper text (especially on HiDPI / retina screens)
    | at the cost of larger images and slower conversion. After changing these,
    | re-run conversion for existing PDFs:  php artisan course:rasterize-pdf --all
    |
    */
    'flipbook' => [
        // Render DPI. 150 is soft on retina; 220 is a good sharp default.
        // Push to 300 for near-print crispness (much larger images).
        'resolution' => (int) env('COURSE_FLIPBOOK_DPI', 220),

        // WebP compression quality, 0-100. 90+ keeps text edges clean.
        'quality' => (int) env('COURSE_FLIPBOOK_QUALITY', 92),
    ],
];
