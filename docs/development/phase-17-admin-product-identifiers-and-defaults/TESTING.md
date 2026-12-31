# Verification

## Manual acceptance

- Open `/admin/products/create`, generate a SKU, and confirm it fills the SKU field and remains editable.
- Enter a product name, generate a slug, and confirm the slug is name-based, unique, and editable. Try an empty name and confirm a useful error.
- Confirm the initial price is 50 DZD.
- Confirm a new single-card product starts at 1.65 g and that the value remains 1.65 after save, edit, export, and import.
- Confirm other product types do not start with the single-card weight default.
- Confirm duplicate user-edited SKU/slug values are rejected through normal validation.

## Automated checks

- Test generated SKU uniqueness against active and soft-deleted products.
- Test slug generation from product name, uniqueness suffixing, and empty-name validation.
- Test create-form defaults and decimal weight request/storage/export/import behavior.
- Run focused tests and required repository checks after implementation.

## Results

Implementation is in place. Automated tests and repository checks have not been run yet.
# Follow-up verification status (2026-12-31)

- The decimal weight, SKU/slug suggestions, and 50 DZD / 1.65 g defaults are implemented. Their
  endpoint authorization, uniqueness, fractional import/export persistence, and UI behavior
  still require full Phase 10 regression coverage and the phase acceptance run.
