---
paths:
  - 'app/Jobs/**'
---

# Jobs

## Application layers
No Action, repository or query-object layer outside Fortify's own actions. Controllers query Eloquent through relations and keep short logic inline; background work goes in Jobs, third-party integrations in `app/Services`, and outbound-check internals in `app/Monitoring`.

## Jobs take IDs and lock
Queued jobs and broadcast events take integer IDs, not models. In a job, do slow network work first, then reload the model with `lockForUpdate()` inside `DB::transaction()` and re-check it still applies before writing.

## Requests to user-supplied URLs
Every request to a user-supplied URL goes through the SSRF guard: HTTP client calls add `->withMiddleware(app(OnlyPublicHosts::class))` (plus `LimitResponseSize` when reading bodies); other connections check the host with `PublicHost` and connect only to the checked addresses.
