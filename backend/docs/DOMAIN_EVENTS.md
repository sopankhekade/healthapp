# Domain Events Reference

Quick reference for event names and consumers. Full design: `ARCHITECTURE.md` §3.

| Module     | Event                    | Realtime | Notifications |
|-----------|--------------------------|----------|----------------|
| Auth      | UserRegistered           | optional | Email verification / welcome |
| Auth      | PasswordResetRequested   | —        | Email with link |
| Auth      | PasswordReset            | —        | Email confirmation |
| Catalog   | ProductListed            | Admin/vendor | — |
| Catalog   | ProductUpdated           | Catalog  | — |
| Catalog   | ProductUnlisted          | Admin/vendor | — |
| Cart      | CartUpdated              | User     | — |
| Cart      | CartAbandoned            | —        | Email/SMS |
| Orders    | OrderPlaced              | User, Vendor | User, Vendor |
| Orders    | OrderConfirmed           | User, Vendor | User, Vendor |
| Orders    | OrderShipped             | User, Vendor | User |
| Orders    | OrderDelivered           | User, Vendor | User |
| Orders    | OrderCancelled           | User, Vendor | User, Vendor |
| Orders    | OrderDisputed            | Support, Vendor | Support, Vendor |
| Payments  | PaymentInitiated         | User     | — |
| Payments  | PaymentCompleted         | User, Vendor | User, Vendor |
| Payments  | PaymentFailed            | User     | User |
| Payments  | RefundIssued             | User, Vendor | User |
| Prescription | PrescriptionUploaded   | User     | — |
| Prescription | PrescriptionVerified   | User, Vendor | User, Vendor |
| Prescription | PrescriptionRejected   | User, Vendor | User |
| Prescription | PrescriptionAccessGranted | —      | — (Audit only) |
| Vendors   | VendorRegistered         | Admin    | Admin |
| Vendors   | VendorApproved           | Vendor   | Vendor |
| Vendors   | VendorSuspended          | Vendor   | Vendor |
| Labs      | LabBookingCreated        | User, Lab | User, Lab |
| Labs      | LabSampleCollected       | User, Lab | User |
| Labs      | LabResultReady           | User, Lab | User |
| Support   | TicketCreated            | User, Support | User, Support |
| Support   | TicketReplied            | User, Support | User / agent |
| Support   | TicketClosed             | User, Support | User |

**Consumers:** Audit (all), Notifications (per column), Realtime (per column). Register listeners in `EventServiceProvider` or per-module providers.
