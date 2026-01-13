<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Api\Users\Models\User;

class PermissionsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Schema::disableForeignKeyConstraints();

        DB::table('model_has_permissions')->truncate();
        DB::table('role_has_permissions')->truncate();
        DB::table('model_has_roles')->truncate();
        DB::table('permissions')->truncate();
        DB::table('roles')->truncate();

        $defaultEmail = env('DEFAULT_APP_EMAIL', 'admin@bookler.ai');


        $rootAdmin = Role::create(['id' => 1, 'name' => 'root-admin']);
        $superAdmin = Role::create(['id' => 2, 'name' => 'super-admin']);
        $user = Role::create(['id' => 3, 'name' => 'user']);

        $rootPermissions = [
            'ecosystems.getAll',
            'ecosystems.getById',
            'ecosystems.delete',
            'ecosystems.update',
        ];
        $superAdminPermissions = [
            'users.getAll',
            'users.getById',
            'users.delete',
            'users.update',
        ];

        $permissionsData = array_merge($rootPermissions, $superAdminPermissions);
        $allPermissions = $this->createPermissions($permissionsData);

        $rootAdmin->givePermissionTo($allPermissions);
        $superAdmin->givePermissionTo($superAdminPermissions);

        $user = User::where('email', $defaultEmail)->first();
        $user->assignRole($superAdmin);

        Schema::enableForeignKeyConstraints();
    }

    private function createPermissions($permissions)
    {
        $permissionNames = [];

        foreach ($permissions as $key => $permission) {
            if (is_array($permission)) {
                $permissionNames[] = $key;
                $permissionData = [
                    'name' => $key,
                ];

                $permissionData = array_merge($permissionData, $permission);
            } else {
                $permissionNames[] = $permission;
                $permissionData = [
                    'name' => $permission,
                ];
            }

            $permissionUser = new Permission();
            $permissionUser->fill($permissionData);
            $permissionUser->save();
        }

        return $permissionNames;
    }
}
