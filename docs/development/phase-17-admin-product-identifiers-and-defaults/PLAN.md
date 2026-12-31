# Phase 17 — Admin Product Identifiers and Defaults

## Goal

Speed up product entry in `/admin/products/create` with generated unique identifiers and useful defaults while keeping all fields editable.

## Scope

- Add a button beside SKU to request a unique SKU from the server.
- Add a button beside slug to generate a unique slug from the current product name.
- Initialize new product price to 50 DZD.
- Initialize single-card product weight to 1.65 grams and preserve that precision in storage and validation.
- Keep generated values editable and retain normal uniqueness validation during submission.

## Acceptance criteria

1. SKU generation returns a value that does not already exist, including soft-deleted products.
2. The SKU button fills the SKU input and reports generation errors without losing other form data.
3. The slug button uses the current product name and returns a unique slug; an empty name produces a clear validation error.
4. The user can edit either generated value before submission, and the normal server-side validation remains authoritative.
5. A new product form starts with `50.00` DZD.
6. A new single-card product starts with a weight of `1.65` grams, which survives validation, persistence, edit serialization, and export/import without rounding to whole grams.
7. Other product types do not receive the single-card weight default.
8. Automated coverage and required checks pass.

## Out of scope

- Generating or changing identifiers for existing product records.
- Automatically changing price or weight after the admin edits those fields.
- Changing currency configuration or price formatting across the store.
