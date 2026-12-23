---
paths:
  - 'app/Monitoring/**'
---

# Monitoring

## Requests to user-supplied URLs
Every request to a user-supplied URL goes through the SSRF guard: HTTP client calls add `->withMiddleware(app(OnlyPublicHosts::class))` (plus `LimitResponseSize` when reading bodies); other connections check the host with `PublicHost` and connect only to the checked addresses.

## Own exceptions for outside calls
Classes that talk to the outside world throw their own `XxxException extends RuntimeException {}` from the same folder; callers catch it and turn it into a validation error or a failed check.
