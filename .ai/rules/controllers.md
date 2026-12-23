---
paths:
  - 'app/Http/Controllers/**'
---

# Controllers

## Application layers
No Action, repository or query-object layer outside Fortify's own actions. Controllers query Eloquent through relations and keep short logic inline; background work goes in Jobs, third-party integrations in `app/Services`, and outbound-check internals in `app/Monitoring`.

## Authorization in routes
Authorize in routes, not controllers: add `can:ability,param` via `->middlewareFor()` (or `->middleware()`) on resource routes, backed by a policy. Controllers do not call `authorize()` or `Gate`.

## Redirect with a status message
After a form action, `return to_route('name')->with('status', 'Short sentence.')`. Use `to_route()`, not `redirect()->route()`.
