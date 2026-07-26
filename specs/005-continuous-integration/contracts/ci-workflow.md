# Contract: CI Workflow

Not an HTTP contract (unlike prior features) — this documents the expected
behavior of `.github/workflows/tests.yml` as a system contract.

## Triggers

| Event | Behavior |
|---|---|
| `push` (any branch) | Workflow runs |
| `pull_request` (any target branch) | Workflow runs |

## Steps (in order)

1. Checkout the repository (no prior state assumed).
2. Set up PHP 8.4 with extensions: `mbstring`, `xml`, `bcmath`,
   `pdo_sqlite`, `sqlite3`.
3. `composer install --prefer-dist --no-progress` — no `composer.lock` is
   committed (gitignored per existing repo policy), so this resolves from
   `composer.json` each run.
4. `vendor/bin/phpunit` — runs both the `Api` and `Infrastructure`
   testsuites declared in `phpunit.xml`, using the SQLite in-memory
   database and other test-only env already declared there (plus the
   `APP_KEY` this feature adds).

## Expected outcomes

| Condition | Workflow result |
|---|---|
| All tests pass | Green check, workflow succeeds (exit 0) |
| Any test fails | Red X, workflow fails (non-zero exit), failing test(s) named in the log |
| `composer install` fails (e.g. a broken dependency constraint) | Red X before tests even run — a distinct, earlier failure signal |

## Explicitly not covered by this workflow

- Deployment of any kind.
- Linting/static analysis (no such tooling exists in this repo yet — a
  separate, future feature per the roadmap discussion).
- Any database engine other than SQLite (see research.md R3).
