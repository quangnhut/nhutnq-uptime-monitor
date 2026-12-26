---
paths:
  - 'app/Notifications/**'
---

# Notifications

## Notifications
Notifications implement `ShouldQueueAfterCommit` and use the `RetriesDelivery` trait. Monitor alerts extend `AlertNotification` and provide `toMail`, `toTelegram` and `toWebhook`. Emails that may reach strangers contain no user-chosen text, only the sender's verified email.

## No translation
Write UI and message text inline in plain English; do not wrap strings in `__()` or add `lang/` files.

## Times shown in UTC+7
Times are stored in UTC. Show them as `->tz(config('app.display_timezone'))->format('Y-m-d H:i')` followed by " UTC+7". Webhook payloads keep ISO 8601 UTC times.
