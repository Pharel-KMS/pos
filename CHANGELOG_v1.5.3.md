# Smart POS v1.5.3

## Sell / POS customer workflow
- Customer selector is now inside the Sell/POS workspace.
- Walk-in Customer is a real customer record, not a null sale.
- Every new retail sale and held sale is linked to a named customer or Walk-in Customer.
- The selected customer remains active while products are scanned, categories are changed, and the sale is held/resumed.
- Completing or cancelling a sale returns the next sale to Walk-in Customer.
- Pay Later/debt is blocked for Walk-in Customer; a named customer is required.

## Stocky-style category workflow
- Added visible POS category filters above product cards.
- Includes ALL plus configured categories such as FOOD, DRINKS, GROCERIES, HOUSEHOLD, etc.
- Category selection is remembered during the active POS session.
- Product search works together with the selected category.

## Database integrity
- Fresh installs create Walk-in Customer automatically.
- Fresh installs make `sales.customer_id` required and use `ON DELETE RESTRICT`.
- Existing v1.5.2 installations can run `upgrade_v1_5_3.php` to backfill null retail sales and tighten the foreign key safely.

## PWA
- Cache key bumped to `smartpos-shell-v1.5.3`.
