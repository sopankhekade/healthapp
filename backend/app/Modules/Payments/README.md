# Module: Payments

**Owns:** Payment, Refund, PaymentMethod (tokenized). **References:** Order, User.

**Boundary:** All money flow via Order. Razorpay only; no direct user balance.

- Actions: CreateRazorpayOrder, CapturePayment, HandleWebhook, IssueRefund.
- Services: RazorpayClient (wrapper).
- Events: PaymentInitiated, PaymentCompleted, PaymentFailed, RefundIssued.
- API: `/api/v1/payments/*`, webhook: `/api/v1/webhooks/razorpay`.
- Idempotency: use payment_id / idempotency key for webhooks.

See `docs/ARCHITECTURE.md` §2 and §3.
