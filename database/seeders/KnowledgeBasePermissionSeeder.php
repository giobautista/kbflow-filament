<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class KnowledgeBasePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'view articles',
            'create articles',
            'update articles',
            'delete articles',
            'verify articles',
            'manage categories',
            'manage groups',
            'manage users',
            'manage roles',
            'manage permissions',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $agent = Role::firstOrCreate(['name' => 'agent', 'guard_name' => 'web']);
        $agent->syncPermissions([
            'view articles',
            'create articles',
            'update articles',
            'verify articles',
        ]);

        $editor = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);
        $editor->syncPermissions([
            'view articles',
            'create articles',
            'update articles',
            'delete articles',
            'verify articles',
            'manage categories',
        ]);

        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->syncPermissions(Permission::all());
    }
}
