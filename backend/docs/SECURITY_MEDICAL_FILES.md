# Security: Medical Files (S3 + Signed URLs)

Summary. Full model: `ARCHITECTURE.md` §4.

## Rules

1. **Private bucket only** — no public read on prescription/medical files.
2. **Access only via signed URLs** — short TTL (e.g. 15 min), issued by API after authorization.
3. **All access logged** — Audit log: who, when, which resource (PrescriptionAccessGranted).

## Storage

- Bucket: e.g. `healthapp-prescriptions-{env}`.
- Key: `prescriptions/{user_id}/{order_id?}/{uuid}.{ext}`.
- Encryption: S3 SSE-S3 or SSE-KMS.

## Who Gets a Signed URL

| Actor   | Condition |
|--------|-----------|
| User   | Owner of the order linked to the prescription |
| Vendor | Order assigned to that vendor |
| Support| Ticket linked to same order/prescription + “view prescription” permission |
| Admin  | Role with “view any prescription” |

## API Flow

- **Upload:** `POST /api/v1/prescriptions` (multipart) → backend stores in S3, saves metadata in DB. No client-side direct S3.
- **Access:** `GET /api/v1/prescriptions/{id}/access` → policy check → generate signed URL → audit log → return `{ url, expires_at }`.
- **Responses:** Never expose S3 keys or permanent URLs; only prescription IDs and the access endpoint.

## IAM

- App role: `s3:GetObject`, `s3:PutObject` (and optionally `s3:DeleteObject`) for `prescriptions/*` only.
