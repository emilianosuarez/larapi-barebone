<?php

namespace Api\Permissions;

use Infrastructure\Events\EventServiceProvider;
use Api\Permissions\Events\PermissionWasCreated;
use Api\Permissions\Events\PermissionWasDeleted;
use Api\Permissions\Events\PermissionWasUpdated;

class PermissionServiceProvider extends EventServiceProvider
{
    protected $listen = [
        PermissionWasCreated::class => [
            // listeners for when a user is created
        ],
        PermissionWasDeleted::class => [
            // listeners for when a user is deleted
        ],
        PermissionWasUpdated::class => [
            // listeners for when a user is updated
        ]
    ];
}
