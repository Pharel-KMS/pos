# Smart POS v1.8.3 — Unified Retail + Hospitality POS


## v1.8.3 Mobile Icon Scale Fix
- Public-site SVG icons now use a compact 18–20 px visual scale on phones, similar to mainstream messaging apps.
- Mobile menu icons can no longer fall back to browser-default oversized SVG dimensions.
- Bottom dock, About social icons, Contact icons, footer icons, wizard icons and product action icons are normalized while keeping comfortable touch targets.
- PWA shell cache is refreshed so mobile browsers receive the corrected stylesheet.


## v1.8.2 Smart Simple Storefront
Retail customers now use Shopping Lists rather than customer-facing Cart language. Product details combine the gallery, live stock, price, description, specifications and extra information on one page, with a short three-step Order Now popup. About/Contact/footer use local brand social icons, the website has a four-action mobile dock, and Settings now includes 21 professional color themes.

Existing v1.7.1, v1.8.0 or v1.8.1 installations should preserve `config/config.php`, replace the application files, sign in as administrator and run `upgrade_v1_8_2.php` once.

## v1.8.1 Product Slider Hotfix — sample-style per-product auto galleries

The connected public website now has a richer storefront presentation while preserving the same POS inventory, pricing and order flow. Product cards show the product name, price, customer description, specifications preview, unit, live available quantity and stock status. Each product can also store up to 12 additional angle photos; the homepage, Shop page and product detail page automatically slide through the uploaded shots.

**Admin → Products → Edit Product** now includes Website Specifications and Multiple Product Shots. **Admin → Website Studio** now controls rotating homepage welcome/style messages, the house-shaped showcase image, background video, Latest Stories headings, Shop headings, About text/image, boutique/location content, Google Maps URL and Facebook/Instagram/TikTok/WhatsApp/YouTube/X links. The new Latest Stories manager accepts multiple video stories; the homepage automatically plays and advances through them immediately after the hero section.

Existing v1.7.1 or v1.8.0 installations should preserve `config/config.php`, replace the application files, sign in as administrator and run `upgrade_v1_8_1.php` once. Fresh v1.8.1 installs create the storefront tables/settings automatically.


## v1.7.1 Hostinger database installer + professional themes

Smart POS now treats shared hosting differently from a local/VPS MySQL server. **Hostinger / Shared Hosting** is the recommended installer choice: create the MySQL database and user in hPanel first, assign that user to the database with all privileges, then enter the complete prefixed database name/user and the MySQL host shown by Hostinger. The installer tests the connection, `SELECT 1`, MySQL version and create/drop-table privileges before it creates any Smart POS schema. It does **not** issue `CREATE DATABASE` in shared-hosting mode.

If an earlier installation stopped after creating Smart POS tables, the database step now offers safe recovery. **Reconnect existing Smart POS database** verifies the existing administrator before writing a missing config file; **Repair failed installation** removes only incomplete Smart POS-owned tables when no administrator exists. Unrelated tables are never silently deleted. Config and storage writeability are checked before installation continues, and common Hostinger MySQL errors are converted into useful instructions.

Six selectable modern themes are included and apply to both the internal POS and public website: **Ritzy Rose, Sapphire Luxe, Emerald Noir, Royal Plum, Coral Night, and Aqua Electric**. A theme can be selected during installation and later under **Admin → Settings → Color Theme**. Desktop, mobile POS, menus, buttons, active states, website navigation and public ordering screens inherit the selected palette. Existing v1.7.0 installations can preserve `config/config.php`, replace files, then run `upgrade_v1_7_1.php` once.


## v1.7.0 Hospitality public menu ordering
When **Bar / Restaurant** is selected as the business mode, the public website automatically becomes a live menu-ordering experience instead of the retail shop. Customers can order food/drinks, track the order, keep adding to the same bill after a waiter allocates them to a table, and stop ordering only when payment is requested.

Waiters have an **Online Menu Orders** queue and allocate new web orders to free tables. Allocation creates a normal Smart POS table bill with unsent items, so existing Bar/Kitchen/Hookah routing remains authoritative. Cashiers see the live linked bill while the client is still adding but payment is locked until the waiter requests payment. The normal Smart POS single/split/debt payment engine then completes the bill.

Hospitality website reservations use each item's actual preparation stock location, while Shop/Supermarket continues using the existing retail website workflow unchanged. See `CHANGELOG_v1.7.0.md` for the full operational flow. Existing v1.6.1 installations run `upgrade_v1_7_0.php` once after replacing files and preserving `config/config.php`.


## v1.5.9 Product, Stock, Customer Area & WhatsApp usability update

- Company logos are constrained to compact fixed-size containers in the application header, mobile header, login and receipts, so large uploaded source images cannot dominate the interface.
- Customer records now include **Town** and **Quarter**. The customer Tax/VAT field is optional and can be enabled/disabled during installation or later in Settings.
- Added **WhatsApp Broadcast** without the WhatsApp API: Smart POS prepares a recipient queue and opens each customer's WhatsApp chat with a prefilled personalized message. Staff still taps **Send** inside WhatsApp; silent automated sending is intentionally not claimed.
- Product creation is now a short guided flow with field-by-field help. Categories can be created normally or instantly from the product form.
- When a product is saved without a manufacturer barcode, Smart POS automatically creates a unique CODE128 barcode. The product label prints both that barcode and a locally generated QR code.
- Product and stock workspaces are task-driven: Categories, Receive Stock, Count Stock, Move Stock, Loss/Breakage and Stock Reports are presented as obvious jobs rather than ERP modules.
- Receive Stock is simplified into product → quantity/location → optional supplier/payment details.

Existing v1.5.8 installations should preserve `config/config.php`, replace the application files, then run `upgrade_v1_5_9.php` once.

## v1.5.8 Layaway Payment — Pay Small Small & Collect Later

Smart POS now includes the official **Layaway Payment** module for Shop / Supermarket mode. The customer-facing wording is **Pay Small Small & Collect Later** and the French wording is **Payer petit à petit, retirer après paiement complet**.

- A **registered customer is mandatory**. Walk-in Customer cannot start a layaway.
- At checkout, the cashier may choose **Layaway Payment** instead of normal or split settlement.
- The customer pays a deposit and the products are **reserved in the shop**. They are not handed over and are not deducted from physical stock yet.
- Reserved quantities are subtracted from normal POS availability so another cashier cannot sell the same reserved stock. Transfers also respect reserved quantities.
- The initial deposit and every later installment can use **Cash, MTN MoMo, Orange Money, Card and Bank**, including several methods in the same installment.
- After the deposit or any installment, staff can **print a Layaway Payment receipt** before taking the next payment.
- Smart POS tracks total price, deposit, amount paid, remaining balance, planned installment amount, frequency, next payment date and optional target completion date.
- When the balance reaches zero, the plan becomes **READY FOR COLLECTION**. Stock is deducted only when an authorized user confirms that the customer has collected the products.
- Layaway plans are available from the More dropdown, the customer profile and the Layaway Payments workspace. The plan/payment history can be printed.
- Cashier shift reconciliation automatically includes each deposit/installment in the exact payment method used.
- Accounting reports separately show layaway deposits held and outstanding balances; stock reports show quantities reserved for layaway. Completed-sale revenue/stock recognition occurs when the products are collected.
- Admin can enable/disable the module under **Settings → Payments / Business Features**. Fresh Shop/Supermarket installs also offer the Layaway option in the installation wizard.
- Existing v1.5.7 installations should preserve `config/config.php`, replace the application files, then run `upgrade_v1_5_8.php` once.


## v1.5.7 company logo + compact mobile POS
- Admin can upload, replace or remove a company logo from Settings → Company Identity (JPG/PNG/WEBP, max 4 MB).
- The company logo is used in the application header, login screen, retail/hospitality receipts and printable report headers.
- Mobile Sell/POS is now guided and compact: Customer → Products → Basket.
- A fixed basket dock always shows item count and total, so staff do not scroll down just to confirm that a scanned/tapped item was added.
- The basket opens as a professional bottom sheet on phones; landscape tablets keep a two-pane desktop-like products + basket layout.
- Product cards are smaller on phones and users can toggle Compact cards, Product pictures, Stock quantity and Categories from the POS View menu.
- Product selection and barcode scans now update the visible basket immediately without reloading the whole Sell page.
- Existing Full Screen POS mode remains available and gives even more usable phone space.
- Existing installations can run `upgrade_v1_5_7.php`; no schema migration is required.


## v1.5.6 copyright and developer credit

- Smart POS now shows `© current year Smart POS. All rights reserved. Developed by Abongkeyung Landea Fungeh` in the application interface.
- The credit is also shown on login, installer, upgrade and friendly error screens.
- French displays `Tous droits réservés. Développé par Abongkeyung Landea Fungeh`.
- Sell/POS full-screen mode continues to hide all non-POS chrome, including the application credit.
- Existing installations may run `upgrade_v1_5_6.php` once after replacing files; no schema migration is required.

## v1.5.5 complete English / French translation pass

- Smart POS now translates the complete user interface through one shared bilingual runtime instead of relying only on a small navigation dictionary.
- Static view text, buttons, labels, placeholders, confirmations, error/success/warning messages, role dashboards, Sell/POS, payments, receipts, tables/orders, shifts, storekeeper work, reconciliations, refunds, customer care, birthday reminders, accounting/stock reports, Settings and the More dropdown are covered.
- Dynamic JavaScript UI (scanner messages, POS full screen, customer/product feedback, connection state and newly inserted UI) uses the same English → French translation memory.
- Printed report/PDF/Excel headings and report metadata are translated while customer names, product names, references and other business data remain exactly as entered.
- Installer now has an **EN / FR** language switch and translates the installation flow before the database is created.
- Language priority is **user profile → business default → English fallback**. When an administrator changes the business language in Settings, that administrator is switched immediately as well; other staff keep their individual profile preference.
- Error pages are translated too; normal users no longer fall back to English simply because an action fails.
- No schema migration is required. Existing installations may run `upgrade_v1_5_5.php` once to record the application version after replacing files.


## v1.5.4 customer birthday reminders

- Admin, Manager and Customer Care receive customer birthday reminders.
- Default reminder window is 7 days; Admin can configure 0–60 days in Settings.
- Reminder count appears in the header and manager attention area.
- Customer Care shows Today / Tomorrow / In N days, contact details and turning age.
- Customer profiles now allow birthday details to be edited.
- Existing v1.5.3 installations should run `upgrade_v1_5_4.php` once after replacing files.

## v1.5.3 POS customer + category workflow

- Sell/POS now includes a persistent customer selector and a real Walk-in Customer record.
- All new retail sales are linked to a customer; debt requires a named customer.
- Stocky-style category filters (ALL, FOOD, DRINKS, etc.) appear above product cards.
- Existing v1.5.2 databases should run `upgrade_v1_5_3.php` once after replacing files.

## v1.5.2 shift integrity + professional icons + POS full screen
- Fixed the `fk_shift_user` / SQLSTATE 1452 shift-opening failure by validating the signed-in user against the current `users` table on every protected request. Stale browser sessions left behind after reinstall/restore/account removal are invalidated and the user is asked to sign in again before a shift can be created.
- Shift opening now performs an additional active-user check and converts any remaining integrity failure into a clear user-facing message instead of exposing SQLSTATE/database internals.
- Replaced application navigation glyphs/emoji-style symbols with a consistent professional outline SVG icon system. Desktop navigation, mobile bottom navigation, More dropdown, profile/search controls, POS actions, empty states and status actions now use real scalable icons.
- Added a **FULL SCREEN** control directly inside Sell. POS focus mode hides the business header, desktop navigation, mobile navigation, More menu, offline strip and other application chrome so only Search/Scan, product cards and Current Sale remain. Where the browser supports it, Smart POS also requests native browser full screen.
- POS focus mode works on desktop and mobile and remains active across product/search page refreshes until the user exits it.
- No database migration is required for v1.5.2. Replace application files while keeping your existing `config/config.php`.

## v1.5.1 Sell focus + LCC-style desktop navigation
- The **Sell / New Sale** workspace now starts immediately at **Search or scan**. The `Open → Scan → Pay → Done`, `New Sale`, stock-location sentence, Held Sales/Returns header actions, and first-time sell tip have been removed from both desktop and mobile so the cashier can focus on scanning, product cards and the current sale.
- Desktop primary navigation now follows the supplied **LCC R5 More Dropdown** presentation: icon + label rows with consistent spacing, a 64px navigation strip, bottom-border active state, and a compact Word-style **More** dropdown.
- Desktop More items now have aligned icons, 24px icon columns, 9px icon-to-label spacing, separators between groups, hover/focus states and a compact 330px list.
- Android/mobile bottom navigation and its approved More presentation are intentionally left unchanged.
- No database migration is required for v1.5.1. Replace application files while keeping `config/config.php`.

Smart POS is a distinct PHP/MySQL POS built from the useful workflows in the supplied **Stocky** retail system and **Midnight Terminal** hospitality system, while following the supplied **Smart Simple Desktop UI** and **Smart Simple Android UI** designs.

It is one shared Smart POS core, not two applications glued together. The installer chooses the business mode and the interface reveals only the tasks needed by that business and role.

## Core experience

- Shop / Supermarket: **Open shift → Scan / Tap → Pay → Print Receipt → Done**
- Bar / Restaurant: **Open shift where required → Table / Counter → Order → Prepare → Serve → Pay → Print Receipt → Done**
- Manager: **What needs attention? → Why? → What should I do? → Act**
- Cashier: **Login → Open Shift → Sell / Take Payments → Count What I Have → Close Shift**
- Manager / Accountant: **System Expected → Cashier Counted → Balanced / Shortage / Overage → Explain → Reconcile → Print**

## v1.3 requested corrections

- Browser application icon/favicon now appears on Smart POS tabs and browser surfaces.
- Storekeeper is now task-driven: login → open stock shift → stock work → physical closing count → management reconciliation.
- Storekeeper reconciliation includes opening stock, receipts, transfers, sales/usage, returns, losses, adjustments, expected closing, physical count, shortage/overage/balance and cost-value variance.
- Admin/Manager/Accountant can reconcile and print the storekeeper shift. Approved variances update system stock to the accepted physical result.
- Existing v1.2 installations can run `upgrade_v1_3.php`.

## v1.2 requested corrections

### More is a drop-down menu
The **More** tap no longer navigates away to a separate menu page. It opens a compact role-aware selectable drop-down list, like a conventional MS Word/application menu. Only work relevant to the signed-in role and enabled business features is shown.

### Product cards, stock quantity and out-of-stock blocking
Sell → New Sale now shows:
- product picture
- product name
- selling price
- stock state and available quantity
- stock location

Tracked products at zero available quantity show **OUT OF STOCK** and cannot be tapped. Server-side validation runs again when a product is added, cart quantity changes and checkout is submitted, so a stale browser screen cannot force stock below zero. Combo and recipe availability is calculated from their components/ingredients.

### Stocky scan/select sound and system feedback
The supplied Stocky **Beep.wav** is used for successful product tap/scan actions. Smart POS also uses separate confirmation, warning and error sounds. AJAX operations return visible feedback, browser validation produces feedback, and server exceptions are converted to a friendly user message while technical details go to the application log. Sounds can be disabled under Settings → POS Experience.

### Branding
After installation, the large product header shows the configured **business name**. The smaller label underneath shows **Smart POS**. The same business-first branding is used on login, receipts and printable management reports.

### Real management accounting reports
Reports keeps the existing simple business reports and adds **Accounting & Stock Control below them**. Accounting reports are built from recorded sales, hospitality bills, approved refunds, product costs, expenses, customer debts, supplier purchase balances and account transactions. Included views are:
- Profit & Loss
- payment settlement / cash flow by payment method
- expenses by category
- accounts receivable
- accounts payable
- account balances
- general ledger / cashbook transaction detail
- recorded sales tax

Each report can be **printed, exported to PDF or exported to Excel** for admin/manager/accountant users. These are operational accounting reports from Smart POS records; they do not claim statutory tax-accounting compliance for a particular country without local configuration/review.

### Stock reports
Detailed inventory reporting includes:
- stock on hand by location
- quantity, cost value and potential retail value
- low stock
- out of stock
- expiry attention
- product sales / stock usage
- purchases by product
- complete stock movement history
- stock-count variance
- wastage, breakage and complimentary losses

Stock reports also support **Print / PDF / Excel**.

### Cashier role workflow
Cashiers do not land on a manager dashboard. With required shifts enabled:
**Login → Open Shift → Work → Count payment channels → Close Shift → Wait for management reconciliation.**

Role routing is also task-first for waiter, bartender, chef, hookah station, storekeeper, customer-care and accountant users.

### Shift reconciliation
Cashiers enter opening balances and, at closing, only count what they physically have / what the terminal or wallet shows for:
- Cash
- MTN MoMo
- Orange Money
- Card
- Bank

The cashier **never sees system expected amounts** on the cashier shift screen. Management later sees the detailed calculation for each payment channel:

**Opening + Collections − Change − Approved Refunds − Expenses = System Expected**

Then Smart POS compares **System Expected vs Cashier Counted** and labels each line clearly as **BALANCED, SHORTAGE or OVERAGE**, with distinct colours. Admin/manager/accountant can select the final reconciliation result, enter the required shortage/overage explanation, add a management note and print a signed reconciliation sheet.

### Approval-only returns and refunds
Retail returns and hospitality refunds follow one controlled flow:

**Request → Admin / Manager / Accountant approval → Approved refund execution → exact payment methods recorded → reconciliation deduction**

No direct refund bypass is allowed. Refund money can be split across Cash, MTN MoMo, Orange Money, Card and Bank, and the refund amounts must equal the approved refund. Each refund is attached to the shift in which money is actually returned. During reconciliation, the refund is deducted from the exact payment method(s) used before the variance is calculated.

## Split tender payments
A single customer bill can use several payment methods at the same time. Example for a **10,000 XAF** bill:

- Cash: 2,000
- MTN MoMo: 4,000
- Orange Money: 2,000
- Card: 2,000
- Total entered: 10,000 → payment completes

If entered payments are short, Smart POS requires another method or, only when enabled and a customer is selected, registers the balance as debt. If tender is above the bill, Smart POS calculates the amount owed back to the customer and records the change method.

## Receipt before next customer
After a completed retail sale or hospitality bill, Smart POS opens a dedicated receipt screen. **PRINT RECEIPT** is presented before **NEW SALE / NEXT PAYMENT**.

## Barcode / QR scanning
Smart POS carries the same local `html5-qrcode` scanner asset used by the supplied Stocky source. It supports camera/file scanning, exact barcode/SKU lookup, repeated-scan quantity increments, hardware barcode scanners and manual barcode entry. Stock availability is rechecked before scanned products are accepted.

## Product images
- JPEG / PNG / WebP image upload
- phone-camera capture on supported Android devices
- preview in product setup
- picture on retail/menu product cards
- local fallback image when no product photo exists

## Source-workflow coverage
See **`FEATURE_PARITY.md`** for the Stocky and Midnight Terminal feature audit. The unified system includes retail checkout, products, barcode/scanning, stock, purchases, suppliers, returns, warehouses, expenses, accounts, customers, customer care, loyalty, reports, permissions, tables, waiters, orders, kitchen/bar/hookah routing, open bills, partial/split payments, debts, vouchers, shifts, cash reconciliation and role-specific displays, plus Smart POS-specific recipe stock, stock variance, losses, smart suggestions and hybrid business mode.

## Installation

### Fresh installation
1. Extract `smart-pos` into your web root.
2. Start Apache/Nginx and MySQL/MariaDB.
3. Open `http://localhost/smart-pos/install.php`.
4. Complete the browser installation wizard.
5. Use a new/empty database; the installer refuses to overwrite a non-empty database.

### Upgrade from Smart POS v1.2
1. Back up the current database.
2. Replace the v1.2 application files with v1.3 **but keep your existing `config/config.php`**.
3. Sign in as administrator.
4. Open `upgrade_v1_3.php`.
5. Run it once.

### Upgrade from Smart POS v1.1
Run `upgrade_v1_2.php` first, then run `upgrade_v1_3.php`.

### Upgrade from Smart POS v1.0
Run `upgrade_v1_1.php`, then `upgrade_v1_2.php`, then `upgrade_v1_3.php`. This preserves the staged schema changes.

## Requirements
- PHP 8.1+
- MySQL 8+ or MariaDB 10.5+
- PDO MySQL
- Apache/Nginx/Laragon/XAMPP
- write access to `config/` and `storage/logs/`

## Verification note
The package is PHP-linted and route/view/schema checked before ZIP creation. This build environment has PDO core but no PDO MySQL driver/MySQL server, so a full database-backed end-to-end transaction suite cannot be executed here. Payment, refund, reconciliation, export and stock workflows should still receive final acceptance testing on the target Laragon/XAMPP MySQL installation before production use.

> **Powerful underneath. Simple on the surface.**

## v1.4 More menu
**More** is a compact selectable drop-down menu rather than a page or large popover. On desktop it opens directly below the More button, like a conventional application menu. On Android it opens upward from the bottom More control. Choose an item from the list to open it; clicking outside or pressing Escape closes the menu.

**Upgrade note:** No database migration is required for v1.4. If you are already on v1.3, replace the application files while keeping `config/config.php`; the More-menu change is UI-only.

## v1.6.0 — Public Website + Smart POS Integration
Smart POS now includes the supplied storefront as the public front door of the application.

### New opening flow
**Open Smart POS → Public Website → Staff Login → Role workspace**

The website footer contains **Staff Login** in the position previously used for public Site Setup. Every POS employee uses this login. After authentication, Smart POS keeps the existing role-driven routing: cashier to shift/sell work, waiter to tables, bartender to bar orders, chef to kitchen, storekeeper to stock work, accountant to accounting, and Admin/Manager to their management workspace.

### Website setup security
Public visitors cannot open Site Setup. Website configuration is available only after an authenticated **Admin** opens **More → Website → Website Setup**.

### Shared catalogue and stock
The website does not maintain a separate product database. Products, categories, pictures, prices and stock come directly from Smart POS. New products are shown online by default unless **Show on website** is turned off.

Website orders reserve the same POS stock. The effective quantity available to a POS cashier is:

**Physical stock − active Layaway reservation − pending/confirmed website reservation**

When the website order is cancelled, its reserved stock is automatically released. When payment is completed, Smart POS converts the website order into a normal POS sale and consumes the physical stock once.

### Website checkout and customers
A website shopper supplies a name and phone number, so the website order is linked to a registered Smart POS customer rather than Walk-in Customer. Town and Quarter are also captured. Staff then use the normal Smart POS payment engine—including true split payment—to complete the order and print the normal receipt.

### Upgrade from v1.5.9
1. Back up the database and application.
2. Keep the existing `config/config.php`.
3. Replace the application files with v1.6.0.
4. Open `upgrade_v1_6_0.php` directly and sign in as Admin if required.
5. Run the upgrade once.
6. Open **More → Website → Website Setup** and review contact information, stock place and homepage video settings.
7. Open the application root; it now opens the website first.
