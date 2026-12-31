# Verification

## Manual acceptance

- Open `/admin/products` with products that have and lack images; confirm the correct primary image or no-image state is shown and the list remains usable on narrow screens.
- Select multiple products and set a quantity. Confirm displayed stock is updated and a corresponding inventory movement exists for each product.
- Select multiple products and change status. Confirm the list reflects the change and invalid/unavailable selections receive clear feedback.
- Attempt each bulk operation as a non-admin and confirm access is denied.
- Create a single-card product using an existing archetype, then create one using a new archetype name. Confirm the card uses the intended archetype and the new archetype appears in archetype management only once.
- Submit invalid quantities, statuses, archetype names, and mixed invalid product selections; confirm no partial bulk write or orphaned archetype/card is left behind.

## Automated checks

- Feature tests cover admin authorization, product image props/rendering, bulk quantity and ledger effects, bulk status validation, atomic failure behavior, existing archetype association, and new archetype creation/deduplication.
- Run the relevant PHP feature tests, then `composer lint:check`, `composer types:check`, `npm run types:check`, `npm run check`, `composer ci:check`, and `npm run build`.

## Results

Implementation is in place. No automated or manual verification has been run in this task.
