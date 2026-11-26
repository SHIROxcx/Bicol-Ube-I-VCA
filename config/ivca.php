<?php

return [
    'sheet' => [
        // "csv" reads local files; "google" reads the private Google Sheet with a service account.
        'driver' => env('SHEET_DRIVER', 'csv'),
        'csv_path' => env('SHEET_CSV_PATH', storage_path('app/sheet')),
        'spreadsheet_id' => env('GOOGLE_SHEET_ID'),
        // Absolute path to the JSON key, outside any web root.
        'credentials' => env('GOOGLE_CREDENTIALS_PATH'),
        // Link shown as "Edit in Google Sheet".
        'url' => env('GOOGLE_SHEET_URL'),
    ],

    // [south, north, west, east]
    'bounds' => [
        'region5' => [11.5, 14.8, 122.2, 124.6],
        'luzon' => [12.0, 21.2, 119.5, 124.6],
    ],

    'login' => [
        'lock_after' => 10, // consecutive failures
        'lock_minutes' => 30,
    ],
];
