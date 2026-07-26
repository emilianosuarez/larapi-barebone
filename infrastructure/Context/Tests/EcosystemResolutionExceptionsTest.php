<?php

namespace Infrastructure\Context\Tests;

use Api\Ecosystems\Exceptions\EcosystemNotFoundException;
use Infrastructure\Context\Exceptions\EcosystemResolutionException;
use Infrastructure\Context\Exceptions\InvalidEcosystemIdentifierException;
use Infrastructure\Context\Exceptions\MissingEcosystemIdentifierException;
use Infrastructure\Context\Exceptions\UnknownEcosystemException;
use PHPUnit\Framework\TestCase;

/**
 * Covers spec.md (002) User Story 3: every ecosystem-resolution failure
 * belongs to one documented exception family, distinct from the unrelated
 * CRUD-facing Api\Ecosystems\Exceptions\EcosystemNotFoundException. Pure PHP
 * assertions — no Laravel app/DB needed, so this uses PHPUnit's TestCase
 * directly rather than Infrastructure\Testing\TestCase.
 */
class EcosystemResolutionExceptionsTest extends TestCase
{
    /**
     * Acceptance Scenario US3-1: both "missing" and "malformed" failures are
     * 400s in the resolution-failure family.
     */
    public function test_missing_and_invalid_identifier_exceptions_are_400_and_in_the_family(): void
    {
        $missing = new MissingEcosystemIdentifierException();
        $invalid = new InvalidEcosystemIdentifierException();

        $this->assertInstanceOf(EcosystemResolutionException::class, $missing);
        $this->assertSame(400, $missing->getStatusCode());

        $this->assertInstanceOf(EcosystemResolutionException::class, $invalid);
        $this->assertSame(400, $invalid->getStatusCode());
    }

    /**
     * Acceptance Scenario US3-1: "unknown ecosystem" is a 404 in the same
     * resolution-failure family.
     */
    public function test_unknown_ecosystem_exception_is_404_and_in_the_family(): void
    {
        $unknown = new UnknownEcosystemException();

        $this->assertInstanceOf(EcosystemResolutionException::class, $unknown);
        $this->assertSame(404, $unknown->getStatusCode());
    }

    /**
     * Acceptance Scenario US3-2 / FR-006: the CRUD-facing "ecosystem not
     * found" exception (used by Api\Ecosystems\Services\EcosystemService for
     * GET/PATCH/DELETE /ecosystems/{id}) must remain a distinct type, not
     * merged into this resolution-failure family.
     */
    public function test_crud_facing_ecosystem_not_found_exception_is_not_in_the_family(): void
    {
        $crudException = new EcosystemNotFoundException();

        $this->assertNotInstanceOf(EcosystemResolutionException::class, $crudException);
    }
}
