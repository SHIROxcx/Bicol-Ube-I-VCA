<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\Sheets\SheetSync;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncSheetJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 300;

    public int $uniqueFor = 600;

    public function __construct(public string $via = 'schedule', public ?int $userId = null) {}

    public function handle(SheetSync $sync): void
    {
        $sync->run($this->via, $this->userId ? User::find($this->userId) : null);
    }
}
