<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $sarprasPermissions = [
            'rooms.manage',
            'inventory.manage',
            'bookings.approve',
            'bookings.monitor',
        ];

        $petugasRuanganPermissions = [
            'room-requests.review',
        ];

        $petugasInventarisPermissions = [
            'item-requests.review',
        ];

        $allPermissions = array_merge(
            config('simfas.core_permissions'),
            $sarprasPermissions,
            $petugasRuanganPermissions,
            $petugasInventarisPermissions
        );

        foreach ($allPermissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (config('simfas.roles') as $role) {
            Role::findOrCreate($role, 'web');
        }

        Role::findByName('super_admin', 'web')->syncPermissions(Permission::all());
        Role::findByName('admin_sarpras', 'web')->givePermissionTo($sarprasPermissions);
        Role::findByName('petugas_ruangan', 'web')->givePermissionTo($petugasRuanganPermissions);
        Role::findByName('petugas_inventaris', 'web')->givePermissionTo($petugasInventarisPermissions);

        $admin = User::firstOrCreate(
            ['email' => 'superadmin@simfas.test'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $admin->syncRoles('super_admin');
    }
}
