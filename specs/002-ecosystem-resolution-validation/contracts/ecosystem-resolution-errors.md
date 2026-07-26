# Contract: Ecosystem Resolution Error Responses

This supersedes the "rejection" rows of the prior feature's
`contracts/ecosystem-scoping.md` (which used 404 for every rejection case).
Applies to every route reached through the `api-base` middleware group — in
this application, that is every registered route (confirmed in the prior
feature's research).

## Status codes

| Condition | Status | Body (via existing Optimus\Heimdal formatter — unchanged shape) |
|---|---|---|
| No `ecosystem-id` and no `ecosystem-name` (or both empty) | `400 Bad Request` | `{"message": "Ecosystem identifier is required (ecosystem-id or ecosystem-name header)."}` |
| `ecosystem-id` present but not composed only of digits | `400 Bad Request` | `{"message": "Ecosystem identifier is malformed."}` |
| Identifier present and well-formed, but matches no `Ecosystem` | `404 Not Found` | `{"message": "Ecosystem not found."}` |
| Identifier present and matches an `Ecosystem` | *(resolves normally — no error)* | — |

Exact message text is illustrative, not a hard contract — no client-facing
tests should assert on message strings, only on status code and the presence
of a `message` key, consistent with how the rest of this API already reports
errors.

## Examples

```http
POST /api/login
Content-Type: application/json

{"email": "user@example.com", "password": "secret"}
```
→ `400 Bad Request` (no ecosystem header at all)

```http
POST /api/login
Content-Type: application/json
x-testapp-ecosystem-id: not-a-number

{"email": "user@example.com", "password": "secret"}
```
→ `400 Bad Request` (malformed `ecosystem-id`)

```http
POST /api/login
Content-Type: application/json
x-testapp-ecosystem-id: 999999

{"email": "user@example.com", "password": "secret"}
```
→ `404 Not Found` (well-formed, no matching ecosystem)

## Explicitly unchanged by this feature

- `GET /api/ecosystems/{id}` and friends (the ecosystem management CRUD
  endpoints) keep using `Api\Ecosystems\Exceptions\EcosystemNotFoundException`
  for "no ecosystem with that id" — a different exception type, a different
  concern (resource lookup within an already-resolved tenant context, not
  tenant resolution itself). Not part of this contract.
- The response body envelope/shape itself (JSON structure, headers) — already
  handled uniformly by the existing `Optimus\Heimdal` exception formatter for
  any `HttpException` subclass, unchanged by this feature.
