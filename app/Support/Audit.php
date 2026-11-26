<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** One place to write the audit log, so every entry carries the same fields. */
class Audit
{
    public static function log(string $event, string $description, ?Model $subject = null, array $properties = [], ?User $causer = null): void
    {
        $entry = activity('audit')->event($event)->withProperties([...$properties, 'ip' => request()->ip()]);

        if ($causer ??= auth()->user()) {
            $entry->causedBy($causer);
        }
        if ($subject) {
            $entry->performedOn($subject);
        }

        $entry->log($description);
    }
}
