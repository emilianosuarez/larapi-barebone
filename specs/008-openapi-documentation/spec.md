# Feature Specification: OpenAPI Documentation

**Feature Branch**: `008-openapi-documentation`

**Created**: 2026-08-10

**Status**: Draft

**Input**: User description: "Wire up OpenAPI/Swagger documentation for the Larapi Barebone API. Migrate all existing swagger-php docblock annotations (@OA\Get, @OA\Schema, etc. currently in RoleController, PermissionController, UserController, and their Models) to PHP 8 attribute syntax (#[OA\Get(...)], #[OA\Schema(...)]), and add attribute-based documentation to every endpoint that currently has none: EcosystemController (getAll, getById, create, update, delete), UserController::delete, LoginController (login, refresh, logout), PasswordResetController (forgot, reset), and DefaultApiController::index. Install and configure darkaonline/l5-swagger (which depends on zircote/swagger-php) so the annotations are actually generated into an OpenAPI spec and served via a browsable Swagger UI route — right now the existing @OA annotations are inert comments with nothing processing them. Add the missing root OpenAPI metadata (#[OA\Info], #[OA\Server], #[OA\SecurityScheme] for the oauth2_security scheme already referenced throughout, matching Passport's password grant setup) since none exists today. All API routes are mounted under the /api prefix by infrastructure/Http/RouteServiceProvider.php."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Browse the full API reference in one place (Priority: P1)

An engineer integrating with the API (internal team member or third-party
consumer) opens a single documentation page and sees every available
endpoint — Roles, Permissions, Users, Ecosystems, Login/Logout/Token
refresh, Password reset, and the API root — with its HTTP method, path,
parameters, request body shape, possible responses, and whether
authentication is required, without reading controller source code.

**Why this priority**: This is the core value of the feature — today the
documentation exists as inert comments that reach no one. Without a
browsable, complete reference, the rest of the feature has no purpose.

**Independent Test**: Can be fully tested by opening the documentation
page in a browser and confirming every route registered in the
application's route list appears with method, path, and response codes.

**Acceptance Scenarios**:

1. **Given** the application is running, **When** an engineer navigates to
   the documentation URL, **Then** a rendered, browsable API reference
   page loads (not a raw file download or an error).
2. **Given** the documentation page is open, **When** the engineer looks
   for any endpoint that exists in the application (e.g. "create a
   role", "delete a user", "log in"), **Then** that endpoint is listed
   with its HTTP method and path.
3. **Given** an endpoint requires an authenticated user, **When** the
   engineer views that endpoint's documentation, **Then** the
   documentation clearly indicates authentication is required and shows
   a `401 Unauthorized` as a possible response.

---

### User Story 2 - Understand request/response shape without trial and error (Priority: P2)

An engineer preparing to call a specific endpoint (e.g. create a Role,
attach permissions to a Role, reset a password) looks up that endpoint in
the documentation and sees exactly what fields the request body needs,
which are required, what a successful response looks like, and what
error responses are possible — so they can build a correct request on
the first attempt instead of probing the API by trial and error.

**Why this priority**: This is what makes the reference actually useful
for integration work, beyond just knowing an endpoint exists. It depends
on User Story 1 (the page must exist first) but is independently
verifiable per endpoint.

**Independent Test**: Can be fully tested by picking any single
documented endpoint that accepts a request body (e.g. "create a Role")
and confirming the documentation shows the required fields, an example
value, and the documented success/error response codes, without needing
any other endpoint to be documented yet.

**Acceptance Scenarios**:

1. **Given** an endpoint that accepts a JSON request body, **When** the
   engineer views its documentation, **Then** the required fields, their
   types, and an example value are shown.
2. **Given** an endpoint that returns a resource (e.g. fetch a Role by
   ID), **When** the engineer views its documentation, **Then** the
   shape of the returned resource is shown, including field names and
   types.
3. **Given** an endpoint that can fail validation, **When** the engineer
   views its documentation, **Then** a `422` (or otherwise applicable)
   error response is listed among the possible responses.

---

### User Story 3 - Keep documentation in sync with the code that implements it (Priority: P3)

A developer adding or changing an endpoint documents it in the same place
as the controller method that implements it (colocated, structured
metadata attached directly to the method/class), using one consistent
documentation style across the whole codebase, so the documentation is
naturally regenerated from the current code rather than drifting out of
sync in a separate hand-maintained document.

**Why this priority**: This is a maintainability property rather than a
directly user-facing outcome — it protects the long-term value delivered
by User Stories 1 and 2, but the documentation is already useful without
it being perfectly future-proof on day one.

**Independent Test**: Can be fully tested by inspecting the controllers
and confirming every documented endpoint uses the same documentation
style, and that regenerating the documentation output from current
source produces a page reflecting the latest method signatures/paths
with no manually-maintained duplicate copy elsewhere.

**Acceptance Scenarios**:

1. **Given** two different endpoints documented by two different
   developers, **When** their documentation is compared, **Then** both
   use the same documentation style/format.
2. **Given** the documented metadata for an endpoint changes in the
   controller, **When** the documentation is regenerated, **Then** the
   published page reflects the change without any other file needing a
   matching manual edit.

### Edge Cases

- What happens when an endpoint's path uses a route parameter (e.g.
  `/roles/{id}`)? The documentation must show it as a required path
  parameter, not omit it or describe it as a query parameter.
- How does the documentation represent an endpoint that has no
  documented request/response shape yet (should not happen after this
  feature, but the reference implementation must not silently omit an
  endpoint just because it's simple, e.g. `GET /` or `POST /logout`)?
- What happens when the documentation generation step encounters a
  malformed or conflicting annotation (e.g. duplicate operation ID,
  duplicate schema name)? Generation must fail loudly (visible error)
  rather than silently producing an incomplete or wrong document.
- How is an endpoint that requires authentication but returns different
  data per authenticated user (e.g. `GET /users/{id}` restricted to the
  resource owner) represented, given the documentation format only
  models security *requirements*, not per-user authorization outcomes?
  Documented as requiring authentication with a possible `401`/`403`;
  ownership-based access nuance is out of scope for the generated
  reference.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The system MUST provide a single browsable page listing
  every HTTP endpoint currently exposed by the application (Roles,
  Permissions, Users, Ecosystems, Login, Token refresh, Logout,
  Password forgot/reset, and the API root).
- **FR-002**: For each documented endpoint, the reference MUST show: HTTP
  method, path (including the `/api` prefix as actually served),
  summary, and every possible response status code with a description.
- **FR-003**: For each endpoint that accepts path parameters (e.g. a
  resource ID), the reference MUST document the parameter name, that it
  is required, and its type.
- **FR-004**: For each endpoint that accepts a request body, the
  reference MUST document the expected shape (field names, types, which
  fields are required) and MUST NOT expose a stored/hashed value as if
  it were a plain example where doing so would be misleading (e.g.
  passwords shown only as an illustrative placeholder, never a real
  value).
- **FR-005**: For each endpoint that returns a resource representation,
  the reference MUST document the shape of that resource (reusing a
  single named definition per resource type so it isn't redefined
  per-endpoint).
- **FR-006**: For each endpoint that requires authentication, the
  reference MUST indicate that authentication is required and MUST list
  `401 Unauthorized` among the possible responses.
- **FR-007**: The reference MUST document authentication itself as an
  operation (`POST /login`) including what credentials it accepts and
  what token/response shape it returns on success, distinctly from
  endpoints that merely *require* an already-issued token.
- **FR-008**: All endpoint documentation MUST be authored as structured
  metadata attached directly to the controller class/method it describes
  (colocated with the implementation), using one consistent format across
  every controller — not as a separately maintained document.
- **FR-009**: The system MUST be able to regenerate the published
  reference from the current state of the documented source at any time,
  producing a complete document (no endpoint silently dropped) or a
  visible failure if regeneration cannot succeed (e.g. a conflicting
  definition).
- **FR-010**: The published reference MUST be reachable at a stable,
  predictable location without requiring any manual, one-off step beyond
  the normal application setup/deploy process already used for this
  project.
- **FR-011**: Grouping/organization of endpoints in the reference MUST
  reflect the application's existing domain areas (e.g. Roles,
  Permissions, Users, Ecosystems, Auth) so a reader can find a related
  set of endpoints together.

### Key Entities

- **Endpoint documentation entry**: One documented HTTP operation —
  method, path, summary, parameters, request body shape, security
  requirement, and possible responses. One entry exists per operation
  exposed by the application.
- **Resource definition**: One reusable, named description of a data
  shape returned or accepted by the API (e.g. Role, Permission, User,
  Ecosystem), referenced by multiple endpoint documentation entries
  rather than repeated inline.
- **API reference document**: The complete, regenerable collection of all
  endpoint documentation entries and resource definitions, plus
  top-level metadata (API title/version, base server URL, and the
  authentication scheme(s) available), published as a single browsable
  artifact.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: 100% of the application's currently-registered HTTP routes
  (31 as of this writing, across Roles, Permissions, Users, Ecosystems,
  Auth, and the API root) appear in the published reference.
- **SC-002**: An engineer unfamiliar with the codebase can identify the
  correct endpoint, required parameters, and expected request body for a
  given task (e.g. "add a permission to a role") using only the
  published reference, in under 2 minutes.
- **SC-003**: Regenerating the reference after a controller's documented
  metadata changes reflects that change with a single, well-known
  regeneration step — zero manually-edited files elsewhere.
- **SC-004**: The published reference loads successfully (no generation
  errors, no missing endpoints) in the project's continuous integration
  environment on a clean checkout, matching the "simulate a clean CI
  checkout" verification already standard for this project's other
  hardening work.

## Assumptions

- The audience for this reference is engineers (internal team members and
  third-party API consumers), not end users of a client application —
  so the reference is a developer-facing tool, not part of the product
  UI.
- "Browsable" means a human can open it in a web browser and read it
  without additional tooling; it does not require the reference to be
  publicly internet-accessible — access/network exposure follows
  whatever the project's existing environment conventions are (e.g.
  available wherever the API itself is reachable).
- The existing `oauth2_security` scheme name already referenced
  throughout prior documentation comments is reused as the single
  authentication scheme modeled, matching the project's existing
  Passport password-grant login flow (`POST /login`, `POST
  /login/refresh`, `POST /logout`) — no additional auth schemes are in
  scope.
- Every currently-existing endpoint is in scope, including ones with no
  prior documentation at all (Ecosystems CRUD, `UserController::delete`,
  Login/Refresh/Logout, Password forgot/reset, API root) — this feature
  is not limited to migrating what was already documented.
- Reusable resource definitions follow the granularity already
  established by the existing documentation (one definition per domain
  model: Role, Permission, User, plus any additional shapes needed for
  correctness, e.g. an Ecosystem definition and a distinct
  update-specific shape where a domain already draws that distinction,
  as User already does).
