# Data Model: Continuous Integration for the Test Suite

Not applicable — this feature adds CI tooling configuration, not
application data or entities. No models, migrations, or schema are
involved.

The only "data" this feature introduces is the fixed, non-secret test-only
`APP_KEY` value added to `phpunit.xml` (see research.md R2) — a
configuration value, not a domain entity.
