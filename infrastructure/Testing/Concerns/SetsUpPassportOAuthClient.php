<?php

namespace Infrastructure\Testing\Concerns;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Bootstraps what Passport's password grant needs to run inside the test
 * environment: encryption keys (git-ignored, so a fresh checkout has none)
 * and an oauth_clients row matching the password-grant client configured via
 * PASSWORD_CLIENT_ID / PASSWORD_CLIENT_SECRET (see phpunit.xml).
 */
trait SetsUpPassportOAuthClient
{
    protected function setUpPassportOAuthClient(): void
    {
        $publicKey = storage_path('oauth-public.key');
        $privateKey = storage_path('oauth-private.key');

        if (! file_exists($publicKey) || ! file_exists($privateKey)) {
            Artisan::call('passport:keys');
        }

        DB::table('oauth_clients')->insert([
            'id' => config('auth.oauth_clients.password.id'),
            'user_id' => null,
            'name' => 'Testing Password Grant Client',
            'secret' => config('auth.oauth_clients.password.secret'),
            'provider' => null,
            'redirect' => '',
            'personal_access_client' => false,
            'password_client' => true,
            'revoked' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
