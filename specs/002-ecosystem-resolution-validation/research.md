# Research: Improve Ecosystem Resolution and Validation

All items below were resolved by reading the actual current repository state
(including the code the prior feature, `001-multitenancy-auth-tests`, added),
so there are no outstanding `NEEDS CLARIFICATION` markers.

## R1. Exact current failure paths (ground truth before this feature)

Read `infrastructure/Context/RequestContext.php` and
`infrastructure/Lib/Helper.php` as they exist today:

- **No identifier at all**: `RequestContext::setEcosystemFromRequest()`'s
  `else` branch throws `Infrastructure\Context\Exceptions\EcosystemNotResolvedException`,
  which extends `NotFoundHttpException` → **404**. This was the prior
  feature's minimal fix for the "silently unscoped" defect; it did not aim
  for correct REST semantics, only for "reject instead of silently proceed."
- **Identifier present, no matching row**: `Helper::getEcosystem()` throws a
  raw, unnamed `new NotFoundHttpException(__("Ecosystem not found"))` → 404,
  with no dedicated exception class.
- **Non-numeric `ecosystem-id`**: falls through to
  `Helper::setEcosystemById()` → `Ecosystem::find($ecosystemId)`. On SQLite
  (the test database) this returns `null` → same raw 404 as above. This
  behavior was never validated on MySQL/PostgreSQL; it depends on each
  engine's implicit string-to-integer comparison rules for the primary key
  column, which is not guaranteed to be identical across engines.

## R2. Where format validation must (and must not) apply

- **Decision**: Validate `ecosystem-id` format only in
  `RequestContext::setEcosystemFromRequest()`, on the raw header value,
  before calling `Helper::setEcosystemById()`. Do NOT add validation inside
  `Helper::setEcosystemById()` itself.
- **Rationale**: `setEcosystemById()` is also called internally by
  `Helper::setEcosystemFromName()` (via `getEcosystemIdFromName()`), which
  passes either a real database id or `null` (when the name matches no
  ecosystem) — never client-supplied raw text. If format validation lived
  inside `setEcosystemById()`, casting `null` to a string for the regex check
  would produce an empty string, which does not match a "digits only"
  pattern, incorrectly turning "unknown ecosystem name" into a 400
  (`InvalidEcosystemIdentifierException`) instead of the correct 404
  (`UnknownEcosystemException`). Keeping validation at the point where the
  raw `ecosystem-id` header is still known to be client-supplied text avoids
  this cross-contamination between the id and name resolution paths.
- **Alternatives considered**: Validate inside `Helper::getEcosystem()`
  (shared by both paths, even lower-level) — rejected for the same reason,
  one level further down; would also misclassify the "unknown name" case.

## R3. Format-validation rule for `ecosystem-id`

- **Decision**: `preg_match('/^\d+$/', (string) $ecosystemId)` — the header
  value must consist only of decimal digits (at least one). Anything else
  (non-numeric, negative sign, decimal point, whitespace-only) is malformed
  → `InvalidEcosystemIdentifierException` (400). A purely-digit value that
  simply doesn't match any row (including `"0"` or an implausibly large
  number) is "well-formed but unknown" → still reaches `Helper::getEcosystem()`
  and gets `UnknownEcosystemException` (404), per spec.md's Edge Cases.
- **Rationale**: `ctype_digit()` was considered but rejected — it has a
  well-known PHP footgun where integer arguments in the ASCII range
  (-128 to 255) are interpreted as character codes rather than digit
  strings, not as the string representation of the number. Since this value
  originates from `Request::header()` it is always a string in practice, but
  a regex is unambiguous and self-documenting regardless, with no reliance
  on ctype's int/string overload behavior.
- **Alternatives considered**: `filter_var($value, FILTER_VALIDATE_INT)` —
  works but is less precise about rejecting a leading `+` sign or leading
  whitespace consistently across PHP versions/locales; a plain anchored
  regex is simpler and fully deterministic.

## R4. Exception family shape

- **Decision**: One marker interface,
  `Infrastructure\Context\Exceptions\EcosystemResolutionException`,
  implemented by three concrete exceptions, each extending the appropriate
  Symfony HTTP exception base class:
  - `MissingEcosystemIdentifierException extends BadRequestHttpException` (400)
  - `InvalidEcosystemIdentifierException extends BadRequestHttpException` (400)
  - `UnknownEcosystemException extends NotFoundHttpException` (404)
- **Rationale**: PHP has no multiple inheritance, and the three failures need
  two different HTTP status codes (via two different Symfony base classes),
  so a shared abstract base class isn't possible without also giving up the
  correct base `HttpException` subtype. A marker interface lets
  `instanceof EcosystemResolutionException` identify "any ecosystem
  resolution failure" (satisfying FR-005's "one documented family") while
  each class still independently carries the correct status code via its own
  Symfony parent. This mirrors the existing sibling pattern already used by
  `api/Ecosystems/Exceptions/EcosystemNotFoundException` (a small class
  extending a Symfony HTTP exception directly, no framework-specific error
  formatting needed since `Optimus\Heimdal` already handles any
  `HttpException` subtype uniformly).
- **Alternatives considered**: A single exception class with a
  constructor-supplied status code — rejected; loses the ability to
  `catch (InvalidEcosystemIdentifierException $e)` a specific failure reason
  where a caller cares, and is less self-documenting than named classes.

## R5. Disposition of `EcosystemNotResolvedException`

- **Decision**: Delete `infrastructure/Context/Exceptions/EcosystemNotResolvedException.php`
  entirely; it is fully superseded by `MissingEcosystemIdentifierException`
  (its only real use, now correctly 400 instead of 404).
- **Rationale**: Constitution Principle V (Opinionated Minimalism) — no
  reason to leave a superseded exception class alongside its replacement.
  Confirmed via `grep` that its only usage repo-wide (outside its own
  definition) is the single `throw` site in `RequestContext.php`, which this
  feature rewrites anyway.
- **Alternatives considered**: Keep it as a deprecated alias — rejected as
  unnecessary; this is an internal exception type with no external consumers
  (per spec.md's Assumptions: no public API consumers exist yet outside this
  repository's own test suite).

## R6. Test placement for the exception family

- **Decision**: Add `infrastructure/Context/Tests/EcosystemResolutionExceptionsTest.php`,
  a small, fast, HTTP-free unit test asserting each exception's status code
  and family membership, plus a negative assertion that
  `Api\Ecosystems\Exceptions\EcosystemNotFoundException` (the unrelated
  CRUD-facing exception) does NOT implement `EcosystemResolutionException`.
- **Rationale**: This is the first test to exercise the `Infrastructure`
  PHPUnit testsuite declared in `phpunit.xml` (`./infrastructure/`) but
  unused since the prior feature only added `Api` testsuite tests — no
  configuration changes needed, it's already wired up and will be
  auto-discovered.
- **Alternatives considered**: Only test this indirectly through HTTP
  assertions (status codes) in `EcosystemResolutionTest.php` — rejected as
  incomplete; HTTP status code assertions alone can't prove FR-005/FR-006's
  "one family, distinct from the CRUD exception" requirement, which is about
  the exception *type hierarchy*, not just the wire-level status code.
