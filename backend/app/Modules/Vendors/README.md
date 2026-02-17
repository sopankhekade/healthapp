# Module: Vendors

**Owns:** Vendor (Pharmacy), VendorCity, VendorUser. **References:** User (id for VendorUser).

Catalog and Orders reference Vendor by id. Multi-city via VendorCity.

- Actions: RegisterVendor, UpdateVendor, ManageVendorCities, AssignVendorUser.
- Events: VendorRegistered, VendorApproved, VendorSuspended.
- Policies: VendorPolicy (vendor user, admin).
- API: `/api/v1/vendors/*`, admin: `/api/v1/admin/vendors/*`.

See `docs/ARCHITECTURE.md` §2 and §3.
