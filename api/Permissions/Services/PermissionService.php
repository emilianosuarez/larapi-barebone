<?php

namespace Api\Permissions\Services;

use Api\Permissions\Events\PermissionWasCreated;
use Api\Permissions\Events\PermissionWasDeleted;
use Api\Permissions\Events\PermissionWasUpdated;
use Api\Permissions\Exceptions\PermissionNotFoundException;
use Api\Permissions\Repositories\PermissionRepository;
use Illuminate\Auth\AuthManager;
use Illuminate\Database\DatabaseManager;
use Illuminate\Events\Dispatcher;
use Infrastructure\Http\Service;

class PermissionService extends Service
{
    private $auth;
    private $database;
    private $dispatcher;
    private $permissionRepository;

    public function __construct(
        AuthManager $auth,
        DatabaseManager $database,
        Dispatcher $dispatcher,
        PermissionRepository $permissionRepository
    ) {
        $this->auth = $auth;
        $this->database = $database;
        $this->dispatcher = $dispatcher;
        $this->permissionRepository = $permissionRepository;
    }

    public function getAll(array $options = [])
    {
        return $this->permissionRepository->get($options);
    }

    public function getById($permissionId, array $options = [])
    {
        $permission = $this->getRequestedPermission($permissionId, $options);

        return $permission;
    }

    public function create($data)
    {
        $permission = $this->permissionRepository->create($data);

        $this->dispatcher->dispatch(new PermissionWasCreated($permission));

        return $permission;
    }

    public function update($permissionId, array $data, array $options = [])
    {
        $permission = $this->getRequestedPermission($permissionId, $options);

        $this->permissionRepository->update($permission, $data);

        $this->dispatcher->dispatch(new PermissionWasUpdated($permission));

        return $permission;
    }

    public function delete($permissionId, array $options = [])
    {
        $permission = $this->getRequestedPermission($permissionId, $options);

        $this->permissionRepository->delete($permissionId, $options);

        $this->dispatcher->dispatch(new PermissionWasDeleted($permission));
    }

    private function getRequestedPermission($permissionId)
    {
        $permission = $this->permissionRepository->getById($permissionId);

        if (! $permission) {
            throw new PermissionNotFoundException();
        }

        return $permission;
    }
}
