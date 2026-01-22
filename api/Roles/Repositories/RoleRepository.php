<?php

namespace Api\Roles\Repositories;

use Api\Roles\Models\Role;
use Api\Permissions\Models\Permission;
use Infrastructure\Database\Eloquent\BaseRepository;
use Illuminate\Support\Facades\DB;

class RoleRepository extends BaseRepository
{
    protected function getModel()
    {
        return new Role();
    }

    public function setPermissions(Role $role, array $addPermissions, array $removePermissions = [])
    {
        DB::beginTransaction();
        try {
            foreach ($addPermissions as $permissionId) {
                $permission = Permission::find($permissionId);
                $role->givePermissionTo($permission->name);
            }

            foreach ($removePermissions as $permissionId) {
                $permission = Permission::find($permissionId);
                $role->revokePermissionTo($permission->name);
            }
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
        DB::commit();
    }
}
