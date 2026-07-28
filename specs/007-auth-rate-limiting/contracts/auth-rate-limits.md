# Contract: Authentication Endpoint Rate Limits

## `POST /api/login`

| Condition | Response |
|---|---|
| ≤ 5 attempts/minute for this (IP, email) pair, and ≤ 20/minute for this IP | Proceeds to normal login handling (per `contracts/auth-endpoints.md` from `001`) |
| 6th+ attempt within a minute for the same (IP, email) pair | `429 Too Many Requests`, request never reaches credential checking |
| 21st+ attempt within a minute from the same IP (any emails) | `429 Too Many Requests` |

## `POST /api/password/forgot`

| Condition | Response |
|---|---|
| ≤ 3 attempts/minute for this (IP, identifier) pair, and ≤ 10/minute for this IP | Proceeds to normal forgot-password handling (per `contracts/password-reset-endpoints.md` from `004`) |
| 4th+ attempt within a minute for the same (IP, identifier) pair | `429 Too Many Requests`, no notification dispatched |
| 11th+ attempt within a minute from the same IP (any identifiers) | `429 Too Many Requests` |

## `POST /api/password/reset`

| Condition | Response |
|---|---|
| ≤ 10 attempts/minute from this IP | Proceeds to normal reset handling |
| 11th+ attempt within a minute from this IP | `429 Too Many Requests`, no token check performed |

## Unchanged

- `POST /api/login/refresh`, `POST /api/logout`: still only the general
  `'api'` limiter (60/min per user-or-IP), unchanged.
- Every other endpoint in the API: unchanged, still only the general `'api'`
  limiter.
- The response body/status for a `429`: Laravel's standard
  `TooManyRequestsHttpException`, rendered by the existing `Optimus\Heimdal`
  formatter — same JSON error envelope shape as every other error response
  in this API (no new format introduced).
