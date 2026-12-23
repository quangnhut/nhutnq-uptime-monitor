---
paths:
  - 'tests/**'
---

# Tests

## Test doubles without Mockery
Double the app's own classes by binding an anonymous subclass with `$this->app->instance()`. Shared fakes are helpers in `tests/TestCase.php` (`fakeDns()`, `fakeCertificate()`), which fakes outside access by default. Do not use Mockery.
