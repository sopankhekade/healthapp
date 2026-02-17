# Module: Support

**Owns:** Ticket, TicketReply, TicketAttachment. **References:** User, Order (optional), Vendor (optional).

- Actions: CreateTicket, ReplyToTicket, CloseTicket, AssignTicket.
- Events: TicketCreated, TicketReplied, TicketClosed.
- Policies: TicketPolicy (owner, assigned agent, admin).
- API: `/api/v1/support/tickets/*`.

See `docs/ARCHITECTURE.md` §2 and §3.
