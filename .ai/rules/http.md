---
paths:
  - 'app/Http/**'
---

# Http

## Team scoping
Reach every team-owned record through the user's team: list and create with `$request->user()->currentTeam()->relation()`, never a global model query. Single records come from route model binding, guarded by a policy that checks `$model->team->users()->whereKey($user)->exists()`.

## Form Request validation
Validate HTTP input in a Form Request and pass `$request->validated()` or `safe()->only()` on; no `$request->validate()` in controllers. Custom messages and attribute names go in the request's `messages()` / `attributes()`.
