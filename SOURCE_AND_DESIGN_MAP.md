# Smart POS v1.5 — Source and Design Map

Smart POS is a distinct implementation. The supplied source trees were audited for workflows and the supplied PDFs define how those workflows are exposed to first-time users.

## Stocky contributes
Retail checkout; product images; SKU/barcode/QR workflow; barcode labels; products/categories/brands/units/variants; IMEI/serial/warranty records; combo products; stock count/adjustment/transfer; multi-location stock; quotations; purchases/import/returns; suppliers/dues; retail returns; shipments; accounts/deposits/transfers; expenses; HRM; projects/tasks; permissions/settings/templates/currencies/backup; detailed reports; profile; sales drafts.

## Midnight Terminal contributes
Tables; waiters; repeated order rounds; kitchen/bar/hookah routing and displays; cashier payment queue; simultaneous/partial payment behaviour; debts; vouchers; shift opening/closing; management reconciliation; fixed shift stock; refunds with request/approval/execution; purchases/expenses/stock; customers; cash flow; trading/performance reports; audit; profile; messages; role-specific operational displays.

## Desktop PDF controls presentation
- one core / different business modes
- task first, modules second
- Shop: Home / Sell / Stock / Customers / Reports / More
- Bar: Home / Tables / Orders / Customers / Reports / More
- role-specific homes
- no giant 40+ item sidebar
- human work states and human terminology
- reports explain what happened, why it matters and what action to take
- Simple and Advanced interface layers

## Android PDF controls presentation
- not a squeezed desktop screen
- 4–5 main bottom actions
- thumb-friendly large controls
- product/table cards
- role-specific waiter/bartender/chef/cashier navigation
- one main action per screen where practical
- contextual first-use hints
- dedicated mobile checkout, payment, table/order, station, stock and customer-care layouts

## v1.1 design decisions
- Advanced Stocky/Midnight tools remain under **More → Advanced Features** instead of expanding everyday navigation.
- Cashier shift close never reveals system expected values.
- Management reconciliation is a separate privileged workflow.
- Split tender is one payment action containing several method rows, not several unrelated checkout screens.
- Receipt printing is a dedicated step after payment and before the next customer.
- Refund approval is separate from refund execution.

## v1.6.0 source website integration
Source: `RitzyHair_Stylish_v4_VideoSetup(1).zip`
- `assets/style.css` → preserved as the base public website design in `assets/site/style.css`, then extended for dynamic Smart POS components.
- `assets/ritzy-logo.png` → retained as the fallback website logo when no company logo is configured.
- Home/Shop/Product/Cart/About/Contact structure → rebuilt as PHP views backed by Smart POS data.
- Original public `setup.html` concept → moved behind authenticated Admin access as `/site/setup`.
- Original footer `Site Setup` link → replaced by `/login` Staff Login.
- Original browser-only video setup → replaced by admin-controlled server-side video/poster settings and uploads.
