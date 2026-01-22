<?php

namespace Api\Permissions\Events;

use Infrastructure\Events\Event;
use Api\Permissions\Models\Permission;

class PermissionWasUpdated extends Event
{
    private $permission;

    public function __construct(Permission $permission)
    {
        $this->permission = $permission;
    }

    public function getPermission()
    {
        return $this->permission;
    }
}
