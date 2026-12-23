---
paths:
  - 'routes/**'
---

# Routes

## Authorization in routes
Authorize in routes, not controllers: add `can:ability,param` via `->middlewareFor()` (or `->middleware()`) on resource routes, backed by a policy. Controllers do not call `authorize()` or `Gate`.

## Inline rate limits
Rate-limit routes inline with `throttle:max,minutes`; named `RateLimiter::for()` limiters are only used for Fortify's login.
