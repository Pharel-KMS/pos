# Smart POS v1.5 — Stocky + Midnight Terminal Feature Audit

This file records the source audit performed against the supplied `stocky(1).zip` and `midnight-terminal(1).zip` before packaging Smart POS v1.2.

The goal is **workflow parity without UI duplication**: features that Stocky or Midnight expose as several ERP pages are intentionally grouped under Smart POS **More → Advanced Features** when they are not everyday cashier/waiter work. This keeps the Desktop/Android “task first, modules second” design intact.

## Stocky retail workflow audit

| Source capability | Smart POS v1.2 implementation |
|---|---|
| Dashboard | Role-aware Home / attention cards |
| Products | Products / Menu |
| Product pictures | Upload + preview + product-card images + local placeholder |
| Barcode / QR scanner | Stocky html5-qrcode scanner library preserved; camera/file scanner, exact barcode/SKU lookup, repeated scan increments quantity, low-stock protection, hardware/manual entry |
| Barcode labels | Advanced → Catalog → printable Code 128 labels |
| Categories | Products → Categories |
| Brands | Advanced → Catalog |
| Units | Advanced → Catalog |
| Variants | Advanced → Catalog |
| IMEI / serial / warranty records | Advanced → Catalog |
| Combo products | Advanced → Catalog; stock consumption supports combo components |
| Product not for selling | Product setting enforced by Sell / Order queries |
| Stock count | Stock → Count Stock |
| Stock adjustments | Stock → Fix Stock; movement audit retained |
| Stock transfers | Stock → Move Stock; movement audit retained |
| Multi-warehouse / stock locations | Stock Places + per-user warehouse assignment |
| Accounts | Accounts ledger |
| Transfer money | Advanced → Accounting |
| Expenses | Expenses + expense categories |
| Deposits | Advanced → Accounting + deposit categories |
| Quotations | Advanced → Sales & Purchases; create/add/status/convert to held sale |
| Purchases | Purchases |
| Purchase CSV import | Advanced → Sales & Purchases |
| Purchase returns | Advanced → Sales & Purchases |
| Supplier dues / purchase payments | Advanced → Accounting |
| Sales | Quick Sell |
| POS draft | Hold Sale / Held Sales / Resume |
| Sale return | Returns |
| Shipment / delivery | Advanced → Sales & Purchases → Shipments |
| Customers | Customers + unified profile/history |
| Suppliers | Suppliers |
| Users | Staff |
| Roles / permissions | Role-aware workspaces + Advanced role-permission registry |
| Company / departments / designations | Advanced → HRM |
| Employees | Advanced → HRM |
| Office shifts | Advanced → HRM |
| Attendance | Advanced → HRM |
| Holidays | Advanced → HRM |
| Payroll | Advanced → HRM |
| Leave / leave types | Advanced → HRM |
| Projects | Advanced → Projects |
| Tasks | Advanced → Projects |
| Currencies | Advanced → System |
| Warehouses | Stock Places |
| POS/system settings | Settings + Advanced → System |
| SMS settings/templates | Advanced → System |
| Email templates / mail settings | Advanced → System |
| WhatsApp settings/templates | Advanced → System |
| Payment gateway settings | Advanced → System |
| Database backup | Advanced → System |
| Profile | My Profile |
| Purchase/sale/payment reports | Reports + Advanced Reports + CSV export |
| Return-payment reports | Returns/refunds + CSV export |
| Profit / loss | Daily estimated profit + advanced sales/margin reports |
| Inventory valuation | Advanced Reports |
| Expense / deposit reports | Advanced Reports |
| Quantity alerts | Stock / low-stock attention |
| Warehouse / stock reports | Stock report + movement history + shift-stock report |
| Product sales/purchase reports | Advanced Reports |
| Customer / supplier reports | Customer profiles, supplier due tools, exports |
| Top products / customers | Advanced Reports |
| User sales/activity | Advanced Reports; hospitality waiter activity is operational rather than unfair revenue ranking |

## Midnight Terminal hospitality workflow audit

| Source capability | Smart POS v1.2 implementation |
|---|---|
| Tables CRUD / visual table state | Tables + Manage Tables |
| Waiter orders | Table order workspace |
| Repeated rounds on same table | Supported |
| Item quantity/update/remove | Supported |
| Order discount / note | Supported |
| Send order | Supported |
| Kitchen routing/display | Supported |
| Bar routing/display | Supported |
| Hookah routing/display | Supported when enabled |
| Preparing / ready / served | Supported |
| Cashier waiting-payment queue | Supported |
| Split payment across methods | **Simultaneous custom Cash + MTN MoMo + Orange + Card + Bank amounts** |
| Partial payment | Bar bill can remain open for another payment |
| Pay Later / debt | Supported when admin enables debt and customer is selected |
| Overpayment / change | Change calculated and returned using selected enabled method |
| Receipt | Dedicated receipt screen with **Print Receipt before Next Payment** |
| Cashier shift opening | Supported in both business modes |
| Cashier shift closing | Cashier records physical cash + payment-terminal/account counts |
| Hidden expected cash from cashier | Enforced; expected system balances are management-only |
| Manager/accountant reconciliation | Expected vs cashier count vs difference for Cash/MoMo/Orange/Card/Bank, calculated from the central money ledger so shift expenses/refunds/change/debt collections are included |
| Fixed opening stock snapshot | Saved when shift begins |
| Shift stock report / print | Management shift detail + printable shift-stock report |
| Customers | Unified customer profile |
| Debts / debt payments / notes | Supported |
| Vouchers / print / cancel / redeem through payment | Supported |
| Expenses | Supported |
| Purchases | Supported |
| Stock + stock history | Stock screens + movement reports |
| Refund request | Cashier request workflow |
| Refund approval/rejection | Manager/admin approval workflow |
| Refund execution | Approved refund executed by cashier/admin/manager |
| Split refund methods | Cash/MoMo/Orange/Card/Bank amounts may be combined and must equal refund total |
| Optional restock | Supported for refundable packaged items |
| Audit | Audit report + CSV export |
| Role access | Role-aware UI and management permission registry |
| Cash flow | Accounts ledger / Accounting |
| Trading / P&L | Daily/advanced sales, cost, margin and expense reporting |
| Sales / daily / item / stock / debts / expenses / shift reports | Reports + Advanced Reports + shift reconciliation/stock |
| Messages | Internal Messages |
| Profile | My Profile |
| Settings | Settings + Advanced System |

## Smart POS v1.2 additions requested after v1.0

- [x] Product image on every retail/menu card with upload and fallback image
- [x] Stocky camera/file QR/barcode scanner asset copied exactly into Smart POS
- [x] Stocky scan behavior: exact lookup → add product; repeated scan → increment quantity; low-stock protection; hardware/manual fallback
- [x] True simultaneous split tender with custom amounts per method
- [x] Split total validation
- [x] Short split: require completion, keep open in hospitality, or register debt only if admin allows and a customer is selected
- [x] Overpayment: change owed to customer is calculated and recorded
- [x] Dedicated printable receipt before starting next sale/payment
- [x] Shift opening in retail and hospitality
- [x] Shift closing physical counts for Cash / MTN MoMo / Orange / Card / Bank
- [x] Cashier cannot see system-expected values
- [x] Admin/manager/accountant reconciliation by payment method
- [x] Fixed shift opening-stock snapshot and printable shift-stock report
- [x] Midnight Terminal-style refund request → approval/rejection → execution workflow
- [x] Split-method hospitality refunds
- [x] Stocky purchase CSV import
- [x] Stocky-style product CSV import/export + barcode labels
- [x] CSV report exports and database backup
- [x] v1.0 → v1.1 database upgrade utility

### Additional Stocky compatibility retained

- Product/customer/supplier tax metadata fields
- Default customer and default stock-location settings
- Configurable POS product-card count
- Configurable receipt/invoice footer and optional auto-print after checkout
- Product not-for-sale enforcement, variants, serial/IMEI/warranty records, combo-product stock consumption, barcode labels and user-to-stock-location assignments

## Provider-specific integrations

Smart POS contains configurable fields/templates for payment gateways, SMS, email and WhatsApp. Live provider API calls are **not hard-coded** because provider credentials/endpoints were not supplied. This is the only source area intentionally left configuration-ready rather than bound to a specific external service.


## v1.3 storekeeper control layer

Smart POS now adds a task-driven storekeeper shift and reconciliation layer on top of the retained Stocky/Midnight inventory functions. It does not remove the existing stock count, movement, transfer, purchase, loss, variance or stock-report features. The new workflow provides responsibility by stock place and a printable management reconciliation trail.

## Smart POS v1.5.8 — Layaway Payment extension

Smart POS adds a retail layaway workflow beyond the original source systems:
- registered customer required;
- deposit reserves physical tracked-stock products;
- continued installments can use one or several enabled payment methods;
- reserved quantity is excluded from normal sale and stock transfer availability;
- customer cannot collect until balance reaches zero;
- stock is consumed only when collection is confirmed;
- printable payment plan/history;
- cashier-shift reconciliation includes each deposit/installment by payment method;
- accounting reports show deposits held/outstanding balance;
- stock reports show layaway-reserved quantity/value;
- English: **Pay Small Small & Collect Later**;
- French: **Payer petit à petit, retirer après paiement complet**.

## Smart POS v1.5.9 — usability and local customer communication

The combined POS retains the previous Stocky/Midnight Terminal feature set and adds:

- automatic product barcode + printable QR/barcode labels;
- working category creation and quick categories from Product setup;
- task-first product/stock workspaces and simpler receiving/counting;
- customer Town/Quarter and optional VAT field;
- API-free WhatsApp broadcast assistance using prefilled WhatsApp chats;
- strict small-logo sizing across normal application screens.

The WhatsApp feature does not bypass WhatsApp's sending controls: without an API, the final Send action remains in WhatsApp.

## v1.6.0 Website integration
The attached storefront is no longer a separate static catalogue. Smart POS is now the system of record for:
- public website products and categories
- product images and prices
- live stock availability
- registered website customers
- website orders and reserved stock
- completed website sales and payments
- website sales receipts
- contact messages

This avoids a second inventory database and removes the need for background product/stock synchronization between two independent applications.


## Smart POS v1.7.0 — Hospitality website ordering extension
The hospitality website is now part of the same operational engine as Midnight Terminal-style table service rather than a second ordering silo:
- public menu → waiter allocation → normal table bill → Bar/Kitchen/Hookah → waiter service → cashier payment;
- additional customer rounds join the same table bill;
- cashier can monitor the changing live total but cannot settle while online ordering is still open;
- stock reservations are tied to the actual preparation location and are released/consumed through the normal hospitality workflow;
- Shop/Supermarket retains the v1.6 retail storefront workflow.
