# Technical Notes

## Decisions

- Generate identifiers on the server because only the server can reliably check the database's uniqueness constraints. SKU generation must include soft-deleted products in its collision check because the database unique index still reserves those values.
- Build the suggested slug from the current form name using the existing `Product::generateUniqueSlug()` behavior. The returned suggestion remains editable; the create action's unique-slug model behavior and request validation remain the final safeguards.
- Store `weight_grams` as a decimal with two fractional digits so the requested 1.65 g value is represented exactly. Existing whole-number weights remain valid values after migration.
- Defaults apply only when creating a product. Existing product edit data must be preserved.

## Implementation status

Implemented the SKU and slug JSON endpoints in `ProductController`, both protected by `products.manage` and throttled. The create form calls those endpoints and fills editable fields. New form defaults are 50.00 for price and 1.65 for weight while type is single; switching away clears the untouched single-card weight default, and switching back restores it when empty.

Migration `2026_12_31_000012_change_product_weight_grams_to_decimal` changes `products.weight_grams` to decimal(8,2). Request validation, model casts, and CSV import/export preserve fractional grams.

Automated tests and repository checks have not been run.
