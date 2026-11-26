<?php

use App\Models\Office;
use App\Models\User;
use App\Services\Sheets\CsvSheetReader;
use App\Services\Sheets\SheetReader;
use App\Services\Sheets\SheetSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/** The office's shared account, with its role. Needs OfficeSeeder. */
function account(string $office = 'iplan', array $attributes = []): User
{
    return User::factory()->office($office)->create(['username' => Office::DIRECTORY[$office][1], ...$attributes]);
}

/** Fills the database from the bundled sheet templates. */
function importTemplates(): void
{
    app()->instance(SheetReader::class, new CsvSheetReader(database_path('sheet-templates')));
    app(SheetSync::class)->run('schedule');
}
