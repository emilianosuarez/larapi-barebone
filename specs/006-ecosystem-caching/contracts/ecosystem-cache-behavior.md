# Contract: Ecosystem Resolution Caching Behavior

Not an HTTP contract change — `002-ecosystem-resolution-validation`'s status
codes and error contract are explicitly unchanged (spec.md FR-007). This
documents the caching behavior layered underneath the same, unchanged
external contract.

## Behavior

| Scenario | Expected behavior |
|---|---|
| First resolution of Ecosystem X by id | Database query occurs; result cached under `ecosystem:id:<X.id>` |
| Second (and later) resolution of Ecosystem X by id, unchanged | No database query; served from cache; result identical to the uncached lookup |
| First resolution of Ecosystem X by name | Database query occurs (by-name lookup); id cached under `ecosystem:name:<X.name>`; the by-id path is then also warmed via the normal `setEcosystemById()` call |
| Second resolution of Ecosystem X by name, unchanged | No database query for the name→id lookup; the by-id resolution that follows may itself be a cache hit too |
| Ecosystem X renamed via `PATCH /api/ecosystems/{id}` | Both `ecosystem:name:<old name>` and `ecosystem:name:<new name>` are invalidated; `ecosystem:id:<X.id>` is invalidated; the very next resolution by either name, or by id, reflects the new data |
| Ecosystem X deleted via `DELETE /api/ecosystems/{id}` | `ecosystem:id:<X.id>` and `ecosystem:name:<X.name>` are invalidated; the next resolution attempt behaves exactly as "unknown ecosystem" (`002`'s existing 404 contract) |
| Resolution attempted for an identifier matching no Ecosystem | Not durably cached (research.md R5) — a subsequently created Ecosystem with that identifier resolves correctly on the next request, not masked by a stale "not found" |

## Explicitly unchanged

- `GET /api/ecosystems`, `GET /api/ecosystems/{id}` (admin CRUD listing/fetch)
  — not cached by this feature.
- Every status code and error body from `002-ecosystem-resolution-validation`'s
  contract (`400`/`404`/success shapes) — caching only changes whether a
  database query happens underneath, not what any endpoint returns.
