<?php

namespace App\Providers;

use App\Services\Sheets\CsvSheetReader;
use App\Services\Sheets\GoogleSheetReader;
use App\Services\Sheets\SheetReader;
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
        //
    }
}
