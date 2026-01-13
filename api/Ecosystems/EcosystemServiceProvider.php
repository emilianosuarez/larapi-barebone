<?php

namespace Api\Ecosystems;

use Api\Ecosystems\Events\EcosystemWasCreated;
use Api\Ecosystems\Events\EcosystemWasDeleted;
use Api\Ecosystems\Events\EcosystemWasUpdated;
use Infrastructure\Events\EventServiceProvider;

class EcosystemServiceProvider extends EventServiceProvider
{
    protected $listen = [
        EcosystemWasCreated::class => [
            // listeners for when a user is created
        ],
        EcosystemWasDeleted::class => [
            // listeners for when a user is deleted
        ],
        EcosystemWasUpdated::class => [
            // listeners for when a user is updated
        ]
    ];
}
