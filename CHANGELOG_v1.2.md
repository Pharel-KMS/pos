# Smart POS v1.2 Change Log

- Converted **More** into an in-place role-aware drop-down / popover.
- Added management **Accounting Reports** and expanded **Stock Reports**, placed below the existing question-based reports.
- Added Print, PDF and Excel export for accounting and stock report datasets.
- Added product stock quantity/status to retail Sell cards and disabled out-of-stock cards.
- Added server-side stock checks on product add, cart quantity update and checkout.
- Changed application branding to **Business Name** as the large brand and **Smart POS** as the smaller product label.
- Added the exact Stocky `Beep.wav` for successful product tap/scan and distinct success/warning/error tones.
- Added visible feedback for AJAX errors, validation errors, confirmation states and server failures.
- Enforced cashier work flow: Login → Open Shift → Work → Count → Close Shift.
- Added accountant task-first navigation to Accounting, Shifts, Stock and More.
- Expanded shift reconciliation with BALANCED / SHORTAGE / OVERAGE labels and colours.
- Added management-selected reconciliation result, shortage/overage reason, management notes and printable reconciliation sheet.
- Unified retail returns and hospitality refunds into an approval workflow requiring Admin / Manager / Accountant approval before money moves.
- Added exact multi-method refund execution and deducts refunds from the same payment channels during shift reconciliation before variance calculation.
- Added v1.2 upgrade utility for existing v1.1 databases.
