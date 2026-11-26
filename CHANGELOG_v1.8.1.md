# Smart POS v1.8.1 — Product Slider Hotfix

## Why this build exists
The multiple product shots added in v1.8.0 could appear visually packed together when an older storefront stylesheet was cached or when the gallery flex sizing was not applied strongly enough. The supplied `RitzyHair_Stylish_v4_VideoSetup` sample was inspected and its per-card slider pattern was ported into Smart POS.

## Product gallery changes
- One independent slide track per product card.
- Exactly one product shot occupies 100% of the gallery viewport at a time.
- Each slide uses `flex: 0 0 100%`, `min-width: 100%`, and `max-width: 100%` so shots cannot compress into the same visible row.
- Each product has its own index and autoplay timer.
- Default timing follows the sample: 2.4 seconds plus up to 0.8 seconds random variation.
- Product galleries no longer all advance at exactly the same moment.
- Slider dots are real controls and can be clicked to select a specific shot.
- Autoplay pauses while the card is hovered/focused and while it is outside the visible page area.

## Front-page presentation
- Homepage featured products now default to 4, matching the supplied sample and reducing visual crowding.
- The public Shop page remains a 3-column desktop product catalog.
- Website Studio can set homepage product count from 2 to 8.

## Cache fix
- Public website CSS and JS URLs now include each file's modification timestamp.
- PWA cache name updated to `smartpos-shell-v1.8.1`.
- This prevents browsers/service workers from continuing to use the pre-fix storefront CSS after files are replaced.

## Upgrade
Existing v1.7.1 or v1.8.0 installations can preserve `config/config.php`, replace the application files and run `upgrade_v1_8_1.php` once while signed in as an administrator. The v1.8.1 upgrade is cumulative for the v1.8 storefront tables/settings.
