# Data Model: Rate Limit Authentication Endpoints

No schema changes, no new entities. Documents the three new named rate
limiters this feature adds.

## Named Rate Limiters

| Name | Applied to | Tier 1 (strict) | Tier 2 (broad) |
|---|---|---|---|
| `login` | `POST /api/login` | 5/min per (source IP, submitted `email`) | 20/min per source IP |
| `password-forgot` | `POST /api/password/forgot` | 3/min per (source IP, submitted `identifier`) | 10/min per source IP |
| `password-reset` | `POST /api/password/reset` | — | 10/min per source IP |

Both tiers of a two-tier limiter are enforced simultaneously (Laravel
`RateLimiter::for()` supports returning an array of `Limit`s); whichever is
exceeded first rejects the request.

These are **in addition to** the existing general `'api'` limiter
(60/min per authenticated-user-or-IP), which continues to apply to these
routes (via the unchanged `api-base` group) exactly as it does to every
other route.
