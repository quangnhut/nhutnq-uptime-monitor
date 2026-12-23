---
paths:
  - 'resources/views/**'
---

# Views

## Blade composition
Reusable UI is anonymous components in `resources/views/components` (`<x-layout>`, `<x-field>`, `<x-button>`). Create and edit pages share an `_fields.blade.php` partial via `@include`. No class-based components.

## No translation
Write UI and message text inline in plain English; do not wrap strings in `__()` or add `lang/` files.

## Times shown in UTC
Show times as `->format('Y-m-d H:i')` followed by " UTC".
