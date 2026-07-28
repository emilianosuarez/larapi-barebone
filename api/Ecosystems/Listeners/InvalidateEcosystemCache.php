<?php

namespace Api\Ecosystems\Listeners;

use Api\Ecosystems\Events\EcosystemWasCreated;
use Api\Ecosystems\Events\EcosystemWasDeleted;
use Api\Ecosystems\Events\EcosystemWasUpdated;
use Illuminate\Support\Facades\Cache;
use Infrastructure\Lib\Helper;

/**
 * Keeps Infrastructure\Lib\Helper's per-request Ecosystem resolution cache
 * correct: any create/update/delete forgets the affected cache entries
 * immediately, rather than waiting out the safety-net TTL. See
 * specs/006-ecosystem-caching/research.md R6-R7.
 */
class InvalidateEcosystemCache
{
    public function handle(EcosystemWasCreated|EcosystemWasUpdated|EcosystemWasDeleted $event): void
    {
        Cache::forget(Helper::ecosystemCacheKeyById($event->ecosystem->id));
        Cache::forget(Helper::ecosystemCacheKeyByName($event->ecosystem->name));

        if (
            $event instanceof EcosystemWasUpdated
            && $event->previousName !== null
            && $event->previousName !== $event->ecosystem->name
        ) {
            Cache::forget(Helper::ecosystemCacheKeyByName($event->previousName));
        }
    }
}
