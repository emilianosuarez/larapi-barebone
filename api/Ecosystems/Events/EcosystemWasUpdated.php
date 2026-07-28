<?php

namespace Api\Ecosystems\Events;

use Api\Ecosystems\Models\Ecosystem;
use Infrastructure\Events\Event;

class EcosystemWasUpdated extends Event
{
    public $ecosystem;

    /**
     * The ecosystem's name immediately before this update, so cache
     * invalidation (Api\Ecosystems\Listeners\InvalidateEcosystemCache) can
     * forget the old name's cache entry too, not just the new one. Null
     * when the caller doesn't have/need this (e.g. name didn't change).
     */
    public ?string $previousName;

    public function __construct(Ecosystem $ecosystem, ?string $previousName = null)
    {
        $this->ecosystem = $ecosystem;
        $this->previousName = $previousName;
    }
}
