<?php

namespace Database\Seeders;

use App\Models\Permissions_Type;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ClearUserWalletPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $type = Permissions_Type::where('name', 'Beneficiaries Wallets')->first()
            ?? Permissions_Type::where('name', 'Beneficiaries Permissions')->first()
            ?? Permissions_Type::where('name', 'Wallets Permissions')->first();

        if (!$type) {
            $type = Permissions_Type::create([
                'name'       => 'Beneficiaries Wallets',
                'guard_name' => 'web',
            ]);
        }

        $permission = Permission::updateOrCreate(
            [
                'name'       => 'clear_user_wallet',
                'guard_name' => 'web',
            ],
            [
                'd_name'  => 'Clear User Wallet (تصفية محفظة المستخدم)',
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
