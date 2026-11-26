# Smart POS v1.6.0 — Integrated Public Website

## Public website first
- Smart POS now opens the public storefront at `/` after installation instead of opening the staff dashboard.
- The supplied RitzyHair storefront styling is preserved and extended for dynamic Smart POS content.
- The old public **Site Setup** footer link is replaced by **Staff Login**.
- All POS roles sign in from the website Staff Login screen and are then routed to their task-driven Smart POS workspace.
- Logout returns staff to the public website.
- The installation completion screen now opens the website first.

## Admin-only website setup
- Website Setup is available only to an authenticated POS **Admin** at **More → Website → Website Setup**.
- Admin can configure website contact details, homepage headline/subtitle, website stock place and the homepage video room.
- Homepage video and poster uploads are stored on the Smart POS server rather than only in one browser.
- The website uses the configured company logo, with the supplied RitzyHair logo as the fallback.

## One product catalogue
- New products are website-visible by default.
- Product setup includes **Show on website**, **Feature on homepage**, customer-facing website description and display order.
- Website product cards use the same POS product name, category, image, price and stock data.
- POS category changes and product changes are therefore reflected by the public shop without creating a second catalogue.

## One stock engine
- Website availability comes from the same Smart POS stock location and `product_stock` records used by POS selling.
- Pending/confirmed website orders reserve stock immediately.
- `InventoryService::availableToSell()` subtracts both active Layaway reservations and active website-order reservations.
- POS selling, transfers and other stock-consuming workflows therefore cannot use stock already reserved by an online order.
- Cancelling a website order automatically releases its reservation.
- Completing the paid order consumes physical stock exactly once.

## Website orders become Smart POS sales
- Website checkout creates or updates a real registered Smart POS customer using the supplied phone/email details.
- Town and Quarter are captured by website checkout.
- Staff can review, confirm, cancel and take payment for website orders from Smart POS.
- Payment supports the existing Cash, MTN MoMo, Orange Money, Card, Bank and true split-payment engine.
- If enabled, a payment shortfall can use the existing controlled debt workflow.
- Successful website payment creates a normal Smart POS sale, sale items, payments, customer history and receipt.
- Payment therefore feeds the existing shift reconciliation, accounts, accounting reports and sales reports.

## Public contact messages
- Website Contact messages are saved inside Smart POS.
- Admin, Manager and Customer Care can read and resolve the messages from **Website Messages**.

## Reporting and management
- Admin/Manager Home shows pending website-order attention.
- Stock Reports include quantities reserved by pending/confirmed website orders.
- Website Orders and Website Messages appear in role-aware More menus.

## Upgrade
Existing v1.5.9 installations should preserve `config/config.php`, replace the application files, sign in as Admin and run `upgrade_v1_6_0.php` once.
