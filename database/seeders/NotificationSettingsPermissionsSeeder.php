<?php

namespace Database\Seeders;

use App\Models\Permissions_Type;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class NotificationSettingsPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $type = Permissions_Type::firstOrCreate(
            ['name' => 'Notification Settings Permissions', 'guard_name' => 'web']
        );

        $permissions = [
            ['name' => 'view_notification_settings',   'd_name' => 'View Notification Settings (عرض إعدادات الإشعارات)'],
            ['name' => 'manage_notification_settings', 'd_name' => 'Manage Notification Settings (تعديل وتفعيل إعدادات الإشعارات)'],
        ];

        $created = [];
        foreach ($permissions as $p) {
            $created[] = Permission::firstOrCreate(
                ['name' => $p['name'], 'guard_name' => 'web'],
                ['d_name' => $p['d_name'], 'type_id' => $type->id]
            );
        }

        $roles = Role::where('guard_name', 'web')->whereIn('name', ['Owner', 'admin'])->get();
        foreach ($roles as $role) {
            $role->givePermissionTo($created);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
