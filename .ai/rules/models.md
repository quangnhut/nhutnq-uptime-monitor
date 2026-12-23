---
paths:
  - 'app/Models/**'
---

# Models

## Model attributes
Declare mass assignment and hidden fields with `#[Fillable([...])]` and `#[Hidden([...])]` class attributes, not `$fillable` / `$hidden` properties. Write local scopes as protected methods marked `#[Scope]`, not `scopeXxx()`.
