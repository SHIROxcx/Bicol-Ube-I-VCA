<?php

namespace App\Providers;

use App\Services\Sheets\CsvSheetReader;
use App\Services\Sheets\GoogleSheetReader;
use App\Services\Sheets\SheetReader;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SheetReader::class, fn () => config('ivca.sheet.driver') === 'google'
            ? new GoogleSheetReader(config('ivca.sheet.spreadsheet_id'), config('ivca.sheet.credentials'))
            : new CsvSheetReader(config('ivca.sheet.csv_path')));
    }

    public function boot(): void
    {
        // Production is HTTPS only, with cookies that never travel over plain HTTP.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
            config(['session.secure' => true]);
        }
    }
}
