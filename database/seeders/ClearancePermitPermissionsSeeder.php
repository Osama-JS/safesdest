<?php

namespace Database\Seeders;

use App\Models\Permissions_Type;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ClearancePermitPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $type = Permissions_Type::firstOrCreate(
            ['name' => 'Clearance & Permit Permissions', 'guard_name' => 'web']
        );

        $permissions = [
            ['name' => 'view_clearance_recipients',   'd_name' => 'View Clearance/Permit Recipients (عرض مستلمي الفسح والتصاريح)'],
            ['name' => 'save_clearance_recipients',   'd_name' => 'Save Clearance/Permit Recipients (إضافة وتعديل مستلمي الفسح والتصاريح)'],
            ['name' => 'delete_clearance_recipients', 'd_name' => 'Delete Clearance/Permit Recipients (حذف مستلمي الفسح والتصاريح)'],
            ['name' => 'send_task_clearance_permit',  'd_name' => 'Send Driver Clearance/Permit File (إرسال ملف الفسح والتصريح للسائق)'],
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
