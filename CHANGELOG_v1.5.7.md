# Smart POS v1.5.7

## Company identity
- Added company logo upload, replacement and removal under Settings → Company Identity.
- Safe raster upload validation: JPG, PNG or WEBP, maximum 4 MB.
- Logo appears in the main header, sign-in screen, retail and hospitality receipts, and printed report headers.

## Mobile Sell / POS workspace
- Reworked phone layout around Customer → Products → Basket.
- Added a fixed basket dock with live item count and total so the cashier can confirm additions without scrolling.
- Added a slide-up basket drawer for viewing/editing quantities and paying on phones.
- Product selection, barcode/QR scans and basket quantity updates now refresh the basket immediately with AJAX rather than reloading the page.
- Reduced mobile product-card and toolbar sizes while keeping product picture, name, price and stock visibility.
- Added per-device View options for Compact cards, Product pictures, Stock quantity and Categories.
- Added landscape tablet split view for simultaneous products and basket.
- Full Screen POS mode remains supported and now works with the mobile basket dock/drawer.

## Upgrade
- No database schema migration is required.
- Run `upgrade_v1_5_7.php` after replacing files to record the application version and prepare the branding upload folder.
