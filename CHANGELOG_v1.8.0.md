# Smart POS v1.8.0 — Storefront Studio

## Product presentation
- Product cards now show name, price, description, specifications preview, unit, live quantity and stock availability.
- Added `website_specs` to products.
- Added `product_images` for up to 12 extra product shots per product.
- Extra shots auto-slide on the homepage, Shop page and product detail page.
- Product detail includes thumbnail navigation and an automatic gallery.

## Homepage
- Background video autoplay remains available.
- Added rotating welcome / hairstyle headlines while the video continues playing.
- Added an admin-uploaded image that is clipped into the existing house/arch showcase shape.
- Added a configurable **Watch Our Latest Stories** section immediately after the hero.

## Latest Stories
- Added `website_stories` table.
- Admin can upload multiple MP4/WebM/OGG story videos with title, caption, optional French copy, poster, display order and visibility.
- The public carousel autoplays the current muted video and advances automatically, with manual previous/next/dot controls and a sound toggle.

## About / social / boutique
- Rebuilt About page to match the supplied pink card and boutique-location presentation.
- Website Studio controls About title/text/image, boutique heading/name/note, address/Google Maps link, and Facebook, Instagram, TikTok, WhatsApp, YouTube and X links.

## Upgrade
Existing v1.7.1 installations: keep `config/config.php`, replace files, then run `upgrade_v1_8_0.php` once while logged in as administrator.
