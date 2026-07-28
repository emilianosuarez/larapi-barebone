<?php

namespace Api\Ecosystems;

use Api\Ecosystems\Events\EcosystemWasCreated;
use Api\Ecosystems\Events\EcosystemWasDeleted;
use Api\Ecosystems\Events\EcosystemWasUpdated;
use Api\Ecosystems\Listeners\InvalidateEcosystemCache;
use Infrastructure\Events\EventServiceProvider;

class EcosystemServiceProvider extends EventServiceProvider
{
    protected $listen = [
        EcosystemWasCreated::class => [
            InvalidateEcosystemCache::class,
        ],
        EcosystemWasDeleted::class => [
            InvalidateEcosystemCache::class,
        ],
        EcosystemWasUpdated::class => [
            InvalidateEcosystemCache::class,
        ]
    ];
}
