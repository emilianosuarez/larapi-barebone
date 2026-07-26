<?php

namespace Api\Ecosystems\Tests;

use Api\Ecosystems\Models\Ecosystem;
use Api\Users\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Infrastructure\Context\RequestContext;
use Infrastructure\Lib\Helper;
use Infrastructure\Testing\Concerns\SetsUpPassportOAuthClient;
use Infrastructure\Testing\TestCase;

/**
 * Covers spec.md User Story 1 (P1): a request scoped to one Ecosystem can never
 * read or write another Ecosystem's data. See
 * specs/001-multitenancy-auth-tests/contracts/ecosystem-scoping.md.
 */
class EcosystemIsolationTest extends TestCase
{
    use RefreshDatabase;
    use SetsUpPassportOAuthClient;

    protected function tearDown(): void
    {
        RequestContext::clear();
        parent::tearDown();
    }

    /**
     * Acceptance Scenario US1-1: a request scoped to Ecosystem A never sees
     * Ecosystem B's data, and vice versa.
     */
    public function test_users_are_only_visible_within_their_own_ecosystem(): void
    {
        $ecosystemA = Ecosystem::factory()->create();
        $ecosystemB = Ecosystem::factory()->create();

        RequestContext::setEcosystemId($ecosystemA->id);
        $userA = User::factory()->create();

        RequestContext::setEcosystemId($ecosystemB->id);
        $userB = User::factory()->create();

        RequestContext::setEcosystemId($ecosystemA->id);
        $visibleFromA = User::all();
        $this->assertTrue($visibleFromA->contains('id', $userA->id));
        $this->assertFalse($visibleFromA->contains('id', $userB->id));

        RequestContext::setEcosystemId($ecosystemB->id);
        $visibleFromB = User::all();
        $this->assertTrue($visibleFromB->contains('id', $userB->id));
        $this->assertFalse($visibleFromB->contains('id', $userA->id));
    }

    /**
     * Acceptance Scenario US1-1, HTTP-level: the same email can exist in two
     * different Ecosystems (users.ecosystem_id is part of the unique key —
     * see database/migrations/2025_10_15_182727_add_soft_delete_to_users_table.php).
     * Logging in against Ecosystem A's header must only ever authenticate
     * Ecosystem A's own record for that email, never Ecosystem B's.
     */
    public function test_login_only_authenticates_the_user_belonging_to_the_requested_ecosystem(): void
    {
        $this->setUpPassportOAuthClient();

        $ecosystemA = Ecosystem::factory()->create();
        $ecosystemB = Ecosystem::factory()->create();
        $sharedEmail = 'shared@example.com';

        RequestContext::setEcosystemId($ecosystemA->id);
        User::factory()->create(['email' => $sharedEmail]);

        RequestContext::setEcosystemId($ecosystemB->id);
        User::factory()->create(['email' => $sharedEmail]);

        RequestContext::clear();

        $response = $this->postJson('/api/login', [
            'email' => $sharedEmail,
            'password' => UserFactory::DEFAULT_PASSWORD,
        ], [
            'x-testapp-ecosystem-id' => (string) $ecosystemA->id,
        ]);

        $response->assertOk();
        $response->assertJsonPath('ecosystem_id', $ecosystemA->id);
    }

    /**
     * Acceptance Scenario US1-2: a valid access token from Ecosystem A
     * combined with Ecosystem B's header must not grant access to Ecosystem
     * B's data. This is enforced by Infrastructure\Http\Middleware\Acl, which
     * re-pins the request's ecosystem context to the *authenticated user's*
     * real ecosystem via Helper::setEcosystemFromUser() immediately after
     * auth succeeds — regardless of which ecosystem the request header
     * claimed. This test exercises that exact mechanism directly, since
     * exercising it through a full protected HTTP round trip would require
     * unrelated spatie/laravel-permission role/permission fixtures that are
     * out of this feature's scope.
     */
    public function test_authenticated_context_is_repinned_to_the_tokens_real_ecosystem(): void
    {
        $ecosystemA = Ecosystem::factory()->create();
        $ecosystemB = Ecosystem::factory()->create();

        RequestContext::setEcosystemId($ecosystemA->id);
        $userA = User::factory()->create();

        // Simulate a request whose header claims Ecosystem B, carrying a
        // token that actually belongs to Ecosystem A's user.
        RequestContext::setEcosystemId($ecosystemB->id);
        $this->assertSame($ecosystemB->id, RequestContext::ecosystemId());

        Helper::setEcosystemFromUser($userA);

        $this->assertSame(
            $ecosystemA->id,
            RequestContext::ecosystemId(),
            'The authenticated user\'s real ecosystem must win over a spoofed request header.'
        );
    }
}
