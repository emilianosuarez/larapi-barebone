<?php

namespace Api\Roles\Services;

use Infrastructure\Http\Service;
use Api\Roles\Events\RoleWasCreated;
use Api\Roles\Events\RoleWasDeleted;
use Api\Roles\Events\RoleWasUpdated;
use Api\Roles\Exceptions\RoleNotFoundException;
use Api\Roles\Repositories\RoleRepository;
use Api\Permissions\Repositories\PermissionRepository;
use Api\Roles\Models\Role;
use Illuminate\Auth\AuthManager;
use Illuminate\Database\DatabaseManager;
use Illuminate\Events\Dispatcher;

class RoleService extends Service
{
    protected $auth;
    private $database;
    private $dispatcher;
    private $roleRepository;
    private $permissionRepository;

    public function __construct(
        AuthManager $auth,
        DatabaseManager $database,
        Dispatcher $dispatcher,
        RoleRepository $roleRepository,
        PermissionRepository $permissionRepository
    ) {
        $this->auth = $auth;
        $this->database = $database;
        $this->dispatcher = $dispatcher;
        $this->roleRepository = $roleRepository;
        $this->permissionRepository = $permissionRepository;
    }

    public function getAll($options = [])
    {
        return $this->roleRepository->get($options);
    }

    public function getById($roleId, array $options = [])
    {
        $role = $this->getRequestedRole($roleId);

        return $role;
    }

    public function create($data)
    {
        $role = $this->roleRepository->create($data);

        $this->dispatcher->dispatch(new RoleWasCreated($role));

        return $role;
    }

    public function update($roleId, array $data)
    {
        $role = $this->getRequestedRole($roleId);

        $this->roleRepository->update($role, $data);
        $this->dispatcher->dispatch(new RoleWasUpdated($role));

        return $role;
    }

    public function delete($roleId)
    {
        $role = $this->getRequestedRole($roleId);
        $this->roleRepository->delete($roleId);
        $this->dispatcher->dispatch(new RoleWasDeleted($role));
    }

    private function getRequestedRole($roleId)
    {
        $role = $this->roleRepository->getById($roleId);

        if (! $role) {
            throw new RoleNotFoundException();
        }

        return $role;
    }

    public function addPermissions($roleId, array $permissionIds)
    {
        $role = $this->getRequestedRole($roleId, [
            'includes' => ['permissions']
        ]);

        $currentPermissions = $role->permissions->pluck('id')->toArray();
        $permissions = $this->checkValidityOfPermissions($permissionIds);
        $this->roleRepository->setPermissions($role, $permissionIds);

        $auditInfo = [
            "role" => $role,
            "added_permissions" => $permissionIds,
        ];

        return $role;
    }

    public function removePermissions($roleId, array $permissionIds)
    {
        $role = $this->getRequestedRole($roleId, [
            'includes' => ['permissions']
        ]);

        $permissions = $this->checkValidityOfPermissions($permissionIds);

        $this->roleRepository->setPermissions($role, [], $permissionIds);
        $updatedCollection = $role->permissions->filter(function ($permission) use ($permissionIds) {
            return !in_array($permission->id, $permissionIds);
        });

        $role->setRelation('permissions', $updatedCollection);

        $auditInfo = [
            "role" => $role,
            "removed_permissions" => $permissionIds,
        ];

        return $role;
    }

    private function checkValidityOfPermissions(array $permissionIds = [])
    {
        $permissions = $this->permissionRepository->getWhereIn('id', $permissionIds);

        if (count($permissionIds) !== $permissions->count()) {
            $missing = array_diff($permissionIds, $permissions->pluck('id')->toArray());
            throw new RoleNotFoundException($missing[0]);
        }

        return $permissions;
    }
}
