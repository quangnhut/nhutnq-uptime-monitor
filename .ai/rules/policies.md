---
paths:
  - 'app/Policies/**'
---

# Policies

## Team scoping
Reach every team-owned record through the user's team: list and create with `$request->user()->currentTeam()->relation()`, never a global model query. Single records come from route model binding, guarded by a policy that checks `$model->team->users()->whereKey($user)->exists()`.
