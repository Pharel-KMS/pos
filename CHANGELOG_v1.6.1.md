# Smart POS v1.6.1

## Website video reliability
- Website video is now served through Smart POS with HTTP byte-range support instead of relying on the web server exposing `storage/uploads` directly.
- Upload errors such as PHP `upload_max_filesize`, missing temp folders, partial uploads, and unwritable folders now produce clear errors instead of silently saving the setup without a video.
- A successfully uploaded background video is enabled automatically.
- Autoplay background video is muted automatically for browser autoplay compatibility.
- Website Setup now shows the current video preview and a direct **TEST VIDEO FILE** button.

## Public website wording
- Removed public-facing implementation wording such as “Website and POS use one inventory”.
- Removed other unnecessary Smart POS/inventory-engine explanations from marketing copy.
- “Staff Login / Staff sign in” is now simply **Login / Connexion**.
- Added Login to the main desktop and mobile website navigation.

## POS visual theme
- Smart POS now uses the same pink, navy, white and soft-neutral color palette as the integrated website.
- Primary actions, active navigation, focus states, product accents, popovers and mobile POS accents use the shared theme.
- PWA/browser theme color updated to the same pink accent.

No database schema changes are required.

- Added a `.user.ini` with larger upload limits for PHP-FPM/shared-hosting environments that allow per-directory PHP settings.
- PWA start URL now opens the public website first, matching the normal browser flow.
