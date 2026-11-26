<?php

namespace App\Models;

class Setting extends SheetModel
{
    public static function get(string $key, ?string $default = null): ?string
    {
        return static::where('key', $key)->value('value') ?? $default;
    }
}
