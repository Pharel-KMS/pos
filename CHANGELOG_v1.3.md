# Smart POS v1.3 Change Log

## Browser application icon
- Added a real browser favicon using the existing Smart POS application artwork.
- Added 16/32/48-compatible `favicon.ico`, 32px PNG, 48px PNG and 180px Apple touch icon.
- Main application, login, installer, error pages and printable browser pages now declare the application icon.
- PWA manifest and service-worker cache include the icon assets.

## Task-driven storekeeper workspace
- Storekeeper login now follows the work sequence: **Login → Open Stock Shift → Receive / Count / Move / Record Loss → Physical Closing Count → Management Reconciliation**.
- Storekeeper Home shows out-of-stock items, low-stock items, quick stock tasks and recent movements for the assigned stock place.
- While a required stock shift is open, storekeeper stock operations are tied to that shift's stock place.
- Storekeeper has My Stock Shift and My Reconciliations screens.

## Storekeeper reconciliation
- Opening system stock is frozen automatically when the storekeeper opens a stock shift.
- Closing requires a physical quantity for each active stock-tracked product without showing expected closing quantities.
- Management reconciliation shows opening stock, receipts, transfers in/out, returns, sold/used quantity, losses, adjustments/counts, expected closing, physical closing, shortage/overage/balance and cost-value variance.
- Admin, Manager and Accountant can classify the stock shift as BALANCED, SHORTAGE or OVERAGE and record the explanation and management note.
- Final reconciliation is printable with storekeeper and management signature lines.
- When management finalizes reconciliation, approved physical variances are posted as stock adjustments so system stock is aligned with the accepted physical count.
- Existing stock reports remain available separately.

## Upgrade
- Added `upgrade_v1_3.php` for existing v1.2 installations.
- Fresh installations create the stock-shift/reconciliation tables automatically and enable required storekeeper shifts by default.
