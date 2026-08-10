# Contracts

This feature's deliverable **is** the contract artifact — the generated
OpenAPI document at `storage/api-docs/api-docs.json`, served through the
Swagger UI route registered by `darkaonline/l5-swagger`. There is no
separate hand-authored contract file to keep in sync here; duplicating the
endpoint inventory into a static file in this directory would recreate the
exact drift problem this feature exists to fix (see spec.md User Story 3).

The authoritative, regenerable contract inventory lives in
[`../data-model.md`](../data-model.md)'s "Full endpoint inventory" table,
cross-checked against the real route files
(`api/*/routes*.php`, `infrastructure/*/routes*.php`) — not copied here as
a second source of truth.

To inspect the actual generated contract at any time:

```bash
php artisan l5-swagger:generate
cat storage/api-docs/api-docs.json
```
