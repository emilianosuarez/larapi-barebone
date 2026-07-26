<!--
Sync Impact Report
- Version change: [TEMPLATE] → 1.0.0 (initial ratification)
- Modified principles: n/a (first adoption)
- Added principles:
  - I. API-First, No Server-Rendered Views
  - II. Multitenancy by Default (Ecosystem)
  - III. Modular Resource Structure
  - IV. Consistent Auth & Permissions
  - V. Opinionated Minimalism ("Barebone")
  - VI. Progressive Testing Discipline
- Added sections: Technology & Security Constraints; Development Workflow; Governance
- Removed sections: none
- Templates requiring updates:
  - ✅ .specify/templates/plan-template.md (generic "Constitution Check" gate, no hardcoded
    principle names — no edit required)
  - ✅ .specify/templates/spec-template.md (no constitution references — no edit required)
  - ✅ .specify/templates/tasks-template.md (no edit required; Principle VI applies at task-
    authoring time — anyone drafting tasks for new Services/Repositories work must mark test
    tasks as required, not optional, per this constitution)
  - ✅ .claude/skills/speckit-*/SKILL.md (generic, agent-agnostic — no outdated references found)
  - ⚠ README.md (still describes the skeleton informally; consider linking to this
    constitution for contributors — not updated automatically, left to maintainer)
- Follow-up TODOs: none
-->

# Larapi Barebone Constitution

## Core Principles

### I. API-First, No Server-Rendered Views
Every endpoint MUST return JSON/REST responses. The application MUST NOT depend on
server-side HTML rendering (Blade views, session-based UI state) for business logic.
`resources/views` exists only for framework scaffolding (e.g. error pages, mail
templates) and MUST NOT host product features. Rationale: this skeleton exists
specifically to strip Laravel's traditional web-app defaults in favor of a lean REST
foundation; any HTML-rendering feature creep defeats that purpose for every project
built on top of it.

### II. Multitenancy by Default (Ecosystem)
Every domain entity and query MUST be resolvable and scoped by `Ecosystem`. No new
feature may assume a single tenant or bypass ecosystem header resolution.
Cross-ecosystem data access is a defect, not an edge case, and MUST be caught in
review. Rationale: multitenancy is a first-class, load-bearing feature of this
skeleton (per the `Ecosystem` entity and request-header resolution); features that
silently assume single-tenancy break every multi-application backend derived from it.

### III. Modular Resource Structure
Each domain MUST live under `api/<Resource>/` with a consistent shape:
`Controllers/`, `Models/`, `Requests/`, `Services/`, `Repositories/`, `Events/`,
`Exceptions/`, plus `routes_public.php`, `routes_protected.php`, and
`routes_owner.php` as applicable. Cross-cutting concerns (authentication, ecosystem
context resolution, database, transformers) belong exclusively in `infrastructure/`
and MUST NOT be mixed into `api/`. Rationale: a predictable, uniform shape per
resource is what makes this repo usable as a template — deviating structure per
domain forces every derived project to relearn the layout.

### IV. Consistent Auth & Permissions
Authentication MUST go through Laravel Passport via the `LoginProxy` abstraction;
code under `api/` MUST NOT talk to Passport directly. Authorization MUST use
`spatie/laravel-permission` roles/permissions rather than ad-hoc, scattered role
checks. Rationale: centralizing auth in `LoginProxy` and permissions in one package
keeps credential and access-control logic auditable in a single place instead of
duplicated per resource.

### V. Opinionated Minimalism ("Barebone")
Only add to the skeleton what every API built on top of it would need.
Project-specific features belong in the derived project, not here. YAGNI applies
strictly: any new dependency or abstraction MUST be justified against this bar
before merging. Rationale: this repo's value is being a small, trustworthy starting
point; every unjustified addition is a tax paid by every future project forked from
it.

### VI. Progressive Testing Discipline
New domain logic added to `Services/` or `Repositories/` MUST ship with PHPUnit
tests. This is not retroactive to existing legacy code without tests, but it is a
blocking requirement for all new code going forward. Rationale: the skeleton's
roadmap explicitly calls out the current testing gap; new code must not widen it
further, even while legacy gaps are paid down incrementally.

## Technology & Security Constraints

- Runtime: PHP 8.2+ (repository currently targets 8.4) and Laravel 12. Do not
  introduce dependencies that require a lower framework baseline.
- Auth stack: Laravel Passport (OAuth2) exclusively; no parallel/competing auth
  mechanism may be introduced without a constitution amendment.
- Authorization stack: `spatie/laravel-permission` exclusively.
- Tenancy boundary: the `Ecosystem`-derived request header is the sole mechanism for
  resolving tenant context; it MUST be validated before any domain code executes,
  and MUST prevent cross-ecosystem reads/writes.
- Error reporting: Sentry is the standard error-tracking integration; new modules
  MUST NOT introduce a competing error-reporting service without justification.
- Dependencies MUST be maintained forks/packages compatible with Laravel 12; do not
  reintroduce abandoned upstream packages this fork was created to replace.

## Development Workflow

- Any non-trivial addition to the skeleton itself (not a derived project) SHOULD go
  through the Spec Kit flow: `/speckit-specify` → `/speckit-plan` → `/speckit-tasks`
  → `/speckit-implement`, so the change is traceable against these principles.
- Code review on this repository MUST verify compliance with the six Core
  Principles above before approval.
- Any deviation from a principle (e.g. a temporary single-tenant shortcut, a
  dependency that breaks Opinionated Minimalism) MUST be explicitly justified in
  the PR description; silent deviations are not acceptable.
- New resources MUST follow the Modular Resource Structure (Principle III) from
  their first commit, not as a later refactor.

## Governance

This constitution supersedes ad-hoc conventions and prior undocumented practice for
this repository. Amendments require an explicit PR that updates this file together
with its Sync Impact Report (the HTML comment block at the top of this document).
Versioning follows semantic rules: MAJOR for backward-incompatible principle
removals/redefinitions, MINOR for new principles or materially expanded guidance,
PATCH for clarifications and wording fixes. All PRs and reviews on this skeleton
repository MUST verify compliance with the Core Principles; complexity or
deviations MUST be explicitly justified in the PR description rather than merged
silently.

**Version**: 1.0.0 | **Ratified**: 2026-07-25 | **Last Amended**: 2026-07-25
