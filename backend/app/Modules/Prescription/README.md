# Module: Prescription

**Owns:** Prescription, PrescriptionFile (metadata). File bytes in S3 (private bucket).

**Boundary:** Medical files only here. Access only via signed URLs after authorization.

- Actions: CreatePrescription, UploadFile, RequestAccessUrl (returns signed URL).
- Services: S3 signed URL (uses `App\Support\Services\S3`).
- Events: PrescriptionUploaded, PrescriptionVerified, PrescriptionRejected, PrescriptionAccessGranted (audit).
- Policies: PrescriptionPolicy (owner, assigned vendor for order, support with ticket, admin).
- API: `/api/v1/prescriptions/*`, `GET .../prescriptions/{id}/access` for signed URL.
- Security: See `docs/ARCHITECTURE.md` §4.
