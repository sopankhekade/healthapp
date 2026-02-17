# Module: Realtime

**Owns:** EventOutbox, UserPushToken. Integrates Laravel Reverb (WebSockets) and FCM push.

- **Channels (private):** `user.{id}`, `order.{id}`, `staff.{team}`, `vendor.{id}`
- **Events:** OrderStatusUpdated, RxReviewUpdated, LabBookingUpdated, ReportReady
- **Outbox pattern:** Events are written to `event_outbox` (and optionally `order_events_outbox`); `ProcessEventOutboxJob` runs every minute, broadcasts via Reverb and queues FCM, then marks `sent_at`. Guarantees delivery and avoids missing events.
- **FCM:** Queued `SendFcmPushJob` sends push to user device tokens (register via `POST /api/v1/push-tokens`).
- **Channel auth:** `routes/channels.php`; broadcast auth at `/broadcasting/auth` (auth:sanctum).
