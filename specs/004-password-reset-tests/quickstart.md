# Quickstart: Validating This Feature

## Run the affected suite

```bash
vendor/bin/phpunit infrastructure/Auth/Tests/PasswordResetTest.php
```

## Validate User Story 1 (no enumeration)

Expected: `POST /password/forgot` with a real email and with a fake one
both return `200` with the same response shape; `Mail::fake()` shows a
notification queued only for the real one; a real email under a different
Ecosystem behaves like the fake case.

## Validate User Story 2 (reset actually works, safely)

Expected: valid token + matching passwords → `200`, new password logs in,
old one doesn't (`401`); mismatched confirmation → `422`, old password
still works; invalid token → rejected; replayed token → rejected on second
use, first reset's password remains in effect.

## Full regression

```bash
vendor/bin/phpunit
```
Expected: all suites (001-003 plus this feature) pass deterministically,
under 2 minutes.
