<?php

namespace Api\Permissions\Repositories;

use Api\Permissions\Models\Permission;
use Infrastructure\Database\Eloquent\BaseRepository;

class PermissionRepository extends BaseRepository
{
    protected function getModel()
    {
        return new Permission();
    }
}
