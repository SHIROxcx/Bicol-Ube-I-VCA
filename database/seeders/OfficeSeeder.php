<?php

namespace Database\Seeders;

use App\Models\Office;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Offices, roles and the permission matrix. Safe to run again after editing the matrix. */
class OfficeSeeder extends Seeder
{
    /** Who may do what. Every signed-in office can view all modules. */
    public const ROLES = [
        'admin' => ['sync.run', 'sync.errors', 'kii.verify', 'scenarios.save', 'constraints.score', 'data.export', 'maps.upload', 'users.manage', 'audit.view'],
        'editor' => ['sync.run', 'sync.errors', 'kii.verify', 'scenarios.save', 'constraints.score', 'data.export'],
        'viewer' => ['kii.verify'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::ROLES['admin'] as $permission) {
            Permission::findOrCreate($permission);
        }
        foreach (self::ROLES as $role => $permissions) {
            Role::findOrCreate($role)->syncPermissions($permissions);
        }

        foreach (Office::DIRECTORY as $code => [$name, , , $label, $lead]) {
            Office::updateOrCreate(['code' => $code], ['name' => $name, 'role_label' => $label, 'lead' => $lead]);
        }
    }
}
