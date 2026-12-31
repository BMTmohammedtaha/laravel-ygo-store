# Phase 15 — Admin Product Workflow Improvements

## Goal

Make common catalog maintenance faster and clearer in `/admin/products`, and let staff add a new archetype while creating a single-card product.

## Scope

- Show each product's primary image (or a clear no-image state) in the admin product list. Use the stored product image and an accessible thumbnail/alt label.
- Add selection and bulk actions for changing inventory quantity and product status. Show the selected count and require an explicit submitted value/action. Validate that every selected product is eligible and report success/failure clearly.
- Route quantity changes through the existing inventory service so inventory balances and movement ledger stay consistent. Reject negative quantities and preserve transaction safety when a bulk request contains invalid products.
- In the single-card product create flow, allow an admin to select an existing archetype or enter a new archetype name. Create or reuse the archetype and associate it with the card behind the selected printing in the same product creation transaction. Normalize/validate the name and avoid duplicate records, including case/spacing variants.
- Keep existing individual product actions, import/export behavior, and card/archetype management pages working.

## Out of scope

- Bulk price edits, bulk archive/delete, CSV import changes, image uploads/reordering, or changes to storefront image presentation.
- Changes to archetype schema or broader card data import behavior unless implementation reveals a required schema change; document any such change before applying it.

## Acceptance criteria

1. Product rows show their primary image when available and a labeled empty state when none exists.
2. An authorized admin can select multiple products and set their stock quantity in one bulk operation; every quantity update is recorded by the inventory service and ledger.
3. An authorized admin can select multiple products and set their status in one bulk operation; invalid status values and ineligible product selections are rejected with actionable feedback.
4. Bulk writes are atomic: a failed validation or update does not leave a subset silently changed. Results identify the affected selection or explain the validation error.
5. Creating a single-card product with an existing archetype associates it correctly. Entering a new archetype creates or reuses exactly one archetype and associates it with the selected card.
6. Validation, authorization, inventory ledger, duplicate archetype, and failure-path tests pass, along with the repository's required checks.
