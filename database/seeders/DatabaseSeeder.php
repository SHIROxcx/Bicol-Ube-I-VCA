<?php

namespace Database\Seeders;

use App\Models\Office;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(OfficeSeeder::class);

        // One shared account per office. Passcodes are random, shown once, and must be changed at first sign-in.
        $created = [];
        foreach (Office::DIRECTORY as $code => [$name, $username, $role]) {
            if (User::where('username', $username)->exists()) {
                continue;
            }
            $passcode = Str::password(12, symbols: false);
            $user = User::create([
                'office_id' => Office::where('code', $code)->value('id'),
                'name' => $name, 'username' => $username, 'password' => $passcode, 'must_change_password' => true,
            ]);
            $user->assignRole($role);
            if ($code === 'amia') {
                $user->givePermissionTo('maps.upload');
            }
            $created[] = [$name, $username, $role, $passcode];
        }

        if ($created) {
            $this->command?->table(['Office', 'User ID', 'Role', 'One-time passcode'], $created);
        }

        // The working copy of the sheet used by the "csv" driver. Existing files are left alone.
        File::ensureDirectoryExists(config('ivca.sheet.csv_path'));
        foreach (File::files(database_path('sheet-templates')) as $template) {
            $target = config('ivca.sheet.csv_path').DIRECTORY_SEPARATOR.$template->getFilename();
            if (! File::exists($target)) {
                File::copy($template->getPathname(), $target);
            }
        }
    }
}
