# Smart POS v1.8.2 — Smart Simple Storefront

## Customer website
- Replaces customer-facing retail **Cart** language with **Shopping List** while preserving the stable existing order backend.
- Product cards now offer **View Details** and **Add to Shopping List**.
- Add-to-list works without leaving the page; the list count updates immediately.
- Added a four-action mobile bottom dock: Home, Shop/Menu, Shopping List/Order Basket, Contact.

## Product details / fast ordering
- Redesigned the product detail screen as one complete page with the multi-shot gallery, product title, short specs, price, live stock availability, category, brand, SKU, unit and warranty.
- Added optional FCFA/EUR/USD reference-price cards. Admins can set the EUR and USD reference rates from Website Studio.
- Description, specifications and additional information are visible on the same page.
- Added a three-step **Order Now** popup: receive method → name/phone → confirm.
- Shopping List ordering uses the same short three-step popup and posts directly into the existing website-order workflow.

## Social media
- Added local inline SVG brand icons for Facebook, Instagram, TikTok, WhatsApp, YouTube and X.
- Real icons appear on About, Contact and footer, so they remain available even on local Wi-Fi without internet assets.
- Social profile URLs continue to be managed from Website Studio.

## Smart Simple UI
- Progressive disclosure replaces long first-view forms.
- Larger tap targets, short labels, mobile sticky actions and clear step indicators were added for first-time desktop and mobile users.
- Contact messaging is now a two-step popup instead of a long visible form.

## Themes
- Added 15 new bright professional palettes: Neon Orchid, Electric Indigo, Aurora Cyan, Hyper Fuchsia, Laser Blue, Ruby Glow, Solar Amber, Arctic Mint, Cosmic Violet, Glacier Teal, Electric Lime, Midnight Gold, Cherry Neon, Cobalt Pulse and Peach Flame.
- Existing six themes remain available, giving 21 themes total.

## Upgrade
- `upgrade_v1_8_2.php` is cumulative for v1.7.1, v1.8.0 and v1.8.1 storefront upgrades.
- PWA shell cache bumped to `smartpos-shell-v1.8.2`.
