# S3 Service (Private + Signed URLs)

Used by **Prescription** module for medical file storage.

- **Responsibility:** Generate signed GET URLs for private S3 objects; optionally upload/delete.
- **Key pattern:** `prescriptions/{user_id}/{order_id?}/{uuid}.{ext}`.
- **IAM:** Minimal: GetObject, PutObject (and DeleteObject if needed) on bucket prefix.
- **Never** return raw S3 keys or permanent URLs in API responses; Prescription module exposes only “request access” → signed URL (short TTL) after policy check.
- Full security model: `docs/ARCHITECTURE.md` §4.
