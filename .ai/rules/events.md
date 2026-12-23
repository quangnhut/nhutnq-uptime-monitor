---
paths:
  - 'app/Events/**'
---

# Events

## Jobs take IDs and lock
Queued jobs and broadcast events take integer IDs, not models. In a job, do slow network work first, then reload the model with `lockForUpdate()` inside `DB::transaction()` and re-check it still applies before writing.
