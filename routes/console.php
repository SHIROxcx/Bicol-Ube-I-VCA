<?php

use App\Jobs\SyncSheetJob;
use App\Models\SyncRun;
use App\Models\User;
use App\Services\Sheets\SheetSync;
use App\Support\Audit;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Schedule::job(new SyncSheetJob('schedule'))->everyFiveMinutes();
Schedule::command('model:prune', ['--model' => [SyncRun::class]])->daily();

Artisan::command('sheet:sync', function (SheetSync $sync) {
    $run = $sync->run('cli');
    if (! $run) {
        $this->warn('A sync is already running.');

        return 1;
    }
    $this->info("Sync {$run->status}: {$run->rows_read} read, {$run->rows_changed} changed, {$run->rows_failed} failed, {$run->rows_deleted} removed.");
    $this->table(['Tab', 'Row', 'Column', 'Severity', 'Message'], $run->errors->map->only(['tab', 'sheet_row', 'column_name', 'severity', 'message'])->all());

    return $run->status === 'failed' ? 1 : 0;
})->purpose('Sync the sheet now and print what went wrong');

Artisan::command('office:passcode {username}', function (string $username) {
    $user = User::where('username', $username)->first();
    if (! $user) {
        $this->error("No account with user ID {$username}.");

        return 1;
    }
    $passcode = Str::password(12, symbols: false);
    $user->update(['password' => $passcode, 'must_change_password' => true, 'failed_logins' => 0, 'locked_until' => null, 'is_active' => true]);
    Audit::log('user', "Passcode reset from the command line for {$username}", $user);
    $this->info("New one-time passcode for {$username}: {$passcode}");

    return 0;
})->purpose('Reset and unlock an office account');
