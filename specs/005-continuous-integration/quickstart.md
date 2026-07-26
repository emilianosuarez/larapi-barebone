# Quickstart: Validating This Feature

## Validate locally that the fix works from a clean state

```bash
mv .env /tmp/env-backup-$$   # simulate a checkout with no local .env
vendor/bin/phpunit           # should now pass fully, thanks to phpunit.xml's APP_KEY
mv /tmp/env-backup-$$ .env   # restore
```

Expected: all 45 tests pass with no `.env` present, where before this
feature every encryption-touching test failed with
`MissingAppKeyException`.

## Validate the workflow itself

1. Push a commit (or open a PR) with no functional changes — e.g. a
   comment tweak.
2. Confirm the "tests" workflow appears in the repository's Actions tab and
   completes green.
3. Push a commit that deliberately breaks one assertion in any existing
   test file.
4. Confirm the workflow goes red and names the failing test in its log.
5. Revert the deliberate breakage.

## Full local regression (unchanged from prior features)

```bash
vendor/bin/phpunit
```
Expected: 45/45, deterministic, under 2 minutes — this feature doesn't
change what's tested, only where it also runs automatically.
