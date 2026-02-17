# Module: Audit

**Owns:** AuditLog (append-only). **References:** None (event payload only).

Listens to domain events from all modules; writes actor, resource, action, payload, timestamp. No deletes; retention by policy.

- Listeners: Subscribe to all domain events in §3 of ARCHITECTURE.md.
- Actions: QueryAuditLog (admin only, filtered).
- API: `/api/v1/admin/audit/*`.

See `docs/ARCHITECTURE.md` §2 and §3.
