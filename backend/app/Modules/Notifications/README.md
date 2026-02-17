# Module: Notifications

**Owns:** NotificationTemplate, NotificationLog. **References:** User (recipient).

Triggered by domain events; sends via email/SMS/push. No ownership of business entities.

- Listeners: Subscribe to events in §3 of ARCHITECTURE.md; map to templates and channels.
- Channels: Mail, SMS (e.g. Twilio), push (optional).
- Services: SendNotification, RenderTemplate.
- API: Optional user prefs `PATCH /api/v1/notifications/preferences`.

See `docs/ARCHITECTURE.md` §3.
