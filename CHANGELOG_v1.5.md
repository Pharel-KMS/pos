# Smart POS v1.5

## Focused Sell page
- Removed `Open → Scan → Pay → Done`.
- Removed the `New Sale` page heading.
- Removed `Selling from Main Store. Stock is checked again before checkout.`
- Removed the Sell-page Held Sales/Returns header buttons. Those functions remain available through role navigation/More.
- Removed the first-time mobile Sell tip from this page.
- The visible workspace now starts directly at **Search or scan**, then product cards and the Current Sale panel.

## Desktop navigation aligned with supplied LCC R5 reference
- Desktop nav items now show an icon and label with consistent spacing.
- Desktop nav height is 64px with a bottom-border active state, matching the supplied Smart Simple LCC presentation.
- Desktop More uses a compact 330px Word-style list with aligned icons, 24px icon columns, 9px gaps, hover/focus feedback and separators.
- Desktop section headings are hidden in the More menu so the list reads like a standard application dropdown.
- Mobile/Android navigation and More behavior remain unchanged.

## Upgrade
No database changes. Keep `config/config.php` and replace the application files.
