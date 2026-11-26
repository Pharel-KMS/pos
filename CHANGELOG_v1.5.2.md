# Smart POS v1.5.2

## Fixed
- Prevented `shifts.user_id` foreign-key failures caused by stale browser sessions after a database reinstall/restore or staff-account removal.
- Protected requests now refresh the signed-in user from the live database; invalid sessions are cleared before any shift/payment/stock work is written.
- Shift opening performs a second active-user validation and reports a friendly sign-in/retry message instead of raw SQLSTATE output.
- Integrity exceptions are logged to `storage/logs/app.log` and shown to users as understandable feedback.

## Professional icons
- Replaced emoji/glyph navigation symbols with a reusable inline SVG icon system.
- Updated desktop navigation, mobile navigation, More dropdown, search/profile controls, Sell actions and application status/empty-state icons.

## POS full screen
- Added a Full Screen button inside Sell next to the Search/Scan area.
- Full-screen/focus mode hides the application header, desktop navigation, mobile navigation, More menu, offline strip and unrelated chrome.
- Search/Scan, product cards, stock availability and Current Sale remain visible.
- Uses the browser Fullscreen API when available, with a CSS focus-mode fallback.
- Focus mode is remembered across Sell-page refreshes until explicitly exited.

## Upgrade
No database migration is required. Replace v1.5.1 application files with v1.5.2 while preserving `config/config.php` on an installed system.
