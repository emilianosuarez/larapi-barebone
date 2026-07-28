# Quickstart: Validating This Feature

## Run the affected suite

```bash
vendor/bin/phpunit infrastructure/Auth/Tests/AuthRateLimitingTest.php
```

## Validate User Story 1 (login throttling)

Expected: the 6th login attempt within a minute for the same email from the
same test client returns `429`, distinct from the `401` a wrong-password
attempt would return.

## Validate User Story 2 (forgot-password throttling)

Expected: the 4th `/password/forgot` attempt within a minute for the same
identifier returns `429`.

## Validate User Story 3 (reset throttling)

Expected: the 11th `/password/reset` attempt within a minute from the same
source returns `429`.

## Manual smoke check (optional)

```bash
for i in $(seq 1 7); do
  curl -s -o /dev/null -w "%{http_code}\n" --request POST http://localhost:8000/api/login \
    --header 'Content-Type: application/json' \
    --header 'x-myapp-ecosystem-id: 1' \
    --data-raw '{"email": "john@email.com", "password": "wrong"}'
done
```
Expected: the first several return `401`, the later ones return `429`.

## Full regression

```bash
vendor/bin/phpunit
```
Expected: all suites (001-006 plus this feature) pass deterministically,
under 2 minutes.
