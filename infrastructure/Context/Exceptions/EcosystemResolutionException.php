<?php

namespace Infrastructure\Context\Exceptions;

/**
 * Marker interface for every exception thrown while resolving the current
 * request's Ecosystem (tenant) from its identifying headers. Distinct from
 * Api\Ecosystems\Exceptions\EcosystemNotFoundException, which is a CRUD
 * lookup failure for the ecosystem management endpoints, not a resolution
 * failure.
 */
interface EcosystemResolutionException
{
}
