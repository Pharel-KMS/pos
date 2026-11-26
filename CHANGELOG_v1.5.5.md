# Smart POS v1.5.5 — Complete Bilingual Translation Pass

## English / French
- Added a full English → French UI translation memory used across the whole application.
- Existing `t()` navigation translations remain supported, while hard-coded legacy UI text is translated at render time.
- Added safe dynamic translations for common runtime messages without translating product names, customer names, business names, references or transaction data.

## Covered interfaces
- Login and installer
- Every role-specific Home/workspace
- Sell/POS, customer selector, product/category area, scanner and cart
- Payments, split payments, debts and receipts
- Tables, waiter, bartender, kitchen and hookah workflows
- Cashier shifts and management reconciliation
- Storekeeper shifts, stock counting and stock reconciliation
- Returns/refunds and approval workflow
- Customers, birthday reminders and Customer Care
- Products, purchases, suppliers, expenses, accounts and advanced tools
- Accounting reports, stock reports, print/PDF/Excel headings
- Settings, Profile, More dropdown, notifications, confirmations and error pages

## Language behavior
Language resolution is now: **user profile → business default → English fallback**. An administrator changing the business language in Settings is switched immediately to that language. Other staff retain their own profile language.

## Upgrade
No schema migration is required. Replace application files while preserving `config/config.php`, then optionally run `upgrade_v1_5_5.php` once to update the recorded app version.
