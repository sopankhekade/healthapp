# Domain — Shared

Cross-module value objects and contracts. No business logic; shared kernel only.

- **ValueObjects/**: CityId, Money, Address, etc. (multi-city ready).
- **Events/**: Base domain event interface/contract.
- **Exceptions/**: Domain exceptions (e.g. InvalidPrescription).

Do not put module-specific logic here. See `docs/ARCHITECTURE.md`.
