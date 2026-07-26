<?php

namespace Infrastructure\Auth\Tests;

use Api\Ecosystems\Models\Ecosystem;
use Api\Users\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Infrastructure\Context\RequestContext;
use Infrastructure\Mails\PasswordResetMail;
use Infrastructure\Testing\Concerns\SetsUpPassportOAuthClient;
use Infrastructure\Testing\TestCase;

/**
 * Covers spec.md (004) User Stories 1-2: POST /api/password/forgot and
 * POST /api/password/reset. See
 * specs/004-password-reset-tests/contracts/password-reset-endpoints.md.
 */
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;
    use SetsUpPassportOAuthClient;

    protected function tearDown(): void
    {
        RequestContext::clear();
        parent::tearDown();
    }

    private function createUserIn(Ecosystem $ecosystem): User
    {
        RequestContext::setEcosystemId($ecosystem->id);
        $user = User::factory()->create();
        RequestContext::clear();

        return $user;
    }

    private function forgot(Ecosystem $ecosystem, string $identifier)
    {
        return $this->postJson('/api/password/forgot', [
            'identifier' => $identifier,
        ], [
            'x-testapp-ecosystem-id' => (string) $ecosystem->id,
        ]);
    }

    private function reset(Ecosystem $ecosystem, array $data)
    {
        return $this->postJson('/api/password/reset', $data, [
            'x-testapp-ecosystem-id' => (string) $ecosystem->id,
        ]);
    }

    private function capturedToken(): string
    {
        $token = null;
        Mail::assertQueued(PasswordResetMail::class, function ($mail) use (&$token) {
            $token = $mail->token;
            return true;
        });

        return $token;
    }

    /**
     * Acceptance Scenario US1-1: existing email -> generic success,
     * notification dispatched.
     */
    public function test_forgot_with_an_existing_email_dispatches_a_reset_notification(): void
    {
        Mail::fake();
        $ecosystem = Ecosystem::factory()->create();
        $user = $this->createUserIn($ecosystem);

        $response = $this->forgot($ecosystem, $user->email);

        $response->assertOk();
        $response->assertJsonPath('identifier', $user->email);
        $response->assertJsonPath('status', 'OK');
        Mail::assertQueued(PasswordResetMail::class, function ($mail) use ($user) {
            return $mail->userId === $user->id;
        });
    }

    /**
     * Acceptance Scenario US1-2: nonexistent email -> identical response
     * shape/status, nothing dispatched. Proves the FR-002 fix.
     */
    public function test_forgot_with_an_unknown_email_looks_identical_and_dispatches_nothing(): void
    {
        Mail::fake();
        $ecosystem = Ecosystem::factory()->create();

        $response = $this->forgot($ecosystem, 'nobody@example.com');

        $response->assertOk();
        $response->assertJsonPath('identifier', 'nobody@example.com');
        $response->assertJsonPath('status', 'OK');
        Mail::assertNothingQueued();
    }

    /**
     * Acceptance Scenario US1-3: an email that exists, but only under a
     * different Ecosystem, must behave like "unknown" (no cross-tenant
     * reset), not like "found."
     */
    public function test_forgot_for_an_email_in_a_different_ecosystem_dispatches_nothing(): void
    {
        Mail::fake();
        $ecosystemA = Ecosystem::factory()->create();
        $ecosystemB = Ecosystem::factory()->create();
        $userInA = $this->createUserIn($ecosystemA);

        $response = $this->forgot($ecosystemB, $userInA->email);

        $response->assertOk();
        $response->assertJsonPath('status', 'OK');
        Mail::assertNothingQueued();
    }

    /**
     * Acceptance Scenario US2-1: valid token + matching password/
     * confirmation succeeds; new password works on login, old one doesn't.
     */
    public function test_reset_with_a_valid_token_changes_the_password(): void
    {
        Mail::fake();
        $this->setUpPassportOAuthClient();
        $ecosystem = Ecosystem::factory()->create();
        $user = $this->createUserIn($ecosystem);

        $this->forgot($ecosystem, $user->email)->assertOk();
        $token = $this->capturedToken();

        $response = $this->reset($ecosystem, [
            'user_id' => $user->id,
            'token' => $token,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ]);
        $response->assertOk();
        $response->assertJsonPath('status', 'password_reset');

        $newLogin = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'brand-new-password',
        ], ['x-testapp-ecosystem-id' => (string) $ecosystem->id]);
        $newLogin->assertOk();

        $oldLogin = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => UserFactory::DEFAULT_PASSWORD,
        ], ['x-testapp-ecosystem-id' => (string) $ecosystem->id]);
        $oldLogin->assertStatus(401);
    }

    /**
     * Acceptance Scenario US2-2: mismatched confirmation is rejected before
     * any password change. Proves the FR-005 fix.
     */
    public function test_reset_with_mismatched_confirmation_is_rejected(): void
    {
        Mail::fake();
        $this->setUpPassportOAuthClient();
        $ecosystem = Ecosystem::factory()->create();
        $user = $this->createUserIn($ecosystem);

        $this->forgot($ecosystem, $user->email)->assertOk();
        $token = $this->capturedToken();

        $response = $this->reset($ecosystem, [
            'user_id' => $user->id,
            'token' => $token,
            'password' => 'brand-new-password',
            'password_confirmation' => 'does-not-match',
        ]);
        $response->assertStatus(422);

        $stillOldLogin = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => UserFactory::DEFAULT_PASSWORD,
        ], ['x-testapp-ecosystem-id' => (string) $ecosystem->id]);
        $stillOldLogin->assertOk();
    }

    /**
     * Acceptance Scenario US2-3: an invalid/unknown token is rejected;
     * password unchanged.
     */
    public function test_reset_with_an_invalid_token_is_rejected(): void
    {
        $this->setUpPassportOAuthClient();
        $ecosystem = Ecosystem::factory()->create();
        $user = $this->createUserIn($ecosystem);

        $response = $this->reset($ecosystem, [
            'user_id' => $user->id,
            'token' => 'not-a-real-token',
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ]);
        $response->assertStatus(422);

        $stillOldLogin = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => UserFactory::DEFAULT_PASSWORD,
        ], ['x-testapp-ecosystem-id' => (string) $ecosystem->id]);
        $stillOldLogin->assertOk();
    }

    /**
     * Acceptance Scenario US2-4 (replay): a token already used successfully
     * once is rejected on reuse; the first reset's password remains.
     */
    public function test_reusing_an_already_consumed_token_is_rejected(): void
    {
        Mail::fake();
        $this->setUpPassportOAuthClient();
        $ecosystem = Ecosystem::factory()->create();
        $user = $this->createUserIn($ecosystem);

        $this->forgot($ecosystem, $user->email)->assertOk();
        $token = $this->capturedToken();

        $this->reset($ecosystem, [
            'user_id' => $user->id,
            'token' => $token,
            'password' => 'first-reset-password',
            'password_confirmation' => 'first-reset-password',
        ])->assertOk();

        $replay = $this->reset($ecosystem, [
            'user_id' => $user->id,
            'token' => $token,
            'password' => 'second-reset-password',
            'password_confirmation' => 'second-reset-password',
        ]);
        $replay->assertStatus(422);

        $firstPasswordLogin = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'first-reset-password',
        ], ['x-testapp-ecosystem-id' => (string) $ecosystem->id]);
        $firstPasswordLogin->assertOk();
    }
}
