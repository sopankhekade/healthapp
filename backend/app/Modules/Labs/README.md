# Module: Labs

**Owns:** Lab, LabTest, LabBooking, LabResult. **References:** User, Order (optional).

Separate from pharmacy flow; can integrate with Orders for paid tests.

- Actions: CreateLabBooking, CollectSample, UploadResult.
- Events: LabBookingCreated, LabSampleCollected, LabResultReady.
- Policies: LabPolicy, LabBookingPolicy.
- API: `/api/v1/labs/*`.

See `docs/ARCHITECTURE.md` §2 and §3.
