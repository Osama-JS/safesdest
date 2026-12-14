<?php

namespace Database\Seeders;

use App\Models\Permissions_Type;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ExportDriversExcelPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $type = Permissions_Type::where('name', 'Drivers Permissions')->first()
            ?? Permissions_Type::where('name', 'Clearance & Permit Permissions')->first();

        if (!$type) {
            $type = Permissions_Type::create([
                'name'       => 'Drivers Permissions',
                'guard_name' => 'web',
            ]);
        }

        $permission = Permission::updateOrCreate(
            [
                'name'       => 'export_drivers_excel',
                'guard_name' => 'web',
            ],
            [
                'd_name'  => 'Export Drivers Excel (استخراج بيانات السائقين إلى Excel)',
                'type_id' => $type->id,
            ]
        );

        $roles = Role::where('guard_name', 'web')->whereIn('name', ['Owner', 'Admin', 'admin', 'Super Admin'])->get();
        foreach ($roles as $role) {
            if (!$role->hasPermissionTo($permission)) {
                $role->givePermissionTo($permission);
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
