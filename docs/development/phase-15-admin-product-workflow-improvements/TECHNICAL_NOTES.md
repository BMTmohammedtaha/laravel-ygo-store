# Technical Notes

## Implementation

- `/admin/products` eager loads each primary product image and the single-card fallback image. It sends the thumbnail path when available, then renders an accessible 48px preview or a labeled no-image tile.
- The existing bulk endpoint now accepts `set_quantity` and `set_status`. It locks and validates the full active product selection in one transaction. Quantity uses `InventoryService::setStock`, preserving ledger rows; status uses the existing enum and excludes the archive state, which remains a separate soft-delete action.
- The single-card create form can keep the selected card's archetype, choose an existing archetype, or enter a new name. The store request trims/collapses whitespace and rejects simultaneous existing/new choices. `CreateProduct` resolves case and whitespace normalized names, creates only when none matches, and updates the card linked to the chosen printing inside the existing transaction.
- Bulk success and validation feedback is shown beside the action controls. Inventory changes and archetype assignment remain server-authorized through the existing product management route/request.

## Decisions and schema

- No schema change is planned. If the implementation needs one, record its migration, rollback behavior, and database-design update here and in `docs/DATABASE_DESIGN.md` before considering the phase complete.
- No schema change was required. Tests and project checks have not been run.
