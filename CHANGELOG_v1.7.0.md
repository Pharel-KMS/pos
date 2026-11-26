# Smart POS v1.7.0 — Hospitality Website Menu Ordering

## Business-mode public website
- **Shop / Supermarket** keeps the existing retail storefront, cart, registered-customer checkout, stock reservation and POS-sale completion flow.
- **Bar / Restaurant** now automatically presents a food-and-drinks menu website instead of the retail shopping storefront. No second website or database is created.

## Customer online menu flow
- Public navigation changes to **Home / Menu / My Order / About / Contact / Order Basket / Login** in hospitality mode.
- Customers can browse Food, Drinks, Hookah and other enabled hospitality categories, search the menu and add quantities to an order basket.
- The first order requires customer name and phone, with optional email, guest count and order note. A normal registered Smart POS customer is created/reused.
- The order receives a public tracking token and reserves the correct stock location per item (Bar, Kitchen, Hookah/fallback).
- After sending the first order, the customer can continue browsing and add more items to the **same live bill**.
- **My Order** shows waiter/table allocation, item preparation statuses and payment status and refreshes automatically.
- Once the waiter requests payment, online additions are locked so the bill cannot change during settlement.

## Waiter workflow
- Waiters receive **Online Menu Orders** in their role-aware More menu.
- New online orders are visible in the hospitality tables workspace and the online-order queue.
- Waiter selects a free table; Admin/Manager can also select the responsible waiter.
- Allocation creates a normal Smart POS table bill and copies the online items into it as an **unsent round**.
- The waiter reviews the items and controls when they are sent to Bar, Kitchen or Hookah.
- Additional customer items appear as another unsent round on the same table bill.
- Waiter sends all unsent items before requesting payment.

## Bar / Kitchen / stock
- Drinks and food continue through the existing bartender/KDS and kitchen workflows.
- Online stock reservations remain active until the matching item is consumed by its preparation workflow, preventing POS/website overselling.
- Immediate/no-preparation items are consumed when the waiter sends the round.
- Cancelling the online order before table allocation releases its reservations. Cancelling the linked table order also releases any remaining online reservations.

## Cashier workflow
- Cashier sees live allocated online-menu bills, including table, waiter, customer and current total.
- The queue automatically refreshes so new totals are visible while the customer keeps adding.
- Bills display **CLIENT MAY STILL ADD ITEMS** until the waiter requests payment.
- Payment is server-side locked during that stage to prevent a changing bill from being charged prematurely.
- After **Request Payment**, the website order becomes **awaiting payment**, online additions stop, and the normal Smart POS single/split/debt payment workflow is used.
- Full payment completes both the table bill and the linked online-menu order.

## Live operational updates
- Waiter online-order queues and cashier live-bill queues refresh approximately every 12 seconds when the user is not typing or using a modal.
- A new online-menu order can trigger the existing Smart POS confirmation feedback/sound.

## Public design
- Hospitality homepage uses the existing company logo, video-background room and the same pink/navy/white website theme introduced in v1.6.1.
- Product detail, About and Contact screens adapt their wording/actions to hospitality mode.
- Existing Login/Connexion entry remains the staff gateway.

## Upgrade
Existing v1.6.1 installations should back up the database, preserve `config/config.php`, replace the application files, sign in as Admin, and run `upgrade_v1_7_0.php` once.
